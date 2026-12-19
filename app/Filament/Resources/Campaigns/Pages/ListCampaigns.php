<?php

namespace App\Filament\Resources\Campaigns\Pages;

use App\Enums\CampaignStatus;
use App\Filament\Resources\Campaigns\CampaignResource;
use App\Models\Campaign;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListCampaigns extends ListRecords
{
    protected static string $resource = CampaignResource::class;

    public function getSubheading(): ?string
    {
        return CampaignResource::sendingNotice() ?? 'Write an invitation or newsletter and send it to opted-in members or your invitee list.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New campaign'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All')->badge(fn () => Campaign::count() ?: null),
            'draft' => Tab::make('Drafts')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', CampaignStatus::Draft->value)),
            'scheduled' => Tab::make('Scheduled')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', CampaignStatus::Scheduled->value))
                ->badge(fn () => Campaign::where('status', CampaignStatus::Scheduled->value)->count() ?: null),
            'sent' => Tab::make('Sent')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', CampaignStatus::Sent->value)),
            'failed' => Tab::make('Failed')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', CampaignStatus::Failed->value))
                ->badge(fn () => Campaign::where('status', CampaignStatus::Failed->value)->count() ?: null)
                ->badgeColor('danger'),
        ];
    }
}
