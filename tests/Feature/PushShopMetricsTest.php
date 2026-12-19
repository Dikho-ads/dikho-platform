<?php

namespace Tests\Feature;

use App\Jobs\PushShopMetrics;
use App\Jobs\SyncShopToBackend;
use App\Models\ContentItem;
use App\Models\Shop;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\UsesDikhoBackend;
use Tests\TestCase;

class PushShopMetricsTest extends TestCase
{
    use RefreshDatabase;
    use UsesDikhoBackend;

    public function test_pushes_the_last_seven_full_days_with_top_content(): void
    {
        $this->travelTo('2026-12-10 02:00:00');
        $this->seed(PackageSeeder::class);
        $shop = Shop::factory()->ready()->create();
        $shop->dailyMetrics()->create(['date' => '2026-12-08', 'channel' => 'instagram', 'views' => 120, 'chats' => 6, 'calls' => 2]);
        $shop->dailyMetrics()->create(['date' => '2026-12-10', 'channel' => 'instagram', 'views' => 999, 'chats' => 99]);
        $post = ContentItem::factory()->for($shop)->create(['type' => 'post', 'status' => 'posted', 'posted_at' => '2026-12-08 19:00:00', 'views' => 120, 'chats' => 6, 'design_creative_id' => 'cr_1']);
        $this->configureBackend();
        Http::fake([self::BACKEND."/api/v1/shops/{$shop->id}/metrics" => Http::response([], 202)]);

        PushShopMetrics::dispatchSync($shop);

        Http::assertSent(fn (Request $request): bool => $request['from'] === '2026-12-03'
            && $request['to'] === '2026-12-09'
            && $request['totals']['chats'] === 6
            && count($request['perDay']) === 7
            && $request['topContent'] === [['externalRef' => "content:{$post->id}", 'creativeId' => 'cr_1', 'title' => $post->title, 'type' => 'post', 'views' => 120, 'chats' => 6, 'calls' => 0, 'qrScans' => 0]]);
    }

    public function test_a_quiet_week_is_not_pushed(): void
    {
        $this->seed(PackageSeeder::class);
        $shop = Shop::factory()->ready()->create();
        $this->configureBackend();
        Http::fake([]);

        PushShopMetrics::dispatchSync($shop);

        Http::assertNothingSent();
    }

    public function test_the_command_queues_only_shops_that_finished_setup(): void
    {
        $this->seed(PackageSeeder::class);
        $ready = Shop::factory()->ready()->create();
        Shop::factory()->create();
        $this->configureBackend();
        Queue::fake([PushShopMetrics::class, SyncShopToBackend::class]);

        $this->artisan('dikho:push-metrics')->assertSuccessful();

        Queue::assertPushed(PushShopMetrics::class, 1);
        Queue::assertPushed(SyncShopToBackend::class, 1);
        Queue::assertPushed(SyncShopToBackend::class, fn (SyncShopToBackend $job): bool => $job->shop->is($ready));
        Queue::assertPushed(PushShopMetrics::class, fn (PushShopMetrics $job): bool => $job->shop->is($ready));
    }
}
