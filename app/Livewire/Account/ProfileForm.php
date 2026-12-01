<?php

namespace App\Livewire\Account;

use App\Enums\ContactMethod;
use App\Enums\ExperienceBand;
use App\Enums\Gender;
use App\Enums\Qualification;
use App\Models\Lga;
use App\Models\MemberProfile;
use App\Models\Sector;
use App\Support\Countries;
use App\Support\Phone;
use App\Support\PhotoProcessor;
use App\Support\PublicStats;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Personal and professional details, sectors and photo (spec §7.3 "Profile").
 */
class ProfileForm extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $phone_country = 'NG';

    public string $phone = '';

    public string $preferred_contact = 'email';

    public string $gender = '';

    public string $lga_id = '';

    public string $hometown = '';

    public string $country_code = '';

    public string $city = '';

    public bool $is_returnee = false;

    public string $highest_qualification = '';

    public string $experience_band = '';

    public string $primary_sector_id = '';

    public string $second_sector_id = '';

    public string $third_sector_id = '';

    public string $job_title = '';

    public string $employer = '';

    public string $bio = '';

    public string $career_summary = '';

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $photo = null;

    public bool $saved = false;

    public function mount(): void
    {
        $user = Auth::user();
        $profile = $this->profile();

        [$phoneCountry, $phoneNumber] = Phone::split($profile->phone, $profile->country_code);
        $sectors = $profile->sectors->sortByDesc('pivot.is_primary')->values();

        $this->fill([
            'name' => $user->name,
            'phone_country' => $phoneCountry ?? 'NG',
            'phone' => $phoneNumber,
            'preferred_contact' => $profile->preferred_contact?->value ?? 'email',
            'gender' => $profile->gender?->value ?? '',
            'lga_id' => (string) $profile->lga_id,
            'hometown' => (string) $profile->hometown,
            'country_code' => (string) $profile->country_code,
            'city' => (string) $profile->city,
            'is_returnee' => (bool) $profile->is_returnee,
            'highest_qualification' => $profile->highest_qualification?->value ?? '',
            'experience_band' => $profile->experience_band?->value ?? '',
            'primary_sector_id' => (string) ($sectors->get(0)?->id ?? ''),
            'second_sector_id' => (string) ($sectors->get(1)?->id ?? ''),
            'third_sector_id' => (string) ($sectors->get(2)?->id ?? ''),
            'job_title' => (string) $profile->job_title,
            'employer' => (string) $profile->employer,
            'bio' => (string) $profile->bio,
            'career_summary' => (string) $profile->career_summary,
        ]);
    }

    public function updated(string $property): void
    {
        $this->saved = false;

        if ($property === 'photo') {
            $this->validateOnly('photo');
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $sectorExists = Rule::exists('sectors', 'id')->where('is_active', true);

        return [
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'phone_country' => ['required', Rule::in(Countries::codes())],
            'phone' => ['required', 'string', 'max:25'],
            'preferred_contact' => ['required', new Enum(ContactMethod::class)],
            'gender' => ['nullable', new Enum(Gender::class)],
            'lga_id' => ['required', 'integer', Rule::exists('lgas', 'id')],
            'hometown' => ['required', 'string', 'max:120'],
            'country_code' => ['required', Rule::in(Countries::codes())],
            'city' => ['required', 'string', 'max:120'],
            'is_returnee' => ['boolean'],
            'highest_qualification' => ['required', new Enum(Qualification::class)],
            'experience_band' => ['required', new Enum(ExperienceBand::class)],
            'primary_sector_id' => ['required', 'integer', $sectorExists],
            'second_sector_id' => ['nullable', 'integer', $sectorExists, 'different:primary_sector_id'],
            'third_sector_id' => ['nullable', 'integer', $sectorExists, 'different:primary_sector_id', 'different:second_sector_id'],
            'job_title' => ['nullable', 'string', 'max:150'],
            'employer' => ['nullable', 'string', 'max:150'],
            'bio' => ['nullable', 'string', 'max:'.config('gspn.limits.bio_max')],
            'career_summary' => ['nullable', 'string', 'max:'.config('gspn.limits.career_summary_max')],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'lga_id' => 'LGA of origin',
            'country_code' => 'country of residence',
            'primary_sector_id' => 'main sector',
        ];
    }

    public function save(): void
    {
        $data = $this->validate();

        $phone = Phone::toE164($data['phone_country'], $data['phone']);
        if (! Phone::isValid($phone)) {
            throw ValidationException::withMessages(['phone' => 'Enter a valid phone number for the country you selected.']);
        }

        $profile = $this->profile();

        DB::transaction(function () use ($data, $phone, $profile) {
            Auth::user()->update(['name' => trim($data['name'])]);

            if ($this->photo) {
                $old = $profile->photo_path;
                $profile->photo_path = PhotoProcessor::store($this->photo, Auth::id());
                PhotoProcessor::delete($old);
            }

            $profile->fill([
                'phone' => $phone,
                'preferred_contact' => $data['preferred_contact'],
                'gender' => $data['gender'] ?: null,
                'lga_id' => (int) $data['lga_id'],
                'hometown' => trim($data['hometown']),
                'country_code' => $data['country_code'],
                'city' => trim($data['city']),
                'is_returnee' => (bool) $data['is_returnee'],
                'highest_qualification' => $data['highest_qualification'],
                'experience_band' => $data['experience_band'],
                'job_title' => trim($data['job_title']) ?: null,
                'employer' => trim($data['employer']) ?: null,
                'bio' => trim($data['bio']) ?: null,
                'career_summary' => trim($data['career_summary']) ?: null,
            ])->save();

            $this->syncSectors($profile, $data);
            $profile->refreshCompleteness();
        });

        PublicStats::forget();
        $this->photo = null;
        $this->saved = true;
    }

    public function removePhoto(): void
    {
        $profile = $this->profile();
        PhotoProcessor::delete($profile->photo_path);
        $profile->update(['photo_path' => null]);
        $profile->refreshCompleteness();
    }

    /**
     * Keep existing specialisations when sectors are re-saved.
     *
     * @param  array<string, mixed>  $data
     */
    private function syncSectors(MemberProfile $profile, array $data): void
    {
        $existing = $profile->sectors()->pluck('member_sector.specialisation', 'sectors.id');
        $ids = array_values(array_unique(array_filter(array_map('intval', [
            $data['primary_sector_id'], $data['second_sector_id'] ?? null, $data['third_sector_id'] ?? null,
        ]))));

        $profile->sectors()->sync(collect($ids)->mapWithKeys(fn ($id, $i) => [$id => [
            'is_primary' => $i === 0,
            'specialisation' => $existing[$id] ?? null,
        ]])->all());
    }

    #[Computed]
    public function profile(): MemberProfile
    {
        return Auth::user()->memberProfile()->with('sectors')->firstOrFail();
    }

    #[Computed(persist: true, seconds: 1800)]
    public function lgas(): array
    {
        return Lga::orderBy('name')->pluck('name', 'id')->all();
    }

    #[Computed(persist: true, seconds: 1800)]
    public function sectors(): array
    {
        return Sector::query()->active()->pluck('name', 'id')->all();
    }

    public function render(): View
    {
        return view('livewire.account.profile-form', [
            'countries' => Countries::options(),
            'dialCodes' => collect(Countries::options())
                ->filter(fn ($name, $code) => Countries::dial($code) !== null)
                ->mapWithKeys(fn ($name, $code) => [$code => $name.' (+'.Countries::dial($code).')'])
                ->all(),
            'qualifications' => Qualification::options(),
            'experienceBands' => ExperienceBand::options(),
            'contactMethods' => ContactMethod::options(),
            'genders' => Gender::options(),
            'currentPhoto' => $this->profile()->photo_path,
        ]);
    }
}
