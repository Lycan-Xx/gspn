<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Highest academic or professional qualification.
 */
enum Qualification: string implements HasLabel
{
    case Ssce = 'ssce';
    case Ond = 'ond';
    case Nce = 'nce';
    case Hnd = 'hnd';
    case Bachelors = 'bachelors';
    case Pgd = 'pgd';
    case Masters = 'masters';
    case Doctorate = 'doctorate';
    case Professional = 'professional';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Ssce => 'SSCE / O-Level',
            self::Ond => 'OND',
            self::Nce => 'NCE',
            self::Hnd => 'HND',
            self::Bachelors => 'Bachelor\'s degree',
            self::Pgd => 'Postgraduate diploma',
            self::Masters => 'Master\'s degree',
            self::Doctorate => 'Doctorate (PhD, MD, etc.)',
            self::Professional => 'Professional qualification',
            self::Other => 'Other',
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
