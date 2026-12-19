<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminFileController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PtdfAlumniController;
use App\Http\Controllers\ResendWebhookController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public site (server-rendered, no Livewire on content pages)
|--------------------------------------------------------------------------
*/

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');

Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:contact')
    ->name('contact.store');

// The client's "Adamawa PTDF Scholars Alumni" form, standalone (no account needed)
Route::get('/ptdf-alumni', [PtdfAlumniController::class, 'show'])->name('ptdf-alumni');
Route::post('/ptdf-alumni', [PtdfAlumniController::class, 'store'])
    ->middleware('throttle:ptdf-alumni')
    ->name('ptdf-alumni.store');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

// Resend webhook (signature-verified; no session or CSRF token)
Route::post('/webhooks/resend', ResendWebhookController::class)->name('webhooks.resend');

Route::get('/robots.txt', function () {
    $lines = app()->isProduction()
        ? ['User-agent: *', 'Allow: /', 'Disallow: /account', 'Disallow: /admin', 'Disallow: /login',
            'Disallow: /email', 'Disallow: /forgot-password', 'Disallow: /reset-password', '',
            'Sitemap: '.route('sitemap')]
        : ['User-agent: *', 'Disallow: /'];

    return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
})->name('robots');

/*
|--------------------------------------------------------------------------
| Registration and the member area
|--------------------------------------------------------------------------
| Sign-in, password reset and email verification routes come from Fortify.
*/

Route::view('/register', 'pages.register')->middleware('guest')->name('register');

Route::middleware(['auth', 'verified', 'member'])
    ->prefix('account')
    ->name('account.')
    ->controller(AccountController::class)
    ->group(function () {
        Route::get('/', 'overview')->name('overview');
        Route::get('/onboarding', 'onboarding')->name('onboarding');
        Route::get('/profile', 'profile')->name('profile');
        Route::get('/expertise', 'expertise')->name('expertise');
        Route::get('/contribute', 'contribute')->name('contribute');
        Route::get('/privacy', 'privacy')->name('privacy');
        Route::get('/security', 'security')->name('security');
        Route::get('/data', 'downloadData')->name('data');
        Route::get('/photo', 'photo')->name('photo');
    });

/*
|--------------------------------------------------------------------------
| Private files for administrators (the panel itself lives at /admin)
|--------------------------------------------------------------------------
*/

Route::get('/admin-files/members/{profile}/photo', [AdminFileController::class, 'memberPhoto'])
    ->middleware('auth')
    ->name('admin.member-photo');
