<?php

namespace App\Support\Outreach;

use App\Enums\CampaignType;
use App\Models\Campaign;

/**
 * Wraps a campaign's editor HTML in the branded outreach layout (spec §6 "campaigns").
 * Resend's unsubscribe merge tag is injected for real sends; test sends use a real link.
 */
class CampaignHtml
{
    public const UNSUBSCRIBE_PLACEHOLDER = '{{{RESEND_UNSUBSCRIBE_URL}}}';

    public function render(Campaign $campaign, ?string $unsubscribeUrl = null): string
    {
        $unsubscribeUrl ??= self::UNSUBSCRIBE_PLACEHOLDER;
        $isInvitation = $campaign->type === CampaignType::Invitation;
        $body = (string) $campaign->body_html;

        if ($isInvitation) {
            $body .= view('emails.campaigns.invitation-cta', [
                'url' => url('/register'),
            ])->render();
        }

        return view('emails.campaigns.layout', [
            'brandName' => config('gspn.name'),
            'tagline' => config('gspn.tagline'),
            'previewText' => (string) $campaign->preview_text,
            'subject' => (string) $campaign->subject,
            'body' => $body,
            'unsubscribeUrl' => $unsubscribeUrl,
            'isInvitation' => $isInvitation,
        ])->render();
    }

    public static function testUnsubscribeUrl(): string
    {
        return route('account.privacy');
    }
}
