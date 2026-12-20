<?php

namespace App\Jobs;

use App\Enums\CampaignAudience;
use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Models\Contact;
use App\Support\AdminLog;
use App\Support\Outreach\AudienceResolver;
use App\Support\Outreach\CampaignHtml;
use App\Support\Resend\ResendGateway;
use App\Support\Resend\ResendSegments;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use Throwable;

/**
 * Hands a campaign to Resend Broadcasts (spec §6 "campaigns").
 * Uses the synced Invitees/Members segments, or clears and refills the single Filtered segment
 * for filtered and selected-member campaigns.
 * Failures leave the campaign in the Failed state with a readable error so it can be retried.
 */
class SendCampaign implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $campaignId) {}

    public function handle(
        ResendGateway $resend,
        ResendSegments $segments,
        CampaignHtml $html,
        AudienceResolver $resolver,
    ): void {
        $campaign = Campaign::find($this->campaignId);

        if (! $campaign || in_array($campaign->status, [CampaignStatus::Sent, CampaignStatus::Sending], true)) {
            return;
        }

        if (! $resend->sendingEnabled()) {
            $campaign->update([
                'status' => CampaignStatus::Failed,
                'error_message' => 'Sending is not switched on yet. Add RESEND_API_KEY and a verified sending domain in .env, then run php artisan newsletter:setup.',
            ]);

            return;
        }

        $recipients = $resolver->count($campaign->type, $campaign->audience, (array) ($campaign->filters ?? []));

        if ($recipients === 0) {
            $campaign->update([
                'status' => CampaignStatus::Failed,
                'error_message' => 'There is nobody to send this campaign to. Check the audience and filters, or import contacts first.',
            ]);

            return;
        }

        $campaign->update([
            'status' => CampaignStatus::Sending,
            'error_message' => null,
        ]);

        try {
            $segmentId = $this->resolveSegment($campaign, $resend, $segments, $resolver);

            if (! $segmentId) {
                throw new \RuntimeException('The Resend segment is not set up. Run php artisan newsletter:setup and add the segment ids to .env.');
            }

            $parameters = [
                'segment_id' => $segmentId,
                'from' => $resend->from(),
                'subject' => $campaign->subject,
                'html' => $html->render($campaign),
                'send' => true,
            ];

            if (filled($resend->replyTo())) {
                $parameters['reply_to'] = $resend->replyTo();
            }

            if (filled($campaign->preview_text)) {
                $parameters['preview_text'] = $campaign->preview_text;
            }

            $scheduledAt = $campaign->scheduled_at;
            $isScheduled = $scheduledAt !== null && $scheduledAt->isFuture();

            if ($isScheduled) {
                $parameters['scheduled_at'] = $scheduledAt->toIso8601String();
            }

            $broadcastId = $resend->createBroadcast($parameters);

            $campaign->update([
                'resend_segment_id' => $segmentId,
                'resend_broadcast_id' => $broadcastId,
                'recipient_count' => $recipients,
                'status' => $isScheduled ? CampaignStatus::Scheduled : CampaignStatus::Sent,
                'sent_at' => $isScheduled ? null : now(),
                'error_message' => null,
            ]);

            AdminLog::record(
                'campaign.sent',
                ($isScheduled ? 'Scheduled' : 'Sent')." campaign #{$campaign->id}",
                $campaign,
                ['campaign_id' => $campaign->id, 'recipients' => $recipients, 'scheduled' => $isScheduled],
            );
        } catch (Throwable $e) {
            $campaign->update([
                'status' => CampaignStatus::Failed,
                'error_message' => Str::limit($e->getMessage(), 500),
            ]);

            report($e);

            AdminLog::record('campaign.failed', "Campaign #{$campaign->id} failed to send", $campaign, [
                'campaign_id' => $campaign->id,
            ]);
        }
    }

    private function resolveSegment(
        Campaign $campaign,
        ResendGateway $resend,
        ResendSegments $segments,
        AudienceResolver $resolver,
    ): ?string {
        return match ($campaign->audience) {
            CampaignAudience::Invitees => $segments->id('invitees'),
            CampaignAudience::Members => $segments->id('members'),
            CampaignAudience::Filtered, CampaignAudience::Selected => $this->fillSharedSegment($campaign, $resend, $segments, $resolver),
        };
    }

    /**
     * Resend Free allows three segments, so filtered and selected campaigns reuse the single
     * Filtered segment: clear whoever was in it, then add this campaign's eligible recipients.
     */
    private function fillSharedSegment(
        Campaign $campaign,
        ResendGateway $resend,
        ResendSegments $segments,
        AudienceResolver $resolver,
    ): ?string {
        $segmentId = $segments->id('filtered');

        if (! $segmentId) {
            return null;
        }

        foreach ($resend->segmentContacts($segmentId) as $contact) {
            $resend->removeFromSegment($contact['id'], $segmentId);
        }

        $contacts = $resolver
            ->contacts($campaign->type, $campaign->audience, (array) ($campaign->filters ?? []))
            ->get();

        foreach ($contacts as $contact) {
            /** @var Contact $contact */
            $resendId = $contact->resend_contact_id;

            if (! $resendId) {
                $resendId = $resend->ensureContact($contact->email, $contact->first_name, $contact->last_name);
                $contact->forceFill(['resend_contact_id' => $resendId])->saveQuietly();
            }

            $resend->setContactUnsubscribed($resendId, false);
            $resend->addToSegment($resendId, $segmentId);
        }

        return $segmentId;
    }
}
