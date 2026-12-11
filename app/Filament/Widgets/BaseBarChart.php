<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;

/**
 * Shared look for the dashboard bar charts: GSPN green bars, no legend, whole-number axis.
 */
abstract class BaseBarChart extends ChartWidget
{
    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '320px';

    protected bool $horizontal = false;

    /** What the bars count, for the tooltip. */
    protected string $seriesLabel = 'Members';

    /**
     * @return array<string, int>
     */
    abstract protected function series(): array;

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $series = $this->series();

        return [
            'datasets' => [[
                'label' => $this->seriesLabel,
                'data' => array_values($series),
                'backgroundColor' => '#0F4C45',
                'hoverBackgroundColor' => '#C17F24',
                'borderRadius' => 4,
                'maxBarThickness' => 28,
            ]],
            'labels' => array_keys($series),
        ];
    }

    protected function getOptions(): array
    {
        $valueAxis = $this->horizontal ? 'x' : 'y';

        return [
            'indexAxis' => $this->horizontal ? 'y' : 'x',
            'plugins' => ['legend' => ['display' => false]],
            'scales' => [
                $valueAxis => ['beginAtZero' => true, 'ticks' => ['precision' => 0]],
            ],
        ];
    }
}
