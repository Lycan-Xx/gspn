<x-layouts.public title="Sign in" noindex>
    <x-auth-card title="Welcome back" subtitle="Sign in to update your profile on the Global Scholars &amp; Professionals Network.">
        @if (session('status'))
            <div class="mb-6 rounded-box border border-green-200 bg-green-50 p-4 text-[15px] text-green-800" role="status">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
            @csrf
            <x-field label="Email" for="email" error="email">
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                    @class(['input w-full', 'input-error' => $errors->has('email')])>
            </x-field>

            <x-field label="Password" for="password" error="password">
                <input id="password" name="password" type="password" required autocomplete="current-password"
                    @class(['input w-full', 'input-error' => $errors->has('password')])>
            </x-field>

            <div class="flex items-center justify-between text-[15px]">
                <label class="flex cursor-pointer items-center gap-2">
                    <input type="checkbox" name="remember" class="checkbox checkbox-sm checkbox-primary" @checked(old('remember'))>
                    Keep me signed in
                </label>
                <a href="{{ route('password.request') }}" class="link-quiet">Forgot password?</a>
            </div>

            <button type="submit" class="btn btn-primary h-12 w-full text-base font-medium">Sign in</button>
        </form>

        <p class="mt-8 text-[15px] text-muted">
            New to the network? <a href="{{ route('register') }}" class="link-quiet">Register your profile</a>
        </p>
    </x-auth-card>
</x-layouts.public>
