<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        $this->configureRateLimiting();

        // Member passwords: at least 10 characters and not found in known breaches (production)
        Password::defaults(fn () => app()->isProduction()
            ? Password::min(10)->uncompromised()
            : Password::min(10));
    }

    /**
     * Rate limits from spec §8: contact 5/hour, registration 10/hour per IP.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('contact', fn (Request $request) => Limit::perHour(5)->by($request->ip()));

        RateLimiter::for('register', fn (Request $request) => Limit::perHour(10)->by($request->ip()));
    }
}
