<?php

namespace Tests\Concerns;

use App\Services\WebhookSignature;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

trait UsesDikhoBackend
{
    private const BACKEND = 'http://backend.test';

    private const WEBHOOK_SECRET = 'whsec-test';

    private function configureBackend(): void
    {
        Http::preventStrayRequests();
        config([
            'services.dikho_backend.url' => self::BACKEND,
            'services.dikho_backend.token' => 'platform-token',
            'services.dikho_backend.webhook_secret' => self::WEBHOOK_SECRET,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function sendWebhook(string $type, array $data, ?string $id = null, ?int $timestamp = null, ?string $secret = null): TestResponse
    {
        $body = json_encode(['id' => $id ?? 'evt_'.uniqid(), 'type' => $type, 'createdAt' => now()->toIso8601String(), 'data' => $data], JSON_THROW_ON_ERROR);
        $signature = WebhookSignature::sign($secret ?? self::WEBHOOK_SECRET, $body, $timestamp ?? time());

        return $this->call('POST', '/api/v1/hooks/backend', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_DIKHO_SIGNATURE' => $signature,
        ], $body);
    }

    /**
     * A finished creative as dikho-backend's creative view sends it.
     *
     * @return array<string, mixed>
     */
    private function doneCreative(string $id = 'cr_1', int $revision = 1, array $overrides = []): array
    {
        return array_replace_recursive([
            'id' => $id,
            'status' => 'done',
            'design' => [
                'designId' => 'd_1',
                'revision' => $revision,
                'imageUrl' => self::BACKEND."/storage/creatives/{$id}-{$revision}.png",
                'width' => 1080,
                'height' => 1350,
                'template' => ['id' => 'diwali-sale', 'title' => 'Diwali sale', 'version' => 2],
                'qa' => ['score' => 8, 'verdict' => 'Ready to publish'],
                'credits' => [['slot' => 'photo', 'text' => 'Photo by Asha on Unsplash', 'photographer' => 'Asha', 'profileUrl' => 'https://unsplash.com/@asha', 'photoUrl' => 'https://unsplash.com/photos/x']],
                'needsPhoto' => [],
            ],
            'reply' => 'Here is your poster.',
            'postCopy' => ['caption' => 'Diwali offers are here!', 'hashtags' => ['#Diwali'], 'whatsapp' => 'Diwali offer: message us.'],
            'options' => [],
        ], $overrides);
    }

    private function fakeImage(string $id = 'cr_1', int $revision = 1): void
    {
        Http::fake([self::BACKEND."/storage/creatives/{$id}-{$revision}.png" => Http::response('PNGDATA', 200, ['Content-Type' => 'image/png'])]);
    }
}
