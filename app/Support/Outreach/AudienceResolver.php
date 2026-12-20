<?php

namespace App\Support\Outreach;

use App\Enums\CampaignAudience;
use App\Enums\CampaignType;
use App\Enums\ContactStatus;
use App\Models\Contact;
use App\Models\MemberProfile;
use Illuminate\Database\Eloquent\Builder;

/**
 * Works out who a campaign is addressed to (spec §6 "campaigns"):
 * - Invitees: imported or invited contacts who have not registered.
 * - Members: registered members whose current newsletter consent is on.
 * - Filtered: those opted-in members narrowed by sector, country and/or LGA of origin.
 * - Selected: only the opted-in members an admin picked manually.
 *
 * Resend's Members and Invitees segments are kept in sync by App\Jobs\SyncContactToResend.
 * Filtered and Selected sends reuse the one remaining Resend segment, refilled just before sending.
 */
class AudienceResolver
{
    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Contact>
     */
    public function contacts(CampaignType $type, CampaignAudience $audience, array $filters = []): Builder
    {
        $query = Contact::query();

        if ($audience === CampaignAudience::Invitees) {
            return $query->whereIn('status', [ContactStatus::Imported->value, ContactStatus::Invited->value]);
        }

        $query->where('status', ContactStatus::Registered->value);

        if ($audience === CampaignAudience::Selected) {
            $query->whereIn('id', self::normalizeFilters($filters)['contact_ids']);
        }

        $query->whereHas('user.memberProfile', function (Builder $profile) use ($audience, $filters): void {
            $profile->where('newsletter_opt_in', true)
                ->activeMembers()
                ->whereNull('deletion_requested_at');

            if ($audience === CampaignAudience::Filtered) {
                $this->applyFilters($profile, $filters);
            }
        });

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function count(CampaignType $type, CampaignAudience $audience, array $filters = []): int
    {
        return $this->contacts($type, $audience, $filters)->count();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{sectors: list<int>, countries: list<string>, lgas: list<int>, contact_ids: list<int>}
     */
    public static function normalizeFilters(array $filters): array
    {
        $ids = fn ($value): array => array_values(array_unique(array_filter(array_map('intval', is_array($value) ? $value : []))));
        $codes = fn ($value): array => array_values(array_unique(array_filter(array_map(
            fn ($code) => strtoupper(trim((string) $code)),
            is_array($value) ? $value : [],
        ))));

        return [
            'sectors' => $ids($filters['sectors'] ?? []),
            'countries' => $codes($filters['countries'] ?? []),
            'lgas' => $ids($filters['lgas'] ?? []),
            'contact_ids' => $ids($filters['contact_ids'] ?? []),
        ];
    }

    /**
     * @param  Builder<MemberProfile>  $profile
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $profile, array $filters): void
    {
        $filters = self::normalizeFilters($filters);

        if ($filters['sectors'] !== []) {
            $profile->whereHas('sectors', fn (Builder $sectors) => $sectors->whereIn('sectors.id', $filters['sectors']));
        }

        if ($filters['countries'] !== []) {
            $profile->whereIn('country_code', $filters['countries']);
        }

        if ($filters['lgas'] !== []) {
            $profile->whereIn('lga_id', $filters['lgas']);
        }
    }
}
