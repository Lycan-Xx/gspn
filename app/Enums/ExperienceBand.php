<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Years of professional experience, banded for reporting.
 */
enum ExperienceBand: string implements HasLabel
{
    case ZeroToTwo = '0_2';
    case ThreeToFive = '3_5';
    case SixToTen = '6_10';
    case ElevenToFifteen = '11_15';
    case SixteenToTwenty = '16_20';
    case TwentyPlus = '20_plus';

    public function getLabel(): string
    {
        return match ($this) {
            self::ZeroToTwo => '0–2 years',
            self::ThreeToFive => '3–5 years',
            self::SixToTen => '6–10 years',
            self::ElevenToFifteen => '11–15 years',
            self::SixteenToTwenty => '16–20 years',
            self::TwentyPlus => '20+ years',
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
