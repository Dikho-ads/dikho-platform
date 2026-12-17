<?php

namespace Tests\Feature;

use App\Models\Shop;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PublicSiteControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        Storage::fake('public');
        $this->seed(PackageSeeder::class);
    }

    private function shop(bool $published): Shop
    {
        return Shop::factory()->ready()->create(['business_type' => 'mobile_shop', 'site_published_at' => $published ? now() : null]);
    }

    public function test_unpublished_and_unknown_sites_are_404(): void
    {
        $shop = $this->shop(false);

        $this->getJson("/api/v1/public/sites/{$shop->slug}")->assertNotFound();
        $this->getJson('/api/v1/public/sites/nobody-here')->assertNotFound();
    }

    public function test_a_published_site_returns_the_payload_and_counts_a_view(): void
    {
        $shop = $this->shop(true);
        $shop->products()->create(['name' => 'Phone', 'price_paise' => 149900, 'sort' => 1]);

        $this->getJson("/api/v1/public/sites/{$shop->slug}?src=qr")->assertOk()
            ->assertJsonPath('slug', $shop->slug)
            ->assertJsonPath('products.0.price', '₹1,499')
            ->assertJsonStructure(['name', 'template', 'type', 'contact', 'address', 'hours', 'seo']);

        $this->assertDatabaseHas('daily_metrics', ['shop_id' => $shop->id, 'channel' => 'website', 'views' => 1, 'qr_scans' => 1]);
    }

    public function test_bots_are_not_counted(): void
    {
        $shop = $this->shop(true);

        $this->getJson("/api/v1/public/sites/{$shop->slug}", ['User-Agent' => 'Googlebot/2.1'])->assertOk();

        $this->assertDatabaseMissing('daily_metrics', ['shop_id' => $shop->id, 'channel' => 'website']);
    }

    public function test_the_preview_token_opens_an_unpublished_site_without_counting(): void
    {
        $shop = $this->shop(false);
        Sanctum::actingAs($shop->owner);
        $url = $this->getJson('/api/v1/site')->json('preview_url');
        $token = substr($url, strpos($url, 'preview=') + 8);

        $this->getJson("/api/v1/public/sites/{$shop->slug}?preview={$token}")->assertOk();
        $this->getJson("/api/v1/public/sites/{$shop->slug}?preview=123456789012.".str_repeat('a', 32))->assertNotFound();
        $this->getJson("/api/v1/public/sites/{$shop->slug}?preview=garbage")->assertNotFound();
        $this->assertDatabaseMissing('daily_metrics', ['shop_id' => $shop->id, 'channel' => 'website']);

        $other = $this->shop(false);
        $this->getJson("/api/v1/public/sites/{$other->slug}?preview={$token}")->assertNotFound();
    }

    public function test_taps_are_counted(): void
    {
        $shop = $this->shop(true);

        $this->postJson("/api/v1/public/sites/{$shop->slug}/tap", ['kind' => 'call'])->assertNoContent();
        $this->postJson("/api/v1/public/sites/{$shop->slug}/tap", ['kind' => 'call'])->assertNoContent();
        $this->postJson("/api/v1/public/sites/{$shop->slug}/tap", ['kind' => 'whatsapp'])->assertNoContent();
        $this->postJson("/api/v1/public/sites/{$shop->slug}/tap", ['kind' => 'directions'])->assertNoContent();
        $this->postJson("/api/v1/public/sites/{$shop->slug}/tap", ['kind' => 'fax'])->assertUnprocessable();

        $this->assertDatabaseHas('daily_metrics', ['shop_id' => $shop->id, 'channel' => 'website', 'calls' => 2, 'chats' => 1, 'directions' => 1]);
    }

    public function test_taps_on_unpublished_sites_are_404(): void
    {
        $shop = $this->shop(false);

        $this->postJson("/api/v1/public/sites/{$shop->slug}/tap", ['kind' => 'call'])->assertNotFound();
    }
}
