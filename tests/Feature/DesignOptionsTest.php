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

class DesignOptionsTest extends TestCase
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
     * A finished creative with three designs as dikho-backend sends it: the chosen one in "design", the others in
     * "options" (the backend swaps them when another is selected).
     *
     * @return array<string, mixed>
     */
    private function creativeWithOptions(string $chosen = 'd_2'): array
    {
        $design = fn (string $id): array => [
            'designId' => $id, 'revision' => 1, 'imageUrl' => self::BACKEND."/storage/creatives/cr_1-{$id}.png", 'width' => 1080, 'height' => 1350,
            'template' => ['id' => "t-{$id}", 'title' => "Template {$id}", 'version' => 1], 'qa' => ['score' => ['d_1' => 7, 'd_2' => 9, 'd_3' => 8][$id], 'verdict' => 'ok'], 'credits' => [], 'needsPhoto' => [],
        ];
        $creative = $this->doneCreative('cr_1', 1);
        $creative['design'] = $design($chosen);
        $creative['options'] = array_values(array_map($design, array_diff(['d_3', 'd_1', 'd_2'], [$chosen])));

        return $creative;
    }

    private function fakeOptionImages(): void
    {
        Http::fake([self::BACKEND.'/storage/creatives/*' => Http::response('PNGDATA', 200, ['Content-Type' => 'image/png'])]);
    }

    public function test_a_design_request_asks_for_three_options_and_carries_only_the_shops_own_photos(): void
    {
        $mine = $this->shop->media()->create(['kind' => 'photo', 'path' => 'media/mine.jpg']);
        $logo = $this->shop->media()->create(['kind' => 'logo', 'path' => 'media/logo.png']);
        $other = Shop::factory()->ready()->create()->media()->create(['kind' => 'photo', 'path' => 'media/theirs.jpg']);
        $item = ContentItem::factory()->for($this->shop)->create(['type' => 'post']);
        Http::fake([self::BACKEND.'/api/v1/creatives' => Http::response(['creative' => ['id' => 'cr_1', 'status' => 'queued']], 202)]);

        $this->postJson("/api/v1/content/{$item->id}/design", ['photo_ids' => [$mine->id, $logo->id, $other->id]])->assertStatus(202);

        Http::assertSent(fn (Request $request): bool => $request['variants'] === 1
            && $request['postCopyLater'] === true
            && $request['photos'] === [Storage::disk('public')->url('media/mine.jpg')]);
        $this->assertSame([$mine->id], $item->refresh()->design_meta['photo_ids']);
    }

    public function test_a_request_without_chosen_photos_sends_none_and_keeps_an_earlier_choice(): void
    {
        $mine = $this->shop->media()->create(['kind' => 'product', 'path' => 'media/shoe.jpg']);
        $item = ContentItem::factory()->for($this->shop)->create(['type' => 'post', 'design_meta' => ['photo_ids' => [$mine->id]]]);
        Http::fake([self::BACKEND.'/api/v1/creatives' => Http::response(['creative' => ['id' => 'cr_1', 'status' => 'queued']], 202)]);

        $this->postJson("/api/v1/content/{$item->id}/design")->assertStatus(202);
        Http::assertSent(fn (Request $request): bool => $request['photos'] === [Storage::disk('public')->url('media/shoe.jpg')]);

        $this->postJson("/api/v1/content/{$item->id}/design", ['photo_ids' => []])->assertStatus(409);
        $item->refresh()->forceFill(['design_status' => null])->save();
        $this->postJson("/api/v1/content/{$item->id}/design", ['photo_ids' => []])->assertStatus(202);
        Http::assertSent(fn (Request $request): bool => ! isset($request['photos']) && $request->url() === self::BACKEND.'/api/v1/creatives');
    }

    public function test_every_option_is_kept_and_shown_with_the_chosen_one_marked(): void
    {
        $item = ContentItem::factory()->for($this->shop)->create(['type' => 'post', 'design_status' => 'making', 'design_creative_id' => 'cr_1']);
        $this->fakeOptionImages();

        $this->sendWebhook('creative.updated', ['creative' => $this->creativeWithOptions()])->assertStatus(202);

        $item->refresh();
        $this->assertSame(3, $item->design_meta['options']);
        $this->assertSame('d_2', $item->design_meta['design_id']);
        $this->assertCount(3, $item->design_meta['choices']);
        foreach ($item->design_meta['choices'] as $choice) {
            Storage::disk('public')->assertExists($choice['path']);
        }

        $choices = $this->getJson("/api/v1/content/{$item->id}")->assertOk()->json('data.design.meta.choices');
        $this->assertSame(['d_1', 'd_2', 'd_3'], array_column($choices, 'id'));
        $this->assertSame([false, true, false], array_column($choices, 'selected'));
        $this->assertSame([7, 9, 8], array_column($choices, 'score'));
        $this->assertSame('Template d_1', $choices[0]['template']);
        $this->assertArrayNotHasKey('path', $choices[0]);
        $this->assertSame($choices[1]['url'], $this->getJson("/api/v1/content/{$item->id}")->json('data.design.url'));
    }

    public function test_choosing_another_option_switches_the_design_and_cleans_up_nothing_in_use(): void
    {
        $item = ContentItem::factory()->for($this->shop)->create(['type' => 'post', 'design_status' => 'making', 'design_creative_id' => 'cr_1']);
        $this->fakeOptionImages();
        $this->sendWebhook('creative.updated', ['creative' => $this->creativeWithOptions()])->assertStatus(202);
        $paths = array_column($item->refresh()->design_meta['choices'], 'path');
        $feedBefore = $this->shop->feed()->count();
        Http::fake([
            self::BACKEND.'/api/v1/creatives/cr_1/select' => Http::response(['creative' => $this->creativeWithOptions('d_3')], 200),
            self::BACKEND.'/storage/creatives/*' => Http::response('PNGDATA', 200, ['Content-Type' => 'image/png']),
        ]);

        $this->postJson("/api/v1/content/{$item->id}/design/select", ['design_id' => 'd_3'])
            ->assertOk()
            ->assertJsonPath('item.design.status', 'ready')
            ->assertJsonPath('item.design.meta.choices.2.selected', true)
            ->assertJsonPath('item.design.meta.choices.1.selected', false);

        Http::assertSent(fn (Request $request): bool => $request->url() === self::BACKEND.'/api/v1/creatives/cr_1/select' && $request['designId'] === 'd_3');
        $this->assertSame($paths[2], $item->refresh()->design_path);
        foreach ($paths as $path) {
            Storage::disk('public')->assertExists($path);
        }
        $this->assertSame($feedBefore, $this->shop->feed()->count(), 'choosing is not a new design, so no new notification');
    }

    public function test_an_unknown_option_or_a_piece_without_a_design_cannot_be_chosen(): void
    {
        $item = ContentItem::factory()->for($this->shop)->create(['type' => 'post', 'design_status' => 'making', 'design_creative_id' => 'cr_1']);
        $this->fakeOptionImages();
        $this->postJson("/api/v1/content/{$item->id}/design/select", ['design_id' => 'd_1'])->assertUnprocessable();

        $this->sendWebhook('creative.updated', ['creative' => $this->creativeWithOptions()])->assertStatus(202);
        $this->postJson("/api/v1/content/{$item->id}/design/select", ['design_id' => 'd_99'])->assertUnprocessable();
        $this->postJson("/api/v1/content/{$item->id}/design/select", [])->assertUnprocessable();

        $theirs = ContentItem::factory()->for(Shop::factory()->ready()->create())->create(['type' => 'post']);
        $this->postJson("/api/v1/content/{$theirs->id}/design/select", ['design_id' => 'd_1'])->assertNotFound();
    }

    public function test_a_single_design_has_no_choices_and_an_option_that_cannot_be_fetched_is_left_out(): void
    {
        $item = ContentItem::factory()->for($this->shop)->create(['type' => 'post', 'design_status' => 'making', 'design_creative_id' => 'cr_1']);
        $this->fakeImage('cr_1', 1);
        $this->sendWebhook('creative.updated', ['creative' => $this->doneCreative('cr_1', 1)])->assertStatus(202);
        $this->assertSame([], $item->refresh()->design_meta['choices']);
        $this->assertSame("designs/{$this->shop->id}/{$item->id}-cr_1-1.png", $item->design_path);

        Http::fake([
            self::BACKEND.'/storage/creatives/cr_1-d_2.png' => Http::response('PNGDATA', 200, ['Content-Type' => 'image/png']),
            self::BACKEND.'/storage/creatives/cr_1-d_1.png' => Http::response('gone', 404),
            // the download then tries the same file through the backend's files route: gone there too
            self::BACKEND.'/api/v1/files/creatives/cr_1-d_1.png' => Http::response('gone', 404),
            self::BACKEND.'/storage/creatives/cr_1-d_3.png' => Http::response('PNGDATA', 200, ['Content-Type' => 'image/png']),
        ]);
        $this->sendWebhook('creative.updated', ['creative' => $this->creativeWithOptions()])->assertStatus(202);

        $this->assertSame(['d_2', 'd_3'], array_column($item->refresh()->design_meta['choices'], 'id'));
        $this->assertSame('ready', $item->design_status);
    }
}
