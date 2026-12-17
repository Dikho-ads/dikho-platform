<?php

namespace Tests\Feature;

use App\Services\DikhoBackend;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DikhoBackendAiTest extends TestCase
{
    private const TYPES = [
        ['key' => 'restaurant', 'label' => ['en' => 'Restaurant', 'hi' => 'रेस्टोरेंट'], 'group' => 'food'],
        ['key' => 'pharmacy', 'label' => 'Medical store', 'group' => 'health'],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.dikho_backend.url' => 'http://backend.test',
            'services.dikho_backend.token' => 'platform-service-token',
        ]);
        Http::preventStrayRequests();
    }

    public function test_classify_business_sends_the_types_and_keeps_known_suggestions(): void
    {
        Http::fake(['backend.test/api/v1/classify/business' => Http::response(['suggestions' => [
            ['type' => 'restaurant', 'confidence' => 0.91, 'reason' => 'thali'],
            ['type' => 'spaceship', 'confidence' => 0.99, 'reason' => 'invented'],
            ['type' => 'pharmacy', 'confidence' => 1.7, 'reason' => ''],
        ]])]);

        $suggestions = app(DikhoBackend::class)->classifyBusiness('Hotel Shivneri', 'misal aani thali', 'Pune', self::TYPES);

        $this->assertSame([['type' => 'restaurant', 'confidence' => 0.91], ['type' => 'pharmacy', 'confidence' => 1.0]], $suggestions);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'http://backend.test/api/v1/classify/business'
            && $request->hasHeader('Authorization', 'Bearer platform-service-token')
            && $request['name'] === 'Hotel Shivneri'
            && $request['types'] === [
                ['key' => 'restaurant', 'label' => 'Restaurant', 'group' => 'food'],
                ['key' => 'pharmacy', 'label' => 'Medical store', 'group' => 'health'],
            ]);
    }

    public function test_classify_business_returns_null_on_failure_without_retrying(): void
    {
        Http::fake(['backend.test/*' => Http::sequence()
            ->push(['code' => 'ai_unavailable', 'message' => 'AI help is not available right now.'], 503)
            ->pushFailedConnection('Operation timed out after 6000 milliseconds')]);

        $this->assertNull(app(DikhoBackend::class)->classifyBusiness('Sai Medical', null, null, self::TYPES));
        Http::assertSentCount(1);
        $this->assertNull(app(DikhoBackend::class)->classifyBusiness('Sai Medical', null, null, self::TYPES));
        Http::assertSentCount(2);

        config(['services.dikho_backend.token' => null]);
        $this->assertNull(app(DikhoBackend::class)->classifyBusiness('Sai Medical', null, null, self::TYPES));
    }

    public function test_site_copy_maps_the_shop_and_returns_the_copy_or_null(): void
    {
        $copy = [
            'tagline' => 'Medicines on College Road',
            'about' => 'Shree Medical, College Road, Nashik.',
            'highlights' => [['title' => 'Prescriptions', 'text' => 'Bring your prescription.']],
            'steps' => [['title' => 'Call', 'text' => 'Call or WhatsApp.']],
            'faqs' => [['q' => 'Timings?', 'a' => 'Call us.']],
            'services' => [['name' => 'Medicines', 'detail' => 'On prescription'], ['name' => '', 'detail' => 'dropped']],
        ];
        Http::fake(['backend.test/api/v1/sites/copy' => Http::sequence()->push($copy)->push(['code' => 'ai_unavailable'], 503)]);

        $result = app(DikhoBackend::class)->siteCopy([
            'name' => 'Shree Medical', 'city' => 'Nashik', 'area' => 'College Road', 'since_year' => 2009,
            'products' => ['Medicines', ['name' => 'Baby care'], ''], 'phone' => '9876543210',
        ], 'pharmacy', 'mr');

        $this->assertSame('Medicines on College Road', $result['tagline']);
        $this->assertSame([['name' => 'Medicines', 'detail' => 'On prescription']], $result['services']);
        Http::assertSent(fn (Request $request): bool => $request['language'] === 'mr'
            && $request['business'] === ['name' => 'Shree Medical', 'type' => 'pharmacy', 'typeLabel' => 'Medical store', 'group' => 'health',
                'city' => 'Nashik', 'area' => 'College Road', 'since_year' => 2009, 'products' => ['Medicines', 'Baby care']]);

        $this->assertNull(app(DikhoBackend::class)->siteCopy(['name' => 'Shree Medical'], 'pharmacy', 'en'));
    }
}
