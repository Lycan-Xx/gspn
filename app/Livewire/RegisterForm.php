<?php

namespace App\Livewire;

use App\Actions\RegisterMember;
use App\Enums\ContactMethod;
use App\Enums\ExperienceBand;
use App\Enums\Qualification;
use App\Models\Lga;
use App\Models\Sector;
use App\Rules\Turnstile;
use App\Support\Countries;
use App\Support\Phone;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Registration step one (spec §7.2): short enough to finish in about three minutes.
 */
class RegisterForm extends Component
{
    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $phone_country = 'NG';

    public string $phone = '';

    public string $preferred_contact = 'whatsapp';

    public string $lga_id = '';

    public string $hometown = '';

    public string $country_code = '';

    public string $city = '';

    public bool $is_returnee = false;

    public string $primary_sector_id = '';

    public string $second_sector_id = '';

    public string $third_sector_id = '';

    public string $highest_qualification = '';

    public string $experience_band = '';

    public bool $consent_data_processing = false;

    public bool $consent_contact = false;

    public bool $consent_newsletter = false;

    public string $website = ''; // honeypot

    public string $turnstile_token = '';

    /**
     * The home page's "Where do you live now?" picker links here with ?country=GB.
     */
    public function mount(): void
    {
        $country = strtoupper((string) request()->query('country', ''));

        if (in_array($country, Countries::codes(), true)) {
            $this->country_code = $country;
            $this->updatedCountryCode($country);
        }
    }

    /**
     * When the member picks a country of residence, default the phone dialling code to it.
     */
    public function updatedCountryCode(string $value): void
    {
        if ($value !== '' && Countries::dial($value) !== null && $this->phone === '') {
            $this->phone_country = $value;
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
            'email' => ['required', 'string', 'email', 'max:190', Rule::unique('users', 'email')],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            'phone_country' => ['required', Rule::in(Countries::codes())],
            'phone' => ['required', 'string', 'max:25'],
            'preferred_contact' => ['required', new Enum(ContactMethod::class)],
            'lga_id' => ['required', 'integer', Rule::exists('lgas', 'id')],
            'hometown' => ['required', 'string', 'max:120'],
            'country_code' => ['required', Rule::in(Countries::codes())],
            'city' => ['required', 'string', 'max:120'],
            'is_returnee' => ['boolean'],
            'primary_sector_id' => ['required', 'integer', $sectorExists],
            'second_sector_id' => ['nullable', 'integer', $sectorExists, 'different:primary_sector_id'],
            'third_sector_id' => ['nullable', 'integer', $sectorExists, 'different:primary_sector_id', 'different:second_sector_id'],
            'highest_qualification' => ['required', new Enum(Qualification::class)],
            'experience_band' => ['required', new Enum(ExperienceBand::class)],
            'consent_data_processing' => ['accepted'],
            'consent_contact' => ['boolean'],
            'consent_newsletter' => ['boolean'],
            'turnstile_token' => [new Turnstile],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'email.unique' => 'There’s already a GSPN account with this email. Try signing in instead.',
            'consent_data_processing.accepted' => 'We need your consent to store your profile. Without it we can’t register you.',
            'second_sector_id.different' => 'Choose a different sector from your main one.',
            'third_sector_id.different' => 'Choose a sector you haven’t already picked.',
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
            'highest_qualification' => 'highest qualification',
            'experience_band' => 'years of experience',
        ];
    }

    public function register(RegisterMember $registerMember)
    {
        if ($this->website !== '') {
            return null; // bot filled the honeypot
        }

        $key = 'register:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw ValidationException::withMessages([
                'email' => 'Too many registrations from this connection. Please try again in an hour.',
            ]);
        }

        $this->email = mb_strtolower(trim($this->email));
        $validated = $this->validate();

        $phone = Phone::toE164($validated['phone_country'], $validated['phone']);
        if (! Phone::isValid($phone)) {
            throw ValidationException::withMessages(['phone' => 'Enter a valid phone number for the country you selected.']);
        }

        RateLimiter::hit($key, 3600);

        $user = $registerMember->handle([
            'name' => trim($validated['name']),
            'email' => $validated['email'],
            'password' => $validated['password'],
            'phone' => $phone,
            'preferred_contact' => $validated['preferred_contact'],
            'lga_id' => (int) $validated['lga_id'],
            'hometown' => trim($validated['hometown']),
            'country_code' => $validated['country_code'],
            'city' => trim($validated['city']),
            'is_returnee' => (bool) $validated['is_returnee'],
            'highest_qualification' => $validated['highest_qualification'],
            'experience_band' => $validated['experience_band'],
            'sector_ids' => array_values(array_unique(array_filter(array_map('intval', [
                $validated['primary_sector_id'], $validated['second_sector_id'] ?? null, $validated['third_sector_id'] ?? null,
            ])))),
            'consent_data_processing' => true,
            'consent_contact' => (bool) $validated['consent_contact'],
            'consent_newsletter' => (bool) $validated['consent_newsletter'],
        ]);

        Auth::login($user);
        session()->regenerate();

        return $this->redirect(route('verification.notice'));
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
        return view('livewire.register-form', [
            'countries' => Countries::options(),
            'dialCodes' => collect(Countries::options())
                ->mapWithKeys(fn ($name, $code) => [$code => $name.' (+'.Countries::dial($code).')'])
                ->filter(fn ($label, $code) => Countries::dial($code) !== null)
                ->all(),
            'qualifications' => Qualification::options(),
            'experienceBands' => ExperienceBand::options(),
            'contactMethods' => ContactMethod::options(),
        ]);
    }
}
