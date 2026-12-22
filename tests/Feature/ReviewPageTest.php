<?php

namespace Tests\Feature;

use App\Models\Shop;
use App\Models\ShopSlugRedirect;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
    }

    public function test_a_business_with_a_website_gets_its_websites_design(): void
    {
        $shop = Shop::factory()->ready()->create([
            'business_type' => 'restaurant', 'site_published_at' => now(), 'brand' => ['colors' => ['#7A1F3D']],
            'site_template' => 'fit', 'site' => ['google_review_url' => 'https://g.page/r/x/review'],
        ]);

        $this->getJson("/api/v1/public/sites/{$shop->slug}/feedback")->assertOk()
            ->assertJsonPath('template', 'fit')
            ->assertJsonPath('site_url', "/business/{$shop->slug}")
            ->assertJsonPath('brand_color', '#7A1F3D')
            ->assertJsonPath('type.group', 'food')
            ->assertJsonPath('google_review_url', 'https://g.page/r/x/review');
    }

    public function test_without_a_website_the_plain_review_page_is_used(): void
    {
        $hidden = Shop::factory()->ready()->create(['site_published_at' => null, 'site_template' => 'fit']);
        $free = Shop::factory()->ready()->create(['site_published_at' => now(), 'package_id' => 'shuruaat', 'site_template' => 'fit']);

        $this->getJson("/api/v1/public/sites/{$hidden->slug}/feedback")->assertOk()->assertJsonPath('template', null)->assertJsonPath('site_url', null);
        $this->getJson("/api/v1/public/sites/{$free->slug}/feedback")->assertOk()->assertJsonPath('template', null);
    }

    public function test_an_old_address_points_to_the_new_one_and_unknown_ones_are_not_found(): void
    {
        $shop = Shop::factory()->ready()->create(['slug' => 'new-name']);
        ShopSlugRedirect::factory()->create(['shop_id' => $shop->id, 'slug' => 'old-name']);

        $this->getJson('/api/v1/public/sites/old-name/feedback')->assertNotFound()->assertJsonPath('code', 'moved')->assertJsonPath('slug', 'new-name');
        $this->getJson('/api/v1/public/sites/nobody/feedback')->assertNotFound();
        $this->getJson('/api/v1/public/sites/'.Shop::factory()->create(['setup_completed_at' => null])->slug.'/feedback')->assertNotFound();
    }
}
