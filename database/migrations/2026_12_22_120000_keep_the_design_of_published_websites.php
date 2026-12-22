<?php

use App\Services\BusinessTypes;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Every business type now has its own website design and new websites start with it. A website that is already
     * live without a chosen design keeps the layout it shows today, so no owner finds their site changed.
     */
    public function up(): void
    {
        $types = app(BusinessTypes::class);

        DB::table('shops')
            ->whereNull('site_template')
            ->whereNotNull('site_published_at')
            ->select(['id', 'business_type'])
            ->orderBy('id')
            ->chunkById(500, function ($shops) use ($types): void {
                foreach ($shops as $shop) {
                    DB::table('shops')->where('id', $shop->id)->update(['site_template' => $types->layoutFor($shop->business_type)]);
                }
            });
    }

    public function down(): void
    {
        // Pinned designs are ordinary choices now; nothing to undo.
    }
};
