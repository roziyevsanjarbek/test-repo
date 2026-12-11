<?php

namespace Tests\Feature\Api;

use App\Domain\Carrier\Models\Carrier;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * carrier/profile. Same mysql setup as CarrierFleetTest.
 */
class CarrierProfileTest extends TestCase
{
    use DatabaseTransactions;

    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        $this->app['config']->set('database.default', 'mysql');
        $this->app['config']->set('database.connections.mysql.database', 'api');
    }

    private function carrier(): Carrier
    {
        $carrier = Carrier::query()->create([
            'company_name' => 'Profile Carrier '.uniqid(),
            'tin' => (string) random_int(100000000, 999999999),
            'email' => 'prof-'.uniqid().'@example.com',
            'username' => 'prof-'.uniqid(),
            'password' => 'old-password',
            'website' => 'https://old.example.com',
            'status' => Carrier::STATUS_APPROVED,
            'agreed_terms' => true,
        ]);
        $carrier->locations()->create(['name' => 'Bosh ofis', 'address_line1' => 'Amir Temur 1', 'city' => 'Toshkent', 'region' => 'Toshkent', 'is_primary' => true]);

        return $carrier;
    }

    public function test_the_profile_comes_with_offices_and_all_time_stats(): void
    {
        $carrier = $this->carrier();

        $this->actingAs($carrier, 'carrier')
            ->getJson('/api/carrier/profile')
            ->assertOk()
            ->assertJsonPath('data.company_name', $carrier->company_name)
            ->assertJsonPath('data.locations.0.name', 'Bosh ofis')
            ->assertJsonPath('data.stats.vehicles', 0)
            ->assertJsonPath('data.stats.trips_finished', 0)
            ->assertJsonPath('data.stats.reviews', 0)
            ->assertJsonPath('data.stats.member_since', $carrier->created_at->toDateString());
    }

    public function test_company_details_are_saved_and_nullable_ones_can_be_cleared(): void
    {
        $carrier = $this->carrier();

        $this->actingAs($carrier, 'carrier')
            ->patchJson('/api/carrier/profile', [
                'company_name' => 'EGS Logistics',
                'state_incorporated' => "O'zbekiston",
                'website' => null,
                'business_started_at' => '2015-03-01',
            ])
            ->assertOk()
            ->assertJsonPath('data.company_name', 'EGS Logistics')
            ->assertJsonPath('data.state_incorporated', "O'zbekiston")
            ->assertJsonPath('data.website', null)
            ->assertJsonPath('data.business_started_at', '2015-03-01');

        $this->patchJson('/api/carrier/profile', ['company_name' => '', 'business_started_at' => today()->addDay()->toDateString()])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['company_name', 'business_started_at']);
    }

    public function test_a_new_password_or_email_needs_the_current_password_and_signs_out_other_sessions(): void
    {
        $carrier = $this->carrier();
        $here = $carrier->createToken('here')->plainTextToken;
        $carrier->createToken('elsewhere');

        $this->withToken($here)
            ->patchJson('/api/carrier/profile', ['password' => 'new-password-1', 'password_confirmation' => 'new-password-1'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');
        $this->withToken($here)
            ->patchJson('/api/carrier/profile', ['password' => 'new-password-1', 'password_confirmation' => 'new-password-1', 'current_password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $this->withToken($here)
            ->patchJson('/api/carrier/profile', ['password' => 'new-password-1', 'password_confirmation' => 'new-password-1', 'current_password' => 'old-password'])
            ->assertOk();
        $this->assertTrue(password_verify('new-password-1', $carrier->fresh()->password));
        $this->assertSame(['here'], $carrier->tokens()->pluck('name')->all());

        // Same e-mail in another case: no password needed. A different one: needed.
        $this->withToken($here)->patchJson('/api/carrier/profile', ['email' => strtoupper($carrier->email)])->assertOk();
        $this->withToken($here)->patchJson('/api/carrier/profile', ['email' => 'moved-'.uniqid().'@example.com'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');
    }

    public function test_the_logo_is_uploaded_with_post_and_can_be_removed(): void
    {
        Storage::fake('public');
        $carrier = $this->carrier();

        $url = $this->actingAs($carrier, 'carrier')
            ->post('/api/carrier/profile', ['logo' => UploadedFile::fake()->image('logo.png', 200, 200)], ['Accept' => 'application/json'])
            ->assertOk()
            ->json('data.logo.url');
        $this->assertNotNull($url);
        $path = $carrier->fresh()->logo->path;
        Storage::disk('public')->assertExists($path);

        $this->patchJson('/api/carrier/profile', ['remove_logo' => true])
            ->assertOk()
            ->assertJsonPath('data.logo', null);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_contacts_keep_one_primary_per_office_and_stay_private(): void
    {
        $carrier = $this->carrier();
        $office = $carrier->locations()->first();

        $this->actingAs($carrier, 'carrier');
        $first = $this->postJson("/api/carrier/profile/locations/{$office->id}/contacts", ['first_name' => 'Ali', 'last_name' => 'Valiyev', 'phone' => '+998901112233'])
            ->assertCreated()
            ->assertJsonPath('data.locations.0.contacts.0.is_primary', true)
            ->json('data.locations.0.contacts.0.id');
        $this->postJson("/api/carrier/profile/locations/{$office->id}/contacts", ['first_name' => 'Vali', 'last_name' => 'Aliyev', 'email' => 'vali@example.com', 'title' => 'Dispetcher', 'is_primary' => true])
            ->assertCreated();
        $this->assertSame(1, $office->contacts()->where('is_primary', true)->count());
        $this->assertFalse((bool) $office->contacts()->find($first)->is_primary);

        $this->postJson("/api/carrier/profile/locations/{$office->id}/contacts", ['first_name' => 'No', 'last_name' => 'Way'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone');

        $second = $office->contacts()->where('is_primary', true)->value('id');
        $this->deleteJson("/api/carrier/profile/contacts/{$second}")->assertOk();
        $this->assertTrue((bool) $office->contacts()->find($first)->is_primary);

        $this->app['auth']->forgetGuards();
        $this->actingAs($this->carrier(), 'carrier');
        $this->patchJson("/api/carrier/profile/contacts/{$first}", ['title' => 'x'])->assertNotFound();
        $this->deleteJson("/api/carrier/profile/contacts/{$first}")->assertNotFound();
        $this->postJson("/api/carrier/profile/locations/{$office->id}/contacts", ['first_name' => 'a', 'last_name' => 'b', 'phone' => '1'])->assertNotFound();
        $this->deleteJson("/api/carrier/profile/locations/{$office->id}")->assertNotFound();
    }

    public function test_deleting_the_primary_office_promotes_another(): void
    {
        $carrier = $this->carrier();
        $main = $carrier->locations()->first();
        $branch = $carrier->locations()->create(['name' => 'Filial', 'address_line1' => 'x', 'city' => 'Samarqand', 'region' => 'Samarqand', 'is_primary' => false]);

        $this->actingAs($carrier, 'carrier')
            ->deleteJson("/api/carrier/profile/locations/{$main->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.locations')
            ->assertJsonPath('data.locations.0.id', $branch->id)
            ->assertJsonPath('data.locations.0.is_primary', true);
    }
}
