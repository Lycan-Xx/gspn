<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

/**
 * A six-column grid on large screens so widgets sit in halves and thirds without gaps;
 * one column below that, where charts read best full width.
 */
class Dashboard extends BaseDashboard
{
    public function getColumns(): int|array
    {
        return ['default' => 1, 'lg' => 6];
    }
}
