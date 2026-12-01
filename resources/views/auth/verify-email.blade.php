<x-layouts.public title="Confirm your email" noindex>
    <x-auth-card title="Check your inbox">
        <div class="flex items-start gap-4">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-green-50 text-primary">
                <x-lucide-mail class="size-5" stroke-width="1.5" />
            </span>
            <p class="text-muted">
                We’ve sent a confirmation link to <strong class="font-semibold text-base-content">{{ auth()->user()->email }}</strong>.
                Click it to activate your profile. It can take a minute to arrive, so check your spam folder too.
            </p>
        </div>

        @if (session('status') === 'verification-link-sent')
            <div class="mt-6 rounded-box border border-green-200 bg-green-50 p-4 text-[15px] text-green-800" role="status">
                A new link is on its way.
            </div>
        @endif

        <div class="mt-10 flex flex-wrap items-center gap-x-6 gap-y-4">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="btn btn-primary h-11 px-6">Send the link again</button>
            </form>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="link-quiet text-[15px]">Sign out</button>
            </form>
        </div>
    </x-auth-card>
</x-layouts.public>
