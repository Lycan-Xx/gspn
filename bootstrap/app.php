<?php

use App\Http\Middleware\EnsureMember;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'member' => EnsureMember::class,
        ]);

        // Signed-in members who visit /login or /register go to their account
        $middleware->redirectUsersTo('/account');

        // Resend authenticates webhook requests with its Svix signature, not a CSRF token.
        $middleware->validateCsrfTokens(except: ['webhooks/resend']);

        // Behind a platform load balancer (Northflank, Cloudflare), trust its
        // X-Forwarded-* headers so URLs, redirects and cookies use https.
        // Set TRUSTED_PROXIES="*" there; leave it unset on plain shared hosting.
        $trustedProxies = env('TRUSTED_PROXIES');

        if (filled($trustedProxies)) {
            $middleware->trustProxies(
                at: $trustedProxies === '*' ? '*' : array_map('trim', explode(',', $trustedProxies)),
            );
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
