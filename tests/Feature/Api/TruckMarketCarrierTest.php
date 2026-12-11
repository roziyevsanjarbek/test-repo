<?php

namespace Tests\Feature\Api;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\TruckMarket\Enums\ListingStatus;
use App\Domain\TruckMarket\Models\TruckListing;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Truck market as a carrier sees it: own listings with photos/documents, and
 * the public browse/detail a buyer uses. Same mysql + rolled-back-transaction
 * setup as CarrierFleetTest.
 */
class TruckMarketCarrierTest extends TestCase
{
    use DatabaseTransactions;

    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        $this->app['config']->set('database.default', 'mysql');
        $this->app['config']->set('database.connections.mysql.database', 'api');
        $this->app['config']->set('broadcasting.default', 'log');
    }

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
    }

    private function carrier(): Carrier
    {
        return Carrier::query()->create([
            'company_name' => 'Truck Seller '.uniqid(),
            'tin' => (string) random_int(100000000, 999999999),
            'email' => 'truck-'.uniqid().'@example.com',
            'username' => 'truck-'.uniqid(),
            'password' => bcrypt('password'),
            'status' => Carrier::STATUS_APPROVED,
            'agreed_terms' => true,
        ]);
    }

    private function listing(Carrier $carrier, array $attributes = []): TruckListing
    {
        return TruckListing::factory()->create([
            'seller_type' => $carrier->getMorphClass(),
            'seller_id' => $carrier->id,
            'status' => ListingStatus::ACTIVE,
            'published_at' => now(),
            'contact_phone' => '+998901112233',
            ...$attributes,
        ]);
    }

    private function addPhoto(Carrier $carrier, TruckListing $listing): int
    {
        return $this->actingAs($carrier, 'carrier')
            ->post("/api/carrier/truck-listings/{$listing->id}/media", [
                'file' => UploadedFile::fake()->image('front.jpg'),
                'category' => 'old',
            ])
            ->assertCreated()
            ->json('data.id');
    }

    public function test_public_list_has_a_cover_but_no_phone_and_detail_has_gallery_and_phone(): void
    {
        $carrier = $this->carrier();
        $listing = $this->listing($carrier, ['brand' => 'ZZTestBrand']);
        $this->addPhoto($carrier, $listing);
        $this->app['auth']->forgetGuards();

        $row = collect($this->getJson('/api/truck-listings?search=ZZTestBrand')->assertOk()->json('data'))
            ->firstWhere('id', $listing->id);

        $this->assertNotNull($row);
        $this->assertNotNull($row['cover_url']);
        $this->assertSame(1, $row['media_count']);
        $this->assertNull($row['contact_phone']);
        $this->assertArrayNotHasKey('details', $row);

        $this->getJson("/api/truck-listings/{$listing->id}")
            ->assertOk()
            ->assertJsonPath('data.contact_phone', '+998901112233')
            ->assertJsonCount(1, 'data.media')
            ->assertJsonPath('data.seller.name', $carrier->company_name)
            ->assertJsonStructure(['data' => ['details' => ['engine', 'tires', 'defects'], 'documents', 'transport_type', 'currency']]);
    }

    public function test_buyers_only_see_redacted_documents_while_the_owner_gets_a_signed_original(): void
    {
        $carrier = $this->carrier();
        $listing = $this->listing($carrier);

        $this->actingAs($carrier, 'carrier')
            ->post("/api/carrier/truck-listings/{$listing->id}/documents", [
                'file' => UploadedFile::fake()->create('pasport.pdf', 100, 'application/pdf'),
                'doc_type' => 'tex_pasport',
            ])
            ->assertCreated();

        $original = $this->getJson("/api/carrier/truck-listings/{$listing->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.documents')
            ->json('data.documents.0.original_file_url');
        // A temporary (signed) URL — the faked disk renders it as ?expiration=.
        $this->assertStringContainsString('expiration=', $original);

        $this->app['auth']->forgetGuards();
        $this->getJson("/api/truck-listings/{$listing->id}")
            ->assertOk()
            ->assertJsonCount(0, 'data.documents');
    }

    public function test_public_filters_and_sorting(): void
    {
        $carrier = $this->carrier();
        $brand = 'ZZFilter'.uniqid();
        $old = $this->listing($carrier, ['brand' => $brand, 'year_manufactured' => 2008, 'price' => 30000, 'mileage_km' => 900000]);
        $new = $this->listing($carrier, ['brand' => $brand, 'year_manufactured' => 2021, 'price' => 90000, 'mileage_km' => 150000]);

        $ids = fn (string $query) => collect($this->getJson("/api/truck-listings?brand={$brand}&{$query}")->assertOk()->json('data'))->pluck('id')->all();

        $this->assertSame([$new->id], $ids('year_min=2015'));
        $this->assertSame([$new->id], $ids('mileage_max=200000'));
        $this->assertSame([$old->id, $new->id], $ids('sort=price_asc'));
        $this->assertSame([$new->id, $old->id], $ids('sort=price_desc'));
    }

    public function test_owner_list_filters_by_status_and_carries_location_and_cover(): void
    {
        $carrier = $this->carrier();
        $active = $this->listing($carrier);
        $this->listing($carrier, ['status' => ListingStatus::DRAFT, 'published_at' => null]);
        $this->addPhoto($carrier, $active);

        $this->getJson('/api/carrier/truck-listings?status=faol')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id)
            ->assertJsonPath('data.0.contact_phone', '+998901112233')
            ->assertJsonPath('data.0.city.id', $active->city_id)
            ->assertJsonPath('data.0.media_count', 1);
    }

    public function test_owner_can_move_the_listing_and_a_new_vin_drops_verification(): void
    {
        $carrier = $this->carrier();
        $listing = $this->listing($carrier, ['vin_verified' => true]);
        $other = TruckListing::factory()->make();

        $this->actingAs($carrier, 'carrier')
            ->patchJson("/api/carrier/truck-listings/{$listing->id}", [
                'country_id' => $other->country_id,
                'state_id' => $other->state_id,
                'city_id' => $other->city_id,
                'year_manufactured' => 2019,
                'vin' => 'NEWVIN12345678901',
            ])
            ->assertOk()
            ->assertJsonPath('data.city_id', $other->city_id)
            ->assertJsonPath('data.year_manufactured', 2019)
            ->assertJsonPath('data.vin_verified', false);
    }

    public function test_a_seller_cannot_publish_a_listing_that_is_in_moderation(): void
    {
        $carrier = $this->carrier();
        $listing = $this->listing($carrier, ['status' => ListingStatus::IN_MODERATION]);

        $this->actingAs($carrier, 'carrier')
            ->postJson("/api/carrier/truck-listings/{$listing->id}/publish")
            ->assertStatus(422);

        $this->assertSame(ListingStatus::IN_MODERATION, $listing->fresh()->status);
    }

    public function test_deleting_a_listing_removes_its_files_and_attachments(): void
    {
        $carrier = $this->carrier();
        $listing = $this->listing($carrier);
        $mediaId = $this->addPhoto($carrier, $listing);
        $path = TruckListing::find($listing->id)->media()->find($mediaId)->attachment->path;
        Storage::disk('public')->assertExists($path);

        $this->deleteJson("/api/carrier/truck-listings/{$listing->id}")->assertOk();

        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseMissing('attachments', ['path' => $path]);
    }

    public function test_creating_with_empty_optional_fields_falls_back_to_their_defaults(): void
    {
        $carrier = $this->carrier();
        $template = TruckListing::factory()->make();

        $this->actingAs($carrier, 'carrier')
            ->postJson('/api/carrier/truck-listings', [
                'transport_type_id' => $template->transport_type_id,
                'brand' => 'Volvo',
                'model' => 'FH 460',
                'year_manufactured' => 2018,
                'country_id' => $template->country_id,
                'city_id' => $template->city_id,
                'price' => 58000,
                'currency_id' => $template->currency_id,
                'contact_phone' => '+998905554433',
                'mileage_km' => 640000,
                'mileage_status' => null,
                'service_history_exists' => null,
                'had_accident_quick' => null,
                'price_type' => null,
                'plate_hidden' => null,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'qoralama')
            ->assertJsonPath('data.mileage_status', 'aniqlanmagan')
            ->assertJsonPath('data.had_accident_quick', 'bilmayman')
            ->assertJsonPath('data.price_type', 'kelishiladi');
    }

    public function test_another_carrier_cannot_touch_the_listing(): void
    {
        $owner = $this->carrier();
        $listing = $this->listing($owner);

        $this->actingAs($this->carrier(), 'carrier')
            ->getJson("/api/carrier/truck-listings/{$listing->id}")
            ->assertForbidden();
    }
}
