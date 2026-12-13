<?php

namespace App\Filament\Widgets;

use App\Support\AdminStats;

class MembersByCountryChart extends BaseBarChart
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Top countries of residence';

    protected bool $horizontal = false;

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 3];

    protected function series(): array
    {
        return AdminStats::byCountry();
    }
}
