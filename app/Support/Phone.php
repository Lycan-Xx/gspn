<?php

namespace App\Support;

/**
 * Normalises phone numbers to E.164 (+<country code><number>).
 */
final class Phone
{
    /**
     * Combine a country (ISO alpha-2) and a locally typed number into E.164.
     * Accepts "0803 123 4567", "803-123-4567" or a full "+234 803…" (which wins).
     */
    public static function toE164(?string $countryCode, ?string $number): ?string
    {
        $raw = trim((string) $number);
        if ($raw === '') {
            return null;
        }

        if (str_starts_with($raw, '+') || str_starts_with($raw, '00')) {
            $digits = preg_replace('/\D+/', '', $raw);
            $digits = str_starts_with($raw, '00') ? substr($digits, 2) : $digits;

            return $digits === '' ? null : '+'.$digits;
        }

        $dial = Countries::dial($countryCode);
        if ($dial === null) {
            return null;
        }

        $digits = ltrim(preg_replace('/\D+/', '', $raw), '0');

        return $digits === '' ? null : '+'.$dial.$digits;
    }

    /**
     * Basic plausibility check: + followed by 8–15 digits (ITU E.164 maximum is 15).
     */
    public static function isValid(?string $e164): bool
    {
        return $e164 !== null && preg_match('/^\+[1-9]\d{7,14}$/', $e164) === 1;
    }

    /**
     * Split an E.164 number back into [country code, national number] for editing.
     *
     * @return array{0: ?string, 1: string}
     */
    public static function split(?string $e164, ?string $preferredCountry = null): array
    {
        if (! $e164) {
            return [$preferredCountry, ''];
        }

        $digits = ltrim($e164, '+');

        if ($preferredCountry && ($dial = Countries::dial($preferredCountry)) && str_starts_with($digits, (string) $dial)) {
            return [$preferredCountry, substr($digits, strlen((string) $dial))];
        }

        foreach (Countries::PRIORITY as $code) {
            $dial = (string) Countries::dial($code);
            if ($dial !== '' && str_starts_with($digits, $dial)) {
                return [$code, substr($digits, strlen($dial))];
            }
        }

        return [$preferredCountry, $e164];
    }
}
