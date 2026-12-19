<?php

namespace App\Console\Commands;

use App\Enums\ContactStatus;
use App\Models\Contact;
use App\Support\Outreach\ContactSync;
use App\Support\Resend\ResendGateway;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Nightly fallback for missed webhooks: reads the Resend contact list and marks locally
 * stored contacts that Resend reports as unsubscribed (spec §6 "Outreach").
 */
#[Signature('newsletter:reconcile')]
#[Description('Mark contacts that unsubscribed in Resend as unsubscribed locally')]
class NewsletterReconcile extends Command
{
    public function handle(ResendGateway $resend, ContactSync $sync): int
    {
        if (! $resend->configured()) {
            $this->warn('RESEND_API_KEY is not set; nothing to reconcile.');

            return self::SUCCESS;
        }

        $local = Contact::all()->keyBy('email');
        $checked = 0;
        $updated = 0;

        foreach ($resend->listContacts() as $remote) {
            $checked++;
            $email = Contact::normalizeEmail($remote['email']);
            $contact = $email ? $local->get($email) : null;

            if (! $contact) {
                continue;
            }

            if ($contact->resend_contact_id !== $remote['id']) {
                $contact->resend_contact_id = $remote['id'];
                $contact->save();
            }

            if ($remote['unsubscribed'] && in_array($contact->status, [ContactStatus::Imported, ContactStatus::Invited, ContactStatus::Registered], true)) {
                $sync->markSuppressed($contact, ContactStatus::Unsubscribed);
                $updated++;
            }
        }

        $this->info("Checked {$checked} Resend contacts; marked {$updated} as unsubscribed.");

        return self::SUCCESS;
    }
}
