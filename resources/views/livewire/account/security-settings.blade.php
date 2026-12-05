<div class="max-w-xl space-y-14">
    <form wire:submit="updatePassword" class="space-y-5" novalidate>
        <h2 class="font-display mb-6 text-2xl">Change password</h2>
        <x-field label="Current password" for="current_password" error="current_password">
            <input id="current_password" type="password" wire:model="current_password" autocomplete="current-password" @class(['input w-full', 'input-error' => $errors->has('current_password')])>
        </x-field>
        <x-field label="New password" for="password" error="password" hint="At least 10 characters.">
            <input id="password" type="password" wire:model="password" autocomplete="new-password" @class(['input w-full', 'input-error' => $errors->has('password')])>
        </x-field>
        <x-field label="Confirm new password" for="password_confirmation">
            <input id="password_confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" class="input w-full">
        </x-field>
        <x-save-bar :saved="$status === 'password-updated'" target="updatePassword" label="Update password" />
    </form>

    <form wire:submit="updateEmail" class="space-y-5" novalidate>
        <h2 class="font-display mb-2 text-2xl">Change email</h2>
        @if (config('gspn.require_email_verification'))
            <p class="mb-6 text-[15px] text-muted">We’ll send a confirmation link to the new address.</p>
        @else
            <p class="mb-6 text-[15px] text-muted">You’ll sign in with the new address from now on.</p>
        @endif
        <x-field label="Email" for="email" error="email">
            <input id="email" type="email" wire:model="email" autocomplete="email" @class(['input w-full', 'input-error' => $errors->has('email')])>
        </x-field>
        <x-field label="Current password" for="email_password" error="email_password">
            <input id="email_password" type="password" wire:model="email_password" autocomplete="current-password" @class(['input w-full', 'input-error' => $errors->has('email_password')])>
        </x-field>
        <x-save-bar :saved="$status === 'email-updated'" target="updateEmail" label="Change email" />
    </form>
</div>
