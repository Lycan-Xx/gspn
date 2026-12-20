<?php

namespace Database\Seeders;

use App\Models\ContributionType;
use App\Models\MemberProfile;
use App\Models\Qualification;
use App\Models\Sector;
use App\Support\Outreach\ContactSync;
use Illuminate\Database\Seeder;

/**
 * Fake members for local development and demos. Never runs in production.
 */
class DemoMemberSeeder extends Seeder
{
    public function run(int $count = 60): void
    {
        if (app()->isProduction()) {
            return;
        }

        $sectorIds = Sector::pluck('id');
        $contributionIds = ContributionType::pluck('id');

        MemberProfile::factory()
            ->count($count)
            ->state([
                'contactable_by_gspn' => true,
                'newsletter_opt_in' => true,
                'share_with_partners' => true,
            ])
            ->create()
            ->each(function (MemberProfile $profile) use ($sectorIds, $contributionIds) {
                $sectors = $sectorIds->random(fake()->numberBetween(1, 3))->values();
                $profile->sectors()->attach(
                    $sectors->mapWithKeys(fn ($id, $i) => [$id => [
                        'is_primary' => $i === 0,
                        'specialisation' => fake()->optional(0.6)->jobTitle(),
                    ]])->all()
                );

                if (fake()->boolean(70)) {
                    $profile->contributionTypes()->attach($contributionIds->random(fake()->numberBetween(1, 4))->all());
                }

                if (fake()->boolean(60)) {
                    Qualification::factory()->count(fake()->numberBetween(1, 3))->create([
                        'member_profile_id' => $profile->id,
                    ]);
                }

                $profile->refreshCompleteness();
                app(ContactSync::class)->forProfile($profile, true);
            });
    }
}
