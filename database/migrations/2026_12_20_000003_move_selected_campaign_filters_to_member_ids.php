<?php

use App\Enums\CampaignAudience;
use App\Models\Campaign;
use App\Models\Contact;
use App\Models\MemberProfile;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Campaign::query()
            ->where('audience', CampaignAudience::Selected->value)
            ->chunkById(100, function ($campaigns): void {
                foreach ($campaigns as $campaign) {
                    $filters = (array) ($campaign->filters ?? []);
                    $contactIds = array_values(array_unique(array_filter(array_map(
                        'intval',
                        is_array($filters['contact_ids'] ?? null) ? $filters['contact_ids'] : [],
                    ))));

                    if ($contactIds === []) {
                        continue;
                    }

                    $userIds = Contact::query()
                        ->whereIn('id', $contactIds)
                        ->whereNotNull('user_id')
                        ->pluck('user_id')
                        ->all();

                    $memberIds = $userIds === [] ? [] : MemberProfile::query()
                        ->whereIn('user_id', $userIds)
                        ->pluck('id')
                        ->map(fn ($id): int => (int) $id)
                        ->all();

                    $existing = is_array($filters['member_ids'] ?? null)
                        ? array_map('intval', $filters['member_ids'])
                        : [];

                    $filters['member_ids'] = array_values(array_unique([...$existing, ...$memberIds]));
                    unset($filters['contact_ids']);

                    $campaign->forceFill(['filters' => $filters])->saveQuietly();
                }
            });
    }

    public function down(): void
    {
        //
    }
};
