<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Kind of entry in a member's qualifications list.
 */
enum QualificationType: string implements HasLabel
{
    case Degree = 'degree';
    case Certification = 'certification';
    case Membership = 'membership';

    public function getLabel(): string
    {
        return match ($this) {
            self::Degree => 'Degree or diploma',
            self::Certification => 'Professional certification',
            self::Membership => 'Professional membership',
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
