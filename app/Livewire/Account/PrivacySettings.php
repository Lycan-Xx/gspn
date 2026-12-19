<?php

namespace App\Livewire\Account;

use App\Enums\ConsentType;
use App\Models\Consent;
use App\Models\MemberProfile;
use App\Notifications\DeletionRequestedNotification;
use App\Support\Outreach\ContactSync;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Consent toggles (each change is logged), data download and deletion request (spec §7.3 "Privacy").
 */
class PrivacySettings extends Component
{
    public bool $contactable_by_gspn = false;

    public bool $newsletter_opt_in = false;

    public bool $share_with_partners = false;

    public bool $saved = false;

    /** Column on member_profiles => consent type logged when it changes. */
    private const CONSENT_FIELDS = [
        'contactable_by_gspn' => ConsentType::ContactByGspn,
        'newsletter_opt_in' => ConsentType::Newsletter,
        'share_with_partners' => ConsentType::ShareWithPartners,
    ];

    public function mount(): void
    {
        $profile = $this->profile();

        foreach (array_keys(self::CONSENT_FIELDS) as $field) {
            $this->{$field} = (bool) $profile->{$field};
        }
    }

    public function updated(): void
    {
        $this->saved = false;
    }

    public function save(): void
    {
        $profile = $this->profile();
        $user = Auth::user();
        $newsletterChanged = false;

        foreach (self::CONSENT_FIELDS as $field => $type) {
            $new = (bool) $this->{$field};
            if ((bool) $profile->{$field} !== $new) {
                $profile->{$field} = $new;
                Consent::record($user, $type, $new);
                if ($field === 'newsletter_opt_in') {
                    $newsletterChanged = true;
                }
            }
        }

        $profile->save();

        if ($newsletterChanged) {
            app(ContactSync::class)->forProfile($profile, (bool) $profile->newsletter_opt_in, true);
        }

        $this->saved = true;
    }

    public function requestDeletion(): void
    {
        $profile = $this->profile();
        if ($profile->deletion_requested_at) {
            return;
        }

        $user = Auth::user();
        $wasOptedIn = (bool) $profile->newsletter_opt_in;

        $profile->forceFill([
            'deletion_requested_at' => now(),
            'contactable_by_gspn' => false,
            'newsletter_opt_in' => false,
            'share_with_partners' => false,
        ])->save();

        if ($wasOptedIn) {
            app(ContactSync::class)->forProfile($profile, false, true);
        }

        foreach (ConsentType::cases() as $type) {
            Consent::record($user, $type, false);
        }

        $user->notify(new DeletionRequestedNotification($user));
        if ($inbox = config('gspn.admin_inbox')) {
            Notification::route('mail', $inbox)->notify(new DeletionRequestedNotification($user, forAdmin: true));
        }

        $this->mount();
    }

    #[Computed]
    public function profile(): MemberProfile
    {
        return Auth::user()->memberProfile()->firstOrFail();
    }

    public function render(): View
    {
        return view('livewire.account.privacy-settings', [
            'history' => Auth::user()->consents()->limit(12)->get(),
            'deletionRequestedAt' => $this->profile()->deletion_requested_at,
        ]);
    }
}
