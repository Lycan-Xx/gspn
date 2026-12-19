<?php

namespace App\Livewire\Account;

use App\Enums\ConsentType;
use App\Enums\ContactMethod;
use App\Enums\EngagementTerm;
use App\Enums\ExperienceBand;
use App\Enums\Qualification;
use App\Livewire\Concerns\AsksForOtherSectorField;
use App\Models\Consent;
use App\Models\ContributionType;
use App\Models\MemberProfile;
use App\Models\Sector;
use App\Support\Countries;
use App\Support\Onboarding;
use App\Support\Outreach\ContactSync;
use App\Support\Phone;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * "Complete your profile" (spec §7.3): the details registration no longer asks for, one short step
 * at a time. Every step saves to the profile straight away, so the member can stop after any step,
 * sign out, and pick up where they left off (see App\Support\Onboarding for how progress is read).
 *
 * - "Save and continue" checks the step's key details and moves on.
 * - "Save and finish later" keeps whatever is filled in (nothing is required) and goes to the overview.
 * - The skills, contribution and bio steps can be skipped.
 */
class OnboardingWizard extends Component
{
    use AsksForOtherSectorField;

    #[Url(as: 'step', history: true)]
    public string $step = '';

    // Step: contact
    public string $phone_country = 'NG';

    public string $phone = '';

    public string $preferred_contact = 'whatsapp';

    public bool $contactable_by_gspn = false;

    public bool $newsletter_opt_in = false;

    // Step: location
    public string $hometown = '';

    public string $city = '';

    public bool $is_returnee = false;

    // Step: work
    public string $primary_sector_id = '';

    public string $second_sector_id = '';

    public string $third_sector_id = '';

    public string $highest_qualification = '';

    public string $experience_band = '';

    public string $job_title = '';

    public string $employer = '';

    // Step: expertise
    /** @var list<string> */
    public array $skills = [];

    public string $newSkill = '';

    public string $linkedin_url = '';

    // Step: contribute
    /** @var list<int> */
    public array $contribution_type_ids = [];

    /** @var array<string, bool> */
    public array $availability = [];

    // Step: about
    public string $bio = '';

    public string $career_summary = '';

    public function mount(): void
    {
        $profile = $this->profile();

        [$phoneCountry, $phoneNumber] = Phone::split($profile->phone, $profile->country_code);
        $sectors = $profile->sectors->sortByDesc('pivot.is_primary')->values();
        $storedAvailability = (array) ($profile->availability ?? []);

        $this->fill([
            'phone_country' => $phoneCountry && Countries::dial($phoneCountry) ? $phoneCountry : 'NG',
            'phone' => $phoneNumber,
            'preferred_contact' => $profile->phone ? ($profile->preferred_contact?->value ?? 'whatsapp') : 'whatsapp',
            'contactable_by_gspn' => (bool) $profile->contactable_by_gspn,
            'newsletter_opt_in' => (bool) $profile->newsletter_opt_in,
            'hometown' => (string) $profile->hometown,
            'city' => (string) $profile->city,
            'is_returnee' => (bool) $profile->is_returnee,
            'primary_sector_id' => (string) ($sectors->get(0)?->id ?? ''),
            'second_sector_id' => (string) ($sectors->get(1)?->id ?? ''),
            'third_sector_id' => (string) ($sectors->get(2)?->id ?? ''),
            'highest_qualification' => $profile->highest_qualification?->value ?? '',
            'experience_band' => $profile->experience_band?->value ?? '',
            'job_title' => (string) $profile->job_title,
            'employer' => (string) $profile->employer,
            'skills' => array_values((array) ($profile->skills ?? [])),
            'linkedin_url' => (string) $profile->linkedin_url,
            'contribution_type_ids' => $profile->contributionTypes()->pluck('contribution_types.id')->map(fn ($id) => (int) $id)->all(),
            'bio' => (string) $profile->bio,
            'career_summary' => (string) $profile->career_summary,
        ]);

        foreach (array_keys(MemberProfile::AVAILABILITY_FLAGS) as $flag) {
            $this->availability[$flag] = (bool) ($storedAvailability[$flag] ?? false);
        }

        $this->loadOtherSectorField($profile);

        // Without a phone yet, default the dialling code to the country they live in
        if (! $profile->phone && Countries::dial((string) $profile->country_code) !== null) {
            $this->phone_country = (string) $profile->country_code;
        }

        if (! in_array($this->step, [...Onboarding::steps(), 'done'], true)) {
            $this->step = Onboarding::nextStep($profile) ?? 'done';
        }
    }

    /**
     * Validation rules for one step. $strict = the step's key details are required.
     *
     * @return array<string, mixed>
     */
    protected function stepRules(string $step, bool $strict): array
    {
        $need = $strict ? 'required' : 'nullable';
        $sectorExists = Rule::exists('sectors', 'id')->where('is_active', true);

        return match ($step) {
            'contact' => [
                'phone_country' => ['required', Rule::in(Countries::codes())],
                'phone' => [$need, 'string', 'max:25'],
                'preferred_contact' => ['required', new Enum(ContactMethod::class)],
                'contactable_by_gspn' => ['boolean'],
                'newsletter_opt_in' => ['boolean'],
            ],
            'location' => [
                'hometown' => [$need, 'string', 'max:120'],
                'city' => [$need, 'string', 'max:120'],
                'is_returnee' => ['boolean'],
            ],
            'work' => [
                'primary_sector_id' => [$need, 'integer', $sectorExists],
                'second_sector_id' => ['nullable', 'integer', $sectorExists, 'different:primary_sector_id'],
                'third_sector_id' => ['nullable', 'integer', $sectorExists, 'different:primary_sector_id', 'different:second_sector_id'],
                'highest_qualification' => [$need, new Enum(Qualification::class)],
                'experience_band' => [$need, new Enum(ExperienceBand::class)],
                'job_title' => ['nullable', 'string', 'max:150'],
                'employer' => ['nullable', 'string', 'max:150'],
                ...$this->otherSectorFieldRules(required: $strict),
            ],
            'expertise' => [
                'skills' => ['array', 'max:'.config('gspn.limits.max_skills')],
                'skills.*' => ['string', 'max:60'],
                'linkedin_url' => ['nullable', 'url:https', 'max:255', 'regex:/linkedin\.com\//i'],
            ],
            'contribute' => [
                'contribution_type_ids' => ['array'],
                'contribution_type_ids.*' => ['integer', Rule::exists('contribution_types', 'id')->where('is_active', true)],
                'availability' => ['array'],
                'availability.*' => ['boolean'],
            ],
            'about' => [
                'bio' => ['nullable', 'string', 'max:'.config('gspn.limits.bio_max')],
                'career_summary' => ['nullable', 'string', 'max:'.config('gspn.limits.career_summary_max')],
            ],
            default => [],
        };
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'second_sector_id.different' => 'Choose a different sector from your main one.',
            'third_sector_id.different' => 'Choose a sector you haven’t already picked.',
            'other_sector_field.required' => 'Tell us your field, e.g. Project Management.',
            'linkedin_url.regex' => 'Enter your LinkedIn profile address, e.g. https://www.linkedin.com/in/your-name',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'phone' => 'phone number',
            'hometown' => 'town or community of origin',
            'primary_sector_id' => 'main sector',
            'other_sector_field' => 'field',
            'highest_qualification' => 'highest qualification',
            'experience_band' => 'years of experience',
            'linkedin_url' => 'LinkedIn address',
        ];
    }

    public function saveAndContinue(): void
    {
        $this->saveStep(strict: true);
        $this->step = $this->stepAfter($this->step);
    }

    public function finishLater(): void
    {
        $this->saveStep(strict: false);
        session()->flash('onboarding.saved', true);
        $this->redirect(route('account.overview'));
    }

    public function skip(): void
    {
        if (! (Onboarding::STEPS[$this->step]['essential'] ?? true)) {
            $this->resetValidation();
            $this->step = $this->stepAfter($this->step);
        }
    }

    public function back(): void
    {
        $steps = Onboarding::steps();
        $index = array_search($this->step, $steps, true);
        $this->resetValidation();
        $this->step = $index === false ? end($steps) : $steps[max($index - 1, 0)];
    }

    /**
     * Jump to any step from the step list.
     */
    public function goTo(string $step): void
    {
        if (in_array($step, Onboarding::steps(), true)) {
            $this->resetValidation();
            $this->step = $step;
        }
    }

    public function addSkill(): void
    {
        $skill = trim(preg_replace('/\s+/', ' ', $this->newSkill));
        $this->newSkill = '';

        if ($skill === '' || mb_strlen($skill) > 60) {
            return;
        }

        $exists = collect($this->skills)->contains(fn ($s) => mb_strtolower($s) === mb_strtolower($skill));
        if (! $exists && count($this->skills) < config('gspn.limits.max_skills')) {
            $this->skills[] = $skill;
        }
    }

    public function removeSkill(int $index): void
    {
        unset($this->skills[$index]);
        $this->skills = array_values($this->skills);
    }

    private function stepAfter(string $step): string
    {
        $steps = Onboarding::steps();
        $index = array_search($step, $steps, true);

        return $index === false || $index === count($steps) - 1 ? 'done' : $steps[$index + 1];
    }

    private function saveStep(bool $strict): void
    {
        if (! array_key_exists($this->step, Onboarding::STEPS)) {
            return;
        }

        if ($this->step === 'expertise' && trim($this->newSkill) !== '') {
            $this->addSkill(); // a skill typed but not yet added still counts
        }

        $data = $this->validate($this->stepRules($this->step, $strict));
        $profile = $this->profile();

        DB::transaction(fn () => match ($this->step) {
            'contact' => $this->saveContact($profile, $data),
            'location' => $profile->update([
                'hometown' => trim((string) $data['hometown']) ?: null,
                'city' => trim((string) $data['city']) ?: null,
                'is_returnee' => (bool) $data['is_returnee'],
            ]),
            'work' => $this->saveWork($profile, $data),
            'expertise' => $profile->update([
                'skills' => array_values($data['skills'] ?? []),
                'linkedin_url' => trim((string) $data['linkedin_url']) ?: null,
            ]),
            'contribute' => $this->saveContribution($profile, $data),
            'about' => $profile->update([
                'bio' => trim((string) $data['bio']) ?: null,
                'career_summary' => trim((string) $data['career_summary']) ?: null,
            ]),
        });

        $profile->refreshCompleteness();
        unset($this->profile);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveContact(MemberProfile $profile, array $data): void
    {
        $phone = null;
        if (filled($data['phone'])) {
            $phone = Phone::toE164($data['phone_country'], $data['phone']);
            if (! Phone::isValid($phone)) {
                throw ValidationException::withMessages(['phone' => 'Enter a valid phone number for the country you selected.']);
            }
        }

        $profile->fill([
            'phone' => $phone ?? $profile->phone,
            'preferred_contact' => $data['preferred_contact'],
        ]);

        // Every consent change is logged (spec §8)
        $newsletterChanged = false;
        foreach (['contactable_by_gspn' => ConsentType::ContactByGspn, 'newsletter_opt_in' => ConsentType::Newsletter] as $field => $type) {
            $granted = (bool) $data[$field];
            if ((bool) $profile->{$field} !== $granted) {
                $profile->{$field} = $granted;
                Consent::record(Auth::user(), $type, $granted);
                if ($field === 'newsletter_opt_in') {
                    $newsletterChanged = true;
                }
            }
        }

        $profile->save();

        if ($newsletterChanged) {
            app(ContactSync::class)->forProfile($profile, (bool) $profile->newsletter_opt_in, true);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveWork(MemberProfile $profile, array $data): void
    {
        $profile->update(array_filter([
            'highest_qualification' => $data['highest_qualification'] ?: null,
            'experience_band' => $data['experience_band'] ?: null,
        ]) + [
            'job_title' => trim((string) $data['job_title']) ?: null,
            'employer' => trim((string) $data['employer']) ?: null,
        ]);

        if (filled($data['primary_sector_id'])) {
            $profile->syncSectors([$data['primary_sector_id'], $data['second_sector_id'] ?? null, $data['third_sector_id'] ?? null]);
            $this->saveOtherSectorField($profile);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveContribution(MemberProfile $profile, array $data): void
    {
        $profile->contributionTypes()->sync(array_map('intval', $data['contribution_type_ids'] ?? []));

        $stored = (array) ($profile->availability ?? []);
        $availability = ['term' => $stored['term'] ?? EngagementTerm::Both->value];
        foreach (array_keys(MemberProfile::AVAILABILITY_FLAGS) as $flag) {
            $availability[$flag] = (bool) ($data['availability'][$flag] ?? false);
        }

        $profile->update(['availability' => $availability]);
    }

    #[Computed]
    public function profile(): MemberProfile
    {
        return Auth::user()->memberProfile()->with('sectors')->firstOrFail();
    }

    public function render(): View
    {
        $profile = $this->profile();

        return view('livewire.account.onboarding-wizard', [
            'steps' => Onboarding::STEPS,
            'progress' => Onboarding::progress($profile),
            'completeness' => $profile->completeness,
            'dialCodes' => collect(Countries::options())
                ->filter(fn ($name, $code) => Countries::dial($code) !== null)
                ->mapWithKeys(fn ($name, $code) => [$code => $name.' (+'.Countries::dial($code).')'])
                ->all(),
            'contactMethods' => ContactMethod::options(),
            'sectors' => Sector::query()->active()->pluck('name', 'id')->all(),
            'qualifications' => Qualification::options(),
            'experienceBands' => ExperienceBand::options(),
            'contributionTypes' => ContributionType::query()->active()->pluck('name', 'id')->all(),
            'availabilityFlags' => MemberProfile::AVAILABILITY_FLAGS,
            'country' => Countries::name($profile->country_code),
        ]);
    }
}
