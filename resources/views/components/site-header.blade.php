@props(['tone' => 'light'])
@php($dark = $tone === 'dark')
{{-- Public header: logo, About, Contact, Sign in, Register. No JavaScript: the mobile menu is a <details>.
     tone="dark" sits on the green home hero. --}}
<header @class([
    'border-b',
    'border-base-300/70 bg-base-100' => ! $dark,
    'border-white/10 bg-green-700 text-base-100' => $dark,
])>
    <div class="container-page flex h-18 items-center justify-between gap-6 md:h-20">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center" aria-label="GSPN home">
            @if ($dark)
                <img src="{{ asset('images/brand/gspn-wordmark-light.svg') }}" alt="GSPN" width="112" height="54" class="h-auto w-24 md:w-28">
            @else
                <x-logo class="w-24 md:w-28" />
            @endif
        </a>

        <nav class="hidden items-center gap-8 text-[15px] md:flex" aria-label="Main">
            @php($link = $dark ? 'text-green-50/85 transition-colors hover:text-white' : 'transition-colors hover:text-primary')
            <a href="{{ route('about') }}" @class([$link, 'text-primary font-medium' => ! $dark && request()->routeIs('about')])>About</a>
            <a href="{{ route('contact') }}" @class([$link, 'text-primary font-medium' => ! $dark && request()->routeIs('contact')])>Contact</a>
            @auth
                <a href="{{ url('/account') }}" class="{{ $link }}">Your account</a>
            @else
                <a href="{{ url('/login') }}" class="{{ $link }}">Sign in</a>
                <a href="{{ url('/register') }}" @class([
                    'btn btn-sm h-10 px-5 font-medium',
                    'btn-primary' => ! $dark,
                    'border-0 bg-base-100 text-primary hover:bg-green-50' => $dark,
                ])>Register</a>
            @endauth
        </nav>

        <details class="group relative md:hidden">
            <summary class="flex size-10 cursor-pointer list-none items-center justify-center rounded-field [&::-webkit-details-marker]:hidden {{ $dark ? 'hover:bg-white/10' : 'hover:bg-base-200' }}" aria-label="Open menu">
                <x-lucide-menu class="size-6 group-open:hidden" stroke-width="1.5" />
                <x-lucide-x class="hidden size-6 group-open:block" stroke-width="1.5" />
            </summary>
            <nav class="absolute right-0 top-12 z-20 flex w-60 flex-col gap-1 rounded-box border border-base-300 bg-base-100 p-3 text-base text-base-content shadow-lg" aria-label="Mobile">
                <a href="{{ route('about') }}" class="rounded-field px-3 py-2 hover:bg-base-200">About</a>
                <a href="{{ route('contact') }}" class="rounded-field px-3 py-2 hover:bg-base-200">Contact</a>
                @auth
                    <a href="{{ url('/account') }}" class="rounded-field px-3 py-2 hover:bg-base-200">Your account</a>
                @else
                    <a href="{{ url('/login') }}" class="rounded-field px-3 py-2 hover:bg-base-200">Sign in</a>
                    <a href="{{ url('/register') }}" class="btn btn-primary mt-2">Register your profile</a>
                @endauth
            </nav>
        </details>
    </div>
</header>
