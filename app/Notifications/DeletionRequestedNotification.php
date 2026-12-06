<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent to the member (confirmation) and to the GSPN admin inbox (action needed).
 */
class DeletionRequestedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public User $member, public bool $forAdmin = false) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        if ($this->forAdmin) {
            return (new MailMessage)
                ->subject('Account deletion requested')
                ->line("Member #{$this->member->id} has withdrawn consent and asked for their account to be deleted.")
                ->line('Please review and delete the account within 30 days, as the privacy policy promises.')
                ->action('Open the admin panel', url('/admin'));
        }

        return (new MailMessage)
            ->subject('We received your request to delete your account')
            ->line('We’ve received your request to withdraw consent and delete your Global Scholars & Professionals Network account.')
            ->line('An administrator will delete your profile, uploads and contact records within 30 days. You don’t need to do anything else.')
            ->line('If you didn’t make this request, reply to this email straight away.');
    }
}
