<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Who a campaign is addressed to (spec §6 "campaigns").
 */
enum CampaignAudience: string implements HasLabel
{
    case Invitees = 'invitees';
    case Members = 'members';
    case Filtered = 'filtered';
    case Selected = 'selected';

    public function getLabel(): string
    {
        return match ($this) {
            self::Invitees => 'Invitees not yet registered',
            self::Members => 'All opted-in members',
            self::Filtered => 'Filtered opted-in members',
            self::Selected => 'Selected members',
        };
    }

    /**
     * Audiences allowed for each campaign type.
     *
     * @return list<self>
     */
    public static function forType(CampaignType $type): array
    {
        return $type === CampaignType::Invitation
            ? [self::Invitees]
            : [self::Members, self::Filtered, self::Selected];
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }
}
