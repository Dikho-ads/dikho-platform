<?php

namespace Tests\Feature;

use App\Models\Shop;
use App\Services\BusinessTypes;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BusinessTypeControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
    }

    public function test_the_catalog_is_public_and_grouped(): void
    {
        $response = $this->getJson('/api/v1/business-types')->assertOk();

        $this->assertCount(14, $response->json('groups'));
        $this->assertCount(14 + count(config('business.types')), $response->json('templates'), 'the base layouts, then a design per business type');
        $this->assertSame('food', $response->json('groups.0.key'));
        $this->assertSame('restaurant', $response->json('groups.0.types.0.template'));
        $this->assertContains(['key' => 'dental', 'name' => 'Dental clinic', 'for' => 'Health & medical', 'groups' => ['health'], 'type' => 'dental'], $response->json('templates'));
    }

    public function test_the_catalog_follows_the_request_language(): void
    {
        $label = $this->getJson('/api/v1/business-types', ['Accept-Language' => 'hi'])->json('groups.0.label');

        $this->assertSame(config('business.groups.food.label.hi'), $label);
    }

    public function test_classify_needs_a_token_and_a_name(): void
    {
        $this->postJson('/api/v1/shop/classify', ['name' => 'Sai Mobile Point'])->assertUnauthorized();

        Sanctum::actingAs(Shop::factory()->create()->owner);
        $this->postJson('/api/v1/shop/classify', [])->assertUnprocessable();
    }

    public function test_classify_guesses_the_type_from_the_name_without_the_ai(): void
    {
        Sanctum::actingAs(Shop::factory()->create()->owner);

        $response = $this->postJson('/api/v1/shop/classify', ['name' => 'Kale Sweets'])->assertOk();

        $this->assertSame('sweet_shop', $response->json('suggestions.0.type'));
        $this->assertSame('sweet_shop', $response->json('suggestions.0.template'), 'each type has its own design');
        $this->assertSame('food', $response->json('suggestions.0.group'));
        $this->assertSame('keywords', $response->json('source'));
    }

    public function test_classify_always_returns_something(): void
    {
        Sanctum::actingAs(Shop::factory()->create()->owner);

        $response = $this->postJson('/api/v1/shop/classify', ['name' => 'Zzqx Enterprises'])->assertOk();

        $this->assertNotEmpty($response->json('suggestions'));
    }

    public function test_choosing_a_business_type_sets_its_group_design_and_playbook(): void
    {
        $shop = Shop::factory()->create();
        Sanctum::actingAs($shop->owner);

        $this->postJson('/api/v1/shop/setup/1', ['name' => 'Kale Sweets', 'business_type' => 'sweet_shop'])
            ->assertOk()
            ->assertJsonPath('shop.business_type', 'sweet_shop')
            ->assertJsonPath('shop.main_category', 'food')
            ->assertJsonPath('shop.category', 'sweets')
            ->assertJsonPath('shop.site_template', 'sweet_shop');

        $this->assertSame('sweets', app(BusinessTypes::class)->playbookFor('sweet_shop'));
    }

    public function test_an_unknown_business_type_is_rejected(): void
    {
        Sanctum::actingAs(Shop::factory()->create()->owner);

        $this->postJson('/api/v1/shop/setup/1', ['business_type' => 'spaceship'])->assertUnprocessable();
    }
}
