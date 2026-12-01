<x-layouts.public title="Reset your password" noindex>
    <x-auth-card title="Reset your password" subtitle="Enter your email and we’ll send you a link to choose a new password.">
        @if (session('status'))
            <div class="mb-6 rounded-box border border-green-200 bg-green-50 p-4 text-[15px] text-green-800" role="status">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
            @csrf
            <x-field label="Email" for="email" error="email">
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                    @class(['input w-full', 'input-error' => $errors->has('email')])>
            </x-field>
            <button type="submit" class="btn btn-primary h-12 w-full text-base font-medium">Send reset link</button>
        </form>

        <p class="mt-8 text-[15px] text-muted"><a href="{{ route('login') }}" class="link-quiet">Back to sign in</a></p>
    </x-auth-card>
</x-layouts.public>
