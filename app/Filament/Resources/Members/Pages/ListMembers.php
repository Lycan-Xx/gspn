<?php

namespace App\Filament\Resources\Members\Pages;

use App\Enums\VerificationStatus;
use App\Filament\Resources\Members\MemberResource;
use App\Models\MemberProfile;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

class ListMembers extends ListRecords
{
    protected static string $resource = MemberResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All'),
            'pending' => Tab::make('Pending review')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('verification_status', VerificationStatus::Pending->value))
                ->badge(fn () => MemberProfile::where('verification_status', VerificationStatus::Pending->value)->count() ?: null),
            'verified' => Tab::make('Verified')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('verification_status', VerificationStatus::Verified->value)),
            'correction' => Tab::make('Needs correction')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('verification_status', VerificationStatus::Rejected->value)),
            'deletion' => Tab::make('Deletion requests')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('deletion_requested_at'))
                ->badge(fn () => MemberProfile::whereNotNull('deletion_requested_at')->count() ?: null)
                ->badgeColor('danger'),
            'onboarding' => Tab::make('Still onboarding')
                ->modifyQueryUsing(fn (Builder $query) => $query->onboardingIncomplete()),
            'duplicates' => Tab::make('Possible duplicates')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('phone', self::duplicatePhones())),
        ];
    }

    /**
     * Phone numbers used by more than one member (spec §7.4 duplicate detection).
     * Emails are unique per account, so a shared phone is the likeliest sign of a duplicate.
     */
    private static function duplicatePhones(): QueryBuilder
    {
        return DB::table('member_profiles')
            ->select('phone')
            ->whereNotNull('phone')
            ->groupBy('phone')
            ->havingRaw('count(*) > 1');
    }
}
