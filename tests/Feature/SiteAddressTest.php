<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Shop;
use App\Models\ShopSlugRedirect;
use App\Services\SiteAddress;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SiteAddressTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        Storage::fake('public');
        $this->seed(PackageSeeder::class);
    }

    private function owner(array $attributes = []): Shop
    {
        $shop = Shop::factory()->ready()->create($attributes + ['name' => 'Sai Sweets', 'area' => 'Hadapsar', 'city' => 'Pune', 'business_type' => 'sweet_shop', 'site_published_at' => now()]);
        Sanctum::actingAs($shop->owner);

        return $shop;
    }

    public function test_addresses_are_made_from_the_name_and_area_or_city_when_the_name_is_taken(): void
    {
        $address = app(SiteAddress::class);
        Shop::factory()->create(['slug' => 'sai-sweets']);

        $this->assertSame('shri-ganesh-mithai', $address->generate('श्री गणेश मिठाई'));
        $this->assertSame('sai-sweets-pune', $address->generate('Sai Sweets', null, 'Hadapsar', 'Pune'));
        $this->assertSame('sai-sweets-2', $address->generate('Sai Sweets'));
        $this->assertSame('business-x1', $address->generate('X1'));
    }

    public function test_an_old_address_can_never_be_taken_by_another_business(): void
    {
        $other = Shop::factory()->create(['slug' => 'other-shop']);
        ShopSlugRedirect::factory()->create(['shop_id' => $other->id, 'slug' => 'sai-mithai']);
        $this->owner(['slug' => 'sai-sweets']);

        $this->getJson('/api/v1/site/address/check?slug='.rawurlencode('Sai Mithai'))->assertOk()
            ->assertJsonPath('slug', 'sai-mithai')
            ->assertJsonPath('available', false)
            ->assertJsonPath('problem', 'taken')
            ->assertJsonPath('suggestions', ['sai-mithai-pune', 'sai-mithai-hadapsar', 'sai-mithai-hadapsar-pune']);
        $this->getJson('/api/v1/site/address/check?slug=sai-sweets')->assertOk()->assertJsonPath('current', true)->assertJsonPath('available', true);
        $this->getJson('/api/v1/site/address/check?slug=admin')->assertOk()->assertJsonPath('problem', 'reserved');
        $this->getJson('/api/v1/site/address/check?slug=ab')->assertOk()->assertJsonPath('problem', 'short');
        $this->putJson('/api/v1/site/address', ['slug' => 'sai-mithai'])->assertUnprocessable()->assertJsonValidationErrors(['slug']);
    }

    public function test_changing_the_address_keeps_the_old_one_redirecting(): void
    {
        $shop = $this->owner(['slug' => 'sai-sweets']);

        $this->putJson('/api/v1/site/address', ['slug' => 'Sai Sweets Hadapsar'])->assertOk()
            ->assertJsonPath('data.slug', 'sai-sweets-hadapsar')
            ->assertJsonPath('data.url', '/business/sai-sweets-hadapsar')
            ->assertJsonPath('data.old_addresses', ['sai-sweets']);

        $this->getJson('/api/v1/public/sites/sai-sweets')->assertNotFound()
            ->assertJsonPath('code', 'moved')
            ->assertJsonPath('slug', 'sai-sweets-hadapsar');
        $this->getJson('/api/v1/public/sites/sai-sweets-hadapsar')->assertOk()->assertJsonPath('slug', 'sai-sweets-hadapsar');
        $this->postJson('/api/v1/public/sites/sai-sweets/enquiries', ['name' => 'Priya', 'phone' => '9876543210'])->assertCreated();
        $this->assertSame(1, $shop->enquiries()->count());

        // Going back to the old address takes it out of the redirects.
        $this->putJson('/api/v1/site/address', ['slug' => 'sai-sweets'])->assertOk()
            ->assertJsonPath('data.old_addresses', ['sai-sweets-hadapsar']);
        $this->assertTrue($shop->refresh()->site['address_by_owner']);
    }

    public function test_setup_does_not_move_an_address_the_owner_chose(): void
    {
        $shop = $this->owner(['slug' => 'my-pick', 'site' => ['address_by_owner' => true], 'site_published_at' => null]);

        app(SiteAddress::class)->settle($shop);

        $this->assertSame('my-pick', $shop->refresh()->slug);
    }

    public function test_the_offer_banner_is_saved_and_gets_its_own_page_until_it_ends(): void
    {
        $this->owner(['slug' => 'sai-sweets']);

        $this->patchJson('/api/v1/site', ['offer' => ['title' => ' 10% off on kaju katli ', 'detail' => 'This week', 'ends_on' => now()->addDays(3)->toDateString()]])
            ->assertOk()
            ->assertJsonPath('data.offer.title', '10% off on kaju katli')
            ->assertJsonPath('preview.offer.title', '10% off on kaju katli')
            ->assertJsonPath('preview.offers.0.key', 'main')
            ->assertJsonPath('preview.offers.0.url', '/business/sai-sweets/offer/main');

        $this->patchJson('/api/v1/site', ['offer' => ['title' => 'Old offer', 'ends_on' => now()->subDay()->toDateString()]])
            ->assertOk()->assertJsonPath('preview.offer', null)->assertJsonPath('preview.offers', []);
        $this->patchJson('/api/v1/site', ['offer' => null])->assertOk()->assertJsonPath('data.offer', null);
    }

    public function test_the_sitemap_lists_published_websites_and_blog_guides(): void
    {
        Shop::factory()->create(['slug' => 'live-shop', 'site_published_at' => now()]);
        Shop::factory()->create(['slug' => 'hidden-shop', 'site_published_at' => null]);
        BlogPost::factory()->create(['slug' => 'google-maps-guide', 'status' => 'published', 'published_at' => now()->subDay()]);

        $paths = collect($this->getJson('/api/v1/public/sitemap')->assertOk()->json('urls'))->pluck('path');

        $this->assertContains('/business/live-shop', $paths);
        $this->assertNotContains('/business/hidden-shop', $paths);
        $this->assertContains('/blog/google-maps-guide', $paths);
    }
}
