<?php

namespace Tests\Feature;

use App\Models\Shop;
use App\Services\StarterSite;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StarterSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->seed(PackageSeeder::class);
    }

    public function test_it_fills_starter_copy_with_the_shop_details(): void
    {
        $shop = Shop::factory()->ready()->create(['name' => 'Sai Mobile Point', 'city' => 'Nashik', 'business_type' => 'mobile_shop', 'languages' => ['en']]);

        $this->assertTrue(app(StarterSite::class)->fill($shop));

        $site = $shop->refresh()->site;
        $this->assertNotEmpty($site['tagline']);
        $this->assertStringContainsString('Sai Mobile Point', $site['about']);
        $this->assertStringNotContainsString('{city}', json_encode($site));
        $this->assertContains('tagline', $site['_starter']);
        $this->assertFalse(app(StarterSite::class)->fill($shop), 'second run changes nothing');
    }

    public function test_it_falls_back_to_generic_copy_and_other_languages(): void
    {
        $unknown = Shop::factory()->ready()->create(['business_type' => 'other', 'languages' => ['mr']]);
        config(['site_copy' => []]);

        $this->assertTrue(app(StarterSite::class)->fill($unknown));
        $this->assertNotEmpty($unknown->refresh()->site['tagline']);
        $this->assertMatchesRegularExpression('/\p{Devanagari}/u', $unknown->site['tagline']);
    }

    public function test_owner_edits_are_never_replaced_unless_forced(): void
    {
        $shop = Shop::factory()->ready()->create(['business_type' => 'mobile_shop']);
        $starter = app(StarterSite::class);
        $starter->fill($shop);
        $site = StarterSite::markEdited(array_replace($shop->refresh()->site, ['tagline' => 'Mine']), ['tagline']);
        $shop->update(['site' => $site]);

        $starter->fill($shop->refresh());
        $this->assertSame('Mine', $shop->refresh()->site['tagline']);

        $starter->fill($shop, true);
        $this->assertNotSame('Mine', $shop->refresh()->site['tagline']);
    }

    public function test_the_command_fills_and_publishes_without_ai(): void
    {
        $shop = Shop::factory()->ready()->create(['business_type' => 'mobile_shop']);

        $this->artisan('dikho:starter-sites', ['--publish' => true])->assertSuccessful();

        $this->assertNotEmpty($shop->refresh()->site['tagline']);
        $this->assertNotNull($shop->site_published_at);
        Http::assertNothingSent();
    }
}
