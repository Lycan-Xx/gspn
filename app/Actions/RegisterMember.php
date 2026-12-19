<?php

namespace App\Actions;

use App\Enums\AccountStatus;
use App\Enums\ConsentType;
use App\Enums\Role;
use App\Models\Consent;
use App\Models\MemberProfile;
use App\Models\User;
use App\Notifications\WelcomeNotification;
use App\Support\Outreach\ContactSync;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;

/**
 * Creates a member account and profile with the data-processing consent, in one transaction (spec §7.2).
 * Registration asks only for the account and background; the rest comes through onboarding (§7.3).
 */
class RegisterMember
{
    /**
     * @param  array{name: string, email: string, password: string, lga_id: int, country_code: string}  $data
     */
    public function handle(array $data): User
    {
        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => Role::Member,
                'status' => AccountStatus::Active,
            ]);

            MemberProfile::create([
                'user_id' => $user->id,
                'lga_id' => $data['lga_id'],
                'country_code' => $data['country_code'],
                'contactable_by_gspn' => false,
                'newsletter_opt_in' => false,
                'share_with_partners' => false,
            ]);

            // Contact and newsletter choices are made (and logged) in onboarding step 1
            Consent::record($user, ConsentType::DataProcessing, true);

            return $user;
        });

        // Links any imported contact to the new account and moves them out of the invitees list.
        // The newsletter choice is off at registration; onboarding logs it if they opt in.
        app(ContactSync::class)->forProfile($user->memberProfile()->firstOrFail(), false);

        // Sends the verification email when verification is switched on (Laravel's listener for
        // MustVerifyEmail users). With it off, the welcome email goes now instead of after
        // verification (see App\Listeners\SendWelcomeEmail).
        event(new Registered($user));

        if (! config('gspn.require_email_verification')) {
            $user->notify(new WelcomeNotification);
        }

        return $user;
    }
}
