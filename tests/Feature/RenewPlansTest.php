<?php

namespace Tests\Feature;

use App\Models\Shop;
use App\Services\CreditService;
use App\Services\ShopSetup;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RenewPlansTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_month_resets_plan_credits_and_keeps_top_ups(): void
    {
        $this->seed(PackageSeeder::class);
        $shop = app(ShopSetup::class)->complete(Shop::factory()->create(['package_id' => 'dukaan']));
        $credits = app(CreditService::class);
        $credits->spend($shop, 100, 'Posts');
        $credits->grant($shop, 50, 'topup', '50 credit pack');
        $this->assertSame(100, $shop->creditBalance());

        $this->travelTo(now()->addMonth()->addDay());
        $this->artisan('dikho:renew-plans')->assertSuccessful();

        // 50 unused plan credits expired, the 50 bought stay, 150 new ones arrive.
        $this->assertSame(200, $shop->creditBalance());
        $this->assertTrue($shop->subscription()->first()->period_end->isFuture());
    }

    public function test_a_downgrade_waits_for_the_new_month(): void
    {
        $this->seed(PackageSeeder::class);
        $shop = app(ShopSetup::class)->complete(Shop::factory()->create(['package_id' => 'badhao']));
        $shop->subscription()->first()->update(['next_package_id' => 'dukaan']);

        $this->travelTo(now()->addMonth()->addDay());
        $this->artisan('dikho:renew-plans')->assertSuccessful();

        $this->assertSame('dukaan', $shop->refresh()->package_id);
        $this->assertSame(150, $shop->creditBalance());
    }
}
