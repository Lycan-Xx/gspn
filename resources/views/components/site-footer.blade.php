@props(['credits' => null])
<footer class="bg-neutral text-neutral-content">
    <div class="container-page py-14 md:py-20">
        <div class="flex flex-col gap-10 md:flex-row md:items-start md:justify-between">
            <div class="max-w-sm">
                <x-logo variant="white" class="w-44" />
                <p class="mt-5 text-[15px] leading-relaxed text-neutral-content/70">
                    A home for Adamawa’s expertise, wherever it lives. Connecting minds, expertise and opportunities.
                </p>
            </div>

            <nav class="grid grid-cols-2 gap-x-14 gap-y-3 text-[15px]" aria-label="Footer">
                <a href="{{ route('about') }}" class="text-neutral-content/80 hover:text-neutral-content">About GSPN</a>
                <a href="{{ url('/register') }}" class="text-neutral-content/80 hover:text-neutral-content">Register</a>
                <a href="{{ route('privacy') }}" class="text-neutral-content/80 hover:text-neutral-content">Privacy</a>
                <a href="{{ url('/login') }}" class="text-neutral-content/80 hover:text-neutral-content">Sign in</a>
                <a href="{{ route('contact') }}" class="text-neutral-content/80 hover:text-neutral-content">Contact</a>
            </nav>
        </div>

        <div class="mt-14 flex flex-col gap-2 border-t border-neutral-content/15 pt-6 text-sm text-neutral-content/60 md:flex-row md:justify-between">
            <p>© {{ now()->year }} Global Scholars &amp; Professionals Network</p>
            <p>Your contact details are never made public.</p>
        </div>

        @if (filled($credits))
            {{-- Photo credits (spec §9.5) --}}
            <p class="mt-4 text-xs leading-relaxed text-neutral-content/45 [&_a]:underline [&_a]:underline-offset-2 [&_a:hover]:text-neutral-content/80">{{ $credits }}</p>
        @endif
    </div>
</footer>
