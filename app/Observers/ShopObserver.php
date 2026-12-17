<?php

namespace App\Observers;

use App\Jobs\GenerateSiteCopy;
use App\Jobs\SyncShopToBackend;
use App\Models\Shop;
use App\Services\StarterSite;

class ShopObserver
{
    private const SYNCED = [
        'name', 'name_local', 'category', 'city', 'area', 'address', 'landmark', 'pincode', 'whatsapp', 'phone',
        'languages', 'goal', 'audience', 'brand', 'logo_path', 'setup_completed_at',
    ];

    public function created(Shop $shop): void
    {
        SyncShopToBackend::dispatchFor($shop);
    }

    public function updated(Shop $shop): void
    {
        if ($shop->wasChanged(self::SYNCED)) {
            SyncShopToBackend::dispatchFor($shop);
        }

        // A new business type (or first language) means new starter text, unless the owner wrote their own.
        if ($shop->isSetupComplete() && $shop->wasChanged(['business_type', 'languages'])) {
            app(StarterSite::class)->fill($shop);
            GenerateSiteCopy::dispatchFor($shop);
        }
    }
}
