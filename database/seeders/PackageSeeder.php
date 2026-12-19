<?php

namespace Database\Seeders;

use App\Models\Package;
use Illuminate\Database\Seeder;

class PackageSeeder extends Seeder
{
    public function run(): void
    {
        // Free is a preview with 7 free posts per account; paid plans are per business, per month.
        // Credit amounts and prices are set here; re-run this seeder after changing them.
        $packages = [
            ['id' => 'shuruaat', 'name' => 'Free', 'price_paise' => 0, 'credits' => 0, 'blurb' => 'Look around and make 7 posts free', 'features' => ['See every part of Dikho', '7 free posts and statuses', 'Festival and event post ideas', 'One business on Free']],
            ['id' => 'dukaan', 'name' => 'Dukaan', 'price_paise' => 24900, 'credits' => 150, 'blurb' => 'Posts and messages every month', 'features' => ['Everything unlocked', '150 credits a month', 'A marketing plan every month', 'Change the plan mid-month', 'WhatsApp and SMS to your customers']],
            ['id' => 'badhao', 'name' => 'Badhao', 'price_paise' => 49900, 'credits' => 400, 'blurb' => 'More credits for busy months', 'features' => ['Everything in Dukaan', '400 credits a month', 'Win-back and birthday messages sent for you']],
            ['id' => 'dost', 'name' => 'Dost', 'price_paise' => 149900, 'credits' => 1000, 'blurb' => 'With a human marketer', 'features' => ['Everything in Badhao', 'A human marketer on WhatsApp', 'Monthly plan call', 'Print designs', '1,000 credits a month']],
        ];

        foreach ($packages as $sort => $package) {
            Package::query()->updateOrCreate(['id' => $package['id']], $package + ['sort' => $sort]);
        }
    }
}
