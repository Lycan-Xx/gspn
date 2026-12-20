<?php

namespace App\Support\Outreach;

use App\Enums\CampaignAudience;
use App\Enums\CampaignType;
use App\Enums\ContactStatus;
use App\Enums\Role;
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
 * Member audiences are resolved from member profiles, not from `contacts` rows, so a missing
 * contact never hides an opted-in member. Resend segments are filled when the campaign is sent.
 */
class AudienceResolver
{
    /**
     * @return Builder<Contact>
     */
    public function inviteeContacts(): Builder
    {
        return Contact::query()->whereIn('status', [ContactStatus::Imported->value, ContactStatus::Invited->value]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<MemberProfile>
     */
    public function profiles(CampaignType $type, CampaignAudience $audience, array $filters = []): Builder
    {
        if ($audience === CampaignAudience::Invitees) {
            return MemberProfile::query()->whereRaw('1 = 0');
        }

        $filters = self::normalizeFilters($filters);

        $query = MemberProfile::query()
            ->where('newsletter_opt_in', true)
            ->whereNull('deletion_requested_at')
            ->activeMembers()
            ->whereHas('user', fn (Builder $user) => $user->where('role', Role::Member->value));

        $this->excludeSuppressed($query);

        if ($audience === CampaignAudience::Selected) {
            $query->whereIn('id', $this->selectedMemberIds($filters));
        }

        if ($audience === CampaignAudience::Filtered) {
            $this->applyFilters($query, $filters);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function count(CampaignType $type, CampaignAudience $audience, array $filters = []): int
    {
        if ($audience === CampaignAudience::Invitees) {
            return $this->inviteeContacts()->count();
        }

        return $this->profiles($type, $audience, $filters)->count();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{sectors: list<int>, countries: list<string>, lgas: list<int>, member_ids: list<int>, contact_ids: list<int>}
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
            'member_ids' => $ids($filters['member_ids'] ?? []),
            'contact_ids' => $ids($filters['contact_ids'] ?? []),
        ];
    }

    /**
     * Contact rows for the same email that bounced, complained or unsubscribed stay suppressed
     * even if the profile flag was not withdrawn for some reason.
     *
     * @param  Builder<MemberProfile>  $query
     */
    private function excludeSuppressed(Builder $query): void
    {
        $suppressed = array_map(fn (ContactStatus $status): string => $status->value, ContactStatus::suppressed());

        $query->whereNotExists(function ($sub) use ($suppressed): void {
            $sub->selectRaw('1')
                ->from('contacts')
                ->join('users', 'users.id', '=', 'contacts.user_id')
                ->whereColumn('users.id', 'member_profiles.user_id')
                ->whereColumn('contacts.email', 'users.email')
                ->whereIn('contacts.status', $suppressed);
        });
    }

    /**
     * Selected campaigns store member profile ids; contact ids from older drafts are translated
     * through the linked user so those drafts keep working.
     *
     * @param  array<string, mixed>  $filters
     * @return list<int>
     */
    private function selectedMemberIds(array $filters): array
    {
        $ids = $filters['member_ids'];

        if ($filters['contact_ids'] !== []) {
            $userIds = Contact::query()
                ->whereIn('id', $filters['contact_ids'])
                ->whereNotNull('user_id')
                ->pluck('user_id')
                ->all();

            if ($userIds !== []) {
                $legacyIds = MemberProfile::query()
                    ->whereIn('user_id', $userIds)
                    ->pluck('id')
                    ->map(fn ($id): int => (int) $id)
                    ->all();

                $ids = array_values(array_unique([...$ids, ...$legacyIds]));
            }
        }

        return $ids;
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
