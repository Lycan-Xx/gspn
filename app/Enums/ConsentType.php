<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Kinds of consent recorded in the consents log.
 */
enum ConsentType: string implements HasLabel
{
    case DataProcessing = 'data_processing';
    case ContactByGspn = 'contact_by_gspn';
    case Newsletter = 'newsletter';
    case ShareWithPartners = 'share_with_partners';

    public function getLabel(): string
    {
        return match ($this) {
            self::DataProcessing => 'Processing of my data by the Global Scholars & Professionals Network',
            self::ContactByGspn => 'The network may contact me about opportunities',
            self::Newsletter => 'Updates and newsletter from the network',
            self::ShareWithPartners => 'Share my profile with approved partner organisations',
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
