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

class MediaControllerTest extends TestCase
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

    public function test_a_photo_is_resized_and_stored_under_the_shop(): void
    {
        $shop = $this->owner();

        $response = $this->postJson('/api/v1/media', [
            'file' => UploadedFile::fake()->image('big.jpg', 3000, 1500),
            'kind' => 'photo',
            'caption' => 'Front counter',
        ])->assertCreated();

        $this->assertSame(1600, $response->json('data.width'));
        $this->assertSame(800, $response->json('data.height'));
        $this->assertSame('Front counter', $response->json('data.caption'));
        $path = $shop->media()->firstOrFail()->path;
        $this->assertStringStartsWith("shops/{$shop->id}/", $path);
        Storage::disk('public')->assertExists($path);
        $this->assertStringStartsWith('/storage/shops/', $response->json('data.url'));
    }

    public function test_a_logo_sets_the_shop_logo_and_replaces_the_old_one(): void
    {
        $shop = $this->owner();

        $this->postJson('/api/v1/media', ['file' => UploadedFile::fake()->image('a.png', 600, 600), 'kind' => 'logo'])->assertCreated();
        $first = $shop->refresh()->logo_path;
        $this->postJson('/api/v1/media', ['file' => UploadedFile::fake()->image('b.png', 600, 600), 'kind' => 'logo'])->assertCreated();

        $this->assertNotSame($first, $shop->refresh()->logo_path);
        $this->assertSame(1, $shop->media()->where('kind', 'logo')->count());
        Storage::disk('public')->assertMissing($first);
        $this->assertLessThanOrEqual(512, $shop->media()->first()->width);
    }

    public function test_wrong_type_and_oversize_files_are_refused(): void
    {
        $this->owner();

        $this->postJson('/api/v1/media', ['file' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'), 'kind' => 'photo'])->assertUnprocessable();
        $this->postJson('/api/v1/media', ['file' => UploadedFile::fake()->image('huge.jpg')->size(9000), 'kind' => 'photo'])->assertUnprocessable();
        $this->postJson('/api/v1/media', ['file' => UploadedFile::fake()->image('a.jpg'), 'kind' => 'banner'])->assertUnprocessable();
        $this->postJson('/api/v1/media', ['kind' => 'photo'])->assertUnprocessable();
    }

    public function test_photo_count_is_limited(): void
    {
        $shop = $this->owner();
        for ($i = 0; $i < 40; $i++) {
            $shop->media()->create(['kind' => 'photo', 'path' => "shops/{$shop->id}/x{$i}.jpg", 'width' => 10, 'height' => 10, 'size_bytes' => 1, 'sort' => $i]);
        }

        $this->postJson('/api/v1/media', ['file' => UploadedFile::fake()->image('a.jpg'), 'kind' => 'photo'])->assertUnprocessable()->assertJsonValidationErrors('file');
    }

    public function test_list_update_and_delete(): void
    {
        $shop = $this->owner();
        $id = $this->postJson('/api/v1/media', ['file' => UploadedFile::fake()->image('a.jpg'), 'kind' => 'photo'])->json('data.id');
        $this->postJson('/api/v1/media', ['file' => UploadedFile::fake()->image('b.jpg'), 'kind' => 'cover'])->assertCreated();

        $this->getJson('/api/v1/media')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/media?kind=cover')->assertOk()->assertJsonCount(1, 'data');
        $this->patchJson("/api/v1/media/{$id}", ['caption' => 'New'])->assertOk()->assertJsonPath('data.caption', 'New');

        $path = $shop->media()->findOrFail($id)->path;
        $this->deleteJson("/api/v1/media/{$id}")->assertNoContent();
        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseMissing('media', ['id' => $id]);
    }

    public function test_one_shop_cannot_touch_anothers_photos(): void
    {
        $this->owner();
        $id = $this->postJson('/api/v1/media', ['file' => UploadedFile::fake()->image('a.jpg'), 'kind' => 'photo'])->json('data.id');

        Sanctum::actingAs(Shop::factory()->ready()->create()->owner);
        $this->getJson('/api/v1/media')->assertOk()->assertJsonCount(0, 'data');
        $this->patchJson("/api/v1/media/{$id}", ['caption' => 'x'])->assertNotFound();
        $this->deleteJson("/api/v1/media/{$id}")->assertNotFound();
        $this->assertDatabaseHas('media', ['id' => $id]);
    }

    public function test_it_needs_a_token(): void
    {
        $this->getJson('/api/v1/media')->assertUnauthorized();
    }
}
