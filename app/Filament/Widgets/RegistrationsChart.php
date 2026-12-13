<?php

namespace App\Filament\Widgets;

use App\Support\AdminStats;
use Filament\Widgets\ChartWidget;

class RegistrationsChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 3];

    protected ?string $heading = 'New registrations per week';

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '320px';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $series = AdminStats::registrationsPerWeek(12);

        return [
            'datasets' => [[
                'label' => 'Registrations',
                'data' => array_values($series),
                'borderColor' => '#0F4C45',
                'backgroundColor' => 'rgba(15, 76, 69, 0.08)',
                'pointBackgroundColor' => '#C17F24',
                'fill' => true,
                'tension' => 0.3,
            ]],
            'labels' => array_keys($series),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
        ];
    }
}
