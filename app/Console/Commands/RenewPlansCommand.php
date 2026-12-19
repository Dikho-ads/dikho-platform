<?php

namespace App\Console\Commands;

use App\Models\Package;
use App\Models\Shop;
use App\Models\Subscription;
use App\Services\CreditService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Starts each business's next plan month: unused plan credits expire (credits bought as top-ups
 * that month carry over), a plan change waiting for renewal takes effect, and the new month's
 * credits are added.
 */
#[Signature('dikho:renew-plans')]
#[Description('Start the next plan month for every business whose month has ended')]
class RenewPlansCommand extends Command
{
    public function handle(CreditService $credits): int
    {
        $renewed = 0;

        Subscription::query()
            ->where('status', 'active')
            ->whereDate('period_end', '<=', today())
            ->orderBy('id')
            ->each(function (Subscription $subscription) use ($credits, &$renewed): void {
                // A month or more may have passed (e.g. the server was off); renew each missed month.
                while ($subscription->period_end->lte(today())) {
                    $this->renew($subscription, $credits);
                    $renewed++;
                }
            });

        $this->components->info("{$renewed} plan months started.");

        return self::SUCCESS;
    }

    private function renew(Subscription $subscription, CreditService $credits): void
    {
        DB::transaction(function () use ($subscription, $credits): void {
            $shop = Shop::query()->whereKey($subscription->shop_id)->lockForUpdate()->firstOrFail();
            $month = $subscription->period_start->format('M Y');

            $toppedUp = (int) $shop->creditTransactions()
                ->where('reason', 'topup')
                ->where('created_at', '>=', $subscription->period_start)
                ->sum('delta');
            $credits->expire($shop, max(0, $shop->creditBalance() - $toppedUp), "Unused plan credits · {$month}");

            $package = Package::query()->findOrFail($subscription->next_package_id ?? $subscription->package_id);
            if ($shop->package_id !== $package->id) {
                $shop->update(['package_id' => $package->id]);
            }

            $subscription->update([
                'package_id' => $package->id,
                'next_package_id' => null,
                'period_start' => $subscription->period_end,
                'period_end' => $subscription->period_end->copy()->addMonthNoOverflow(),
            ]);

            if ($package->credits > 0) {
                $credits->grant($shop, $package->credits, 'plan_grant', "{$package->name} plan · monthly credits");
            }
        });

        $subscription->refresh();
    }
}
