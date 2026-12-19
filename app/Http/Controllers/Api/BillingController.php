<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\PlanLimitException;
use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Services\AccountSummary;
use App\Services\CreditService;
use App\Services\ShopSetup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Billing. No payment gateway is connected yet: top-ups are recorded with a generated UPI
 * reference so the ledgers, balances and screens behave as they will with real payments.
 */
class BillingController extends Controller
{
    /** Credit packs: credits => price in paise. */
    public const CREDIT_PACKS = [50 => 9900, 150 => 24900, 400 => 59900];

    public function __construct(private AccountSummary $summary) {}

    public function show(Request $request, ShopSetup $setup): JsonResponse
    {
        $shop = $this->shop($request);
        $subscription = $shop->subscription;

        return response()->json([
            'account' => $this->summary->for($request->user()),
            'subscription' => $subscription ? [
                'package_id' => $subscription->package_id,
                'status' => $subscription->status,
                'autopay' => $subscription->autopay,
                'autopay_upi' => $subscription->autopay_upi,
                'period_start' => $subscription->period_start->toDateString(),
                'period_end' => $subscription->period_end->toDateString(),
                'next_package_id' => $subscription->next_package_id,
            ] : null,
            'packages' => Package::query()->orderBy('sort')->get(['id', 'name', 'price_paise', 'credits', 'blurb', 'features'])->map(fn (Package $package): array => $package->presented()),
            // Another business of this owner already uses Free, so this one cannot move to it.
            'free_taken' => $setup->ownsAnotherFreeBusiness($shop),
            'credit_packs' => collect(self::CREDIT_PACKS)->map(fn (int $price, int $credits): array => ['credits' => $credits, 'price_paise' => $price])->values(),
            'credit_history' => $shop->creditTransactions()->latest('id')->limit(30)->get(['id', 'delta', 'balance_after', 'reason', 'description', 'created_at']),
            'wallet_history' => $shop->walletTransactions()->latest('id')->limit(30)->get(['id', 'amount_paise', 'balance_after_paise', 'reason', 'description', 'reference', 'created_at']),
        ]);
    }

    /**
     * Upgrades apply now and add the difference in credits; downgrades apply at renewal.
     */
    public function changePackage(Request $request, CreditService $credits, ShopSetup $setup): JsonResponse
    {
        $shop = $this->shop($request);
        $package = Package::query()->findOrFail($request->validate(['package_id' => ['required', Rule::exists('packages', 'id')]])['package_id']);
        $current = $shop->package;
        abort_if($current->id === $package->id, 422, __('You are already on :plan.', ['plan' => $package->name]));

        if ($package->isFree() && $setup->ownsAnotherFreeBusiness($shop)) {
            throw PlanLimitException::freeBusinessTaken();
        }

        DB::transaction(function () use ($shop, $package, $current, $credits): void {
            $subscription = $shop->subscription;
            if ($package->price_paise > $current->price_paise) {
                $shop->update(['package_id' => $package->id]);
                $subscription?->update(['package_id' => $package->id, 'next_package_id' => null]);
                $credits->grant($shop, $package->credits - $current->credits, 'plan_grant', "Upgrade to {$package->name} · extra credits this month");
            } else {
                $subscription?->update(['next_package_id' => $package->id]);
            }
        });

        return response()->json($this->show($request, $setup)->getData(true));
    }

    public function topUpCredits(Request $request, CreditService $credits): JsonResponse
    {
        $data = $request->validate(['credits' => ['required', Rule::in(array_keys(self::CREDIT_PACKS))]]);
        $shop = $this->shop($request);
        // Free businesses pay for posts with free posts; credits only help once a plan is chosen.
        if ($shop->isOnFreePlan()) {
            throw PlanLimitException::viewOnly();
        }
        $credits->grant($shop, (int) $data['credits'], 'topup', "{$data['credits']} credit pack · ₹".number_format(self::CREDIT_PACKS[$data['credits']] / 100).' paid by UPI');

        return response()->json(['account' => $this->summary->for($request->user())]);
    }
}
