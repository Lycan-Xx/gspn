<?php

namespace App\Http\Controllers;

use App\Support\Countries;
use App\Support\Onboarding;
use App\Support\ProfileCompleteness;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Member area pages. Forms are Livewire components embedded in these views.
 */
class AccountController extends Controller
{
    public function overview(Request $request): View
    {
        $profile = $request->user()->memberProfile()->with(['sectors', 'lga'])->firstOrFail();
        $onboardingStep = Onboarding::nextStep($profile);

        // "Complete your profile" opens as a dialog once per sign-in until the basics are in;
        // signing out ends the session, so it opens again next time.
        $promptOnboarding = ! Onboarding::hasBasics($profile) && ! $request->session()->has('onboarding.prompted');
        if ($promptOnboarding) {
            $request->session()->put('onboarding.prompted', true);
        }

        return view('account.overview', [
            'user' => $request->user(),
            'profile' => $profile,
            'nextSteps' => ProfileCompleteness::nextSteps($profile, 3),
            'country' => Countries::name($profile->country_code),
            'onboardingStep' => $onboardingStep,
            'onboardingSteps' => Onboarding::STEPS,
            'onboardingDone' => count(array_filter(Onboarding::progress($profile))),
            'promptOnboarding' => $promptOnboarding,
        ]);
    }

    public function onboarding(): View
    {
        return view('account.onboarding');
    }

    public function profile(): View
    {
        return view('account.profile');
    }

    public function expertise(): View
    {
        return view('account.expertise');
    }

    public function contribute(): View
    {
        return view('account.contribute');
    }

    public function privacy(): View
    {
        return view('account.privacy');
    }

    public function security(): View
    {
        return view('account.security');
    }

    /**
     * NDPA right of access: everything GSPN holds about the member, as JSON.
     */
    public function downloadData(Request $request): Response
    {
        $user = $request->user();
        $profile = $user->memberProfile()->with(['lga', 'sectors', 'contributionTypes', 'qualifications', 'programmes'])->firstOrFail();

        $data = [
            'exported_at' => now()->toIso8601String(),
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'registered_at' => $user->created_at?->toIso8601String(),
                'last_login_at' => $user->last_login_at?->toIso8601String(),
            ],
            'profile' => [
                'phone' => $profile->phone,
                'preferred_contact' => $profile->preferred_contact?->value,
                'gender' => $profile->gender?->value,
                'lga_of_origin' => $profile->lga?->name,
                'hometown' => $profile->hometown,
                'country_of_residence' => Countries::name($profile->country_code),
                'city' => $profile->city,
                'is_returnee' => $profile->is_returnee,
                'highest_qualification' => $profile->highest_qualification?->getLabel(),
                'experience' => $profile->experience_band?->getLabel(),
                'job_title' => $profile->job_title,
                'employer' => $profile->employer,
                'bio' => $profile->bio,
                'career_summary' => $profile->career_summary,
                'achievements' => $profile->achievements,
                'publications' => $profile->publications,
                'skills' => $profile->skills ?? [],
                'linkedin_url' => $profile->linkedin_url,
                'website_url' => $profile->website_url,
                'has_photo' => filled($profile->photo_path),
                'availability' => $profile->availability ?? [],
                'contribution_note' => $profile->contribution_note,
                'verification_status' => $profile->verification_status?->getLabel(),
            ],
            'sectors' => $profile->sectors->map(fn ($s) => [
                'name' => $s->name,
                'primary' => (bool) $s->pivot->is_primary,
                'specialisation' => $s->pivot->specialisation,
            ])->values(),
            'contribution_types' => $profile->contributionTypes->pluck('name')->values(),
            'qualifications' => $profile->qualifications->map(fn ($q) => [
                'type' => $q->type->getLabel(),
                'title' => $q->title,
                'institution' => $q->institution,
                'year' => $q->year,
            ])->values(),
            'scholarships_and_programmes' => $profile->programmes->map(fn ($p) => [
                'name' => $p->name,
                'start_year' => $p->pivot->start_year,
                'end_year' => $p->pivot->end_year,
                'institution' => $p->pivot->institution,
                'course' => $p->pivot->course,
            ])->values(),
            'privacy' => [
                'contactable_by_gspn' => $profile->contactable_by_gspn,
                'newsletter_opt_in' => $profile->newsletter_opt_in,
                'share_with_partners' => $profile->share_with_partners,
                'deletion_requested_at' => $profile->deletion_requested_at?->toIso8601String(),
            ],
            'consent_history' => $user->consents()->get()->map(fn ($c) => [
                'type' => $c->type->value,
                'granted' => $c->granted,
                'policy_version' => $c->policy_version,
                'at' => $c->created_at?->toIso8601String(),
            ])->values(),
        ];

        return response()->streamDownload(
            fn () => print json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'gspn-my-data-'.now()->format('Y-m-d').'.json',
            ['Content-Type' => 'application/json'],
        );
    }

    /**
     * Streams the member's own photo from private storage.
     */
    public function photo(Request $request): Response
    {
        $path = $request->user()->memberProfile?->photo_path;
        $disk = Storage::disk(config('gspn.files_disk'));

        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
