<?php

namespace App\Jobs;

use App\Models\Shop;
use App\Services\BackendMapping;
use App\Services\DikhoBackend;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Sends the shop's details to dikho-backend (PUT /shops/{id}). Several saves in a row send once.
 */
class SyncShopToBackend implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [10, 60, 300, 900];

    public bool $deleteWhenMissingModels = true;

    public int $uniqueFor = 600;

    public function __construct(public Shop $shop) {}

    public static function dispatchFor(Shop $shop): void
    {
        if (app(DikhoBackend::class)->isConfigured()) {
            self::dispatch($shop)->afterCommit();
        }
    }

    public function uniqueId(): string
    {
        return (string) $this->shop->id;
    }

    public function handle(DikhoBackend $backend): void
    {
        if (! $backend->isConfigured()) {
            return;
        }

        $this->shop->refresh()->load('products');
        $backend->upsertShop((string) $this->shop->id, BackendMapping::shop($this->shop));
    }
}
