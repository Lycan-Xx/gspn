<?php

namespace App\Filament\Widgets;

use App\Support\AdminStats;

class MembersByCountryChart extends BaseBarChart
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Top countries of residence';

    protected bool $horizontal = false;

    protected int | string | array $columnSpan = 1;

    protected function series(): array
    {
        return AdminStats::byCountry();
    }
}
