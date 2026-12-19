<?php

namespace App\Support\Outreach;

use App\Enums\ContactStatus;
use App\Models\Contact;

/**
 * Applies the Resend webhook events we act on (spec §6 "Outreach"): contact unsubscribes,
 * bounces, complaints and suppression-list additions. Bounces and complaints suppress the
 * contact and, for a linked member who was opted in, withdraw the newsletter consent.
 */
class ResendEventProcessor
{
    public function __construct(private readonly ContactSync $sync) {}

    /**
     * @param  array<string, mixed>  $event  The full decoded webhook payload.
     * @return int How many local contacts were changed.
     */
    public function process(string $type, array $event): int
    {
        return match ($type) {
            'contact.updated' => $this->contactUpdated($event),
            'email.bounced' => $this->emailBounced($event),
            'email.complained' => $this->emailSuppressed($event, ContactStatus::Complained),
            'suppression.added' => $this->suppressionAdded($event),
            default => 0,
        };
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function contactUpdated(array $event): int
    {
        $data = $event['data'] ?? [];
        $email = Contact::normalizeEmail(is_string($data['email'] ?? null) ? $data['email'] : null);
        if (! $email) {
            return 0;
        }

        $contact = Contact::where('email', $email)->first();
        if (! $contact) {
            return 0;
        }

        if (is_string($data['id'] ?? null) && filled($data['id'])) {
            $contact->resend_contact_id = $data['id'];
        }

        if (($data['unsubscribed'] ?? false) === true) {
            $this->sync->markSuppressed($contact, ContactStatus::Unsubscribed);

            return 1;
        }

        // Re-subscribed in Resend: only restore a member who has opted in in the app too.
        if ($contact->status === ContactStatus::Unsubscribed && $contact->user?->memberProfile?->newsletter_opt_in) {
            $contact->status = ContactStatus::Registered;
            $contact->unsubscribed_at = null;
            $contact->save();

            return 1;
        }

        if ($contact->isDirty()) {
            $contact->save();
        }

        return 0;
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function emailBounced(array $event): int
    {
        $bounceType = mb_strtolower((string) ($event['data']['bounce']['type'] ?? ''));
        // Temporary bounces are not a reason to suppress someone.
        if ($bounceType !== '' && $bounceType !== 'permanent') {
            return 0;
        }

        return $this->emailSuppressed($event, ContactStatus::Bounced);
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function emailSuppressed(array $event, ContactStatus $status): int
    {
        $to = $event['data']['to'] ?? [];
        if (is_string($to)) {
            $to = [$to];
        }
        if (! is_array($to)) {
            return 0;
        }

        $changed = 0;
        foreach ($to as $address) {
            $email = Contact::normalizeEmail(is_string($address) ? $address : null);
            if (! $email) {
                continue;
            }

            $contact = Contact::where('email', $email)->first();
            if (! $contact) {
                continue;
            }

            $this->sync->markSuppressed($contact, $status);
            $changed++;
        }

        return $changed;
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function suppressionAdded(array $event): int
    {
        $data = $event['data'] ?? [];
        $email = Contact::normalizeEmail(is_string($data['email'] ?? null) ? $data['email'] : null);
        if (! $email) {
            return 0;
        }

        $contact = Contact::where('email', $email)->first();
        if (! $contact) {
            return 0;
        }

        $status = match (mb_strtolower((string) ($data['origin'] ?? ''))) {
            'bounce' => ContactStatus::Bounced,
            'complaint' => ContactStatus::Complained,
            default => ContactStatus::Unsubscribed,
        };

        $this->sync->markSuppressed($contact, $status);

        return 1;
    }
}
