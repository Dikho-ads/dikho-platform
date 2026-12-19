<?php

namespace App\Http\Middleware;

use App\Exceptions\PlanLimitException;
use App\Models\Shop;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The Free plan is a preview: everything can be opened, but only Posts (7 free posts), business
 * details and billing can be changed. Routes that change anything else carry this middleware.
 */
class EnsurePaidPlan
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Shop|null $shop */
        $shop = $request->attributes->get('shop');

        if ($shop?->isOnFreePlan()) {
            throw PlanLimitException::viewOnly();
        }

        return $next($request);
    }
}
