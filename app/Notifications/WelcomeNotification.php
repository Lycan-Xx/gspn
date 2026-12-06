<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelcomeNotification extends Notification implements ShouldQueue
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
        $firstName = strtok((string) $notifiable->name, ' ');

        return (new MailMessage)
            ->subject('Welcome to the Global Scholars & Professionals Network')
            ->greeting("Welcome, {$firstName}.")
            ->line('Thank you for adding your expertise to the Global Scholars & Professionals Network.')
            ->line('Your profile is live in the network. The more complete it is, the easier it is for us to match you with opportunities that fit: add your qualifications, skills and the ways you’d like to contribute whenever you have a moment.')
            ->action('Complete your profile', url('/account'))
            ->line('Your contact details are never made public, and you can change your privacy choices at any time from your account.');
    }
}
