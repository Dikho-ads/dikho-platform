<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class SetLocaleFromHeader
{
    public const LOCALES = ['en', 'hi', 'mr'];

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->getPreferredLanguage(self::LOCALES) ?? 'en';

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
