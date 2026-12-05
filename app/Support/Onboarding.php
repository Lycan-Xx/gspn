<?php

namespace App\Support;

use App\Models\MemberProfile;

/**
 * The "Complete your profile" flow at /account/onboarding (spec §7.3).
 *
 * Registration asks only for the account and background. Everything else is gathered here,
 * one short step at a time. Progress isn't stored separately: a step counts as done when its
 * key details are on the profile, so the member always resumes at the first unfinished step,
 * whichever page they filled it in on.
 */
final class Onboarding
{
    /**
     * Steps in order. The first three hold the details admins search by ("the basics").
     *
     * @var array<string, array{title: string, summary: string, icon: string, essential: bool}>
     */
    public const STEPS = [
        'contact' => [
            'title' => 'How we reach you',
            'summary' => 'Your phone number and how you’d like GSPN to get in touch.',
            'icon' => 'phone',
            'essential' => true,
        ],
        'location' => [
            'title' => 'Where you are',
            'summary' => 'Your home town and the city you live in now.',
            'icon' => 'map-pin',
            'essential' => true,
        ],
        'work' => [
            'title' => 'Your work',
            'summary' => 'Your sectors, qualification, experience and current role.',
            'icon' => 'briefcase',
            'essential' => true,
        ],
        'expertise' => [
            'title' => 'Your skills',
            'summary' => 'The skills you’d want to be found for.',
            'icon' => 'sparkles',
            'essential' => false,
        ],
        'contribute' => [
            'title' => 'How you can help',
            'summary' => 'The ways you’d like to contribute, and when.',
            'icon' => 'hand-heart',
            'essential' => false,
        ],
        'about' => [
            'title' => 'About you',
            'summary' => 'A short bio and a summary of your career.',
            'icon' => 'user-round',
            'essential' => false,
        ],
    ];

    /**
     * @return list<string>
     */
    public static function steps(): array
    {
        return array_keys(self::STEPS);
    }

    public static function isStepDone(MemberProfile $profile, string $step): bool
    {
        return match ($step) {
            'contact' => filled($profile->phone),
            'location' => filled($profile->hometown) && filled($profile->city),
            'work' => filled($profile->highest_qualification)
                && filled($profile->experience_band)
                && $profile->sectors()->exists(),
            'expertise' => count((array) ($profile->skills ?? [])) >= 3,
            'contribute' => ProfileCompleteness::parts($profile)['contribution'],
            'about' => filled($profile->bio) || filled($profile->career_summary),
            default => false,
        };
    }

    /**
     * @return array<string, bool>
     */
    public static function progress(MemberProfile $profile): array
    {
        return collect(self::steps())->mapWithKeys(fn (string $step) => [$step => self::isStepDone($profile, $step)])->all();
    }

    /**
     * The first unfinished step, or null when every step is done.
     */
    public static function nextStep(MemberProfile $profile): ?string
    {
        foreach (self::steps() as $step) {
            if (! self::isStepDone($profile, $step)) {
                return $step;
            }
        }

        return null;
    }

    /**
     * Whether the details admins search by (contact, location, work) are in place.
     */
    public static function hasBasics(MemberProfile $profile): bool
    {
        foreach (self::STEPS as $step => $meta) {
            if ($meta['essential'] && ! self::isStepDone($profile, $step)) {
                return false;
            }
        }

        return true;
    }

    public static function isFinished(MemberProfile $profile): bool
    {
        return self::nextStep($profile) === null;
    }
}
