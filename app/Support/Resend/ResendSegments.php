<?php

namespace App\Support\Resend;

use Illuminate\Support\Facades\Cache;

/**
 * Resolves the three Resend segments (Resend Free allows three): Invitees, Members and Filtered.
 * Uses the ids in .env when set, otherwise finds or creates the segment by name once and caches it.
 */
class ResendSegments
{
    public const KEYS = ['invitees', 'members', 'filtered'];

    public function __construct(private readonly ResendGateway $resend) {}

    public function id(string $key, bool $create = true): ?string
    {
        $configured = config("gspn.resend.segments.{$key}");
        if (filled($configured)) {
            return (string) $configured;
        }

        if (! $this->resend->configured()) {
            return null;
        }

        $name = (string) config("gspn.resend.segment_names.{$key}");

        if (! $create) {
            try {
                return Cache::remember("gspn.resend.segment.{$key}", 3600, fn () => $this->resend->ensureSegment($name));
            } catch (\Throwable) {
                return null;
            }
        }

        return Cache::remember("gspn.resend.segment.{$key}", 3600, fn () => $this->resend->ensureSegment($name));
    }

    public function forget(): void
    {
        foreach (self::KEYS as $key) {
            Cache::forget("gspn.resend.segment.{$key}");
        }
    }
}
