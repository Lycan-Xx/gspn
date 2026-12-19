<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * The two kinds of outreach email (spec §7.4 "Campaigns").
 */
enum CampaignType: string implements HasLabel
{
    case Invitation = 'invitation';
    case Newsletter = 'newsletter';

    public function getLabel(): string
    {
        return match ($this) {
            self::Invitation => 'Invitation',
            self::Newsletter => 'Newsletter',
        };
    }
}
