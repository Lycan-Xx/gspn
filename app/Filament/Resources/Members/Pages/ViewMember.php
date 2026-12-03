<?php

namespace App\Filament\Resources\Members\Pages;

use App\Filament\Resources\Members\Actions\MemberActions;
use App\Filament\Resources\Members\MemberResource;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewMember extends ViewRecord
{
    protected static string $resource = MemberResource::class;

    public function getTitle(): string | Htmlable
    {
        return $this->getRecord()->user?->name ?? 'Member';
    }

    protected function getHeaderActions(): array
    {
        return [
            MemberActions::verify(),
            MemberActions::contact(),
            ActionGroup::make([
                MemberActions::requestCorrection(),
                MemberActions::addNote(),
                MemberActions::suspend(),
                MemberActions::reactivate(),
                MemberActions::deletePermanently(),
            ])->label('More')->button()->color('gray'),
        ];
    }
}
