<?php

namespace App\Filament\Resources\PtdfAlumni\Widgets;

use App\Filament\Widgets\BaseBarChart;
use App\Models\PtdfAlumniResponse;

class AlumniByYearChart extends BaseBarChart
{
    protected ?string $heading = 'By scholarship start year';

    protected string $seriesLabel = 'Responses';

    protected function series(): array
    {
        return PtdfAlumniResponse::query()
            ->whereNotNull('scholarship_start_year')
            ->selectRaw('scholarship_start_year, count(*) as total')
            ->groupBy('scholarship_start_year')
            ->orderBy('scholarship_start_year')
            ->pluck('total', 'scholarship_start_year')
            ->mapWithKeys(fn ($n, $year) => [(string) $year => (int) $n])
            ->all();
    }
}
