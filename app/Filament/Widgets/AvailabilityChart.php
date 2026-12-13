<?php

namespace App\Filament\Widgets;

use App\Support\AdminStats;

class AvailabilityChart extends BaseBarChart
{
    protected static ?int $sort = 7;

    protected ?string $heading = 'Available for';

    protected bool $horizontal = true;

    protected ?string $maxHeight = '260px';

    protected int|string|array $columnSpan = 'full';

    protected function series(): array
    {
        return AdminStats::availability();
    }
}
