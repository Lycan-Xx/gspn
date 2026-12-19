<?php

namespace App\Filament\Resources\Campaigns\Pages;

use App\Filament\Resources\Campaigns\Actions\CampaignActions;
use App\Filament\Resources\Campaigns\CampaignResource;
use App\Models\Campaign;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewCampaign extends ViewRecord
{
    protected static string $resource = CampaignResource::class;

    public function getTitle(): string|Htmlable
    {
        return $this->getRecord()->subject;
    }

    protected function getHeaderActions(): array
    {
        return [
            CampaignActions::sendNow(),
            CampaignActions::schedule(),
            CampaignActions::sendTest(),
            EditAction::make()->visible(fn (Campaign $record) => $record->isEditable()),
        ];
    }
}
