<?php

namespace App\Filament\Resources\ContributionTypes\Pages;

use App\Filament\Resources\ContributionTypes\ContributionTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageContributionTypes extends ManageRecords
{
    protected static string $resource = ContributionTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
