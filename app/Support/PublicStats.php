<?php

namespace App\Support;

use App\Models\MemberProfile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Aggregated, cached numbers for the public home page (spec §7.1).
 * No personal data ever leaves this class — only counts.
 */
final class PublicStats
{
    public const CACHE_KEY = 'gspn.public-stats';

    /**
     * @return array{members: int, countries: int, sectors: int, lgas: int}
     */
    public static function get(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addMinutes(10), fn () => self::compute());
    }

    /**
     * Whether there are enough members to show the numbers publicly.
     */
    public static function shouldShow(): bool
    {
        return self::get()['members'] >= (int) config('gspn.public_stats_threshold', 25);
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array{members: int, countries: int, sectors: int, lgas: int}
     */
    private static function compute(): array
    {
        $profiles = MemberProfile::query()->activeMembers();

        $profileIds = (clone $profiles)->select('member_profiles.id');

        return [
            'members' => (clone $profiles)->count(),
            'countries' => (clone $profiles)->distinct()->count('country_code'),
            'lgas' => (clone $profiles)->distinct()->count('lga_id'),
            'sectors' => DB::table('member_sector')
                ->whereIn('member_profile_id', $profileIds)
                ->distinct()
                ->count('sector_id'),
        ];
    }
}
