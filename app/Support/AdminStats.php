<?php

namespace App\Support;

use App\Enums\EnquiryStatus;
use App\Enums\ExperienceBand;
use App\Enums\Qualification;
use App\Enums\VerificationStatus;
use App\Models\Enquiry;
use App\Models\MemberProfile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Aggregates for the admin dashboard (spec §7.4), cached for five minutes.
 */
final class AdminStats
{
    private const TTL = 300;

    /**
     * @return array<string, int>
     */
    public static function overview(): array
    {
        return Cache::remember('gspn.admin.overview', self::TTL, function () {
            $profiles = MemberProfile::query();

            return [
                'members' => (clone $profiles)->count(),
                'verified' => (clone $profiles)->where('verification_status', VerificationStatus::Verified->value)->count(),
                'pending' => (clone $profiles)->where('verification_status', VerificationStatus::Pending->value)->count(),
                'countries' => (clone $profiles)->distinct()->count('country_code'),
                'lgas' => (clone $profiles)->distinct()->count('lga_id'),
                'sectors' => DB::table('member_sector')->distinct()->count('sector_id'),
                'new_this_week' => (clone $profiles)->where('created_at', '>=', now()->subDays(7))->count(),
                'contactable' => (clone $profiles)->where('contactable_by_gspn', true)->count(),
                'deletion_requests' => (clone $profiles)->whereNotNull('deletion_requested_at')->count(),
                'new_enquiries' => Enquiry::where('status', EnquiryStatus::New->value)->count(),
            ];
        });
    }

    /**
     * @return array<string, int> country name => members, largest first
     */
    public static function byCountry(int $limit = 10): array
    {
        return Cache::remember("gspn.admin.by-country.{$limit}", self::TTL, fn () => MemberProfile::query()
            ->select('country_code', DB::raw('count(*) as total'))
            ->groupBy('country_code')
            ->orderByDesc('total')
            ->limit($limit)
            ->get()
            ->mapWithKeys(fn ($row) => [Countries::name($row->country_code) ?? $row->country_code => (int) $row->total])
            ->all());
    }

    /**
     * @return array<string, int> LGA => members, for all 21 LGAs
     */
    public static function byLga(): array
    {
        return Cache::remember('gspn.admin.by-lga', self::TTL, fn () => DB::table('lgas')
            ->leftJoin('member_profiles', 'member_profiles.lga_id', '=', 'lgas.id')
            ->select('lgas.name', DB::raw('count(member_profiles.id) as total'))
            ->groupBy('lgas.id', 'lgas.name')
            ->orderBy('lgas.name')
            ->pluck('total', 'name')
            ->map(fn ($total) => (int) $total)
            ->all());
    }

    /**
     * @return array<string, int> sector => members, largest first
     */
    public static function bySector(): array
    {
        return Cache::remember('gspn.admin.by-sector', self::TTL, fn () => DB::table('sectors')
            ->leftJoin('member_sector', 'member_sector.sector_id', '=', 'sectors.id')
            ->select('sectors.name', DB::raw('count(member_sector.id) as total'))
            ->groupBy('sectors.id', 'sectors.name')
            ->orderByDesc('total')
            ->pluck('total', 'name')
            ->map(fn ($total) => (int) $total)
            ->all());
    }

    /**
     * @return array<string, int> qualification label => members, in enum order
     */
    public static function byQualification(): array
    {
        return Cache::remember('gspn.admin.by-qualification', self::TTL, function () {
            $counts = MemberProfile::query()
                ->select('highest_qualification', DB::raw('count(*) as total'))
                ->groupBy('highest_qualification')
                ->pluck('total', 'highest_qualification');

            return collect(Qualification::cases())
                ->mapWithKeys(fn (Qualification $q) => [$q->getLabel() => (int) ($counts[$q->value] ?? 0)])
                ->filter()
                ->all();
        });
    }

    /**
     * @return array<string, int> experience band label => members, in band order
     */
    public static function byExperience(): array
    {
        return Cache::remember('gspn.admin.by-experience', self::TTL, function () {
            $counts = MemberProfile::query()
                ->select('experience_band', DB::raw('count(*) as total'))
                ->groupBy('experience_band')
                ->pluck('total', 'experience_band');

            return collect(ExperienceBand::cases())
                ->mapWithKeys(fn (ExperienceBand $b) => [$b->getLabel() => (int) ($counts[$b->value] ?? 0)])
                ->all();
        });
    }

    /**
     * @return array<string, int> availability label => members available
     */
    public static function availability(): array
    {
        return Cache::remember('gspn.admin.availability', self::TTL, function () {
            $rows = MemberProfile::query()->pluck('availability');

            return collect(MemberProfile::AVAILABILITY_FLAGS)
                ->mapWithKeys(fn ($label, $flag) => [$label => $rows->filter(fn ($a) => (bool) (((array) $a)[$flag] ?? false))->count()])
                ->all();
        });
    }

    /**
     * New registrations per week for the last N weeks (database-agnostic: grouped in PHP).
     *
     * @return array<string, int> week label => registrations
     */
    public static function registrationsPerWeek(int $weeks = 12): array
    {
        return Cache::remember("gspn.admin.registrations.{$weeks}", self::TTL, function () use ($weeks) {
            $start = now()->startOfWeek()->subWeeks($weeks - 1);

            $dates = MemberProfile::query()
                ->where('created_at', '>=', $start)
                ->pluck('created_at');

            $series = [];
            for ($i = 0; $i < $weeks; $i++) {
                $weekStart = $start->copy()->addWeeks($i);
                $series[$weekStart->format('j M')] = $dates
                    ->filter(fn (Carbon $d) => $d->between($weekStart, $weekStart->copy()->endOfWeek()))
                    ->count();
            }

            return $series;
        });
    }

    public static function forget(): void
    {
        foreach (['overview', 'by-country.10', 'by-lga', 'by-sector', 'by-qualification', 'by-experience', 'availability', 'registrations.12'] as $key) {
            Cache::forget("gspn.admin.{$key}");
        }
    }
}
