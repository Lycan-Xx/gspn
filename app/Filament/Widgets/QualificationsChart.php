<?php

namespace App\Filament\Widgets;

use App\Support\AdminStats;
use Filament\Widgets\ChartWidget;

class QualificationsChart extends ChartWidget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 3];

    protected ?string $heading = 'Highest qualification';

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '280px';

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $series = AdminStats::byQualification();

        return [
            'datasets' => [[
                'data' => array_values($series),
                'backgroundColor' => ['#0F4C45', '#1E6B60', '#3F8A7E', '#74ADA2', '#A9CEC6', '#C17F24', '#DFAA55', '#EBC98A', '#8A5A14', '#5E6661'],
                'borderWidth' => 0,
            ]],
            'labels' => array_keys($series),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['position' => 'right']],
            'scales' => ['x' => ['display' => false], 'y' => ['display' => false]],
            'cutout' => '62%',
        ];
    }
}
