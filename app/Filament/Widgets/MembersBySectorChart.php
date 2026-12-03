<?php

namespace App\Filament\Widgets;

use App\Support\AdminStats;

class MembersBySectorChart extends BaseBarChart
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Members by sector';

    protected bool $horizontal = true;

    protected ?string $maxHeight = '520px';

    protected int | string | array $columnSpan = 'full';

    protected function series(): array
    {
        return AdminStats::bySector();
    }
}
