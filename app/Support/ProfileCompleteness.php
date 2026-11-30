<?php

namespace App\Support;

use App\Models\MemberProfile;

/**
 * Scores how complete a member profile is, 0–100 (spec §7.3).
 *
 * Weights: registration fields 40, photo 5, bio 10, career summary 10, qualifications 10,
 * skills 10, contribution and availability 10, links 5.
 */
final class ProfileCompleteness
{
    public const WEIGHTS = [
        'basics' => 40,
        'photo' => 5,
        'bio' => 10,
        'career_summary' => 10,
        'qualifications' => 10,
        'skills' => 10,
        'contribution' => 10,
        'links' => 5,
    ];

    public static function score(MemberProfile $profile): int
    {
        return array_sum(array_map(
            fn (string $part) => self::WEIGHTS[$part],
            array_keys(array_filter(self::parts($profile))),
        ));
    }

    /**
     * Which parts of the profile are complete.
     *
     * @return array<string, bool>
     */
    public static function parts(MemberProfile $profile): array
    {
        $hasSectors = $profile->exists && $profile->sectors()->exists();
        $hasQualifications = $profile->exists && $profile->qualifications()->exists();
        $hasContributionTypes = $profile->exists && $profile->contributionTypes()->exists();
        $availability = array_filter((array) ($profile->availability ?? []), fn ($v) => $v === true);

        return [
            'basics' => filled($profile->phone)
                && filled($profile->lga_id)
                && filled($profile->hometown)
                && filled($profile->country_code)
                && filled($profile->city)
                && filled($profile->highest_qualification)
                && filled($profile->experience_band)
                && $hasSectors,
            'photo' => filled($profile->photo_path),
            'bio' => filled($profile->bio),
            'career_summary' => filled($profile->career_summary),
            'qualifications' => $hasQualifications,
            'skills' => count((array) ($profile->skills ?? [])) >= 3,
            'contribution' => $hasContributionTypes && ($availability !== [] || filled($profile->contribution_note)),
            'links' => filled($profile->linkedin_url) || filled($profile->website_url),
        ];
    }

    /**
     * The next things a member should fill in, most valuable first.
     *
     * @return list<array{part: string, label: string, route: string}>
     */
    public static function nextSteps(MemberProfile $profile, int $limit = 2): array
    {
        $steps = [
            'career_summary' => ['label' => 'Summarise your career', 'route' => 'account.profile'],
            'qualifications' => ['label' => 'Add your degrees and certifications', 'route' => 'account.expertise'],
            'skills' => ['label' => 'List at least 3 skills', 'route' => 'account.expertise'],
            'contribution' => ['label' => 'Tell us how you can contribute', 'route' => 'account.contribute'],
            'bio' => ['label' => 'Write a short bio', 'route' => 'account.profile'],
            'links' => ['label' => 'Add your LinkedIn or website', 'route' => 'account.expertise'],
            'photo' => ['label' => 'Add a profile photo', 'route' => 'account.profile'],
        ];

        $parts = self::parts($profile);
        $next = [];

        foreach ($steps as $part => $step) {
            if (! ($parts[$part] ?? true)) {
                $next[] = ['part' => $part] + $step;
            }
            if (count($next) >= $limit) {
                break;
            }
        }

        return $next;
    }
}
