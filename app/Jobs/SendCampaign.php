<?php

namespace App\Jobs;

use App\Enums\CampaignAudience;
use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Support\AdminLog;
use App\Support\Outreach\AudienceResolver;
use App\Support\Outreach\CampaignHtml;
use App\Support\Outreach\ContactSync;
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
 * Member audiences are resolved from member profiles: missing contacts are created and the
 * Invitees, Members or shared Filtered segment is brought in line with the eligible recipients.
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
        ContactSync $contactSync,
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
            $segmentId = $this->resolveSegment($campaign, $resend, $segments, $resolver, $contactSync);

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
        ContactSync $contactSync,
    ): ?string {
        return match ($campaign->audience) {
            CampaignAudience::Invitees => $segments->id('invitees'),
            CampaignAudience::Members => $this->fillSegment($campaign, $resend, $segments, 'members', $resolver, $contactSync),
            CampaignAudience::Filtered, CampaignAudience::Selected => $this->fillSegment($campaign, $resend, $segments, 'filtered', $resolver, $contactSync),
        };
    }

    /**
     * Make the target segment hold exactly this campaign's eligible member recipients. The
     * Members segment is kept current here too, while Filtered and Selected reuse the single
     * Filtered segment (Resend Free allows three segments).
     */
    private function fillSegment(
        Campaign $campaign,
        ResendGateway $resend,
        ResendSegments $segments,
        string $segmentKey,
        AudienceResolver $resolver,
        ContactSync $contactSync,
    ): ?string {
        $segmentId = $segments->id($segmentKey);

        if (! $segmentId) {
            return null;
        }

        $expected = [];

        $profiles = $resolver
            ->profiles($campaign->type, $campaign->audience, (array) ($campaign->filters ?? []))
            ->with('user')
            ->get();

        foreach ($profiles as $profile) {
            $contact = $contactSync->contactForSend($profile);

            if (! $contact) {
                continue;
            }

            $resendId = $contact->resend_contact_id;

            if (! $resendId) {
                $resendId = $resend->ensureContact($contact->email, $contact->first_name, $contact->last_name);
                $contact->forceFill(['resend_contact_id' => $resendId])->saveQuietly();
            }

            $resend->setContactUnsubscribed($resendId, false);
            $expected[$resendId] = true;
        }

        $current = [];
        foreach ($resend->segmentContacts($segmentId) as $contact) {
            $current[$contact['id']] = true;
        }

        foreach (array_keys($current) as $resendId) {
            if (! isset($expected[$resendId])) {
                $resend->removeFromSegment($resendId, $segmentId);
            }
        }

        foreach (array_keys($expected) as $resendId) {
            if (! isset($current[$resendId])) {
                $resend->addToSegment($resendId, $segmentId);
            }
        }

        return $segmentId;
    }
}
