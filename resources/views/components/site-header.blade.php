@props(['tone' => 'light'])
@php
    $overlay = $tone === 'overlay';
    $onColour = $overlay || $tone === 'dark';
    $link = $onColour ? 'text-white/85 transition-colors hover:text-white' : 'transition-colors hover:text-primary';
@endphp
{{-- Public header: logo, centred links, sign in and register pills. No JavaScript: the mobile menu is a <details>.
     tone="overlay" floats transparently over the home hero photo; tone="dark" sits on a green band. --}}
<header @class([
    'z-30',
    'border-b border-base-300/70 bg-base-100' => $tone === 'light',
    'border-b border-white/10 bg-green-700 text-base-100' => $tone === 'dark',
    'absolute inset-x-0 top-0 text-white' => $overlay,
])>
    <div class="container-page flex h-18 items-center justify-between gap-6 md:grid md:h-22 md:grid-cols-[1fr_auto_1fr]">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center justify-self-start" aria-label="GSPN home">
            @if ($onColour)
                <img src="{{ asset('images/brand/gspn-wordmark-light.svg') }}" alt="GSPN" width="112" height="54" class="h-auto w-24 md:w-28">
            @else
                <x-logo class="w-24 md:w-28" />
            @endif
        </a>

        <nav class="hidden items-center gap-9 text-[15px] md:flex" aria-label="Main">
            <a href="{{ route('about') }}" @class([$link, 'text-primary font-medium' => ! $onColour && request()->routeIs('about')])>About</a>
            <a href="{{ route('home') }}#how-it-works" class="{{ $link }}">How it works</a>
            <a href="{{ route('contact') }}" @class([$link, 'text-primary font-medium' => ! $onColour && request()->routeIs('contact')])>Contact</a>
        </nav>

        <div class="hidden items-center justify-self-end gap-2 md:flex">
            @auth
                <a href="{{ url('/account') }}" @class([
                    'btn btn-pill-sm',
                    'glass text-white hover:bg-white/20' => $onColour,
                    'btn-primary' => ! $onColour,
                ])>Your account</a>
            @else
                <a href="{{ url('/login') }}" @class([
                    'btn btn-pill-sm',
                    'glass text-white hover:bg-white/20' => $onColour,
                    'bg-base-200 text-base-content hover:bg-base-300' => ! $onColour,
                ])>Sign in</a>
                <a href="{{ url('/register') }}" @class([
                    'btn btn-pill-sm',
                    'bg-base-100 text-green-800 hover:bg-green-50' => $onColour,
                    'bg-secondary text-secondary-content hover:bg-green-800' => ! $onColour,
                ])>Register</a>
            @endauth
        </div>

        <details class="group relative md:hidden">
            <summary @class([
                'flex size-10 cursor-pointer list-none items-center justify-center rounded-full [&::-webkit-details-marker]:hidden',
                'glass' => $overlay,
                'hover:bg-white/10' => $tone === 'dark',
                'hover:bg-base-200' => ! $onColour,
            ]) aria-label="Open menu">
                <x-lucide-menu class="size-5 group-open:hidden" stroke-width="1.75" />
                <x-lucide-x class="hidden size-5 group-open:block" stroke-width="1.75" />
            </summary>
            <nav class="absolute right-0 top-12 z-20 flex w-64 flex-col gap-1 rounded-[1.5rem] border border-base-300 bg-base-100 p-3 text-base text-base-content shadow-xl" aria-label="Mobile">
                <a href="{{ route('about') }}" class="rounded-full px-4 py-2 hover:bg-base-200">About</a>
                <a href="{{ route('home') }}#how-it-works" class="rounded-full px-4 py-2 hover:bg-base-200">How it works</a>
                <a href="{{ route('contact') }}" class="rounded-full px-4 py-2 hover:bg-base-200">Contact</a>
                @auth
                    <a href="{{ url('/account') }}" class="rounded-full px-4 py-2 hover:bg-base-200">Your account</a>
                @else
                    <a href="{{ url('/login') }}" class="rounded-full px-4 py-2 hover:bg-base-200">Sign in</a>
                    <a href="{{ url('/register') }}" class="btn btn-pill btn-primary mt-2">Register your profile</a>
                @endauth
            </nav>
        </details>
    </div>
</header>
