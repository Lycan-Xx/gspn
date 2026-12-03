<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A direct message from a GSPN administrator to a member, e.g. about an opportunity.
 */
class MessageFromGspnNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $subject, public string $body) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject($this->subject)
            ->greeting('Hello '.strtok((string) $notifiable->name, ' ').',');

        foreach (preg_split('/\R{2,}/', trim($this->body)) as $paragraph) {
            $message->line(trim($paragraph));
        }

        if ($inbox = config('gspn.admin_inbox')) {
            $message->replyTo($inbox, 'GSPN');
        }

        return $message
            ->line('Reply to this email to respond to GSPN.')
            ->salutation('GSPN · Global Scholars & Professionals Network');
    }
}
