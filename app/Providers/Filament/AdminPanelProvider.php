<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    /** Matches --color-green-* in resources/css/app.css. */
    private const GREEN = [
        50 => '#eef5f3', 100 => '#d5e7e3', 200 => '#a9cec6', 300 => '#74ada2', 400 => '#3f8a7e',
        500 => '#1e6b60', 600 => '#0f4c45', 700 => '#0c3e38', 800 => '#09302c', 900 => '#06211e', 950 => '#031311',
    ];

    /** Matches --color-ochre-* in resources/css/app.css. */
    private const OCHRE = [
        50 => '#fbf4e8', 100 => '#f5e4c4', 200 => '#ebc98a', 300 => '#dfaa55', 400 => '#c17f24',
        500 => '#a66c1c', 600 => '#8a5a14', 700 => '#6e470f', 800 => '#52350b', 900 => '#372307', 950 => '#1f1404',
    ];

    /**
     * @param  array<int, string>  $hex
     * @return array<int, string>
     */
    private static function palette(array $hex): array
    {
        return array_map(fn (string $color) => Color::convertToOklch($color), $hex);
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->passwordReset()
            ->profile(isSimple: false)
            // Every admin must use a one-time email code at sign-in (spec §8), except while
            // email verification is switched off for testing and launch (gspn.require_email_verification)
            ->multiFactorAuthentication(
                fn () => config('gspn.require_email_verification')
                    ? [EmailAuthentication::make()->codeExpiryMinutes(10)]
                    : [],
                isRequired: fn (): bool => (bool) config('gspn.require_email_verification'),
            )
            ->brandName(config('gspn.name'))
            ->brandLogo(fn () => asset('images/brand/adamawa-ptdf-wordmark.svg'))
            ->brandLogoHeight('2rem')
            ->favicon(fn () => asset('favicon.svg'))
            // The public site's own green and ochre scales, so buttons are GSPN green (#0F4C45 at 600)
            // rather than the bright teal Color::hex() derives from it.
            ->colors([
                'primary' => self::palette(self::GREEN),
                'gray' => Color::Stone,
                'warning' => self::palette(self::OCHRE),
            ])
            ->darkMode(false)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->sidebarCollapsibleOnDesktop()
            // Data tables need the room; the default 7xl cap left wide screens half empty.
            ->maxContentWidth(Width::Full)
            // Export-finished notifications and other in-panel alerts
            ->databaseNotifications()
            ->navigationGroups([
                NavigationGroup::make('Network'),
                NavigationGroup::make('Outreach'),
                NavigationGroup::make('Settings'),
            ])
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
