<?php

namespace Tests\Feature;

use App\Jobs\PingSearchEngines;
use App\Models\Shop;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SiteSeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->seed(PackageSeeder::class);
        config(['app.frontend_url' => 'https://dikho.in']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function live(array $attributes = []): Shop
    {
        return Shop::factory()->ready()->create($attributes + [
            'name' => 'Smile Care', 'business_type' => 'dental', 'area' => 'Kothrud', 'city' => 'Pune', 'phone' => '9876543210',
            'languages' => ['en'], 'site_published_at' => now(),
        ]);
    }

    public function test_the_search_title_names_the_type_area_and_city_and_stays_short(): void
    {
        $shop = $this->live();
        $this->getJson("/api/v1/public/sites/{$shop->slug}")->assertOk()->assertJsonPath('seo.title', 'Smile Care – Dental clinic in Kothrud, Pune');

        $long = $this->live(['name' => 'Shree Siddhivinayak Multispeciality Dental Hospital']);
        $title = $this->getJson("/api/v1/public/sites/{$long->slug}")->json('seo.title');
        $this->assertSame('Shree Siddhivinayak Multispeciality Dental Hospital – Dental clinic', $title);
    }

    public function test_the_search_description_is_cut_at_a_word_and_ends_with_the_phone_when_it_fits(): void
    {
        $short = $this->live(['site' => ['about' => 'Gentle dental care for the whole family.']]);
        $this->getJson("/api/v1/public/sites/{$short->slug}")->assertOk()
            ->assertJsonPath('seo.description', 'Gentle dental care for the whole family. Call or WhatsApp +91 98765 43210.');

        $about = str_repeat('Root canals, braces, implants and cleaning done carefully ', 5);
        $long = $this->live(['site' => ['about' => $about]]);
        $description = $this->getJson("/api/v1/public/sites/{$long->slug}")->json('seo.description');
        $this->assertLessThanOrEqual(160, mb_strlen($description));
        $this->assertStringEndsWith('…', $description);
        $this->assertStringNotContainsString('  ', $description);
    }

    public function test_opening_hours_are_given_for_search_engines(): void
    {
        $shop = $this->live(['site' => ['hours' => [['days' => 'Mon-Sat', 'opens' => '10:00', 'closes' => '20:00']]]]);

        $this->getJson("/api/v1/public/sites/{$shop->slug}")->assertOk()
            ->assertJsonPath('seo.opening_hours', [['days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'], 'opens' => '10:00', 'closes' => '20:00']]);
    }

    public function test_search_engines_hear_when_a_website_goes_live_or_moves(): void
    {
        config(['services.indexnow.key' => 'abc123def456']);
        $shop = Shop::factory()->ready()->create(['business_type' => 'dental', 'site_published_at' => null]);
        Sanctum::actingAs($shop->owner);

        $this->postJson('/api/v1/site/publish')->assertOk();
        Http::assertSent(fn (Request $r): bool => $r->url() === 'https://api.indexnow.org/indexnow'
            && $r['host'] === 'dikho.in'
            && $r['key'] === 'abc123def456'
            && $r['keyLocation'] === 'https://dikho.in/indexnow-key.txt'
            && in_array("https://dikho.in/business/{$shop->slug}", $r['urlList'], true));

        $old = $shop->refresh()->slug;
        $this->putJson('/api/v1/site/address', ['slug' => 'smile-care-kothrud'])->assertOk();
        Http::assertSent(fn (Request $r): bool => str_contains($r->url(), 'indexnow')
            && in_array('https://dikho.in/business/smile-care-kothrud', $r['urlList'], true)
            && in_array("https://dikho.in/business/{$old}", $r['urlList'], true));
    }

    public function test_nothing_is_sent_without_a_key(): void
    {
        Queue::fake();
        config(['services.indexnow.key' => null]);
        $shop = Shop::factory()->ready()->create(['business_type' => 'dental', 'site_published_at' => null]);
        Sanctum::actingAs($shop->owner);

        $this->postJson('/api/v1/site/publish')->assertOk();

        Queue::assertNotPushed(PingSearchEngines::class);
    }
}
