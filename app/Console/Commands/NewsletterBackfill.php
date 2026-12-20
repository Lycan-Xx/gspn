<?php

namespace App\Console\Commands;

use App\Enums\ConsentType;
use App\Enums\ContactStatus;
use App\Enums\Role;
use App\Models\Consent;
use App\Models\Contact;
use App\Models\MemberProfile;
use App\Support\Outreach\ContactSync;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * Makes sure every current member is opted in to the newsletter, has a local contact row,
 * and is queued for the Resend Members segment when their contact is new or out of date.
 */
#[Signature('newsletter:backfill')]
#[Description('Opt in current members, create missing contact rows and sync them to Resend')]
class NewsletterBackfill extends Command
{
    public function handle(ContactSync $sync): int
    {
        $checked = 0;
        $optedIn = 0;
        $synced = 0;

        MemberProfile::query()
            ->whereNull('deletion_requested_at')
            ->whereHas('user', fn (Builder $user) => $user->where('role', Role::Member->value))
            ->with('user')
            ->chunkById(200, function ($profiles) use ($sync, &$checked, &$optedIn, &$synced): void {
                foreach ($profiles as $profile) {
                    $checked++;

                    $user = $profile->user;
                    if (! $user) {
                        continue;
                    }

                    $email = Contact::normalizeEmail($user->email);
                    if (! $email) {
                        continue;
                    }

                    $changed = false;

                    if (! $profile->newsletter_opt_in) {
                        $profile->forceFill(['newsletter_opt_in' => true])->save();
                        Consent::record($user, ConsentType::Newsletter, true);
                        $optedIn++;
                        $changed = true;
                    }

                    $contact = Contact::where('email', $email)->first();

                    if ($contact?->isSuppressed()) {
                        continue;
                    }

                    $needsSync = $changed
                        || ! $contact
                        || $contact->user_id === null
                        || in_array($contact->status, [ContactStatus::Imported, ContactStatus::Invited], true)
                        || ($contact->status === ContactStatus::Registered && $contact->resend_contact_id === null);

                    if (! $needsSync) {
                        continue;
                    }

                    if ($sync->forProfile($profile, true)) {
                        $synced++;
                    }
                }
            });

        $this->info("Checked {$checked} members; opted in {$optedIn}, synced {$synced} contacts with Resend.");

        return self::SUCCESS;
    }
}
