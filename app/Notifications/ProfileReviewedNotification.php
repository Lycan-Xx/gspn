<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a member their profile was verified, or what needs correcting.
 */
class ProfileReviewedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public bool $verified, public ?string $note = null) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        if ($this->verified) {
            return (new MailMessage)
                ->subject('Your GSPN profile has been verified')
                ->line('Good news: a GSPN administrator has checked and verified your profile.')
                ->line('Verified profiles are the first GSPN looks to when a need arises in your field.')
                ->action('View your profile', url('/account'));
        }

        $message = (new MailMessage)
            ->subject('Please update your GSPN profile')
            ->line('A GSPN administrator reviewed your profile and asked for a correction or more information:');

        if ($this->note) {
            $message->line('“'.$this->note.'”');
        }

        return $message
            ->action('Update your profile', url('/account/profile'))
            ->line('Once you’ve made the change, your profile will be reviewed again.');
    }
}
