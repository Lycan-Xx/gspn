<?php

namespace App\Actions;

use App\Models\MemberProfile;
use App\Support\AdminLog;
use App\Support\Outreach\ContactSync;
use App\Support\PhotoProcessor;
use Illuminate\Support\Facades\DB;

/**
 * Permanently deletes a member: account, profile, sectors, qualifications, consents and files.
 * The activity log keeps only the member id, never personal data.
 */
class DeleteMember
{
    public function handle(MemberProfile $profile): void
    {
        $memberId = $profile->user_id;
        $photo = $profile->photo_path;
        $requested = $profile->deletion_requested_at !== null;

        // Remove the Resend contact and local contact row too (spec §7.4 deletion requests).
        app(ContactSync::class)->forget($profile->user);

        DB::transaction(fn () => $profile->user->delete());

        PhotoProcessor::delete($photo);

        AdminLog::record('member.deleted', "Deleted member #{$memberId}".($requested ? ' at their request' : ''), null, [
            'member_id' => $memberId,
            'requested_by_member' => $requested,
        ]);
    }
}
