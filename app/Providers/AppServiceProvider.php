<?php

namespace App\Providers;

use App\Services\LeadService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // `composer dev` runs the API and the Nuxt website (web/) side by side.
        DevCommands::except('vite');
        DevCommands::node('dev', 'web');

        RateLimiter::for('auth-code', fn (Request $request): array => [
            Limit::perMinutes(10, 5)->by('id:'.mb_strtolower((string) ($request->input('email') ?: $request->input('phone')))),
            Limit::perMinute(20)->by('ip:'.$request->ip()),
        ]);

        RateLimiter::for('auth-verify', fn (Request $request): Limit => Limit::perMinute(10)->by('ip:'.$request->ip()));

        RateLimiter::for('backend-hooks', fn (Request $request): Limit => Limit::perMinute(600)->by('ip:'.$request->ip()));

        // Business websites: page loads and tap counts.
        RateLimiter::for('public-site', fn (Request $request): Limit => Limit::perMinute(120)->by('ip:'.$request->ip()));

        // Looking up places for the shop's map pin.
        RateLimiter::for('places', fn (Request $request): Limit => Limit::perMinute(30)->by('user:'.($request->user()?->id ?? $request->ip())));

        // Enquiry and feedback forms on business websites.
        RateLimiter::for('public-forms', function (Request $request): array {
            $raw = (string) $request->input('phone');
            $phone = LeadService::normalisePhone($raw) ?? preg_replace('/\D/', '', $raw);

            return array_filter([
                Limit::perMinute(5)->by('ip:'.$request->ip()),
                $phone === '' ? null : Limit::perHour(3)->by('phone:'.$phone.':'.$request->route('slug')),
            ]);
        });
    }
}
