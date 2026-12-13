<?php

namespace App\Filament\Resources\PtdfAlumni\Widgets;

use App\Filament\Widgets\BaseBarChart;
use App\Models\PtdfAlumniResponse;

class AlumniByLgaChart extends BaseBarChart
{
    protected ?string $heading = 'By local government';

    protected bool $horizontal = false;

    protected string $seriesLabel = 'Responses';

    protected function series(): array
    {
        return PtdfAlumniResponse::query()
            ->whereNotNull('local_government')
            ->selectRaw('local_government, count(*) as total')
            ->groupBy('local_government')
            ->orderByDesc('total')
            ->pluck('total', 'local_government')
            ->map(fn ($n) => (int) $n)
            ->all();
    }
}
