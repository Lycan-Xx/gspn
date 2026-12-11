<?php

namespace App\Filament\Resources\PtdfAlumni\Pages;

use App\Filament\Resources\PtdfAlumni\PtdfAlumniResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewPtdfAlumniResponse extends ViewRecord
{
    protected static string $resource = PtdfAlumniResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->full_name;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('email')
                ->label('Email')
                ->icon(Heroicon::OutlinedEnvelope)
                ->url(fn () => 'mailto:'.$this->getRecord()->email)
                ->openUrlInNewTab(),
            DeleteAction::make(),
        ];
    }
}
