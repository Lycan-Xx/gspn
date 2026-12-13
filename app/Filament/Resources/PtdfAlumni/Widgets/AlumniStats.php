<?php

namespace App\Filament\Resources\PtdfAlumni\Widgets;

use App\Models\PtdfAlumniResponse;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class AlumniStats extends StatsOverviewWidget
{
    /** The headline numbers render with the page instead of popping in after it. */
    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int|array
    {
        return ['default' => 1, 'sm' => 2, 'xl' => 4];
    }

    protected function getStats(): array
    {
        $query = PtdfAlumniResponse::query();
        $years = (clone $query)->whereNotNull('scholarship_start_year');

        return [
            Stat::make('Responses', Number::format((clone $query)->count()))
                ->description((clone $query)->where('created_at', '>=', now()->subWeek())->count().' in the last 7 days')
                ->descriptionIcon(Heroicon::OutlinedInboxArrowDown),
            Stat::make('Local governments', Number::format((clone $query)->whereNotNull('local_government')->distinct()->count('local_government')))
                ->description('of 21 in Adamawa')
                ->descriptionIcon(Heroicon::OutlinedMapPin),
            Stat::make('Universities', Number::format((clone $query)->whereNotNull('university')->distinct()->count('university')))
                ->description('named in responses')
                ->descriptionIcon(Heroicon::OutlinedBuildingLibrary),
            Stat::make('Scholarship years', ($years->min('scholarship_start_year') ?? '—').' – '.((clone $query)->max('scholarship_start_year') ?? '—'))
                ->description('earliest to latest start year')
                ->descriptionIcon(Heroicon::OutlinedCalendar),
        ];
    }
}
