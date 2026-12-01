{{-- Public header: logo · About · Sign in · Register. No JavaScript: the mobile menu is a <details>. --}}
<header class="border-b border-base-300/70 bg-base-100">
    <div class="container-page flex h-18 items-center justify-between gap-6 md:h-20">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center" aria-label="GSPN home">
            <x-logo class="w-24 md:w-28" />
        </a>

        <nav class="hidden items-center gap-8 text-[15px] md:flex" aria-label="Main">
            <a href="{{ route('about') }}" @class(['transition-colors hover:text-primary', 'text-primary font-medium' => request()->routeIs('about')])>About</a>
            <a href="{{ route('contact') }}" @class(['transition-colors hover:text-primary', 'text-primary font-medium' => request()->routeIs('contact')])>Contact</a>
            @auth
                <a href="{{ url('/account') }}" class="transition-colors hover:text-primary">Your account</a>
            @else
                <a href="{{ url('/login') }}" class="transition-colors hover:text-primary">Sign in</a>
                <a href="{{ url('/register') }}" class="btn btn-primary btn-sm h-10 px-5 font-medium">Register</a>
            @endauth
        </nav>

        <details class="group relative md:hidden">
            <summary class="flex size-10 cursor-pointer list-none items-center justify-center rounded-field hover:bg-base-200 [&::-webkit-details-marker]:hidden" aria-label="Open menu">
                <x-lucide-menu class="size-6 group-open:hidden" stroke-width="1.5" />
                <x-lucide-x class="hidden size-6 group-open:block" stroke-width="1.5" />
            </summary>
            <nav class="absolute right-0 top-12 z-20 flex w-60 flex-col gap-1 rounded-box border border-base-300 bg-base-100 p-3 text-base" aria-label="Mobile">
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
