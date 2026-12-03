<?php

namespace App\Filament\Widgets;

use App\Support\AdminStats;

class AvailabilityChart extends BaseBarChart
{
    protected static ?int $sort = 7;

    protected ?string $heading = 'Available for';

    protected bool $horizontal = true;

    protected int | string | array $columnSpan = 1;

    protected function series(): array
    {
        return AdminStats::availability();
    }
}
