<?php

namespace Tests\Feature;

use App\Models\BackendWebhookEvent;
use App\Models\ContentItem;
use App\Models\Occasion;
use App\Models\Shop;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\UsesDikhoBackend;
use Tests\TestCase;

class BackendWebhookControllerTest extends TestCase
{
    use RefreshDatabase;
    use UsesDikhoBackend;

    private Shop $shop;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
        $this->shop = Shop::factory()->ready()->create(['languages' => ['mr', 'en']]);
    }

    public function test_a_finished_creative_stores_the_image_and_marks_the_piece_ready(): void
    {
        Storage::fake('public');
        $item = ContentItem::factory()->for($this->shop)->create(['type' => 'post', 'design_status' => 'making', 'design_creative_id' => 'cr_1']);
        $this->configureBackend();
        $this->fakeImage('cr_1', 2);

        $this->sendWebhook('creative.updated', ['creative' => $this->doneCreative('cr_1', 2)])->assertStatus(202);

        $item->refresh();
        $this->assertSame('ready', $item->design_status);
        $this->assertSame("designs/{$this->shop->id}/{$item->id}-cr_1-2.png", $item->design_path);
        Storage::disk('public')->assertExists($item->design_path);
        $this->assertSame('Photo by Asha on Unsplash', $item->design_meta['credits'][0]['text']);
        $this->assertSame('Diwali offers are here!', $item->design_meta['post_copy']['caption']);
        $this->assertSame(1, $this->shop->feed()->where('kind', 'design')->count());

        Sanctum::actingAs($this->shop->owner);
        $this->getJson("/api/v1/content/{$item->id}")
            ->assertJsonPath('data.design.status', 'ready')
            ->assertJsonPath('data.design.url', "/storage/designs/{$this->shop->id}/{$item->id}-cr_1-2.png")
            ->assertJsonPath('data.design.meta.qa.score', 8);
    }

    public function test_a_new_revision_replaces_the_old_image(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('designs/old.png', 'OLD');
        $item = ContentItem::factory()->for($this->shop)->create(['type' => 'post', 'design_status' => 'making', 'design_creative_id' => 'cr_1', 'design_path' => 'designs/old.png']);
        $this->configureBackend();
        $this->fakeImage('cr_1', 3);

        $this->sendWebhook('creative.updated', ['creative' => $this->doneCreative('cr_1', 3)])->assertStatus(202);

        Storage::disk('public')->assertMissing('designs/old.png');
        Storage::disk('public')->assertExists($item->refresh()->design_path);
    }

    public function test_a_failed_creative_marks_the_piece_failed(): void
    {
        $item = ContentItem::factory()->for($this->shop)->create(['type' => 'post', 'design_status' => 'making', 'design_creative_id' => 'cr_5']);
        $this->configureBackend();

        $this->sendWebhook('creative.updated', ['creative' => ['id' => 'cr_5', 'status' => 'failed', 'error' => 'No template fits.']])->assertStatus(202);

        $this->assertSame('failed', $item->refresh()->design_status);
        $this->assertSame('No template fits.', $item->design_meta['error']);
    }

    public function test_a_creative_for_an_older_request_is_ignored(): void
    {
        $item = ContentItem::factory()->for($this->shop)->create(['type' => 'post', 'design_status' => 'making', 'design_creative_id' => 'cr_new']);
        $this->configureBackend();

        $this->sendWebhook('creative.updated', ['creative' => $this->doneCreative('cr_old')])->assertStatus(202);

        $this->assertSame('making', $item->refresh()->design_status);
    }

    public function test_returns_401_for_a_wrong_signature(): void
    {
        $this->configureBackend();

        $this->sendWebhook('events.updated', [], secret: 'someone-else')->assertUnauthorized();

        $this->assertSame(0, BackendWebhookEvent::query()->count());
    }

    public function test_returns_401_for_a_signature_older_than_five_minutes(): void
    {
        $this->configureBackend();

        $this->sendWebhook('events.updated', [], timestamp: time() - 301)->assertUnauthorized();
    }

    public function test_returns_404_when_no_webhook_secret_is_set(): void
    {
        $this->configureBackend();
        config(['services.dikho_backend.webhook_secret' => null]);

        $this->sendWebhook('events.updated', [])->assertNotFound();
    }

    public function test_a_replayed_event_is_handled_once(): void
    {
        Storage::fake('public');
        ContentItem::factory()->for($this->shop)->create(['type' => 'post', 'design_status' => 'making', 'design_creative_id' => 'cr_1']);
        $this->configureBackend();
        $this->fakeImage('cr_1');

        $this->sendWebhook('creative.updated', ['creative' => $this->doneCreative('cr_1')], 'evt_same')->assertStatus(202);
        $this->sendWebhook('creative.updated', ['creative' => $this->doneCreative('cr_1')], 'evt_same')->assertOk()->assertJsonPath('status', 'duplicate');

        Http::assertSentCount(1);
        $this->assertSame('processed', BackendWebhookEvent::query()->sole()->status);
    }

    public function test_a_festival_suggestion_becomes_a_draft_with_its_design(): void
    {
        Storage::fake('public');
        $this->configureBackend();
        $this->fakeImage('cr_7');
        $event = ['slug' => 'gudi-padwa', 'name' => 'Gudi Padwa', 'nameMr' => 'गुढीपाडवा', 'kind' => 'festival', 'region' => 'maharashtra',
            'startsOn' => now()->addDays(5)->toDateString(), 'endsOn' => now()->addDays(5)->toDateString(), 'weights' => ['sweets' => 0.9],
            'greetings' => ['en' => 'Happy Gudi Padwa', 'hi' => 'गुड़ी पड़वा की शुभकामनाएं', 'mr' => 'गुढीपाडव्याच्या हार्दिक शुभेच्छा']];

        $this->sendWebhook('suggestion.ready', ['shopRef' => (string) $this->shop->id, 'event' => $event, 'creative' => $this->doneCreative('cr_7')])->assertStatus(202);

        $item = ContentItem::query()->where('design_creative_id', 'cr_7')->sole();
        $this->assertSame([$this->shop->id, 'draft', 'auto', 'mr', 'गुढीपाडवा', 'गुढीपाडव्याच्या हार्दिक शुभेच्छा', 'ready'], [$item->shop_id, $item->status, $item->source, $item->language, $item->title, $item->hook, $item->design_status]);
        $this->assertSame('gudi-padwa', $item->occasion?->slug);
        $this->assertSame(0, $item->credits);
        $this->assertSame(1, $this->shop->feed()->where('kind', 'suggestion')->count());

        $this->sendWebhook('suggestion.ready', ['shopRef' => (string) $this->shop->id, 'event' => $event, 'creative' => $this->doneCreative('cr_7')])->assertStatus(202);
        $this->assertSame(1, ContentItem::query()->where('design_creative_id', 'cr_7')->count());
    }

    public function test_insights_are_stored_and_shown_on_results_in_the_owners_language(): void
    {
        $this->configureBackend();
        $insights = [[
            'headline' => ['en' => 'Evenings work best', 'hi' => 'शाम सबसे अच्छी', 'mr' => 'संध्याकाळ सर्वोत्तम'],
            'insights' => [
                ['title' => ['en' => 'Post at 7 pm', 'hi' => 'शाम 7 बजे पोस्ट करें', 'mr' => 'संध्याकाळी 7 वाजता पोस्ट करा'], 'body' => ['en' => 'Chats doubled.', 'hi' => 'चैट दोगुनी हुईं।', 'mr' => 'चॅट दुप्पट झाले.'], 'action' => ['en' => 'Schedule at 7', 'hi' => '7 बजे रखें', 'mr' => '7 वाजता ठेवा'], 'trend' => 'up'],
            ],
        ]];
        $market = [['title' => 'Sweets demand rises before Diwali', 'body' => 'Searches up 40%.', 'action' => 'Stock gift boxes', 'sources' => [['url' => 'https://example.com/report', 'title' => 'Report'], ['url' => 'javascript:alert(1)', 'title' => 'bad']]]];

        $this->sendWebhook('insights.ready', ['shopRef' => (string) $this->shop->id, 'kind' => 'shop', 'insights' => $insights])->assertStatus(202);
        $this->sendWebhook('insights.ready', ['shopRef' => (string) $this->shop->id, 'kind' => 'market', 'insights' => $market])->assertStatus(202);

        Sanctum::actingAs($this->shop->owner);
        $this->getJson('/api/v1/results', ['Accept-Language' => 'mr'])
            ->assertOk()
            ->assertJsonPath('ai_insights.shop.headline', 'संध्याकाळ सर्वोत्तम')
            ->assertJsonPath('ai_insights.shop.items.0.title', 'संध्याकाळी 7 वाजता पोस्ट करा')
            ->assertJsonPath('ai_insights.shop.items.0.trend', 'up')
            ->assertJsonPath('ai_insights.market.items.0.title', 'Sweets demand rises before Diwali')
            ->assertJsonPath('ai_insights.market.items.0.sources', [['url' => 'https://example.com/report', 'title' => 'Report']]);
        $this->assertSame(2, $this->shop->feed()->where('kind', 'insight')->count());
    }

    public function test_events_updated_pulls_the_events_into_occasions(): void
    {
        $this->configureBackend();
        Http::fake([self::BACKEND.'/api/v1/events*' => Http::response(['data' => [
            ['slug' => 'ganesh-chaturthi', 'name' => 'Ganesh Chaturthi', 'nameHi' => 'गणेश चतुर्थी', 'nameMr' => 'गणेश चतुर्थी', 'kind' => 'festival', 'region' => 'maharashtra', 'startsOn' => '2027-09-04', 'endsOn' => '2027-09-14', 'weights' => ['sweets' => 1, 'mobile_shop' => 0.5]],
        ]])]);

        $this->sendWebhook('events.updated', ['from' => '2027-01-01', 'to' => '2027-12-31', 'count' => 1])->assertStatus(202);

        $occasion = Occasion::query()->where('slug', 'ganesh-chaturthi')->sole();
        $this->assertSame(['mobile' => 0.5, 'sweets' => 1], $occasion->weights);
    }
}
