<?php

namespace App\Livewire\Account;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

/**
 * Change password and email address (spec §7.3 "Security").
 */
class SecuritySettings extends Component
{
    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $email = '';

    public string $email_password = '';

    public ?string $status = null;

    public function mount(): void
    {
        $this->email = Auth::user()->email;
    }

    public function updatePassword(): void
    {
        $this->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => 'That isn’t your current password.',
            'password.different' => 'Choose a password you haven’t been using.',
        ]);

        Auth::user()->update(['password' => $this->password]);
        $this->reset(['current_password', 'password', 'password_confirmation']);
        $this->status = 'password-updated';
    }

    public function updateEmail(): void
    {
        $user = Auth::user();
        $this->email = mb_strtolower(trim($this->email));

        $this->validate([
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'email_password' => ['required', 'current_password'],
        ], [
            'email_password.current_password' => 'That isn’t your current password.',
        ]);

        if ($this->email === $user->email) {
            $this->reset('email_password');

            return;
        }

        $user->forceFill(['email' => $this->email, 'email_verified_at' => null])->save();

        // While verification is switched off (gspn.require_email_verification) the new address
        // is used straight away and no confirmation email is sent.
        if (config('gspn.require_email_verification')) {
            $user->sendEmailVerificationNotification();
            $this->redirect(route('verification.notice'));

            return;
        }

        $this->reset('email_password');
        $this->status = 'email-updated';
    }

    public function render(): View
    {
        return view('livewire.account.security-settings');
    }
}
