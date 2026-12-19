<?php

namespace App\Http\Middleware;

use App\Models\Shop;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a request through only when the account's role in the current business has the ability
 * (see App\Models\ShopRole). Runs after ResolveShop. Usage: ->middleware('can.shop:posts').
 */
class EnsureShopAbility
{
    public function handle(Request $request, Closure $next, string $ability): Response
    {
        /** @var Shop|null $shop */
        $shop = $request->attributes->get('shop');
        $role = $shop?->roleFor($request->user());

        if ($role === null || ! $role->can($ability)) {
            return response()->json([
                'message' => __('Your role in this business cannot do this. Ask the owner.'),
                'code' => 'role',
            ], 403);
        }

        return $next($request);
    }
}
