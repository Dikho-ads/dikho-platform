<?php

namespace Tests\Feature;

use App\Exceptions\DikhoBackendException;
use App\Services\DikhoBackend;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DikhoBackendDownloadTest extends TestCase
{
    public function test_service_token_is_only_sent_to_the_backend_origin(): void
    {
        config([
            'services.dikho_backend.url' => 'http://backend.test',
            'services.dikho_backend.token' => 'platform-service-token',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'backend.test/storage/creatives/*' => Http::response('PNGDATA', 200, ['Content-Type' => 'image/png']),
            'cdn.test/*' => Http::response('CDNPNG', 200, ['Content-Type' => 'image/png']),
        ]);

        $backendImage = app(DikhoBackend::class)->download('http://backend.test/storage/creatives/poster.png');
        $cdnImage = app(DikhoBackend::class)->download('https://cdn.test/poster.png?signature=public');

        $this->assertSame(['body' => 'PNGDATA', 'type' => 'image/png'], $backendImage);
        $this->assertSame(['body' => 'CDNPNG', 'type' => 'image/png'], $cdnImage);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'http://backend.test/storage/creatives/poster.png'
            && $request->hasHeader('Authorization', 'Bearer platform-service-token'));
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://cdn.test/poster.png?signature=public'
            && ! $request->hasHeader('Authorization'));
        Http::assertSentCount(2);
    }

    public function test_refuses_an_off_origin_http_image_before_sending_a_request(): void
    {
        config([
            'services.dikho_backend.url' => 'http://backend.test',
            'services.dikho_backend.token' => 'platform-service-token',
        ]);
        Http::preventStrayRequests();

        $this->expectException(DikhoBackendException::class);
        $this->expectExceptionMessage('refusing to download');

        app(DikhoBackend::class)->download('http://other.test/poster.png');
    }

    public function test_a_backend_picture_link_with_another_address_is_fetched_from_the_configured_backend(): void
    {
        config([
            'services.dikho_backend.url' => 'http://backend.test',
            'services.dikho_backend.token' => 'platform-service-token',
        ]);
        Http::preventStrayRequests();
        Http::fake(['backend.test/storage/creatives/*' => Http::response('PNGDATA', 200, ['Content-Type' => 'image/png'])]);

        $image = app(DikhoBackend::class)->download('http://10.49.248.2:8200/storage/creatives/cr_1/d1-r1.png');

        $this->assertSame(['body' => 'PNGDATA', 'type' => 'image/png'], $image);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'http://backend.test/storage/creatives/cr_1/d1-r1.png'
            && $request->hasHeader('Authorization', 'Bearer platform-service-token'));
        Http::assertSentCount(1);
    }

    public function test_a_picture_the_backend_does_not_serve_under_storage_is_fetched_through_its_api(): void
    {
        config([
            'services.dikho_backend.url' => 'http://backend.test',
            'services.dikho_backend.token' => 'platform-service-token',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'backend.test/storage/creatives/*' => Http::response('Invalid signature.', 403),
            'backend.test/api/v1/files/creatives/*' => Http::response('PNGDATA', 200, ['Content-Type' => 'image/png']),
        ]);

        $image = app(DikhoBackend::class)->download('http://backend.test/storage/creatives/cr_1/d1-r1.png');

        $this->assertSame(['body' => 'PNGDATA', 'type' => 'image/png'], $image);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'http://backend.test/api/v1/files/creatives/cr_1/d1-r1.png'
            && $request->hasHeader('Authorization', 'Bearer platform-service-token'));
    }

    public function test_does_not_follow_backend_image_redirects(): void
    {
        config([
            'services.dikho_backend.url' => 'http://backend.test',
            'services.dikho_backend.token' => 'platform-service-token',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'backend.test/storage/creatives/redirect.png' => Http::response('', 302, [
                'Location' => 'https://cdn.test/poster.png',
                'Content-Type' => 'image/png',
            ]),
        ]);

        try {
            app(DikhoBackend::class)->download('http://backend.test/storage/creatives/redirect.png');
            $this->fail('A redirect response must not be accepted as an image.');
        } catch (DikhoBackendException $exception) {
            $this->assertSame(302, $exception->status);
        }

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'http://backend.test/storage/creatives/redirect.png'
            && $request->hasHeader('Authorization', 'Bearer platform-service-token'));
    }
}
