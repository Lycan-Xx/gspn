<?php

namespace App\Filament\Resources\Members\Actions;

use App\Actions\DeleteMember;
use App\Enums\AccountStatus;
use App\Enums\VerificationStatus;
use App\Filament\Resources\Members\MemberResource;
use App\Models\AdminNote;
use App\Models\MemberProfile;
use App\Notifications\MessageFromGspnNotification;
use App\Notifications\ProfileReviewedNotification;
use App\Support\AdminLog;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Admin actions on a member, shared by the members table and the member page.
 */
final class MemberActions
{
    public static function verify(): Action
    {
        return Action::make('verify')
            ->label('Verify')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->visible(fn (MemberProfile $record) => $record->verification_status !== VerificationStatus::Verified)
            ->requiresConfirmation()
            ->modalHeading('Verify this profile?')
            ->modalDescription('Only verify when you have checked the member’s information, for example against certificates or a trusted reference.')
            ->schema([
                Toggle::make('notify')->label('Email the member to let them know')->default(true),
            ])
            ->action(function (MemberProfile $record, array $data) {
                $record->update([
                    'verification_status' => VerificationStatus::Verified,
                    'verified_at' => now(),
                    'verified_by' => auth()->id(),
                    'verification_note' => null,
                ]);

                if ($data['notify'] ?? false) {
                    $record->user->notify(new ProfileReviewedNotification(verified: true));
                }

                AdminLog::record('member.verified', "Verified member #{$record->user_id}", $record);
                Notification::make()->title('Profile verified')->success()->send();
            });
    }

    public static function requestCorrection(): Action
    {
        return Action::make('requestCorrection')
            ->label('Request correction')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('warning')
            ->modalHeading('Ask the member to correct their profile')
            ->modalSubmitActionLabel('Send request')
            ->schema([
                Textarea::make('note')
                    ->label('What needs correcting or adding?')
                    ->helperText('The member sees this note in their email and on their account page.')
                    ->required()
                    ->maxLength(1000)
                    ->rows(4),
            ])
            ->action(function (MemberProfile $record, array $data) {
                $record->update([
                    'verification_status' => VerificationStatus::Rejected,
                    'verification_note' => $data['note'],
                    'verified_at' => null,
                    'verified_by' => null,
                ]);

                $record->user->notify(new ProfileReviewedNotification(verified: false, note: $data['note']));

                AdminLog::record('member.correction_requested', "Requested a correction from member #{$record->user_id}", $record);
                Notification::make()->title('Correction requested')->success()->send();
            });
    }

    public static function contact(): Action
    {
        return Action::make('contact')
            ->label('Contact')
            ->icon(Heroicon::OutlinedEnvelope)
            ->color('primary')
            ->disabled(fn (MemberProfile $record) => ! $record->contactable_by_gspn || $record->deletion_requested_at !== null)
            ->tooltip(fn (MemberProfile $record) => $record->contactable_by_gspn
                ? null
                : 'This member hasn’t agreed to be contacted by the network.')
            ->modalHeading(fn (MemberProfile $record) => 'Email '.$record->user->name)
            ->modalDescription('Sent from the network’s address. Replies go to the admin inbox.')
            ->modalSubmitActionLabel('Send email')
            ->schema([
                TextInput::make('subject')->required()->maxLength(150),
                Textarea::make('body')->label('Message')->required()->maxLength(5000)->rows(8)
                    ->helperText('Leave a blank line between paragraphs.'),
            ])
            ->action(function (MemberProfile $record, array $data) {
                abort_unless($record->contactable_by_gspn, 403);

                $record->user->notify(new MessageFromGspnNotification($data['subject'], $data['body']));

                AdminLog::record('member.contacted', "Emailed member #{$record->user_id}", $record, ['subject' => $data['subject']]);
                Notification::make()->title('Email sent')->success()->send();
            });
    }

    public static function addNote(): Action
    {
        return Action::make('addNote')
            ->label('Add note')
            ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
            ->color('gray')
            ->modalHeading('Internal note')
            ->modalDescription('Only administrators see notes.')
            ->schema([
                Textarea::make('body')->label('Note')->required()->maxLength(2000)->rows(4),
            ])
            ->action(function (MemberProfile $record, array $data) {
                AdminNote::create([
                    'member_profile_id' => $record->id,
                    'author_id' => auth()->id(),
                    'body' => $data['body'],
                ]);

                Notification::make()->title('Note added')->success()->send();
            });
    }

    public static function suspend(): Action
    {
        return Action::make('suspend')
            ->label('Suspend account')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->visible(fn (MemberProfile $record) => $record->user->isActive())
            ->requiresConfirmation()
            ->modalDescription('The member will be signed out and can’t sign in until you reactivate the account. Their data is kept.')
            ->action(function (MemberProfile $record) {
                $record->user->update(['status' => AccountStatus::Suspended]);

                AdminLog::record('member.suspended', "Suspended member #{$record->user_id}", $record);
                Notification::make()->title('Account suspended')->success()->send();
            });
    }

    public static function reactivate(): Action
    {
        return Action::make('reactivate')
            ->label('Reactivate account')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('success')
            ->visible(fn (MemberProfile $record) => ! $record->user->isActive())
            ->requiresConfirmation()
            ->action(function (MemberProfile $record) {
                $record->user->update(['status' => AccountStatus::Active]);

                AdminLog::record('member.reactivated', "Reactivated member #{$record->user_id}", $record);
                Notification::make()->title('Account reactivated')->success()->send();
            });
    }

    public static function deletePermanently(): Action
    {
        return Action::make('deletePermanently')
            ->label('Delete permanently')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Delete this member permanently?')
            ->modalDescription(fn (MemberProfile $record) => $record->deletion_requested_at
                ? 'The member asked for this on '.$record->deletion_requested_at->format('j F Y').'. Their account, profile, uploads and consent records will be deleted. This can’t be undone.'
                : 'The member has NOT asked to be deleted. Their account, profile, uploads and consent records will be deleted. This can’t be undone.')
            ->schema([
                TextInput::make('confirm')
                    ->label('Type DELETE to confirm')
                    ->required()
                    ->in(['DELETE'])
                    ->validationMessages(['in' => 'Type DELETE in capital letters to confirm.']),
            ])
            ->modalSubmitActionLabel('Delete permanently')
            ->successNotificationTitle('Member deleted')
            ->successRedirectUrl(fn () => MemberResource::getUrl('index'))
            ->action(function (MemberProfile $record, DeleteMember $deleteMember, Action $action) {
                $deleteMember->handle($record);
                $action->success();
            });
    }
}
