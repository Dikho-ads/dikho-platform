<?php

namespace App\Console\Commands;

use App\Exceptions\DikhoBackendException;
use App\Services\DikhoBackend;
use App\Services\OccasionSync;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('dikho:sync-occasions')]
#[Description('Copy approved events from dikho-backend into occasions')]
class SyncOccasionsCommand extends Command
{
    public function handle(DikhoBackend $backend, OccasionSync $sync): int
    {
        if (! $backend->isConfigured()) {
            $this->components->info('dikho-backend is not configured; nothing to sync.');

            return self::SUCCESS;
        }

        try {
            $count = $sync->sync();
        } catch (DikhoBackendException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->components->info("{$count} occasions synced.");

        return self::SUCCESS;
    }
}
