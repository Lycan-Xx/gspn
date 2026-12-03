<?php

namespace App\Filament\Resources\Admins\Pages;

use App\Enums\AccountStatus;
use App\Filament\Resources\Admins\AdminResource;
use App\Models\User;
use App\Notifications\AdminInvitationNotification;
use App\Support\AdminLog;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Str;

class ManageAdmins extends ManageRecords
{
    protected static string $resource = AdminResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Add admin')
                ->modalDescription('They’ll get an email inviting them to choose a password. Every sign-in also needs a one-time code sent to their email.')
                ->mutateDataUsing(fn (array $data) => $data + [
                    'password' => Str::password(32),
                    'status' => AccountStatus::Active->value,
                    'email_verified_at' => now(),
                ])
                ->after(function (User $record) {
                    $record->forceFill(['has_email_authentication' => true])->save();
                    $record->notify(new AdminInvitationNotification);
                    AdminLog::record('admin.created', "Added admin #{$record->id}", $record, ['role' => $record->role?->value]);
                })
                ->successNotificationTitle('Admin added and invited by email'),
        ];
    }
}
