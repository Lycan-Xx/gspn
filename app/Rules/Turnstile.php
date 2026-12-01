<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Verifies a Cloudflare Turnstile token. Passes automatically when Turnstile isn't configured
 * (local development), so forms keep working before the keys exist.
 */
class Turnstile implements ValidationRule
{
    public static function enabled(): bool
    {
        return filled(config('gspn.turnstile.site_key')) && filled(config('gspn.turnstile.secret_key'));
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::enabled()) {
            return;
        }

        if (blank($value)) {
            $fail('Please complete the security check.');

            return;
        }

        try {
            $response = Http::asForm()
                ->timeout(8)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => config('gspn.turnstile.secret_key'),
                    'response' => $value,
                    'remoteip' => request()->ip(),
                ]);

            if (! $response->json('success')) {
                $fail('The security check failed. Please try again.');
            }
        } catch (Throwable $e) {
            report($e);
            $fail('We couldn’t complete the security check. Please try again.');
        }
    }
}
