<?php

namespace App\Filament\Resources\Enquiries\Pages;

use App\Enums\EnquiryStatus;
use App\Filament\Resources\Enquiries\EnquiryResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewEnquiry extends ViewRecord
{
    protected static string $resource = EnquiryResource::class;

    public function mount(int | string $record): void
    {
        parent::mount($record);

        // Opening an enquiry marks it as read
        if ($this->getRecord()->status === EnquiryStatus::New) {
            $this->getRecord()->update(['status' => EnquiryStatus::Read]);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            EnquiryResource::replyAction()->button(),
            Action::make('archive')
                ->label('Archive')
                ->icon(Heroicon::OutlinedArchiveBox)
                ->color('gray')
                ->visible(fn () => $this->getRecord()->status !== EnquiryStatus::Archived)
                ->action(function () {
                    $this->getRecord()->update(['status' => EnquiryStatus::Archived]);
                    $this->redirect(EnquiryResource::getUrl('index'));
                }),
            DeleteAction::make(),
        ];
    }
}
