<?php

namespace App\Filament\Resources\Contacts\Pages;

use App\Enums\ContactStatus;
use App\Filament\Resources\Contacts\ContactResource;
use App\Filament\Resources\Contacts\Tables\ContactsTable;
use App\Models\Contact;
use App\Support\AdminLog;
use App\Support\Outreach\ContactImport;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ListContacts extends ListRecords
{
    protected static string $resource = ContactResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('import')
                ->label('Import CSV')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->modalHeading('Import contacts')
                ->modalDescription('Upload a CSV with an “email” column. Optional columns: first_name, last_name. Existing emails are skipped, not overwritten.')
                ->modalSubmitActionLabel('Import')
                ->schema([
                    FileUpload::make('file')
                        ->label('CSV file')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'])
                        ->storeFiles(false)
                        ->required(),
                ])
                ->action(function (array $data, ContactImport $importer, Action $action) {
                    $file = $data['file'] ?? null;
                    if (is_array($file)) {
                        $file = reset($file);
                    }

                    try {
                        if ($file instanceof UploadedFile) {
                            $counts = $importer->import($file);
                        } elseif (is_string($file) && $file !== '') {
                            $disk = Storage::disk(config('filament.default_filesystem_disk', 'local'));
                            $counts = $importer->importPath($disk->path($file), basename($file));
                        } else {
                            throw ValidationException::withMessages(['file' => 'Choose a CSV file to import.']);
                        }
                    } catch (ValidationException $e) {
                        throw $e;
                    } catch (\Throwable $e) {
                        report($e);
                        Notification::make()
                            ->title('Could not read that CSV')
                            ->body('Check that the file is comma-separated and has an “email” column.')
                            ->danger()
                            ->send();
                        $action->halt();

                        return;
                    }

                    AdminLog::record('contacts.imported', 'Imported contacts from CSV', null, $counts);

                    Notification::make()
                        ->title("Imported {$counts['imported']} contacts")
                        ->body("Skipped {$counts['skipped']} invalid or empty rows · {$counts['duplicates']} duplicates skipped.")
                        ->success()
                        ->send();
                }),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All')->badge(fn () => Contact::count() ?: null),
            'invitees' => Tab::make('Invitees')
                ->modifyQueryUsing(fn (Builder $query) => ContactsTable::statusQuery($query, 'invitees'))
                ->badge(fn () => Contact::whereIn('status', [ContactStatus::Imported->value, ContactStatus::Invited->value])->count() ?: null),
            'members' => Tab::make('Members')
                ->modifyQueryUsing(fn (Builder $query) => ContactsTable::statusQuery($query, 'members'))
                ->badge(fn () => Contact::where('status', ContactStatus::Registered->value)->count() ?: null),
            'unsubscribed' => Tab::make('Unsubscribed')
                ->modifyQueryUsing(fn (Builder $query) => ContactsTable::statusQuery($query, 'unsubscribed'))
                ->badge(fn () => Contact::where('status', ContactStatus::Unsubscribed->value)->count() ?: null),
            'suppressed' => Tab::make('Bounced / complained')
                ->modifyQueryUsing(fn (Builder $query) => ContactsTable::statusQuery($query, 'suppressed'))
                ->badge(fn () => Contact::whereIn('status', [ContactStatus::Bounced->value, ContactStatus::Complained->value])->count() ?: null)
                ->badgeColor('danger'),
        ];
    }
}
