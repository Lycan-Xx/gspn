<?php

namespace App\Filament\Widgets;

use App\Support\AdminStats;

class MembersByLgaChart extends BaseBarChart
{
    protected static ?int $sort = 4;

    protected ?string $heading = 'Members by LGA of origin';

    protected bool $horizontal = false;

    protected int | string | array $columnSpan = 'full';

    protected function series(): array
    {
        return AdminStats::byLga();
    }
}
