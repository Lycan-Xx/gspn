<?php

namespace App\Mail;

use App\Models\Campaign;
use Illuminate\Mail\Mailable;

/**
 * Sends a campaign (typically an admin test copy) through Laravel's configured mailer.
 * Live campaigns go through Resend Broadcasts instead; see App\Jobs\SendCampaign.
 */
class CampaignMail extends Mailable
{
    public function __construct(
        public Campaign $campaign,
        string $html,
        string $subjectLine,
    ) {
        $this->subject = $subjectLine;
        $this->html($html);

        if (filled($inbox = config('gspn.admin_inbox'))) {
            $this->replyTo($inbox, (string) config('gspn.name'));
        }
    }
}
