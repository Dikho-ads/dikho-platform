<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BusinessResource;
use App\Models\Shop;
use App\Services\AccountSummary;
use App\Services\ShopSetup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The business menu: one account can own or work in several businesses and switch between them.
 * Each business has its own plan; only one business an account owns can be on the Free plan.
 */
class BusinessController extends Controller
{
    /** How many businesses one account may own. */
    public const MAX_OWNED = 10;

    public function __construct(private AccountSummary $summary) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $request->attributes->set('current_shop_id', $user->currentShop()?->id);

        return BusinessResource::collection($user->accessibleShops()->with('package')->orderBy('name')->get());
    }

    /**
     * Adds a business owned by this account and switches to it. Setup continues on /setup.
     */
    public function store(Request $request, ShopSetup $setup): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate(['name' => ['required', 'string', 'min:2', 'max:80']]);
        abort_if($user->ownedShops()->count() >= self::MAX_OWNED, 422, __('You can add up to :count businesses.', ['count' => self::MAX_OWNED]));

        $whatsapp = $user->phone ? '+91 '.substr($user->phone, 0, 5).' '.substr($user->phone, 5) : null;
        $shop = $setup->createFor($user, trim($data['name']), $whatsapp);
        $user->switchTo($shop);

        return response()->json(['account' => $this->summary->for($user)], 201);
    }

    public function switch(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        /** @var Shop $shop */
        $shop = $user->accessibleShops()->findOrFail($id);
        $user->switchTo($shop);

        return response()->json(['account' => $this->summary->for($user)]);
    }
}
