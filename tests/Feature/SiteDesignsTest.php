<?php

namespace Tests\Feature;

use App\Models\Shop;
use App\Services\BusinessTypes;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SiteDesignsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->seed(PackageSeeder::class);
    }

    public function test_every_business_type_has_its_own_design_and_no_type_key_is_a_layout_key(): void
    {
        $types = app(BusinessTypes::class);

        $this->assertEmpty(array_intersect(array_keys(config('business.types')), array_keys(config('business.templates'))));
        foreach (array_keys(config('business.types')) as $type) {
            $this->assertSame($type, $types->templateFor($type));
            $this->assertTrue($types->isDesign($type));
        }
        $this->assertSame('counsel', $types->templateFor('no_such_type'));
        $this->assertFalse($types->isDesign('nope'));
    }

    public function test_a_new_website_starts_with_its_types_design(): void
    {
        $shop = Shop::factory()->ready()->create(['business_type' => 'gym', 'site_published_at' => now()]);

        $this->getJson("/api/v1/public/sites/{$shop->slug}")->assertOk()->assertJsonPath('template', 'gym');
    }

    public function test_an_owner_can_pick_any_layout_or_any_types_design(): void
    {
        $shop = Shop::factory()->ready()->create(['business_type' => 'mobile_shop', 'site_published_at' => now()]);
        Sanctum::actingAs($shop->owner);

        $this->patchJson('/api/v1/site', ['template' => 'dental'])->assertOk();
        $this->assertSame('dental', $shop->refresh()->site_template);
        $this->getJson("/api/v1/public/sites/{$shop->slug}")->assertOk()->assertJsonPath('template', 'dental');

        $this->patchJson('/api/v1/site', ['template' => 'forge'])->assertOk();
        $this->assertSame('forge', $shop->refresh()->site_template);
    }

    public function test_live_websites_keep_the_layout_they_had(): void
    {
        $live = Shop::factory()->ready()->create(['business_type' => 'gym', 'site_template' => null, 'site_published_at' => now()]);
        $draft = Shop::factory()->ready()->create(['business_type' => 'gym', 'site_template' => null, 'site_published_at' => null]);
        $chosen = Shop::factory()->ready()->create(['business_type' => 'gym', 'site_template' => 'glow', 'site_published_at' => now()]);

        $migration = require database_path('migrations/2026_12_22_120000_keep_the_design_of_published_websites.php');
        $migration->up();

        $this->assertSame('fit', $live->refresh()->site_template);
        $this->assertNull($draft->refresh()->site_template);
        $this->assertSame('glow', $chosen->refresh()->site_template);
    }
}
