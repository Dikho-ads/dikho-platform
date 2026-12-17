<?php

namespace Tests\Feature;

use App\Models\Shop;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductControllerTest extends TestCase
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
        $shop = Shop::factory()->ready()->create();
        Sanctum::actingAs($shop->owner);

        return $shop;
    }

    public function test_create_list_update_delete_with_a_photo(): void
    {
        $this->owner();
        $mediaId = $this->postJson('/api/v1/media', ['file' => UploadedFile::fake()->image('p.jpg'), 'kind' => 'product'])->json('data.id');

        $created = $this->postJson('/api/v1/products', [
            'name' => '  Samosa  ', 'price_paise' => 1500, 'mrp_paise' => 2000, 'offer' => 'Buy 2', 'media_id' => $mediaId, 'is_hero' => true,
        ])->assertCreated()->assertJsonPath('data.name', 'Samosa')->assertJsonPath('data.media_id', $mediaId);
        $this->assertStringStartsWith('/storage/shops/', $created->json('data.image_url'));
        $id = $created->json('data.id');

        $this->getJson('/api/v1/products')->assertOk()->assertJsonCount(1, 'data');
        $this->patchJson("/api/v1/products/{$id}", ['price_paise' => 1800, 'description' => 'Hot'])->assertOk()->assertJsonPath('data.price_paise', 1800);
        $this->deleteJson("/api/v1/products/{$id}")->assertNoContent();
        $this->getJson('/api/v1/products')->assertJsonCount(0, 'data');
    }

    public function test_only_one_product_is_the_hero(): void
    {
        $this->owner();
        $a = $this->postJson('/api/v1/products', ['name' => 'A', 'is_hero' => true])->json('data.id');
        $b = $this->postJson('/api/v1/products', ['name' => 'B', 'is_hero' => true])->json('data.id');

        $this->assertDatabaseHas('products', ['id' => $a, 'is_hero' => false]);
        $this->assertDatabaseHas('products', ['id' => $b, 'is_hero' => true]);
    }

    public function test_validation_and_the_limit(): void
    {
        $shop = $this->owner();
        $this->postJson('/api/v1/products', [])->assertUnprocessable();
        $this->postJson('/api/v1/products', ['name' => 'A', 'price_paise' => -1])->assertUnprocessable();

        for ($i = 0; $i < 60; $i++) {
            $shop->products()->create(['name' => "P{$i}", 'sort' => $i]);
        }
        $this->postJson('/api/v1/products', ['name' => 'One more'])->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    public function test_tenant_isolation(): void
    {
        $this->owner();
        $mine = $this->postJson('/api/v1/media', ['file' => UploadedFile::fake()->image('p.jpg'), 'kind' => 'product'])->json('data.id');
        $id = $this->postJson('/api/v1/products', ['name' => 'A'])->json('data.id');

        Sanctum::actingAs(Shop::factory()->ready()->create()->owner);
        $this->getJson('/api/v1/products')->assertJsonCount(0, 'data');
        $this->patchJson("/api/v1/products/{$id}", ['name' => 'Hack'])->assertNotFound();
        $this->deleteJson("/api/v1/products/{$id}")->assertNotFound();
        $this->postJson('/api/v1/products', ['name' => 'B', 'media_id' => $mine])->assertUnprocessable()->assertJsonValidationErrors('media_id');
    }
}
