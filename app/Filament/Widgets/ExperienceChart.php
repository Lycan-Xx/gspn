<?php

namespace App\Filament\Widgets;

use App\Support\AdminStats;

class ExperienceChart extends BaseBarChart
{
    protected static ?int $sort = 6;

    protected ?string $heading = 'Years of experience';

    protected bool $horizontal = false;

    protected int | string | array $columnSpan = 1;

    protected function series(): array
    {
        return AdminStats::byExperience();
    }
}
