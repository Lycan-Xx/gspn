<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * The member area is for active members with a profile. Admins are sent to the admin panel;
 * suspended or deactivated accounts are signed out.
 */
class EnsureMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->isActive()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'This account has been suspended. Please contact GSPN if you think this is a mistake.',
            ]);
        }

        if ($user->isAdmin()) {
            return redirect('/admin');
        }

        if (! $user->memberProfile) {
            abort(403, 'This account has no member profile.');
        }

        return $next($request);
    }
}
