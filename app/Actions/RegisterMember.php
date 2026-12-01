<?php

namespace App\Actions;

use App\Enums\AccountStatus;
use App\Enums\ConsentType;
use App\Enums\Role;
use App\Models\Consent;
use App\Models\MemberProfile;
use App\Models\User;
use App\Support\PublicStats;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;

/**
 * Creates a member account, profile, sectors and consent records in one transaction (spec §7.2).
 */
class RegisterMember
{
    /**
     * @param  array{
     *     name: string, email: string, password: string, phone: string, preferred_contact: string,
     *     lga_id: int, hometown: string, country_code: string, city: string, is_returnee: bool,
     *     highest_qualification: string, experience_band: string, sector_ids: list<int>,
     *     consent_data_processing: bool, consent_contact: bool, consent_newsletter: bool
     * }  $data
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

            $profile = MemberProfile::create([
                'user_id' => $user->id,
                'phone' => $data['phone'],
                'preferred_contact' => $data['preferred_contact'],
                'lga_id' => $data['lga_id'],
                'hometown' => $data['hometown'],
                'country_code' => $data['country_code'],
                'city' => $data['city'],
                'is_returnee' => $data['is_returnee'],
                'highest_qualification' => $data['highest_qualification'],
                'experience_band' => $data['experience_band'],
                'contactable_by_gspn' => $data['consent_contact'],
                'newsletter_opt_in' => $data['consent_newsletter'],
                'share_with_partners' => false,
            ]);

            $profile->sectors()->attach(
                collect($data['sector_ids'])->values()->mapWithKeys(fn ($id, $i) => [$id => ['is_primary' => $i === 0]])->all()
            );
            $profile->refreshCompleteness();

            Consent::record($user, ConsentType::DataProcessing, true);
            Consent::record($user, ConsentType::ContactByGspn, $data['consent_contact']);
            Consent::record($user, ConsentType::Newsletter, $data['consent_newsletter']);

            return $user;
        });

        PublicStats::forget();

        // Sends the verification email (Laravel's built-in listener for MustVerifyEmail users)
        event(new Registered($user));

        return $user;
    }
}
