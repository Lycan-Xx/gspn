<?php

use App\Enums\ConsentType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $version = (string) config('gspn.policy_version');
        $fields = [
            'contactable_by_gspn' => ConsentType::ContactByGspn->value,
            'newsletter_opt_in' => ConsentType::Newsletter->value,
            'share_with_partners' => ConsentType::ShareWithPartners->value,
        ];

        DB::table('member_profiles')
            ->whereNull('deletion_requested_at')
            ->chunkById(200, function ($profiles) use ($fields, $now, $version): void {
                $ids = [];
                $rows = [];

                foreach ($profiles as $profile) {
                    $changed = false;

                    foreach ($fields as $column => $type) {
                        if (! $profile->{$column}) {
                            $changed = true;
                            $rows[] = [
                                'user_id' => $profile->user_id,
                                'type' => $type,
                                'granted' => true,
                                'policy_version' => $version,
                                'ip' => null,
                                'user_agent' => null,
                                'created_at' => $now,
                            ];
                        }
                    }

                    if ($changed) {
                        $ids[] = $profile->id;
                    }
                }

                if ($ids !== []) {
                    DB::table('member_profiles')->whereIn('id', $ids)->update([
                        'contactable_by_gspn' => true,
                        'newsletter_opt_in' => true,
                        'share_with_partners' => true,
                        'updated_at' => $now,
                    ]);
                }

                if ($rows !== []) {
                    DB::table('consents')->insert($rows);
                }
            });
    }

    public function down(): void
    {
        //
    }
};
