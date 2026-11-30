<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Account role. Only admins and super admins can reach the Filament panel.
 */
enum Role: string implements HasColor, HasLabel
{
    case Member = 'member';
    case Admin = 'admin';
    case SuperAdmin = 'super_admin';

    public function getLabel(): string
    {
        return match ($this) {
            self::Member => 'Member',
            self::Admin => 'Admin',
            self::SuperAdmin => 'Super admin',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Member => 'gray',
            self::Admin => 'primary',
            self::SuperAdmin => 'warning',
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

    public function isAdmin(): bool
    {
        return $this === self::Admin || $this === self::SuperAdmin;
    }
}
