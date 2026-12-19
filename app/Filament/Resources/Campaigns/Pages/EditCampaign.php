<?php

namespace App\Filament\Resources\Campaigns\Pages;

use App\Filament\Resources\Campaigns\Actions\CampaignActions;
use App\Filament\Resources\Campaigns\CampaignResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCampaign extends EditRecord
{
    protected static string $resource = CampaignResource::class;

    public function getSubheading(): ?string
    {
        return CampaignResource::sendingNotice();
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        abort_unless($this->getRecord()->isEditable(), 403);
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            CampaignActions::sendNow(),
            CampaignActions::schedule(),
            CampaignActions::sendTest(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
