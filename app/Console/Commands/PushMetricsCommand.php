<?php

namespace App\Console\Commands;

use App\Jobs\PushShopMetrics;
use App\Jobs\SyncShopToBackend;
use App\Models\Shop;
use App\Services\DikhoBackend;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;

#[Signature('dikho:push-metrics')]
#[Description('Queue last week’s results of every ready shop for dikho-backend')]
class PushMetricsCommand extends Command
{
    public function handle(DikhoBackend $backend): int
    {
        if (! $backend->isConfigured()) {
            $this->components->info('dikho-backend is not configured; nothing to push.');

            return self::SUCCESS;
        }

        $queued = 0;
        Shop::query()->whereNotNull('setup_completed_at')->chunkById(200, function (Collection $shops) use (&$queued): void {
            foreach ($shops as $shop) {
                PushShopMetrics::dispatch($shop);
                // Customer counts change every day; the backend's shop context should follow.
                SyncShopToBackend::dispatchFor($shop);
                $queued++;
            }
        });

        $this->components->info("{$queued} shops queued.");

        return self::SUCCESS;
    }
}
