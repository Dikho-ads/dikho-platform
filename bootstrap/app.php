<?php

use App\Http\Middleware\EnsurePaidPlan;
use App\Http\Middleware\EnsureShopAbility;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\ResolveShop;
use App\Http\Middleware\SetLocaleFromHeader;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['shop' => ResolveShop::class, 'admin' => EnsureUserIsAdmin::class, 'can.shop' => EnsureShopAbility::class, 'paid' => EnsurePaidPlan::class]);
        $middleware->api(prepend: [SetLocaleFromHeader::class]);
        // The Nuxt server proxies browser calls; trust it so rate limits see the real client IP.
        $middleware->trustProxies(at: array_filter(explode(',', (string) env('TRUSTED_PROXIES', '127.0.0.1,::1'))));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
