<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorageRouteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_it_serves_an_image_with_cache_headers(): void
    {
        Storage::disk('public')->put('shops/1/photo.jpg', 'JPEGDATA');

        $response = $this->get('/storage/shops/1/photo.jpg')->assertOk();

        $this->assertStringContainsString('max-age', $response->headers->get('Cache-Control'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
    }

    public function test_it_blocks_traversal_other_folders_and_other_types(): void
    {
        Storage::disk('public')->put('shops/1/photo.jpg', 'x');
        Storage::disk('public')->put('private/secret.jpg', 'x');
        Storage::disk('public')->put('shops/1/notes.txt', 'x');
        Storage::disk('public')->put('shops/1/.hidden.jpg', 'x');

        $this->get('/storage/shops/../private/secret.jpg')->assertNotFound();
        $this->get('/storage/shops/%2e%2e/private/secret.jpg')->assertNotFound();
        $this->get('/storage/shops/1/..%5C..%5Cprivate%5Csecret.jpg')->assertNotFound();
        $this->get('/storage/private/secret.jpg')->assertNotFound();
        $this->get('/storage/shops/1/notes.txt')->assertNotFound();
        $this->get('/storage/shops/1/.hidden.jpg')->assertNotFound();
        $this->get('/storage/shops/1/missing.jpg')->assertNotFound();
    }
}
