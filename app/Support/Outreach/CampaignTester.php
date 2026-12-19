<?php

namespace App\Support\Outreach;

use App\Mail\CampaignMail;
use App\Models\Campaign;
use App\Support\AdminLog;
use Illuminate\Support\Facades\Mail;

/**
 * Sends a test copy of a campaign through Laravel's configured mailer (log in setup mode).
 * Works before Resend sending is activated; it never contacts the campaign's audience.
 */
class CampaignTester
{
    public function __construct(private readonly CampaignHtml $html) {}

    public function send(Campaign $campaign, string $email): void
    {
        $html = $this->html->render($campaign, CampaignHtml::testUnsubscribeUrl());
        $subject = '[Test] '.$campaign->subject;

        Mail::to($email)->send(new CampaignMail($campaign, $html, $subject));

        AdminLog::record('campaign.test_sent', "Sent a test of campaign #{$campaign->id}", $campaign, [
            'campaign_id' => $campaign->id,
            'to_self' => mb_strtolower($email) === mb_strtolower((string) auth()->user()?->email),
        ]);
    }
}
