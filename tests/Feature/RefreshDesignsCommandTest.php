<?php

namespace Tests\Feature;

use App\Models\ContentItem;
use App\Models\Shop;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\UsesDikhoBackend;
use Tests\TestCase;

class RefreshDesignsCommandTest extends TestCase
{
    use RefreshDatabase;
    use UsesDikhoBackend;

    public function test_a_design_whose_webhook_never_came_is_fetched_and_applied(): void
    {
        Storage::fake('public');
        $this->seed(PackageSeeder::class);
        $item = ContentItem::factory()->for(Shop::factory()->ready())->create(['type' => 'post', 'design_status' => 'making', 'design_creative_id' => 'cr_1', 'design_meta' => ['requested_at' => now()->toIso8601String()]]);
        $fresh = ContentItem::factory()->for($item->shop)->create(['type' => 'post', 'design_status' => 'making', 'design_creative_id' => 'cr_2']);
        $this->travel(2)->minutes();
        $fresh->touch();
        $this->configureBackend();
        Http::fake([self::BACKEND.'/api/v1/creatives/cr_1' => Http::response(['creative' => $this->doneCreative('cr_1')])]);
        $this->fakeImage('cr_1');

        $this->artisan('dikho:refresh-designs')->assertSuccessful();

        $this->assertSame('ready', $item->refresh()->design_status);
        $this->assertSame('making', $fresh->refresh()->design_status);
    }

    public function test_a_design_making_for_more_than_thirty_minutes_is_marked_failed(): void
    {
        $this->seed(PackageSeeder::class);
        $item = ContentItem::factory()->for(Shop::factory()->ready())->create(['type' => 'post', 'design_status' => 'making', 'design_creative_id' => 'cr_3', 'design_meta' => ['requested_at' => now()->toIso8601String()]]);
        $this->travel(31)->minutes();
        $this->configureBackend();
        Http::fake([self::BACKEND.'/api/v1/creatives/cr_3' => Http::response(['creative' => ['id' => 'cr_3', 'status' => 'running']])]);

        $this->artisan('dikho:refresh-designs')->assertSuccessful();

        $this->assertSame('failed', $item->refresh()->design_status);
    }
}
