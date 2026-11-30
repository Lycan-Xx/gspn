<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Optional, self-declared.
 */
enum Gender: string implements HasLabel
{
    case Female = 'female';
    case Male = 'male';
    case PreferNotToSay = 'prefer_not_to_say';

    public function getLabel(): string
    {
        return match ($this) {
            self::Female => 'Female',
            self::Male => 'Male',
            self::PreferNotToSay => 'Prefer not to say',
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
