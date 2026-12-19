<?php

namespace App\Filament\Resources\Campaigns\Actions;

use App\Filament\Resources\Campaigns\CampaignResource;
use App\Models\Campaign;
use App\Support\Outreach\CampaignTester;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Actions on a campaign, shared by the campaigns table and the view/edit pages.
 */
final class CampaignActions
{
    public static function sendTest(): Action
    {
        return Action::make('sendTest')
            ->label('Send test')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->color('gray')
            ->modalHeading('Send a test email')
            ->modalDescription('Sends a copy of this campaign through the app’s email connection, with a placeholder unsubscribe link instead of a live one. It does not count as a send and no contacts are contacted.')
            ->modalSubmitActionLabel('Send test')
            ->schema([
                TextInput::make('email')
                    ->label('Send to')
                    ->email()
                    ->required()
                    ->default(fn () => auth()->user()?->email)
                    ->maxLength(190),
            ])
            ->action(function (Campaign $record, array $data, CampaignTester $tester) {
                $tester->send($record, $data['email']);

                Notification::make()
                    ->title('Test email sent')
                    ->body('It went through the app’s configured email connection. Check the inbox for '.$data['email'].'.')
                    ->success()
                    ->send();
            });
    }

    public static function edit(): Action
    {
        return Action::make('edit')
            ->label('Edit')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->url(fn (Campaign $record) => CampaignResource::getUrl('edit', ['record' => $record]))
            ->visible(fn (Campaign $record) => $record->isEditable());
    }
}
