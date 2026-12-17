<?php

namespace App\Console\Commands;

use App\Models\Shop;
use App\Models\User;
use Database\Seeders\DemoShopSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('dikho:reseed-demo {--force : Run outside local/testing}')]
#[Description('Delete and recreate only the two demo shops (Sai Mobile Point, Kale Sweets) with fresh dates')]
class ReseedDemoCommand extends Command
{
    public function handle(): int
    {
        if (! app()->environment(['local', 'testing']) && ! $this->option('force')) {
            $this->components->error('The demo shops are for local use. Pass --force to reseed them here.');

            return self::FAILURE;
        }

        $seeder = app(DemoShopSeeder::class);
        $seeder->setContainer(app())->setCommand($this);

        DB::transaction(function () use ($seeder): void {
            foreach (DemoShopSeeder::OWNER_EMAILS as $email) {
                $user = User::query()->where('email', $email)->first();
                if ($user === null) {
                    continue;
                }
                $shops = Shop::query()->where('owner_id', $user->id)->orderBy('id')->get();
                if ($shops->isNotEmpty()) {
                    $seeder->keepShopIds[$email] = $shops->first()->id;
                }
                // Every row of the shop goes with it (foreign keys cascade); the user and their
                // sign-in tokens stay, and the shop comes back under the same id.
                Shop::query()->whereIn('id', $shops->pluck('id'))->delete();
                $this->components->task("Removed {$shops->count()} shop(s) of {$email}");
            }

            $seeder->run();
        });

        foreach (DemoShopSeeder::OWNER_EMAILS as $email) {
            $shop = Shop::query()->whereHas('owner', fn ($q) => $q->where('email', $email))->withCount(['customers', 'enquiries', 'feedback'])->first();
            if ($shop !== null) {
                $this->components->twoColumnDetail("{$shop->name} (#{$shop->id})", "{$shop->customers_count} contacts · {$shop->enquiries_count} enquiries · {$shop->feedback_count} feedback");
            }
        }

        return self::SUCCESS;
    }
}
