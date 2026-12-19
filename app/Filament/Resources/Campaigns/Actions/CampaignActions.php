<?php

namespace App\Filament\Resources\Campaigns\Actions;

use App\Enums\CampaignStatus;
use App\Filament\Resources\Campaigns\CampaignResource;
use App\Jobs\SendCampaign;
use App\Models\Campaign;
use App\Support\Outreach\AudienceResolver;
use App\Support\Outreach\CampaignTester;
use App\Support\Resend\ResendGateway;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Actions on a campaign, shared by the campaigns table and the view/edit pages.
 */
final class CampaignActions
{
    private const SETUP_TOOLTIP = 'Add RESEND_API_KEY and a verified sending domain first, then run php artisan newsletter:setup.';

    public static function sendTest(): Action
    {
        return Action::make('sendTest')
            ->label('Send test')
            ->icon(Heroicon::OutlinedBeaker)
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

    public static function sendNow(): Action
    {
        return Action::make('sendNow')
            ->label(fn (Campaign $record) => $record->status === CampaignStatus::Failed ? 'Retry' : 'Send now')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->color('primary')
            ->visible(fn (Campaign $record) => $record->isEditable())
            ->disabled(fn () => ! app(ResendGateway::class)->sendingEnabled())
            ->tooltip(fn () => app(ResendGateway::class)->sendingEnabled() ? null : self::SETUP_TOOLTIP)
            ->requiresConfirmation()
            ->modalHeading(fn (Campaign $record) => $record->status === CampaignStatus::Failed ? 'Retry sending this campaign?' : 'Send this campaign now?')
            ->modalDescription(fn (Campaign $record) => self::recipientSummary($record).' Once handed to Resend it cannot be unsent.')
            ->modalSubmitActionLabel(fn (Campaign $record) => $record->status === CampaignStatus::Failed ? 'Retry send' : 'Send now')
            ->action(function (Campaign $record) {
                $record->update(['scheduled_at' => null, 'error_message' => null]);
                SendCampaign::dispatch($record->id);

                $fresh = $record->fresh();

                if ($fresh->status === CampaignStatus::Failed) {
                    Notification::make()
                        ->title('Campaign could not be sent')
                        ->body($fresh->error_message ?: 'Check the Resend connection and try again.')
                        ->danger()
                        ->send();

                    return;
                }

                if ($fresh->status === CampaignStatus::Sent) {
                    Notification::make()->title('Campaign sent')->success()->send();

                    return;
                }

                Notification::make()
                    ->title('Campaign is being sent')
                    ->body('It will go to Resend when the queue processes it.')
                    ->success()
                    ->send();
            });
    }

    public static function schedule(): Action
    {
        return Action::make('schedule')
            ->label('Schedule')
            ->icon(Heroicon::OutlinedClock)
            ->color('gray')
            ->visible(fn (Campaign $record) => $record->isEditable())
            ->disabled(fn () => ! app(ResendGateway::class)->sendingEnabled())
            ->tooltip(fn () => app(ResendGateway::class)->sendingEnabled() ? null : self::SETUP_TOOLTIP)
            ->fillForm(fn (Campaign $record) => [
                'scheduled_at' => $record->scheduled_at?->format('Y-m-d H:i:s'),
            ])
            ->schema([
                DateTimePicker::make('scheduled_at')
                    ->label('Send at')
                    ->required()
                    ->minDate(now()->addMinute())
                    ->seconds(false),
            ])
            ->modalHeading('Schedule this campaign')
            ->modalDescription(fn (Campaign $record) => self::recipientSummary($record).' Resend holds the campaign and sends it at the time you choose.')
            ->modalSubmitActionLabel('Schedule')
            ->action(function (Campaign $record, array $data) {
                $record->update([
                    'scheduled_at' => Carbon::parse($data['scheduled_at']),
                    'error_message' => null,
                ]);

                SendCampaign::dispatch($record->id);

                $fresh = $record->fresh();

                if ($fresh->status === CampaignStatus::Failed) {
                    Notification::make()
                        ->title('Campaign could not be scheduled')
                        ->body($fresh->error_message ?: 'Check the Resend connection and try again.')
                        ->danger()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title('Campaign scheduled')
                    ->body('Resend will send it at the time you chose.')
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

    private static function recipientSummary(Campaign $campaign): string
    {
        $count = app(AudienceResolver::class)->count($campaign->type, $campaign->audience, (array) ($campaign->filters ?? []));

        if ($count === 0) {
            return 'There are no recipients in this audience yet, so sending will fail until one is added.';
        }

        return "This will go to {$count} recipient".($count === 1 ? '' : 's').' ('.$campaign->audience->getLabel().').';
    }
}
