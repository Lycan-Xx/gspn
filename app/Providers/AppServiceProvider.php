<?php

namespace App\Providers;

use App\Policies\ActivityPolicy;
use App\Support\Resend\ResendGateway;
use App\Support\Resend\ResendSdkGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Activitylog\Models\Activity;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ResendGateway::class, ResendSdkGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();

        // The activity log model lives in a package, so its policy isn't auto-discovered
        Gate::policy(Activity::class, ActivityPolicy::class);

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

        RateLimiter::for('ptdf-alumni', fn (Request $request) => Limit::perHour(5)->by($request->ip()));

        RateLimiter::for('register', fn (Request $request) => Limit::perHour(10)->by($request->ip()));
    }
}
