<?php

namespace App\Console\Commands;

use App\Jobs\GenerateSiteCopy;
use App\Models\Shop;
use App\Services\BusinessTypes;
use App\Services\StarterSite;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('dikho:starter-sites {--shop=* : Only these shop ids or slugs} {--ai : Also ask the AI for website text} {--force : Replace text the owner edited too} {--publish : Publish the sites after filling them}')]
#[Description('Fill existing shops\' websites with starter text for their business type')]
class StarterSitesCommand extends Command
{
    public function handle(StarterSite $starter, BusinessTypes $types): int
    {
        $only = array_filter((array) $this->option('shop'));
        $shops = Shop::query()
            ->whereNotNull('setup_completed_at')
            ->when($only !== [], fn ($query) => $query->where(fn ($q) => $q->whereIn('slug', $only)->orWhereIn('id', array_filter($only, 'is_numeric'))))
            ->orderBy('id')
            ->get();

        foreach ($shops as $shop) {
            if (! $shop->business_type) {
                $shop->update($types->columnsFor($types->match($shop->name)[0]['type'] ?? BusinessTypes::DEFAULT_TYPE));
            }
            $changed = $starter->fill($shop, (bool) $this->option('force'));
            if ($this->option('publish') && ! $shop->isSitePublished()) {
                $shop->update(['site_published_at' => now()]);
            }
            $this->line(sprintf('%s (%s): %s', $shop->name, $shop->business_type, $changed ? 'filled' : 'already filled'));

            if ($this->option('ai')) {
                // Run here, not queued: the command is run by hand and the owner wants to see the result.
                GenerateSiteCopy::dispatchSync($shop);
            }
        }

        $this->info($shops->count().' shop(s) done.');

        return self::SUCCESS;
    }
}
