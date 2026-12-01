<x-layouts.public title="Choose a new password" noindex>
    <x-auth-card title="Choose a new password">
        <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <x-field label="Email" for="email" error="email">
                <input id="email" name="email" type="email" value="{{ old('email', $request->email) }}" required autocomplete="username"
                    @class(['input w-full', 'input-error' => $errors->has('email')])>
            </x-field>

            <x-field label="New password" for="password" error="password" hint="At least 10 characters.">
                <input id="password" name="password" type="password" required autocomplete="new-password"
                    @class(['input w-full', 'input-error' => $errors->has('password')])>
            </x-field>

            <x-field label="Confirm new password" for="password_confirmation">
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input w-full">
            </x-field>

            <button type="submit" class="btn btn-primary h-12 w-full text-base font-medium">Save new password</button>
        </form>
    </x-auth-card>
</x-layouts.public>
