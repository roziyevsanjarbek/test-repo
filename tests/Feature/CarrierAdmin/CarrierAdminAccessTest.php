<?php

namespace Tests\Feature\CarrierAdmin;

use App\Domain\Carrier\Admin\AuditLog;
use App\Domain\Carrier\Admin\CarrierAdmin;
use App\Domain\Carrier\Models\Carrier;
use Database\Seeders\CarrierAdminPermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * IziCarrier's own admin panel, part 1 (project-split-plan.md §11, sections
 * 11–12): its admins sign in with their own guard, are managed with their own
 * roles, and everything they do is written to the audit log.
 */
class CarrierAdminAccessTest extends TestCase
{
    use DatabaseTransactions;

    private CarrierAdmin $super;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('carrier_admins') || ! Schema::hasTable('carrier_admin_audit_logs')) {
            $this->markTestSkipped('Run `php artisan migrate` first (carrier_admins).');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        (new CarrierAdminPermissionSeeder)->run();
        $this->super = $this->admin([CarrierAdmin::SUPER_ADMIN]);
    }

    /** @param  list<string>  $roles */
    private function admin(array $roles = [], array $attributes = []): CarrierAdmin
    {
        $admin = CarrierAdmin::query()->create([
            'name' => 'Desk '.uniqid(),
            'email' => 'ca-'.uniqid().'@example.com',
            'password' => 'secret-password',
            ...$attributes,
        ]);
        $admin->syncRoles($roles);

        return $admin;
    }

    private function roleWith(array $permissions): string
    {
        $name = 'role-'.uniqid();
        Role::create(['name' => $name, 'guard_name' => CarrierAdmin::GUARD])->syncPermissions($permissions);

        return $name;
    }

    public function test_an_admin_signs_in_with_a_token_of_its_own_guard(): void
    {
        $response = $this->postJson('/api/carrier-admin/login', ['email' => strtoupper($this->super->email), 'password' => 'secret-password'])
            ->assertOk()
            ->assertJsonPath('data.admin.id', $this->super->id)
            ->assertJsonPath('data.admin.is_super_admin', true)
            ->assertJsonPath('data.admin.standalone', false);
        $this->assertContains('admins.manage', $response->json('data.admin.permissions'));

        $this->app['auth']->forgetGuards();
        $this->withToken($response->json('data.token'))->getJson('/api/carrier-admin/me')->assertOk()->assertJsonPath('data.email', $this->super->email);
        $this->assertTrue(AuditLog::query()->where('carrier_admin_id', $this->super->id)->where('action', 'auth.login')->exists());

        $this->postJson('/api/carrier-admin/login', ['email' => $this->super->email, 'password' => 'wrong'])->assertUnprocessable();

        $blocked = $this->admin([], ['is_active' => false]);
        $this->postJson('/api/carrier-admin/login', ['email' => $blocked->email, 'password' => 'secret-password'])->assertForbidden();
    }

    public function test_other_users_cannot_use_the_panel(): void
    {
        $this->getJson('/api/carrier-admin/me')->assertUnauthorized();

        $carrier = Carrier::query()->create([
            'company_name' => 'Not an admin '.uniqid(), 'email' => 'na-'.uniqid().'@example.com', 'username' => 'na-'.uniqid(),
            'password' => bcrypt('password'), 'status' => Carrier::STATUS_APPROVED, 'agreed_terms' => true,
        ]);
        $this->actingAs($carrier, 'carrier')->getJson('/api/carrier-admin/me')->assertUnauthorized();

        // A carrier admin is no admin of the carrier API either.
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->super, CarrierAdmin::GUARD)->getJson('/api/carrier/profile')->assertUnauthorized();
    }

    public function test_admins_are_managed_with_the_admins_permission_and_logged(): void
    {
        $role = $this->roleWith(['carriers.view']);
        $created = $this->actingAs($this->super, CarrierAdmin::GUARD)
            ->postJson('/api/carrier-admin/admins', ['name' => 'New Desk', 'email' => 'new-'.uniqid().'@example.com', 'password' => 'secret-password', 'roles' => [$role]])
            ->assertCreated()
            ->assertJsonPath('data.roles.0', $role)
            ->assertJsonPath('data.permissions', ['carriers.view'])
            ->json('data.id');
        $this->assertSame(['email', 'roles'], array_keys(AuditLog::query()->where('action', 'admin.created')->where('subject_id', $created)->value('changes')));

        // Without admins.manage: refused.
        $viewer = CarrierAdmin::query()->findOrFail($created);
        $this->app['auth']->forgetGuards();
        $this->actingAs($viewer, CarrierAdmin::GUARD)->getJson('/api/carrier-admin/admins')->assertForbidden();
        $this->actingAs($viewer, CarrierAdmin::GUARD)->getJson('/api/carrier-admin/audit-logs')->assertForbidden();

        // Blocking signs the admin out everywhere.
        $viewer->createToken('x');
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->super, CarrierAdmin::GUARD)->patchJson("/api/carrier-admin/admins/{$created}", ['is_active' => false])->assertOk();
        $this->assertSame(0, $viewer->tokens()->count());

        $this->actingAs($this->super, CarrierAdmin::GUARD)->deleteJson("/api/carrier-admin/admins/{$created}")->assertOk();
        $this->assertNull(CarrierAdmin::query()->find($created));
    }

    public function test_the_last_super_admin_stays_and_nobody_removes_himself(): void
    {
        foreach (CarrierAdmin::role(CarrierAdmin::SUPER_ADMIN, CarrierAdmin::GUARD)->whereKeyNot($this->super->id)->get() as $other) {
            $other->update(['is_active' => false]); // inside the test's transaction
        }
        $helper = $this->admin([$this->roleWith(['admins.manage'])]);

        $this->actingAs($helper, CarrierAdmin::GUARD)->patchJson("/api/carrier-admin/admins/{$this->super->id}", ['roles' => []])
            ->assertStatus(422)->assertJsonPath('message.key', 'response.carrier_admin.last_super_admin');
        $this->actingAs($helper, CarrierAdmin::GUARD)->patchJson("/api/carrier-admin/admins/{$this->super->id}", ['is_active' => false])
            ->assertStatus(422);
        $this->actingAs($helper, CarrierAdmin::GUARD)->deleteJson("/api/carrier-admin/admins/{$this->super->id}")->assertStatus(422);
        $this->actingAs($helper, CarrierAdmin::GUARD)->deleteJson("/api/carrier-admin/admins/{$helper->id}")
            ->assertStatus(422)->assertJsonPath('message.key', 'response.carrier_admin.cannot_delete_self');

        // With a second super admin the first one may step down.
        $this->admin([CarrierAdmin::SUPER_ADMIN]);
        $this->actingAs($helper, CarrierAdmin::GUARD)->patchJson("/api/carrier-admin/admins/{$this->super->id}", ['roles' => []])->assertOk();
    }

    public function test_roles_take_only_known_permissions_and_super_admin_is_fixed(): void
    {
        $id = $this->actingAs($this->super, CarrierAdmin::GUARD)
            ->postJson('/api/carrier-admin/roles', ['name' => 'Moderators '.uniqid(), 'permissions' => ['moderation.manage', 'carriers.view']])
            ->assertCreated()
            ->assertJsonPath('data.permissions', ['carriers.view', 'moderation.manage']) // menu order
            ->json('data.id');

        $this->actingAs($this->super, CarrierAdmin::GUARD)->patchJson("/api/carrier-admin/roles/{$id}", ['permissions' => ['driver.view']])->assertUnprocessable();
        $this->actingAs($this->super, CarrierAdmin::GUARD)->patchJson("/api/carrier-admin/roles/{$id}", ['permissions' => ['audit.view']])
            ->assertOk()->assertJsonPath('data.permissions', ['audit.view']);

        $super = Role::findByName(CarrierAdmin::SUPER_ADMIN, CarrierAdmin::GUARD);
        $this->actingAs($this->super, CarrierAdmin::GUARD)->deleteJson("/api/carrier-admin/roles/{$super->id}")->assertStatus(422);

        // IziDriver's roles (guard admin) are not this panel's.
        $driverRole = Role::findOrCreate('admin', 'admin');
        $this->actingAs($this->super, CarrierAdmin::GUARD)->deleteJson("/api/carrier-admin/roles/{$driverRole->id}")->assertNotFound();

        $this->actingAs($this->super, CarrierAdmin::GUARD)->deleteJson("/api/carrier-admin/roles/{$id}")->assertOk();
        $actions = $this->actingAs($this->super, CarrierAdmin::GUARD)->getJson('/api/carrier-admin/audit-logs?action=role.&subject_id='.$id)
            ->assertOk()->json('data.*.action');
        $this->assertSame(['role.deleted', 'role.updated', 'role.created'], $actions);
    }
}
