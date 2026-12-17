<?php

namespace App\Jobs;

use App\Models\ContentItem;
use App\Models\Shop;
use App\Services\DikhoBackend;
use App\Services\Metrics;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * The last seven full days of results for one shop, for dikho-backend's shop insights and
 * template performance. Shops with nothing to report are skipped (no AI spend on empty weeks).
 */
class PushShopMetrics implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 600];

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Shop $shop) {}

    public function handle(DikhoBackend $backend, Metrics $metrics): void
    {
        $payload = $this->payload($metrics, CarbonImmutable::yesterday());
        if ($payload !== null && $backend->isConfigured()) {
            $backend->pushMetrics((string) $this->shop->id, $payload);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function payload(Metrics $metrics, CarbonImmutable $to): ?array
    {
        $from = $to->subDays(6);
        $totals = $metrics->totals($this->shop, $from, $to);
        $top = $metrics->topContent($this->shop, $from, $to, 10);

        if (array_sum($totals) === 0 && $top->isEmpty()) {
            return null;
        }

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'totals' => $totals,
            'perChannel' => $metrics->perChannel($this->shop, $from, $to),
            'perDay' => $metrics->perDay($this->shop, $from, $to),
            'topContent' => $top->map(fn (ContentItem $item): array => [
                'externalRef' => 'content:'.$item->id,
                'creativeId' => $item->design_creative_id,
                'title' => $item->title,
                'type' => $item->type,
                'views' => $item->views,
                'chats' => $item->chats,
                'calls' => $item->calls,
                'qrScans' => $item->qr_scans,
            ])->values()->all(),
        ];
    }
}
