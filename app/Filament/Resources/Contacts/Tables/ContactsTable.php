<?php

namespace App\Filament\Resources\Contacts\Tables;

use App\Enums\ContactStatus;
use App\Models\Contact;
use App\Support\AdminLog;
use App\Support\Resend\ResendGateway;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ContactsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('email')
                    ->searchable()
                    ->copyable()
                    ->weight(FontWeight::Medium)
                    ->description(fn (Contact $record) => $record->displayName()),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('first_name')->label('First name')->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('last_name')->label('Last name')->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('user.name')
                    ->label('Member account')
                    ->placeholder('Not registered')
                    ->visibleFrom('lg'),
                TextColumn::make('source')
                    ->label('Source')
                    ->limit(30)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('unsubscribed_at')
                    ->label('Unsubscribed')
                    ->dateTime('j M Y')
                    ->placeholder('—')
                    ->visibleFrom('xl'),
                TextColumn::make('created_at')
                    ->label('Added')
                    ->date('j M Y')
                    ->sortable()
                    ->toggleable()
                    ->visibleFrom('xl'),
            ])
            ->searchPlaceholder('Search email, first or last name')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(ContactStatus::options()),
            ])
            ->recordActions([
                Action::make('delete')
                    ->label('Remove')
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->hiddenLabel()
                    ->tooltip('Remove contact')
                    ->visible(fn (Contact $record) => $record->status !== ContactStatus::Registered)
                    ->requiresConfirmation()
                    ->modalHeading('Remove this contact?')
                    ->modalDescription('They will be removed from the outreach list and from Resend. Imported contacts can be added again later.')
                    ->action(function (Contact $record, ResendGateway $resend) {
                        if ($record->resend_contact_id && $resend->configured()) {
                            try {
                                $resend->removeContact($record->resend_contact_id);
                            } catch (\Throwable $e) {
                                report($e);
                                Notification::make()
                                    ->title('Could not remove the contact from Resend')
                                    ->body('The contact is still in the outreach list. Try again, or check the Resend connection.')
                                    ->danger()
                                    ->send();

                                return;
                            }
                        }

                        $id = $record->id;
                        $record->delete();

                        AdminLog::record('contact.removed', "Removed outreach contact #{$id}");
                        Notification::make()->title('Contact removed')->success()->send();
                    }),
            ])
            ->emptyStateHeading('No contacts yet')
            ->emptyStateDescription('Import a CSV of email addresses, or add members — registered members appear here automatically.')
            ->emptyStateIcon(Heroicon::OutlinedUsers)
            ->paginated([25, 50, 100]);
    }

    /**
     * Query used by the status tabs on the list page.
     */
    public static function statusQuery(Builder $query, string $key): Builder
    {
        return match ($key) {
            'invitees' => $query->whereIn('status', [ContactStatus::Imported->value, ContactStatus::Invited->value]),
            'members' => $query->where('status', ContactStatus::Registered->value),
            'unsubscribed' => $query->where('status', ContactStatus::Unsubscribed->value),
            'suppressed' => $query->whereIn('status', [ContactStatus::Bounced->value, ContactStatus::Complained->value]),
            default => $query,
        };
    }
}
