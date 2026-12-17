<?php

namespace Tests\Feature;

use App\Models\ContentItem;
use App\Models\Occasion;
use App\Models\Shop;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\UsesDikhoBackend;
use Tests\TestCase;

class ContentDesignControllerTest extends TestCase
{
    use RefreshDatabase;
    use UsesDikhoBackend;

    private Shop $shop;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
        $this->shop = Shop::factory()->ready()->create(['category' => 'sweets']);
        Sanctum::actingAs($this->shop->owner);
    }

    public function test_requesting_a_design_sends_the_brief_and_returns_202_making(): void
    {
        $occasion = Occasion::query()->create(['slug' => 'diwali', 'name' => 'Diwali', 'kind' => 'festival', 'region' => 'india', 'starts_on' => '2026-11-08', 'ends_on' => '2026-11-08']);
        $item = ContentItem::factory()->for($this->shop)->create([
            'type' => 'post', 'ratio' => '4:5', 'language' => 'mr', 'angle' => 'festival', 'occasion_id' => $occasion->id,
            'title' => 'Diwali post', 'hook' => 'दिवाळी ऑफर', 'subline' => '20% सूट', 'cta' => 'WhatsApp karo', 'terms' => 'till Sunday',
        ]);
        $this->configureBackend();
        Http::fake([self::BACKEND.'/api/v1/creatives' => Http::response(['creative' => ['id' => 'cr_9', 'status' => 'queued']], 202)]);

        $this->postJson("/api/v1/content/{$item->id}/design")
            ->assertStatus(202)
            ->assertJsonPath('item.design.status', 'making')
            ->assertJsonPath('item.design.available', true);

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request['shopRef'] === (string) $this->shop->id
            && $request['externalRef'] === "content:{$item->id}"
            && $request['format'] === 'portrait_4_5'
            && $request['language'] === 'mr'
            && $request['postCopy'] === true
            && $request['brief'] === [
                'type' => 'post', 'title' => 'Diwali post', 'hook' => 'दिवाळी ऑफर', 'subline' => '20% सूट', 'cta' => 'WhatsApp karo',
                'terms' => 'till Sunday', 'angle' => 'festival', 'occasion' => ['slug' => 'diwali', 'name' => 'Diwali'], 'product' => null,
            ]);
        $this->assertSame('cr_9', $item->refresh()->design_creative_id);
    }

    public function test_statuses_and_reels_ask_for_the_story_format(): void
    {
        $item = ContentItem::factory()->for($this->shop)->create(['type' => 'reel', 'ratio' => '9:16']);
        $this->configureBackend();
        Http::fake([self::BACKEND.'/api/v1/creatives' => Http::response(['creative' => ['id' => 'cr_1', 'status' => 'queued']], 202)]);

        $this->postJson("/api/v1/content/{$item->id}/design")->assertStatus(202);

        Http::assertSent(fn (Request $request): bool => $request['format'] === 'story_9_16');
    }

    public function test_text_only_pieces_return_422_without_calling_the_backend(): void
    {
        $item = ContentItem::factory()->for($this->shop)->create(['type' => 'whatsapp']);
        $this->configureBackend();
        Http::fake([]);

        $this->postJson("/api/v1/content/{$item->id}/design")->assertUnprocessable();

        Http::assertNothingSent();
        $this->assertNull($item->refresh()->design_status);
    }

    public function test_returns_503_when_the_backend_is_not_configured(): void
    {
        $item = ContentItem::factory()->for($this->shop)->create(['type' => 'post']);
        config(['services.dikho_backend.token' => null]);

        $this->postJson("/api/v1/content/{$item->id}/design")
            ->assertStatus(503)
            ->assertJsonPath('code', 'backend_unavailable')
            ->assertJsonPath('item', null);
        $this->getJson("/api/v1/content/{$item->id}")->assertJsonPath('data.design.available', false);
    }

    public function test_returns_503_when_the_backend_is_down(): void
    {
        $item = ContentItem::factory()->for($this->shop)->create(['type' => 'post']);
        $this->configureBackend();
        Http::fake([self::BACKEND.'/api/v1/creatives' => Http::failedConnection()]);

        $this->postJson("/api/v1/content/{$item->id}/design")->assertStatus(503)->assertJsonPath('code', 'backend_unavailable');

        $this->assertNull($item->refresh()->design_status);
    }

    public function test_an_unknown_shop_is_synced_and_the_request_retried(): void
    {
        $item = ContentItem::factory()->for($this->shop)->create(['type' => 'post']);
        $this->configureBackend();
        Http::fake([
            self::BACKEND.'/api/v1/creatives' => Http::sequence()
                ->push(['message' => 'Unknown shop.'], 404)
                ->push(['creative' => ['id' => 'cr_2', 'status' => 'queued']], 202),
            self::BACKEND."/api/v1/shops/{$this->shop->id}" => Http::response(['shop' => []]),
        ]);

        $this->postJson("/api/v1/content/{$item->id}/design")->assertStatus(202);

        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT' && $request['industry'] === 'sweets');
        Http::assertSentCount(3);
    }

    public function test_a_second_request_while_making_returns_409(): void
    {
        $item = ContentItem::factory()->for($this->shop)->create(['type' => 'post', 'design_status' => 'making', 'design_creative_id' => 'cr_3', 'design_meta' => ['requested_at' => now()->toIso8601String()]]);
        $this->configureBackend();
        Http::fake([]);

        $this->postJson("/api/v1/content/{$item->id}/design")->assertStatus(409);

        Http::assertNothingSent();
    }

    public function test_changing_a_design_sends_the_instruction(): void
    {
        $item = ContentItem::factory()->for($this->shop)->create(['type' => 'post', 'design_status' => 'ready', 'design_creative_id' => 'cr_4', 'design_path' => 'designs/1/1-1.png']);
        $this->configureBackend();
        Http::fake([self::BACKEND.'/api/v1/creatives/cr_4/edit' => Http::response(['creative' => ['id' => 'cr_4', 'status' => 'running']], 202)]);

        $this->postJson("/api/v1/content/{$item->id}/design/edit", ['instruction' => 'price ₹799'])
            ->assertStatus(202)
            ->assertJsonPath('item.design.status', 'making')
            ->assertJsonPath('item.design.meta.instruction', 'price ₹799');

        Http::assertSent(fn (Request $request): bool => $request['instruction'] === 'price ₹799');
    }

    public function test_changing_without_a_design_returns_422(): void
    {
        $item = ContentItem::factory()->for($this->shop)->create(['type' => 'post']);
        $this->configureBackend();
        Http::fake([]);

        $this->postJson("/api/v1/content/{$item->id}/design/edit", ['instruction' => 'bigger headline'])->assertUnprocessable();

        Http::assertNothingSent();
    }

    public function test_another_shops_piece_returns_404(): void
    {
        $theirs = ContentItem::factory()->for(Shop::factory()->ready())->create(['type' => 'post']);
        $this->configureBackend();
        Http::fake([]);

        $this->postJson("/api/v1/content/{$theirs->id}/design")->assertNotFound();
        $this->postJson("/api/v1/content/{$theirs->id}/design/edit", ['instruction' => 'bigger'])->assertNotFound();

        Http::assertNothingSent();
    }
}
