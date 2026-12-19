<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Lifecycle of a known email address in the outreach list (spec §6 "Outreach").
 */
enum ContactStatus: string implements HasColor, HasLabel
{
    case Imported = 'imported';
    case Invited = 'invited';
    case Registered = 'registered';
    case Unsubscribed = 'unsubscribed';
    case Bounced = 'bounced';
    case Complained = 'complained';

    public function getLabel(): string
    {
        return match ($this) {
            self::Imported => 'Imported',
            self::Invited => 'Invited',
            self::Registered => 'Registered',
            self::Unsubscribed => 'Unsubscribed',
            self::Bounced => 'Bounced',
            self::Complained => 'Complained',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Imported => 'gray',
            self::Invited => 'info',
            self::Registered => 'success',
            self::Unsubscribed => 'warning',
            self::Bounced, self::Complained => 'danger',
        };
    }

    /**
     * Statuses that can no longer receive email until the person re-subscribes.
     *
     * @return list<self>
     */
    public static function suppressed(): array
    {
        return [self::Unsubscribed, self::Bounced, self::Complained];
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
