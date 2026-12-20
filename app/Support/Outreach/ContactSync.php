<?php

namespace App\Support\Outreach;

use App\Enums\ConsentType;
use App\Enums\ContactStatus;
use App\Jobs\SyncContactToResend;
use App\Models\Consent;
use App\Models\Contact;
use App\Models\MemberProfile;
use App\Models\User;
use App\Support\Resend\ResendGateway;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the local `contacts` list in step with member accounts and newsletter consent.
 * Consent changes themselves are logged by the callers (onboarding, privacy settings);
 * the webhook path logs the withdrawal here because the member did not act in the app.
 */
class ContactSync
{
    public function __construct(private readonly ResendGateway $resend) {}

    /**
     * Create or update the contact for a member's email and mirror their newsletter choice.
     * Called at registration (opted in true) and whenever the consent changes; `$changed` marks
     * a real withdrawal so a member who chose not to subscribe is not shown as unsubscribed.
     */
    public function forProfile(MemberProfile $profile, bool $newsletterOptIn, bool $changed = false): ?Contact
    {
        $contact = $this->storeForProfile($profile, $newsletterOptIn, $changed);

        if ($contact) {
            SyncContactToResend::push($contact->id);
        }

        return $contact;
    }

    /**
     * Ensure the local contact row exists for an eligible campaign recipient without queueing a
     * separate Resend sync; SendCampaign fills the target segment directly before broadcasting.
     */
    public function contactForSend(MemberProfile $profile): ?Contact
    {
        return $this->storeForProfile($profile, true);
    }

    private function storeForProfile(MemberProfile $profile, bool $newsletterOptIn, bool $changed = false): ?Contact
    {
        $user = $profile->user;

        if (! $user) {
            return null;
        }

        $email = Contact::normalizeEmail($user->email);
        if (! $email) {
            return null;
        }

        $contact = Contact::firstOrNew(['email' => $email]);
        $isNew = ! $contact->exists;

        if ($isNew) {
            $contact->source = 'registration';
        }

        $contact->user_id = $user->id;
        $contact->registered_at ??= now();

        if (blank($contact->first_name) && blank($contact->last_name)) {
            [$first, $last] = self::splitName($user->name);
            $contact->first_name = $first;
            $contact->last_name = $last;
        }

        if ($newsletterOptIn) {
            $contact->status = ContactStatus::Registered;
            $contact->unsubscribed_at = null;
        } elseif ($isNew || in_array($contact->status, [ContactStatus::Imported, ContactStatus::Invited], true)) {
            // Registering without ticking the newsletter box is not an unsubscribe.
            $contact->status = ContactStatus::Registered;
        } elseif ($changed && $contact->status === ContactStatus::Registered) {
            // A member who had opted in has just withdrawn.
            $contact->status = ContactStatus::Unsubscribed;
            $contact->unsubscribed_at = now();
        }

        $contact->save();

        return $contact;
    }

    /**
     * Resend reported an unsubscribe, bounce or complaint: suppress the contact and, for a
     * linked member who was opted in, withdraw the newsletter consent on their profile too.
     */
    public function markSuppressed(Contact $contact, ContactStatus $status): void
    {
        $contact->status = $status;
        if ($status === ContactStatus::Unsubscribed) {
            $contact->unsubscribed_at ??= now();
        }
        $contact->save();

        if (! $contact->user_id) {
            return;
        }

        $this->withdrawNewsletterConsent($contact->user_id);
    }

    /**
     * Called before a member account is permanently deleted: removes the Resend contact and
     * the local contact row. A Resend failure never blocks the deletion.
     */
    public function forget(User $user): void
    {
        $contact = Contact::where('user_id', $user->id)
            ->orWhere('email', Contact::normalizeEmail($user->email))
            ->first();

        if (! $contact) {
            return;
        }

        if ($contact->resend_contact_id && $this->resend->configured()) {
            try {
                $this->resend->removeContact($contact->resend_contact_id);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $contact->delete();
    }

    private function withdrawNewsletterConsent(int $userId): void
    {
        DB::transaction(function () use ($userId): void {
            $user = User::with('memberProfile')->find($userId);
            $profile = $user?->memberProfile;

            if (! $user || ! $profile || ! $profile->newsletter_opt_in) {
                return;
            }

            $profile->newsletter_opt_in = false;
            $profile->save();
            Consent::record($user, ConsentType::Newsletter, false);
        });
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    public static function splitName(?string $name): array
    {
        $name = trim((string) $name);
        if ($name === '') {
            return [null, null];
        }

        $parts = preg_split('/\s+/', $name, 2) ?: [$name];

        return [$parts[0], $parts[1] ?? null];
    }
}
