<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Kind of programme admins can create for members to record.
 */
enum ProgrammeType: string implements HasLabel
{
    case Scholarship = 'scholarship';
    case Event = 'event';

    public function getLabel(): string
    {
        return match ($this) {
            self::Scholarship => 'Scholarship',
            self::Event => 'Event or programme',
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
