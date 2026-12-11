<?php

namespace Tests\Feature\CarrierAdmin;

use App\Domain\Carrier\Admin\AuditLog;
use App\Domain\Carrier\Admin\CarrierAdmin;
use App\Domain\Carrier\Admin\SendCarrierAnnouncement;
use App\Domain\Carrier\Models\Carrier;
use App\Domain\Review\Enums\ReviewReportStatus;
use App\Domain\Review\Models\ReviewReport;
use App\Domain\TruckMarket\Enums\ListingStatus;
use App\Domain\TruckMarket\Models\TruckListing;
use App\Models\Conversation;
use App\Models\Notification;
use App\Models\Review;
use Database\Seeders\CarrierAdminPermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * IziCarrier's admin panel, sections 1 and 4–7 (project-split-plan.md §11):
 * front page, moderation, support chat (standalone only), messages to
 * carriers and carrier wallets.
 */
class CarrierAdminDeskTest extends TestCase
{
    use DatabaseTransactions;

    private Carrier $carrier;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('carrier_admins') || ! Schema::hasTable('carrier_admin_audit_logs')) {
            $this->markTestSkipped('Run `php artisan migrate` first (carrier_admins).');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        (new CarrierAdminPermissionSeeder)->run();
        config(['internal.driver_provider' => 'local']);

        $this->carrier = $this->carrier();
    }

    private function carrier(string $status = Carrier::STATUS_APPROVED): Carrier
    {
        return Carrier::query()->create([
            'company_name' => 'Desk Carrier '.uniqid(),
            'email' => 'dc-'.uniqid().'@example.com',
            'username' => 'dc-'.uniqid(),
            'password' => bcrypt('password'),
            'status' => $status,
            'agreed_terms' => true,
        ]);
    }

    /** @param  list<string>  $permissions */
    private function admin(array $permissions): CarrierAdmin
    {
        $admin = CarrierAdmin::query()->create(['name' => 'Desk '.uniqid(), 'email' => 'da-'.uniqid().'@example.com', 'password' => 'secret-password']);
        $role = Role::create(['name' => 'r-'.uniqid(), 'guard_name' => CarrierAdmin::GUARD]);
        $role->syncPermissions($permissions);
        $admin->assignRole($role);

        return $admin;
    }

    private function as(CarrierAdmin $admin): static
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs($admin, CarrierAdmin::GUARD);
    }

    private function needsColumn(string $table, string $column): void
    {
        if (! Schema::hasColumn($table, $column)) {
            $this->markTestSkipped("Run `php artisan migrate` first ({$table}.{$column}).");
        }
    }

    public function test_the_front_page_counts_what_waits(): void
    {
        $before = $this->as($this->admin([]))->getJson('/api/carrier-admin/dashboard')->assertOk()->json('data');

        $this->carrier(Carrier::STATUS_PENDING);
        TruckListing::factory()->create(['seller_type' => 'carrier', 'seller_id' => $this->carrier->id, 'status' => ListingStatus::IN_MODERATION]);

        $after = $this->as($this->admin([]))->getJson('/api/carrier-admin/dashboard')->assertOk()->json('data');
        $this->assertSame($before['carriers']['pending'] + 1, $after['carriers']['pending']);
        $this->assertSame($before['carriers']['total'] + 1, $after['carriers']['total']);
        $this->assertSame($before['moderation']['truck_listings'] + 1, $after['moderation']['truck_listings']);
        $this->assertNull($after['unanswered_support']); // connected: IziDriver answers support
        $this->assertCount(5, $after['latest_carriers']);
    }

    public function test_truck_listings_are_moderated_here_and_logged(): void
    {
        $moderator = $this->admin(['moderation.manage']);
        $listing = TruckListing::factory()->create(['seller_type' => 'carrier', 'seller_id' => $this->carrier->id, 'status' => ListingStatus::IN_MODERATION]);

        $this->as($this->admin(['carriers.view']))->getJson('/api/carrier-admin/truck-listings')->assertForbidden();
        $this->as($moderator)->getJson('/api/carrier-admin/truck-listings?status='.ListingStatus::IN_MODERATION->value)
            ->assertOk()->assertJsonFragment(['id' => $listing->id])->assertJsonStructure(['data' => [['seller' => ['name'], 'cover_url']]]);
        // The moderator sees what has to be checked: photos and the original documents.
        $this->as($moderator)->getJson("/api/carrier-admin/truck-listings/{$listing->id}")
            ->assertOk()->assertJsonStructure(['data' => ['media', 'documents', 'details']]);

        $this->as($moderator)->postJson("/api/carrier-admin/truck-listings/{$listing->id}/reject", ['reason' => 'Blurry photos'])->assertOk();
        $this->assertSame(ListingStatus::DRAFT, $listing->refresh()->status);

        $listing->update(['status' => ListingStatus::IN_MODERATION]);
        $this->as($moderator)->postJson("/api/carrier-admin/truck-listings/{$listing->id}/approve")->assertOk();
        $this->assertSame(ListingStatus::ACTIVE, $listing->refresh()->status);

        $this->assertSame(
            ['truck_listing.rejected', 'truck_listing.approved'],
            AuditLog::query()->where('carrier_admin_id', $moderator->id)->orderBy('id')->pluck('action')->all(),
        );
    }

    public function test_only_complaints_about_carrier_reviews_are_moderated_here(): void
    {
        $moderator = $this->admin(['moderation.manage']);
        $aboutCarrier = $this->report(['reviewer_type' => 'driver', 'reviewee_type' => 'carrier', 'reviewee_id' => $this->carrier->id]);
        $notOurs = $this->report(['reviewer_type' => 'driver', 'reviewee_type' => 'driver']);

        $ids = $this->as($moderator)->getJson('/api/carrier-admin/review-reports?per_page=100')->assertOk()->json('data.*.id');
        $this->assertContains($aboutCarrier->id, $ids);
        $this->assertNotContains($notOurs->id, $ids);
        $this->as($moderator)->getJson("/api/carrier-admin/review-reports/{$notOurs->id}")->assertNotFound();

        // Like IziDriver's admins, the moderator sees who really wrote an anonymous review.
        $anonymous = $this->report(['reviewer_type' => 'driver', 'reviewee_type' => 'carrier', 'reviewee_id' => $this->carrier->id, 'is_anonymous' => true]);
        $this->as($moderator)->getJson("/api/carrier-admin/review-reports/{$anonymous->id}")
            ->assertOk()->assertJsonPath('data.review.reviewer.id', $anonymous->review->reviewer_id);

        $this->needsColumn('review_reports', 'resolved_by_type');
        $this->as($moderator)->postJson("/api/carrier-admin/review-reports/{$aboutCarrier->id}/resolve", ['status' => 'upheld'])->assertOk();

        $aboutCarrier->refresh();
        $this->assertSame(ReviewReportStatus::UPHELD, $aboutCarrier->status);
        $this->assertSame('carrier_admin', $aboutCarrier->resolved_by_type);
        $this->assertTrue($aboutCarrier->resolver->is($moderator));
        $this->assertFalse((bool) $aboutCarrier->review->is_visible);
        $this->assertTrue(AuditLog::query()->where('action', 'review_report.resolved')->where('subject_id', $aboutCarrier->id)->exists());
    }

    private function report(array $review): ReviewReport
    {
        $review = Review::query()->create([
            'reviewer_id' => random_int(1, 1000000), 'reviewee_id' => random_int(1, 1000000),
            'rating' => 1, 'comment' => 'Bad', 'is_visible' => true, ...$review,
        ]);

        return ReviewReport::query()->create([
            'review_id' => $review->id, 'reporter_type' => $review->reviewee_type, 'reporter_id' => $review->reviewee_id,
            'reason' => 'abusive', 'status' => ReviewReportStatus::PENDING,
        ]);
    }

    public function test_carrier_wallets_are_topped_up_and_debited_here(): void
    {
        $this->needsColumn('wallet_transactions', 'created_by_type');
        $cashier = $this->admin(['wallet.manage']);
        $base = "/api/carrier-admin/wallets/carrier/{$this->carrier->id}";

        $this->as($this->admin(['carriers.view']))->getJson($base)->assertForbidden();
        $this->as($cashier)->postJson("{$base}/top-up", ['amount' => 150000, 'reason' => 'Bank transfer'])->assertOk()->assertJsonPath('data.balance', '150000.00');
        $this->as($cashier)->postJson("{$base}/debit", ['amount' => 50000, 'reason' => 'Refund'])->assertOk();

        $wallet = $this->as($cashier)->getJson($base)->assertOk()->json('data');
        $this->assertEquals(100000, $wallet['balance']);
        $this->assertSame(['carrier_admin', 'carrier_admin'], array_column($wallet['transactions'], 'created_by_type'));

        // A driver's wallet is not this panel's.
        $this->as($cashier)->getJson('/api/carrier-admin/wallets/driver/1')->assertNotFound();
        $this->assertSame(['wallet.topped_up', 'wallet.debited'], AuditLog::query()->where('carrier_admin_id', $cashier->id)->orderBy('id')->pluck('action')->all());
    }

    public function test_a_message_goes_to_the_chosen_carriers(): void
    {
        config(['queue.default' => 'sync']);
        $sender = $this->admin(['notifications.send']);
        $other = $this->carrier();

        $this->as($sender)->postJson('/api/carrier-admin/announcements', ['title' => 'Yangilik', 'message' => 'Panelda yangi bo‘lim.', 'audience' => 'carriers', 'carrier_ids' => [$this->carrier->id]])
            ->assertStatus(202)->assertJsonPath('data.recipients', 1);

        $sent = Notification::query()->where('recipient_type', 'carrier')->where('recipient_id', $this->carrier->id)->where('type', SendCarrierAnnouncement::TYPE)->sole();
        $this->assertSame('Yangilik', $sent->title);
        $this->assertSame(0, Notification::query()->where('recipient_type', 'carrier')->where('recipient_id', $other->id)->count());

        // The carrier reads it in its own notification list.
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->carrier, 'carrier')->getJson('/api/carrier/notifications')->assertOk()->assertJsonFragment(['title' => 'Yangilik']);

        $this->as($sender)->postJson('/api/carrier-admin/announcements', ['title' => 'X', 'message' => 'Y', 'audience' => 'carriers', 'carrier_ids' => [0]])
            ->assertStatus(422)->assertJsonPath('message.key', 'response.carrier_admin.no_recipients');
        $this->as($this->admin([]))->postJson('/api/carrier-admin/announcements', ['title' => 'X', 'message' => 'Y', 'audience' => 'all'])->assertForbidden();
    }

    public function test_standalone_its_own_admins_answer_carrier_support(): void
    {
        $desk = $this->admin(['support.answer']);
        $this->as($desk)->getJson('/api/carrier-admin/chat/conversations')->assertForbidden()->assertJsonPath('code', 'managed_by_izidriver');

        config(['internal.driver_provider' => 'none']);
        $this->app['auth']->forgetGuards();
        $ticket = $this->actingAs($this->carrier, 'carrier')->postJson('/api/chat/support')->assertOk()->json('conversation.id');
        $this->actingAs($this->carrier, 'carrier')->postJson("/api/chat/conversations/{$ticket}/messages", ['type' => 'text', 'message' => 'Yordam kerak'])->assertSuccessful();

        // Unclaimed: every support admin sees it, and the front page counts it.
        $other = $this->admin(['support.answer']);
        $this->as($other)->getJson('/api/carrier-admin/chat/conversations?type=support')->assertOk()->assertJsonFragment(['id' => $ticket]);
        $this->assertGreaterThanOrEqual(1, $this->as($desk)->getJson('/api/carrier-admin/dashboard')->json('data.unanswered_support'));

        // The first answer claims it.
        $this->as($desk)->postJson("/api/carrier-admin/chat/conversations/{$ticket}/messages", ['type' => 'text', 'message' => 'Qanday yordam bera olaman?'])->assertSuccessful();
        $this->assertTrue(Conversation::query()->find($ticket)->participants()->where('participant_type', 'carrier_admin')->where('participant_id', $desk->id)->exists());
        $this->as($other)->getJson("/api/carrier-admin/chat/conversations/{$ticket}")->assertForbidden();

        // Admins here answer; they open no chats of their own.
        $this->as($desk)->postJson('/api/carrier-admin/chat/conversations/private', ['participant_type' => 'carrier', 'participant_id' => $this->carrier->id])->assertNotFound();
    }
}
