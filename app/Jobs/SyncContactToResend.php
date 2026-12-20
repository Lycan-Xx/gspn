<?php

namespace App\Jobs;

use App\Enums\ContactStatus;
use App\Models\Contact;
use App\Support\Resend\ResendGateway;
use App\Support\Resend\ResendSegments;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Pushes a local contact's details, unsubscribe state and segment membership to Resend.
 * Does nothing while RESEND_API_KEY is missing, so contacts can be imported before the domain is ready.
 */
class SyncContactToResend implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public function __construct(public int $contactId) {}

    /**
     * Queue the Resend sync without letting an external API failure break the local action
     * (for example, a send-only API key cannot manage contacts).
     */
    public static function push(int $contactId): void
    {
        try {
            static::dispatch($contactId)->afterCommit();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function handle(ResendGateway $resend, ResendSegments $segments): void
    {
        $contact = Contact::with('user.memberProfile')->find($this->contactId);

        if (! $contact || ! $resend->configured()) {
            return;
        }

        $segmentIds = array_filter([
            'invitees' => $segments->id('invitees'),
            'members' => $segments->id('members'),
            'filtered' => $segments->id('filtered'),
        ]);

        $resendId = $resend->ensureContact($contact->email, $contact->first_name, $contact->last_name);

        if ($contact->resend_contact_id !== $resendId) {
            $contact->forceFill(['resend_contact_id' => $resendId])->saveQuietly();
        }

        $resend->setContactUnsubscribed($resendId, $contact->isSuppressed());

        $optedIn = $contact->status === ContactStatus::Registered
            && (bool) $contact->user?->memberProfile?->newsletter_opt_in;

        $inInvitees = in_array($contact->status, [ContactStatus::Imported, ContactStatus::Invited], true);

        foreach ($segmentIds as $key => $segmentId) {
            $belongs = match ($key) {
                'members' => $optedIn,
                'invitees' => $inInvitees,
                'filtered' => false,
                default => false,
            };

            if ($belongs) {
                $resend->addToSegment($resendId, $segmentId);
            } else {
                $resend->removeFromSegment($resendId, $segmentId);
            }
        }
    }
}
