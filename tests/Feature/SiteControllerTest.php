<?php

namespace Tests\Feature;

use App\Models\Shop;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SiteControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        Storage::fake('public');
        $this->seed(PackageSeeder::class);
    }

    private function owner(): Shop
    {
        $shop = Shop::factory()->ready()->create(['business_type' => 'mobile_shop']);
        Sanctum::actingAs($shop->owner);

        return $shop;
    }

    public function test_show_returns_settings_preview_and_a_preview_link(): void
    {
        $shop = $this->owner();

        $response = $this->getJson('/api/v1/site')->assertOk()
            ->assertJsonPath('data.published', false)
            ->assertJsonPath('preview.slug', $shop->slug);
        $this->assertStringStartsWith("/business/{$shop->slug}?preview=", $response->json('preview_url'));
    }

    public function test_update_saves_cleaned_settings_and_marks_them_as_edited(): void
    {
        $shop = $this->owner();

        $this->patchJson('/api/v1/site', [
            'tagline' => '  Best phones  ',
            'faqs' => [['q' => 'Open?', 'a' => 'Yes'], ['q' => '  ', 'a' => 'x']],
            'brands' => ['Samsung', ' Samsung ', ''],
            'socials' => ['instagram' => '@saimobile'],
            'hours' => [['days' => 'Mon-Sat', 'opens' => '10:00', 'closes' => '21:00']],
            'template' => 'circuit',
        ])->assertOk()
            ->assertJsonPath('data.tagline', 'Best phones')
            ->assertJsonPath('data.brands', ['Samsung'])
            ->assertJsonPath('data.socials.instagram', 'https://www.instagram.com/saimobile')
            ->assertJsonPath('preview.tagline', 'Best phones');

        $shop->refresh();
        $this->assertCount(1, $shop->site['faqs']);
        $this->assertNotContains('tagline', $shop->site['_starter'] ?? []);
    }

    public function test_update_validates_and_checks_media_ownership(): void
    {
        $this->owner();
        $other = Shop::factory()->ready()->create();
        $foreign = $other->media()->create(['kind' => 'cover', 'path' => 'shops/x/c.jpg', 'width' => 1, 'height' => 1, 'size_bytes' => 1, 'sort' => 1]);

        $this->patchJson('/api/v1/site', ['template' => 'nope'])->assertUnprocessable();
        $this->patchJson('/api/v1/site', ['cover_id' => $foreign->id])->assertUnprocessable()->assertJsonValidationErrors('cover_id');
        $this->patchJson('/api/v1/site', ['google_review_url' => 'javascript:alert(1)'])->assertUnprocessable();
    }

    public function test_publish_and_unpublish(): void
    {
        $shop = $this->owner();

        $this->postJson('/api/v1/site/publish')->assertOk()->assertJsonPath('data.published', true);
        $this->assertNotNull($shop->refresh()->site_published_at);
        $this->postJson('/api/v1/site/unpublish')->assertOk()->assertJsonPath('data.published', false);
        $this->assertNull($shop->refresh()->site_published_at);
        $this->patchJson('/api/v1/site', ['published' => true])->assertOk()->assertJsonPath('data.published', true);
    }

    public function test_it_needs_a_token(): void
    {
        $this->getJson('/api/v1/site')->assertUnauthorized();
    }
}
