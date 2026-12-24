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

    public function test_every_business_type_has_its_own_starter_words_in_each_language(): void
    {
        foreach (array_keys(config('business.types')) as $type) {
            $group = config("business.types.{$type}.group");

            foreach (['en', 'hi', 'mr'] as $language) {
                $words = config("site_copy.{$group}.types.{$type}.{$language}");
                $this->assertIsArray($words, "{$type} has no {$language} words");

                foreach (['tagline', 'about', 'enquiry_prompt'] as $field) {
                    $this->assertNotSame('', trim((string) ($words[$field] ?? '')), "{$type}.{$language}.{$field}");
                }
                $this->assertGreaterThanOrEqual(3, count($words['services'] ?? []), "{$type}.{$language} services");
                $this->assertGreaterThanOrEqual(3, count($words['faqs'] ?? []), "{$type}.{$language} faqs");

                preg_match_all('/\{(\w+)\}/', json_encode($words, JSON_UNESCAPED_UNICODE), $found);
                $this->assertEmpty(array_diff($found[1], ['shop', 'place', 'city', 'years']), "{$type}.{$language} placeholders");
            }
        }
    }

    public function test_a_business_type_gets_its_own_words_over_its_group(): void
    {
        $shop = Shop::factory()->ready()->create(['name' => 'Smile Care', 'city' => 'Pune', 'business_type' => 'dental', 'languages' => ['en']]);

        $copy = app(StarterSite::class)->copyFor($shop);

        $this->assertStringContainsString('Dental clinic', $copy['tagline']);
        $this->assertStringContainsString('Pune', $copy['tagline']);
        $this->assertStringContainsString('Smile Care', $copy['about']);
    }

    public function test_a_type_whose_work_differs_from_its_group_gets_its_own_points_and_steps(): void
    {
        $agency = Shop::factory()->ready()->create(['business_type' => 'travel_agency', 'languages' => ['en']]);
        $hotel = Shop::factory()->ready()->create(['business_type' => 'hotel', 'languages' => ['en']]);

        $starter = app(StarterSite::class);

        $this->assertStringNotContainsString('rooms', strtolower(json_encode($starter->copyFor($agency)['highlights'])));
        $this->assertStringContainsString('rooms', strtolower(json_encode($starter->copyFor($hotel)['highlights'])));
        $this->assertCount(4, $starter->copyFor($agency)['steps']);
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
