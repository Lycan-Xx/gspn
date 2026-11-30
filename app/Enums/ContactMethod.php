<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Member's preferred way to be contacted.
 */
enum ContactMethod: string implements HasLabel
{
    case Email = 'email';
    case Phone = 'phone';
    case WhatsApp = 'whatsapp';

    public function getLabel(): string
    {
        return match ($this) {
            self::Email => 'Email',
            self::Phone => 'Phone call',
            self::WhatsApp => 'WhatsApp',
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
