<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Filament\Resources\Members\MemberResource;
use App\Support\AdminStats;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class NetworkStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    /** The headline numbers render with the page instead of popping in after it. */
    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    /** One per row on phones, two on tablets, all five in one row on wide screens. */
    protected function getColumns(): int|array
    {
        return ['default' => 1, 'sm' => 2, 'xl' => 5];
    }

    protected function getStats(): array
    {
        $s = AdminStats::overview();
        $verifiedShare = $s['members'] > 0 ? round($s['verified'] / $s['members'] * 100) : 0;

        return [
            Stat::make('Registered professionals', Number::format($s['members']))
                ->description($s['new_this_week'].' new this week')
                ->descriptionIcon(Heroicon::OutlinedUserGroup)
                ->url(MemberResource::getUrl('index')),
            Stat::make('Verified profiles', Number::format($s['verified']))
                ->description($verifiedShare.'% of members · '.$s['pending'].' pending')
                ->descriptionIcon(Heroicon::OutlinedCheckBadge)
                ->color($s['pending'] > 0 ? 'warning' : 'success'),
            Stat::make('Countries represented', Number::format($s['countries']))
                ->description($s['lgas'].' of 21 Adamawa LGAs')
                ->descriptionIcon(Heroicon::OutlinedFlag),
            Stat::make('Sectors represented', Number::format($s['sectors']))
                ->description($s['contactable'].' members open to contact')
                ->descriptionIcon(Heroicon::OutlinedTag),
            Stat::make('New enquiries', Number::format($s['new_enquiries']))
                ->description($s['deletion_requests'] > 0 ? $s['deletion_requests'].' deletion requests waiting' : 'No deletion requests')
                ->descriptionIcon($s['deletion_requests'] > 0 ? Heroicon::OutlinedExclamationTriangle : Heroicon::OutlinedInbox)
                ->color($s['deletion_requests'] > 0 ? 'danger' : 'gray')
                ->url(EnquiryResource::getUrl('index')),
        ];
    }
}
