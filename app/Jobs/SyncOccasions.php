<?php

namespace App\Jobs;

use App\Services\DikhoBackend;
use App\Services\OccasionSync;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncOccasions implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public int $uniqueFor = 600;

    public function handle(DikhoBackend $backend, OccasionSync $sync): void
    {
        if ($backend->isConfigured()) {
            $sync->sync();
        }
    }
}
