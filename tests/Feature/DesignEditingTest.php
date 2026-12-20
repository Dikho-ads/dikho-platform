<?php

namespace Tests\Feature;

use App\Models\ContentItem;
use App\Models\Shop;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\UsesDikhoBackend;
use Tests\TestCase;

/**
 * Posts on Creative Studio: the owner edits the finished design by hand (no AI), puts the post's words on it, goes
 * back to an earlier version and tries other looks; AI requests per post are capped.
 */
class DesignEditingTest extends TestCase
{
    use RefreshDatabase;
    use UsesDikhoBackend;

    private Shop $shop;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
        Storage::fake('public');
        $this->shop = Shop::factory()->ready()->create();
        Sanctum::actingAs($this->shop->owner);
        $this->configureBackend();
        // Creating another shop in a test syncs it to the backend; that is not what these tests are about.
        Http::fake([self::BACKEND.'/api/v1/shops/*' => Http::response(['shop' => []], 200)]);
    }

    /**
     * A piece whose design (cr_1, revision 1) arrived through the webhook, as in real use.
     */
    private function designedItem(array $attributes = []): ContentItem
    {
        $item = ContentItem::factory()->for($this->shop)->create(['type' => 'post', 'design_status' => 'making', 'design_creative_id' => 'cr_1', ...$attributes]);
        $this->fakeImage('cr_1', 1);
        $this->sendWebhook('creative.updated', ['creative' => $this->doneCreative('cr_1', 1)])->assertStatus(202);

        return $item->refresh();
    }

    /**
     * @return array<string, mixed>
     */
    private function fields(): array
    {
        return ['fields' => [
            'designId' => 'd_1', 'revision' => 1, 'language' => 'en',
            'template' => ['id' => 'diwali-sale', 'title' => 'Diwali sale', 'version' => 2, 'format' => 'portrait_4_5', 'size' => ['width' => 1080, 'height' => 1350]],
            'fields' => [
                ['slot' => 'title', 'type' => 'text', 'role' => 'headline', 'required' => true, 'visible' => true, 'editable' => true, 'text' => 'Diwali sale'],
                ['slot' => 'photo', 'type' => 'image', 'role' => 'product_photo', 'required' => false, 'visible' => true, 'editable' => true, 'photo' => 'stock'],
                ['slot' => 'offer', 'type' => 'text', 'role' => 'offer_details', 'required' => false, 'visible' => true, 'editable' => true, 'text' => '20% off'],
                ['slot' => 'button', 'type' => 'text', 'role' => 'cta', 'required' => false, 'visible' => false, 'editable' => true, 'text' => 'Call now'],
            ],
        ]];
    }

    public function test_fields_come_from_the_backend_with_text_that_was_too_long_marked(): void
    {
        $item = $this->designedItem();
        $item->forceFill(['design_meta' => [...$item->design_meta, 'too_long' => ['offer']]])->save();
        Http::fake([self::BACKEND.'/api/v1/creatives/cr_1/fields' => Http::response($this->fields())]);

        $this->getJson("/api/v1/content/{$item->id}/design/fields")
            ->assertOk()
            ->assertJsonPath('data.template.title', 'Diwali sale')
            ->assertJsonPath('data.fields.0.slot', 'title')
            ->assertJsonPath('data.fields.0.too_long', false)
            ->assertJsonPath('data.fields.2.too_long', true);
    }

    public function test_the_owner_changes_texts_and_puts_a_shop_photo_in_a_slot_without_using_ai(): void
    {
        $item = $this->designedItem();
        $mine = $this->shop->media()->create(['kind' => 'photo', 'path' => 'media/shop.jpg']);
        $theirs = Shop::factory()->create()->media()->create(['kind' => 'photo', 'path' => 'media/other.jpg']);
        Http::fake([
            self::BACKEND.'/api/v1/shops/*' => Http::response(['shop' => []]),
            self::BACKEND.'/api/v1/creatives/cr_1/change' => Http::response(['creative' => ['id' => 'cr_1', 'status' => 'queued']], 202),
        ]);

        $this->postJson("/api/v1/content/{$item->id}/design/change", [
            'texts' => ['title' => 'Diwali offer ₹499', 'offer' => ''],
            'visible' => ['button' => true],
            'photo_ids' => ['photo' => $mine->id, 'logo' => $theirs->id],
        ])->assertStatus(202)->assertJsonPath('item.design.status', 'making')->assertJsonPath('item.design.meta.pending', 'own');

        Http::assertSent(fn (Request $request): bool => $request->url() === self::BACKEND.'/api/v1/creatives/cr_1/change'
            && $request['texts'] === ['title' => 'Diwali offer ₹499', 'offer' => '']
            && $request['visible'] === ['button' => true]
            && $request['photos'] === ['photo' => Storage::disk('public')->url('media/shop.jpg')]);
        $this->assertSame(0, (int) ($item->refresh()->design_meta['ai_requests'] ?? 0), 'own edits are not AI requests');
    }

    public function test_bad_changes_are_refused(): void
    {
        $item = $this->designedItem();

        $this->postJson("/api/v1/content/{$item->id}/design/change", [])->assertUnprocessable();
        $this->postJson("/api/v1/content/{$item->id}/design/change", ['texts' => ['bad slot!' => 'x']])->assertUnprocessable();
        $this->postJson("/api/v1/content/{$item->id}/design/change", ['texts' => ['A', 'B']])->assertUnprocessable();

        $fresh = ContentItem::factory()->for($this->shop)->create(['type' => 'post']);
        $this->postJson("/api/v1/content/{$fresh->id}/design/change", ['texts' => ['title' => 'x']])->assertUnprocessable();

        $item->forceFill(['design_status' => 'making', 'design_meta' => [...$item->design_meta, 'requested_at' => now()->toIso8601String()]])->save();
        $this->postJson("/api/v1/content/{$item->id}/design/change", ['texts' => ['title' => 'x']])->assertStatus(409);
    }

    public function test_an_own_edit_keeps_the_version_before_it_and_sends_no_feed_notice(): void
    {
        $item = $this->designedItem();
        $first = $item->design_path;
        $feed = $this->shop->feed()->count();
        Http::fake([self::BACKEND.'/api/v1/creatives/cr_1/change' => Http::response(['creative' => ['id' => 'cr_1', 'status' => 'queued']], 202)]);
        $this->postJson("/api/v1/content/{$item->id}/design/change", ['texts' => ['title' => 'New']])->assertStatus(202);
        $this->fakeImage('cr_1', 2);

        $this->sendWebhook('creative.updated', ['creative' => $this->doneCreative('cr_1', 2, ['runs' => [['id' => 'run_2', 'kind' => 'manual', 'status' => 'done']]])])->assertStatus(202);

        $item->refresh();
        $this->assertSame('ready', $item->design_status);
        $this->assertSame('own', $item->design_meta['version_kind']);
        $this->assertSame($feed, $this->shop->feed()->count());
        Storage::disk('public')->assertExists($first);
        Storage::disk('public')->assertExists($item->design_path);
        $this->getJson("/api/v1/content/{$item->id}")
            ->assertJsonPath('data.design.meta.history.0.revision', 1)
            ->assertJsonPath('data.design.meta.history.0.kind', 'make')
            ->assertJsonPath('data.design.meta.history.0.url', '/storage/'.$first);
    }

    public function test_going_back_restores_a_kept_version_and_a_new_design_starts_a_new_history(): void
    {
        $item = $this->designedItem();
        Http::fake([self::BACKEND.'/api/v1/creatives/cr_1/change' => Http::response(['creative' => ['id' => 'cr_1', 'status' => 'queued']], 202)]);
        $this->postJson("/api/v1/content/{$item->id}/design/change", ['texts' => ['title' => 'New']])->assertStatus(202);
        $this->fakeImage('cr_1', 2);
        $this->sendWebhook('creative.updated', ['creative' => $this->doneCreative('cr_1', 2)])->assertStatus(202);

        $this->postJson("/api/v1/content/{$item->id}/design/restore", ['revision' => 7])->assertUnprocessable();
        $this->postJson("/api/v1/content/{$item->id}/design/restore", ['revision' => 1])
            ->assertStatus(202)
            ->assertJsonPath('item.design.meta.pending', 'restore');
        Http::assertSent(fn (Request $request): bool => $request->url() === self::BACKEND.'/api/v1/creatives/cr_1/change' && $request['restore'] === 1);

        $this->fakeImage('cr_1', 3);
        $this->sendWebhook('creative.updated', ['creative' => $this->doneCreative('cr_1', 3)])->assertStatus(202);
        $this->assertSame([2, 1], array_column($item->refresh()->design_meta['history'], 'revision'));
        $this->assertSame('restore', $item->design_meta['version_kind']);

        // A brand-new design (another creative) has no earlier versions to go back to; the old pictures are removed.
        $old = array_column($item->design_meta['history'], 'path');
        $item->forceFill(['design_status' => 'making', 'design_creative_id' => 'cr_2'])->save();
        $this->fakeImage('cr_2', 1);
        $this->sendWebhook('creative.updated', ['creative' => $this->doneCreative('cr_2', 1)])->assertStatus(202);
        $this->assertSame([], $item->refresh()->design_meta['history']);
        foreach ($old as $path) {
            Storage::disk('public')->assertMissing($path);
        }
    }

    public function test_a_change_that_fails_keeps_the_picture_and_says_so(): void
    {
        $item = $this->designedItem();
        $path = $item->design_path;
        Http::fake([self::BACKEND.'/api/v1/creatives/cr_1/change' => Http::response(['creative' => ['id' => 'cr_1', 'status' => 'queued']], 202)]);
        $this->postJson("/api/v1/content/{$item->id}/design/change", ['texts' => ['title' => 'New']])->assertStatus(202);

        $this->sendWebhook('creative.updated', ['creative' => $this->doneCreative('cr_1', 1, [
            'error' => 'CanvaToHTML: down', 'runs' => [['id' => 'run_1', 'kind' => 'generate', 'status' => 'done'], ['id' => 'run_2', 'kind' => 'manual', 'status' => 'failed']],
        ])])->assertStatus(202);

        $item->refresh();
        $this->assertSame('ready', $item->design_status);
        $this->assertSame($path, $item->design_path);
        $this->assertTrue($item->design_meta['change_failed']);
        $this->assertNull($item->design_meta['pending']);
    }

    public function test_the_posts_words_go_on_the_design_where_it_has_a_place_for_them(): void
    {
        $item = $this->designedItem(['hook' => 'Diwali sale', 'subline' => 'Flat 30% off', 'cta' => 'WhatsApp us', 'terms' => 'Till Sunday']);
        Http::fake([
            self::BACKEND.'/api/v1/creatives/cr_1/fields' => Http::response($this->fields()),
            self::BACKEND.'/api/v1/creatives/cr_1/change' => Http::response(['creative' => ['id' => 'cr_1', 'status' => 'queued']], 202),
        ]);

        $this->postJson("/api/v1/content/{$item->id}/design/words")->assertStatus(202)->assertJsonPath('item.design.status', 'making');

        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/change')
            && $request['texts'] === ['offer' => 'Flat 30% off', 'button' => 'WhatsApp us']);
    }

    public function test_words_already_on_the_design_change_nothing(): void
    {
        $item = $this->designedItem(['hook' => 'Diwali sale', 'subline' => '20% off', 'cta' => null, 'terms' => null]);
        Http::fake([self::BACKEND.'/api/v1/creatives/cr_1/fields' => Http::response($this->fields())]);

        $this->postJson("/api/v1/content/{$item->id}/design/words")->assertOk()->assertJsonPath('changed', false)->assertJsonPath('item.design.status', 'ready');
        Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '/change'));
    }

    public function test_other_looks_come_with_previews_on_our_disk_and_making_one_uses_that_template(): void
    {
        $item = $this->designedItem();
        Http::fake([
            self::BACKEND.'/api/v1/creatives/cr_1/looks*' => Http::response(['data' => [
                ['id' => 'tpl-b', 'title' => 'Bright offer', 'previewUrl' => 'http://elsewhere.test/x.png'],
                ['id' => '../etc', 'title' => 'Bad id'],
                ['id' => 'tpl-gone', 'title' => 'No preview'],
            ]]),
            self::BACKEND.'/api/v1/templates/tpl-b/preview' => Http::response('PNGDATA', 200, ['Content-Type' => 'image/png']),
            self::BACKEND.'/api/v1/templates/tpl-gone/preview' => Http::response('', 404),
            self::BACKEND.'/api/v1/creatives' => Http::response(['creative' => ['id' => 'cr_9', 'status' => 'queued']], 202),
        ]);

        $this->getJson("/api/v1/content/{$item->id}/design/looks")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0', ['id' => 'tpl-b', 'title' => 'Bright offer', 'url' => "/api/content/{$item->id}/design/template/tpl-b"]);
        Storage::disk('public')->assertExists('looks/tpl-b.png');

        $this->postJson("/api/v1/content/{$item->id}/design/look", ['template_id' => 'tpl-b'])
            ->assertStatus(202)
            ->assertJsonPath('item.design.meta.pending', 'look');
        Http::assertSent(fn (Request $request): bool => $request->url() === self::BACKEND.'/api/v1/creatives' && $request['templateId'] === 'tpl-b' && $request['variants'] === 1);
        $this->assertSame('cr_9', $item->refresh()->design_creative_id);
        $this->assertSame(1, $item->design_meta['ai_requests']);

        $this->postJson("/api/v1/content/{$item->id}/design/look", ['template_id' => '../x'])->assertUnprocessable();
    }

    public function test_progress_tells_the_stage_and_the_design_being_made(): void
    {
        $item = ContentItem::factory()->for($this->shop)->create(['type' => 'post', 'design_status' => 'making', 'design_creative_id' => 'cr_1', 'design_meta' => ['pending' => 'make']]);
        Http::fake([
            self::BACKEND.'/api/v1/creatives/cr_1' => Http::sequence()
                ->push(['creative' => ['id' => 'cr_1', 'status' => 'running', 'step' => 'search']])
                ->push(['creative' => ['id' => 'cr_1', 'status' => 'running', 'step' => 'write@tpl-x']])
                ->push($this->doneCreativeResponse()),
            self::BACKEND.'/api/v1/templates/tpl-x/preview' => Http::response('PNGDATA', 200, ['Content-Type' => 'image/png']),
            self::BACKEND.'/storage/creatives/*' => Http::response('PNGDATA', 200, ['Content-Type' => 'image/png']),
        ]);

        $this->getJson("/api/v1/content/{$item->id}/design/progress")->assertOk()->assertJsonPath('data.stage', 'choosing')->assertJsonPath('data.template', null)->assertJsonPath('item', null);
        $this->getJson("/api/v1/content/{$item->id}/design/progress")
            ->assertOk()
            ->assertJsonPath('data.stage', 'writing')
            ->assertJsonPath('data.template', ['id' => 'tpl-x', 'url' => "/api/content/{$item->id}/design/template/tpl-x"]);
        $this->getJson("/api/v1/content/{$item->id}/design/progress")
            ->assertOk()
            ->assertJsonPath('data.status', 'ready')
            ->assertJsonPath('data.stage', 'done')
            ->assertJsonPath('item.design.status', 'ready');
        $this->assertSame('ready', $item->refresh()->design_status);
    }

    public function test_progress_stays_calm_when_the_backend_does_not_answer_and_gives_up_in_the_end(): void
    {
        $item = ContentItem::factory()->for($this->shop)->create(['type' => 'post', 'design_status' => 'making', 'design_creative_id' => 'cr_1',
            'design_meta' => ['pending' => 'make', 'requested_at' => now()->toIso8601String()]]);
        Http::fake([self::BACKEND.'/api/v1/creatives/cr_1' => Http::sequence()
            ->push(['creative' => ['id' => 'cr_1', 'status' => 'running', 'step' => 'search']])
            ->push(['message' => 'down'], 502)
            ->push(['message' => 'down'], 502)]);

        $this->getJson("/api/v1/content/{$item->id}/design/progress")->assertOk()->assertJsonPath('data.stage', 'choosing');
        $this->getJson("/api/v1/content/{$item->id}/design/progress")
            ->assertOk()
            ->assertJsonPath('data.unreachable', true)
            ->assertJsonPath('data.stage', 'choosing')
            ->assertJsonPath('data.retry_after', 10);
        $this->assertSame('making', $item->refresh()->design_status);

        $this->travel(21)->minutes();
        $this->getJson("/api/v1/content/{$item->id}/design/progress")->assertOk()->assertJsonPath('data.status', 'failed');
        $this->assertSame('failed', $item->refresh()->design_status);
    }

    public function test_a_caption_that_arrives_after_the_design_is_added_to_the_post(): void
    {
        $item = ContentItem::factory()->for($this->shop)->create(['type' => 'post', 'design_status' => 'making', 'design_creative_id' => 'cr_1']);
        $this->fakeImage('cr_1', 1);

        $this->sendWebhook('creative.updated', ['creative' => $this->doneCreative('cr_1', 1, ['postCopy' => null])])->assertStatus(202);
        $item->refresh();
        $this->assertSame('ready', $item->design_status);
        $this->assertNull($item->design_meta['post_copy']);

        $this->sendWebhook('creative.updated', ['creative' => $this->doneCreative('cr_1', 1)])->assertStatus(202);
        $item->refresh();
        $this->assertSame('ready', $item->design_status);
        $this->assertSame('Diwali offers are here!', $item->design_meta['post_copy']['caption']);
        $this->assertSame(1, $item->design_meta['revision']);
    }

    public function test_a_template_preview_is_served_through_the_api_and_only_to_the_owner(): void
    {
        $item = ContentItem::factory()->for($this->shop)->create(['type' => 'post']);
        Http::fake([self::BACKEND.'/api/v1/templates/tpl-x/preview' => Http::response('PNGDATA', 200, ['Content-Type' => 'image/png'])]);

        $this->get("/api/v1/content/{$item->id}/design/template/tpl-x")->assertOk()->assertHeader('Content-Type', 'image/png');
        Storage::disk('public')->assertExists('looks/tpl-x.png');

        Http::fake([self::BACKEND.'/api/v1/templates/tpl-gone/preview' => Http::response(['message' => 'missing'], 404)]);
        $this->get("/api/v1/content/{$item->id}/design/template/tpl-gone")->assertNotFound();

        $other = ContentItem::factory()->for(Shop::factory()->ready()->create())->create(['type' => 'post']);
        $this->get("/api/v1/content/{$other->id}/design/template/tpl-x")->assertNotFound();
    }

    /**
     * @return array<string, mixed>
     */
    private function doneCreativeResponse(): array
    {
        return ['creative' => $this->doneCreative('cr_1', 1)];
    }

    public function test_the_live_editor_link_and_taking_over_a_save(): void
    {
        $item = $this->designedItem();
        Http::fake([
            self::BACKEND.'/api/v1/creatives/cr_1/canvas' => Http::response(['canvas' => [
                'url' => 'http://studio.test/canvas/tok/', 'viewUrl' => 'http://studio.test/canvas/tok/?mode=view', 'editUrl' => 'http://studio.test/canvas/tok/?mode=edit',
                'origin' => 'http://studio.test', 'expiresAt' => '2030-01-01T00:00:00Z', 'designId' => 'd_1',
            ]]),
            self::BACKEND.'/api/v1/creatives/cr_1/sync' => Http::response(['creative' => ['id' => 'cr_1', 'status' => 'queued']], 202),
        ]);

        $this->postJson("/api/v1/content/{$item->id}/design/canvas")
            ->assertOk()
            ->assertJsonPath('data.editUrl', 'http://studio.test/canvas/tok/?mode=edit')
            ->assertJsonPath('data.origin', 'http://studio.test')
            ->assertJsonMissingPath('data.designId');

        // a save in the live editor makes no picture: the design is marked changed until the post is final
        $this->postJson("/api/v1/content/{$item->id}/design/sync")->assertStatus(202)->assertJsonPath('item.design.status', 'ready')->assertJsonPath('item.design.meta.stale', true);
        Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '/creatives/cr_1/sync'));
        $this->assertSame(0, (int) $item->refresh()->design_meta['ai_requests'], 'saving in the live editor is not an AI request');

        $fresh = ContentItem::factory()->for($this->shop)->create(['type' => 'post']);
        $this->postJson("/api/v1/content/{$fresh->id}/design/canvas")->assertUnprocessable();
    }

    public function test_owner_changes_are_drafts_and_the_picture_is_made_only_when_the_post_is_final(): void
    {
        $item = $this->designedItem();
        Http::fake([
            self::BACKEND.'/api/v1/creatives/cr_1/change' => Http::response(['creative' => [...$this->doneCreative('cr_1', 1), 'design' => [...$this->doneCreative('cr_1', 1)['design'], 'revision' => 2, 'stale' => true]]]),
            self::BACKEND.'/api/v1/creatives/cr_1/sync' => Http::response(['creative' => ['id' => 'cr_1', 'status' => 'queued']], 202),
        ]);

        $this->postJson("/api/v1/content/{$item->id}/design/change", ['texts' => ['title' => 'Diwali offer ₹499']])
            ->assertStatus(202)
            ->assertJsonPath('item.design.status', 'ready')
            ->assertJsonPath('item.design.meta.stale', true);
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/creatives/cr_1/change') && $request['draft'] === true);
        $this->assertSame(1, $item->refresh()->design_meta['revision'], 'the picture is still the old one');

        // nothing goes out with an old picture
        $this->postJson("/api/v1/content/{$item->id}/publish")->assertStatus(409)->assertJsonPath('code', 'design_not_final');
        $this->postJson("/api/v1/content/{$item->id}/schedule", ['scheduled_at' => now()->addDay()->toIso8601String()])->assertStatus(409);

        // the post is final: the picture is made
        $this->postJson("/api/v1/content/{$item->id}/design/finalize")->assertStatus(202)->assertJsonPath('item.design.status', 'making')->assertJsonPath('item.design.meta.pending', 'final');
        $this->fakeImage('cr_1', 2);
        $this->sendWebhook('creative.updated', ['creative' => $this->doneCreative('cr_1', 2)])->assertStatus(202);
        $item->refresh();
        $this->assertSame('ready', $item->design_status);
        $this->assertSame(2, $item->design_meta['revision']);
        $this->assertArrayNotHasKey('stale', $item->design_meta);

        // final already: nothing to do
        $this->postJson("/api/v1/content/{$item->id}/design/finalize")->assertStatus(202)->assertJsonPath('item.design.status', 'ready');
        $this->assertNotSame(409, $this->postJson("/api/v1/content/{$item->id}/publish")->status(), 'a final picture can go out');
    }

    public function test_ai_requests_per_post_are_capped_and_free_businesses_get_fewer(): void
    {
        config(['services.dikho_backend.ai_requests_per_post' => 2, 'services.dikho_backend.ai_requests_per_post_free' => 1]);
        $item = $this->designedItem();
        Http::fake([self::BACKEND.'/api/v1/creatives/cr_1/edit' => Http::response(['creative' => ['id' => 'cr_1', 'status' => 'queued']], 202)]);

        $this->postJson("/api/v1/content/{$item->id}/design/edit", ['instruction' => 'bigger headline'])->assertStatus(202)->assertJsonPath('item.design.meta.ai_left', 1);
        $item->refresh()->forceFill(['design_status' => 'ready'])->save();
        $this->postJson("/api/v1/content/{$item->id}/design/edit", ['instruction' => 'warmer colours'])->assertStatus(202)->assertJsonPath('item.design.meta.ai_left', 0);
        $item->refresh()->forceFill(['design_status' => 'ready'])->save();

        $this->postJson("/api/v1/content/{$item->id}/design/edit", ['instruction' => 'once more'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'design_limit');
        $this->postJson("/api/v1/content/{$item->id}/design")->assertUnprocessable()->assertJsonPath('code', 'design_limit');

        $this->shop->forceFill(['package_id' => 'shuruaat'])->save();
        $fresh = ContentItem::factory()->for($this->shop)->create(['type' => 'post', 'design_meta' => ['ai_requests' => 1]]);
        $this->postJson("/api/v1/content/{$fresh->id}/design")->assertUnprocessable()->assertJsonPath('code', 'design_limit');
    }
}
