<?php

namespace App\Observers;

use App\Jobs\SyncShopToBackend;
use App\Models\Product;

class ProductObserver
{
    public function saved(Product $product): void
    {
        $this->sync($product);
    }

    public function deleted(Product $product): void
    {
        $this->sync($product);
    }

    private function sync(Product $product): void
    {
        if ($product->shop) {
            SyncShopToBackend::dispatchFor($product->shop);
        }
    }
}
