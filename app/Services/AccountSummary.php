<?php

namespace App\Services;

use App\Http\Resources\ShopResource;
use App\Http\Resources\UserResource;
use App\Models\User;

/**
 * What every screen's shell needs: who is signed in, their shop, package, balances and nav counts.
 */
class AccountSummary
{
    public function __construct(private CreditService $credits, private FreePosts $freePosts, private ShopSetup $setup) {}

    /**
     * @return array<string, mixed>
     */
    public function for(User $user): array
    {
        $shop = $user->currentShop();

        $businesses = $user->accessibleShops()->count();

        if ($shop === null) {
            return ['user' => new UserResource($user), 'shop' => null, 'package' => null, 'credits' => null, 'wallet_paise' => 0, 'counts' => null, 'role' => null, 'abilities' => [], 'plan' => null, 'businesses' => $businesses];
        }

        $shop->loadMissing('package', 'subscription');
        $package = $shop->package;
        $left = $shop->creditBalance();
        $used = $this->credits->usedThisPeriod($shop);
        $total = max($left + $used, $package?->credits ?? 0);
        $resetsOn = $shop->subscription?->period_end ?? now()->addMonth()->startOfMonth();
        $role = $shop->roleFor($user);
        $isFree = $shop->isOnFreePlan();

        return [
            'user' => new UserResource($user),
            'shop' => new ShopResource($shop),
            'package' => $package ? [
                'id' => $package->id,
                'name' => $package->name,
                'price_paise' => $package->price_paise,
                'credits' => $package->credits,
            ] : null,
            'credits' => [
                'left' => $left,
                'used' => $used,
                'total' => $total,
                'percent_left' => $total ? (int) round($left / $total * 100) : 0,
                'resets_on' => $resetsOn->toDateString(),
            ],
            'wallet_paise' => $shop->walletBalancePaise(),
            'role' => $role?->value,
            'abilities' => $role?->abilities() ?? [],
            'plan' => [
                'is_free' => $isFree,
                // The 7 free posts belong to the owner's account, whichever business uses them.
                'free_posts' => $isFree ? ['total' => FreePosts::LIMIT, 'left' => $this->freePosts->left($shop->owner)] : null,
                // While setting up another business, Free is not available when the owner already uses it.
                'free_taken' => ! $shop->isSetupComplete() && $this->setup->ownsAnotherFreeBusiness($shop),
            ],
            'businesses' => $businesses,
            'counts' => [
                'auto_pending' => $shop->contentItems()->where('source', 'auto')->whereIn('status', ['draft', 'ready'])->where('scheduled_at', '>=', now()->startOfDay())->count(),
                'workflows_active' => $shop->workflows()->where('active', true)->count(),
                'campaigns_live' => $shop->campaigns()->whereIn('status', ['live', 'scheduled'])->count(),
                'notifications_unread' => $shop->feed()->whereNull('read_at')->count(),
                'enquiries_new' => $shop->enquiries()->where('status', 'new')->count(),
                'feedback_new' => $shop->feedback()->where('rating', '<=', 3)->whereNull('resolved_at')->where('created_at', '>=', now()->subDays(14))->count(),
            ],
        ];
    }
}
