<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Length of engagement a member is open to.
 */
enum EngagementTerm: string implements HasLabel
{
    case Short = 'short';
    case Long = 'long';
    case Both = 'both';

    public function getLabel(): string
    {
        return match ($this) {
            self::Short => 'Short-term',
            self::Long => 'Long-term',
            self::Both => 'Short or long-term',
        };
    }

    /**
     * Value => label pairs for selects.
     *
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
