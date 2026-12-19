<?php

namespace App\Jobs;

use App\Models\BackendWebhookEvent;
use App\Services\AreaPauses;
use App\Services\ContentDesigns;
use App\Services\ShopInsights;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * One webhook from dikho-backend, handled off the request (image downloads can be slow).
 */
class HandleBackendEvent implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [10, 60, 300, 900];

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(public BackendWebhookEvent $event, public string $type, public array $data) {}

    public function handle(ContentDesigns $designs, ShopInsights $insights, AreaPauses $pauses): void
    {
        match ($this->type) {
            'creative.updated' => $designs->apply(is_array($this->data['creative'] ?? null) ? $this->data['creative'] : []),
            'suggestion.ready' => $designs->acceptSuggestion($this->data),
            'insights.ready' => $insights->store($this->data),
            'events.updated' => SyncOccasions::dispatch(),
            'signals.pause' => $pauses->apply($this->data),
            'signals.lifted' => $pauses->lift((string) ($this->data['key'] ?? '')),
            default => null,
        };

        $this->event->update(['status' => 'processed', 'error' => null]);
    }

    public function failed(?Throwable $exception): void
    {
        $this->event->update(['status' => 'failed', 'error' => mb_substr((string) $exception?->getMessage(), 0, 2000)]);
    }
}
