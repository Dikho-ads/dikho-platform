<?php

namespace App\Jobs;

use App\Models\Shop;
use App\Services\ConsentText;
use App\Services\DikhoBackend;
use App\Services\StarterSite;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Asks dikho-backend's AI for website text written for this shop and merges it into the fields
 * that still hold starter copy. Text the owner edited is never touched; when the AI is
 * unavailable the starter copy simply stays.
 */
class GenerateSiteCopy implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 60;

    public int $uniqueFor = 300;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Shop $shop) {}

    /**
     * Queues the job; with the sync queue (local and tests) it runs after the response so a slow AI
     * call never holds up the request. Does nothing when dikho-backend is not configured.
     */
    public static function dispatchFor(Shop $shop): void
    {
        if (! app(DikhoBackend::class)->isConfigured()) {
            return;
        }

        if (config('queue.default') === 'sync') {
            self::dispatch($shop)->afterResponse();
        } else {
            self::dispatch($shop)->afterCommit();
        }
    }

    public function uniqueId(): string
    {
        return (string) $this->shop->id;
    }

    public function handle(DikhoBackend $backend, StarterSite $starter): void
    {
        $shop = $this->shop->refresh();
        if (! $backend->isConfigured() || ! $starter->hasStarterFields($shop)) {
            return;
        }

        $site = $shop->site ?? [];
        $about = in_array('about', $site['_starter'] ?? [], true) ? null : ($site['about'] ?? null);
        $copy = $backend->siteCopy([
            'name' => $shop->name,
            'city' => $shop->city,
            'area' => $shop->area,
            'since_year' => $shop->since_year,
            'about' => $about,
            'products' => $shop->products()->orderBy('sort')->limit(60)->pluck('name')->all(),
        ], $shop->business_type ?: 'other', ConsentText::language($shop));

        if ($copy !== null) {
            $starter->applyCopy($shop->refresh(), $copy);
        }
    }
}
