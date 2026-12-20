<?php

use App\Enums\ConsentType;
use App\Enums\ContactStatus;
use App\Enums\Role;
use App\Models\Contact;
use App\Models\MemberProfile;
use App\Support\Outreach\ContactSync;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $version = (string) config('gspn.policy_version');

        MemberProfile::query()
            ->whereNull('deletion_requested_at')
            ->whereHas('user', fn (Builder $user) => $user->where('role', Role::Member->value))
            ->with('user')
            ->chunkById(200, function ($profiles) use ($now, $version): void {
                foreach ($profiles as $profile) {
                    $user = $profile->user;

                    if (! $user) {
                        continue;
                    }

                    if (! $profile->newsletter_opt_in) {
                        DB::table('member_profiles')->where('id', $profile->id)->update([
                            'newsletter_opt_in' => true,
                            'updated_at' => $now,
                        ]);

                        DB::table('consents')->insert([
                            'user_id' => $user->id,
                            'type' => ConsentType::Newsletter->value,
                            'granted' => true,
                            'policy_version' => $version,
                            'ip' => null,
                            'user_agent' => null,
                            'created_at' => $now,
                        ]);
                    }

                    $email = Contact::normalizeEmail($user->email);
                    if (! $email) {
                        continue;
                    }

                    $contact = Contact::where('email', $email)->first();

                    if (! $contact) {
                        [$firstName, $lastName] = ContactSync::splitName($user->name);

                        Contact::create([
                            'email' => $email,
                            'first_name' => $firstName,
                            'last_name' => $lastName,
                            'source' => 'registration',
                            'status' => ContactStatus::Registered,
                            'user_id' => $user->id,
                            'resend_contact_id' => null,
                            'registered_at' => $user->created_at ?? $now,
                        ]);

                        continue;
                    }

                    $changes = [];

                    if (! $contact->user_id) {
                        $changes['user_id'] = $user->id;
                    }

                    if (in_array($contact->status, [ContactStatus::Imported, ContactStatus::Invited], true)) {
                        $changes['status'] = ContactStatus::Registered;
                        $changes['registered_at'] = $contact->registered_at ?? ($user->created_at ?? $now);
                        $changes['unsubscribed_at'] = null;
                        $changes['resend_contact_id'] = null;
                    } elseif ($contact->status === ContactStatus::Registered && $contact->resend_contact_id !== null) {
                        $changes['resend_contact_id'] = null;
                    }

                    if ($changes !== []) {
                        $contact->forceFill($changes)->saveQuietly();
                    }
                }
            });
    }

    public function down(): void
    {
        //
    }
};
