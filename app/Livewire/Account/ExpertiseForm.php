<?php

namespace App\Livewire\Account;

use App\Enums\QualificationType;
use App\Models\MemberProfile;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Enum;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Qualifications, specialisations, skills, achievements and links (spec §7.3 "Expertise").
 */
class ExpertiseForm extends Component
{
    /** @var list<array{type: string, title: string, institution: string, year: string}> */
    public array $qualifications = [];

    /** @var array<int, string> sector id => specialisation */
    public array $specialisations = [];

    /** @var list<string> */
    public array $skills = [];

    public string $newSkill = '';

    public string $achievements = '';

    public string $publications = '';

    public string $linkedin_url = '';

    public string $website_url = '';

    public bool $saved = false;

    public function mount(): void
    {
        $profile = $this->profile();

        $this->qualifications = $profile->qualifications->map(fn ($q) => [
            'type' => $q->type->value,
            'title' => $q->title,
            'institution' => (string) $q->institution,
            'year' => (string) ($q->year ?? ''),
        ])->values()->all();

        $this->specialisations = $profile->sectors
            ->mapWithKeys(fn ($sector) => [$sector->id => (string) $sector->pivot->specialisation])
            ->all();

        $this->skills = array_values((array) ($profile->skills ?? []));
        $this->achievements = (string) $profile->achievements;
        $this->publications = (string) $profile->publications;
        $this->linkedin_url = (string) $profile->linkedin_url;
        $this->website_url = (string) $profile->website_url;

        if ($this->qualifications === []) {
            $this->addQualification();
        }
    }

    public function updated(): void
    {
        $this->saved = false;
    }

    public function addQualification(): void
    {
        $this->qualifications[] = ['type' => QualificationType::Degree->value, 'title' => '', 'institution' => '', 'year' => ''];
    }

    public function removeQualification(int $index): void
    {
        unset($this->qualifications[$index]);
        $this->qualifications = array_values($this->qualifications);
        $this->saved = false;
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
            $this->saved = false;
        }
    }

    public function removeSkill(int $index): void
    {
        unset($this->skills[$index]);
        $this->skills = array_values($this->skills);
        $this->saved = false;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $year = (int) now()->year + 6;

        return [
            'qualifications' => ['array', 'max:15'],
            'qualifications.*.type' => ['required', new Enum(QualificationType::class)],
            'qualifications.*.title' => ['nullable', 'string', 'max:150'],
            'qualifications.*.institution' => ['nullable', 'string', 'max:150'],
            'qualifications.*.year' => ['nullable', 'integer', 'min:1950', 'max:'.$year],
            'specialisations' => ['array'],
            'specialisations.*' => ['nullable', 'string', 'max:150'],
            'skills' => ['array', 'max:'.config('gspn.limits.max_skills')],
            'skills.*' => ['string', 'max:60'],
            'achievements' => ['nullable', 'string', 'max:2000'],
            'publications' => ['nullable', 'string', 'max:3000'],
            'linkedin_url' => ['nullable', 'url:https', 'max:255', 'regex:/linkedin\.com\//i'],
            'website_url' => ['nullable', 'url:http,https', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'linkedin_url.regex' => 'Enter your LinkedIn profile address, e.g. https://www.linkedin.com/in/your-name',
            'qualifications.*.year.*' => 'Enter a valid year, or leave it blank.',
        ];
    }

    public function save(): void
    {
        $this->addSkill(); // keep a skill that was typed but not yet added
        $data = $this->validate();
        $profile = $this->profile();

        DB::transaction(function () use ($data, $profile) {
            $profile->qualifications()->delete();
            foreach ($data['qualifications'] as $q) {
                if (blank($q['title'] ?? null)) {
                    continue;
                }
                $profile->qualifications()->create([
                    'type' => $q['type'],
                    'title' => trim($q['title']),
                    'institution' => trim((string) ($q['institution'] ?? '')) ?: null,
                    'year' => filled($q['year'] ?? null) ? (int) $q['year'] : null,
                ]);
            }

            foreach ($profile->sectors as $sector) {
                $profile->sectors()->updateExistingPivot($sector->id, [
                    'specialisation' => trim((string) ($data['specialisations'][$sector->id] ?? '')) ?: null,
                ]);
            }

            $profile->update([
                'skills' => array_values($data['skills']) ?: null,
                'achievements' => trim($data['achievements']) ?: null,
                'publications' => trim($data['publications']) ?: null,
                'linkedin_url' => trim($data['linkedin_url']) ?: null,
                'website_url' => trim($data['website_url']) ?: null,
            ]);

            $profile->refreshCompleteness();
        });

        $this->qualifications = array_values(array_filter($this->qualifications, fn ($q) => filled($q['title'])));
        if ($this->qualifications === []) {
            $this->addQualification();
        }
        $this->saved = true;
    }

    #[Computed]
    public function profile(): MemberProfile
    {
        return Auth::user()->memberProfile()->with(['qualifications', 'sectors'])->firstOrFail();
    }

    public function render(): View
    {
        return view('livewire.account.expertise-form', [
            'qualificationTypes' => QualificationType::options(),
            'memberSectors' => $this->profile()->sectors->sortByDesc('pivot.is_primary'),
        ]);
    }
}
