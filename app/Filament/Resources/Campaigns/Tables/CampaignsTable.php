<?php

namespace App\Filament\Resources\Campaigns\Tables;

use App\Enums\CampaignStatus;
use App\Filament\Resources\Campaigns\Actions\CampaignActions;
use App\Filament\Resources\Campaigns\Schemas\CampaignForm;
use App\Models\Campaign;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CampaignsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('subject')
                    ->searchable()
                    ->weight(FontWeight::Medium)
                    ->limit(60)
                    ->wrap()
                    ->description(fn (Campaign $record) => $record->type->getLabel().' · '.$record->audience->getLabel()),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('recipient_count')
                    ->label('Recipients')
                    ->numeric()
                    ->placeholder('—')
                    ->visibleFrom('md'),
                TextColumn::make('scheduled_at')
                    ->label('Scheduled')
                    ->dateTime('j M Y, H:i')
                    ->placeholder('—')
                    ->visibleFrom('lg'),
                TextColumn::make('sent_at')
                    ->label('Sent')
                    ->dateTime('j M Y, H:i')
                    ->placeholder('—')
                    ->visibleFrom('lg'),
                TextColumn::make('creator.name')
                    ->label('Created by')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Created')
                    ->date('j M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->searchPlaceholder('Search campaigns')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(CampaignStatus::options()),
                SelectFilter::make('type')
                    ->label('Type')
                    ->options(CampaignForm::typeOptions()),
            ])
            ->recordActions([
                ViewAction::make()->hiddenLabel()->tooltip('View'),
                CampaignActions::edit()->hiddenLabel()->tooltip('Edit'),
                CampaignActions::sendNow()->hiddenLabel()->tooltip(fn (Campaign $record) => $record->status === CampaignStatus::Failed ? 'Retry send' : 'Send now'),
                CampaignActions::schedule()->hiddenLabel()->tooltip('Schedule'),
                CampaignActions::sendTest()->hiddenLabel()->tooltip('Send test'),
                DeleteAction::make()
                    ->hiddenLabel()
                    ->tooltip('Delete')
                    ->visible(fn (Campaign $record) => $record->isEditable()),
            ])
            ->emptyStateHeading('No campaigns yet')
            ->emptyStateDescription('Write an invitation or newsletter and send it to your contacts.')
            ->emptyStateIcon(Heroicon::OutlinedPaperAirplane)
            ->paginated([25, 50, 100]);
    }
}
