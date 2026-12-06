<?php

namespace App\Notifications;

use Filament\Facades\Filament;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Invites a new administrator to choose a password for the GSPN admin panel.
 */
class AdminInvitationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $resetUrl = Filament::getPanel('admin')->getRequestPasswordResetUrl() ?? url('/admin/login');

        return (new MailMessage)
            ->subject('You’ve been made an administrator of the Global Scholars & Professionals Network')
            ->greeting('Hello '.strtok((string) $notifiable->name, ' ').',')
            ->line('You’ve been given administrator access to the Global Scholars & Professionals Network.')
            ->line('To get started, choose a password using your email address ('.$notifiable->email.'). Each time you sign in, we’ll also email you a one-time code.')
            ->action('Choose your password', $resetUrl)
            ->line('If you weren’t expecting this, you can ignore this email.');
    }
}
