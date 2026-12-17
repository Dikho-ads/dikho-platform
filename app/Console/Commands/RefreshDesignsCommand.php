<?php

namespace App\Console\Commands;

use App\Exceptions\DikhoBackendException;
use App\Models\ContentItem;
use App\Services\ContentDesigns;
use App\Services\DikhoBackend;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('dikho:refresh-designs')]
#[Description('Ask dikho-backend about designs still being made (when a webhook did not arrive)')]
class RefreshDesignsCommand extends Command
{
    public function handle(DikhoBackend $backend, ContentDesigns $designs): int
    {
        if (! $backend->isConfigured()) {
            return self::SUCCESS;
        }

        $items = ContentItem::query()
            ->where('design_status', 'making')
            ->whereNotNull('design_creative_id')
            ->where('updated_at', '<', now()->subSeconds(90))
            ->with('shop')
            ->orderBy('updated_at')
            ->limit(50)
            ->get();

        foreach ($items as $item) {
            try {
                $designs->refresh($item);
            } catch (DikhoBackendException $e) {
                $this->components->warn("Content {$item->id}: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }
}
