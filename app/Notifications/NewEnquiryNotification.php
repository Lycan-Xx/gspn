<?php

namespace App\Notifications;

use App\Models\Enquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the GSPN admin inbox that someone used the contact form.
 */
class NewEnquiryNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Enquiry $enquiry) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New GSPN enquiry: '.$this->enquiry->subject)
            ->replyTo($this->enquiry->email, $this->enquiry->name)
            ->greeting('New enquiry from the website')
            ->line('**From:** '.$this->enquiry->name.' ('.$this->enquiry->email.')')
            ->line('**Subject:** '.$this->enquiry->subject)
            ->line($this->enquiry->message)
            ->action('Open enquiries', url('/admin'))
            ->line('Reply to this email to answer them directly.');
    }
}
