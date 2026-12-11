<?php

namespace App\Livewire;

use App\Actions\RegisterMember;
use App\Models\Lga;
use App\Models\Programme;
use App\Rules\Turnstile;
use App\Support\Countries;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Registration (spec §7.2): only the account and background, so it takes about a minute.
 * Contact details, work and expertise are gathered afterwards in onboarding (§7.3).
 */
class RegisterForm extends Component
{
    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $lga_id = '';

    public string $country_code = '';

    public bool $consent_data_processing = false;

    /** Set from a programme page's link, e.g. /register?programme=ptdf-scholarship */
    #[Locked]
    public ?int $programme_id = null;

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
        }

        $slug = (string) request()->query('programme', '');
        if ($slug !== '') {
            $this->programme_id = Programme::query()->where('slug', $slug)->where('is_active', true)->value('id');
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190', Rule::unique('users', 'email')],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            'lga_id' => ['required', 'integer', Rule::exists('lgas', 'id')],
            'country_code' => ['required', Rule::in(Countries::codes())],
            'consent_data_processing' => ['accepted'],
            'turnstile_token' => [new Turnstile],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'email.unique' => 'There’s already an account with this email. Try signing in instead.',
            'consent_data_processing.accepted' => 'We need your consent to store your profile. Without it we can’t register you.',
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

        RateLimiter::hit($key, 3600);

        $user = $registerMember->handle([
            'name' => trim($validated['name']),
            'email' => $validated['email'],
            'password' => $validated['password'],
            'lga_id' => (int) $validated['lga_id'],
            'country_code' => $validated['country_code'],
            'programme_id' => $this->programme_id,
        ]);

        Auth::login($user);
        session()->regenerate();

        return $this->redirect(config('gspn.require_email_verification')
            ? route('verification.notice')
            : route('account.overview'));
    }

    #[Computed(persist: true, seconds: 1800)]
    public function lgas(): array
    {
        return Lga::orderBy('name')->pluck('name', 'id')->all();
    }

    #[Computed]
    public function programme(): ?Programme
    {
        return $this->programme_id ? Programme::find($this->programme_id) : null;
    }

    public function render(): View
    {
        return view('livewire.register-form', [
            'countries' => Countries::options(),
        ]);
    }
}
