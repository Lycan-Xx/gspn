<x-layouts.public
    description="GSPN is a network of Adamawa indigenes across Nigeria and the world. Register your expertise so Adamawa can find its own experts before it looks elsewhere."
>
    <x-slot:head>
        <script type="application/ld+json">
            {!! json_encode([
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'Organization',
                        'name' => config('gspn.name'),
                        'alternateName' => 'GSPN',
                        'url' => url('/'),
                        'logo' => asset('images/brand/gspn-mark.svg'),
                        'slogan' => config('gspn.tagline'),
                    ],
                    [
                        '@type' => 'WebSite',
                        'name' => 'GSPN',
                        'url' => url('/'),
                    ],
                ],
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
        </script>
    </x-slot:head>

    {{-- 1. Hero --}}
    <section class="section pt-12 md:pt-20">
        <div class="container-page grid items-center gap-12 md:grid-cols-[1.05fr_1fr] md:gap-16">
            <div>
                <p class="eyebrow">Global Scholars &amp; Professionals Network</p>
                <h1 class="mt-5 text-[2.5rem] leading-[1.08] md:text-[4rem]">
                    Adamawa’s expertise, wherever it lives.
                </h1>
                <p class="measure mt-6 text-lg text-muted md:text-xl">
                    GSPN connects Adamawa indigenes across Nigeria and the world with opportunities to contribute to home.
                </p>
                <div class="mt-9 flex flex-wrap items-center gap-x-7 gap-y-4">
                    <a href="{{ url('/register') }}" class="btn btn-primary h-12 px-7 text-base font-medium">Register your profile</a>
                    <a href="#how-it-works" class="link-quiet text-base">How it works</a>
                </div>
            </div>
            <x-hero-arcs class="mx-auto w-full max-w-[520px]" />
        </div>
    </section>

    {{-- 2. Numbers (hidden until the network is big enough to show) --}}
    @if ($stats)
        <section class="border-y border-base-300/70" aria-label="The network in numbers">
            <dl class="container-page grid grid-cols-2 gap-y-8 py-10 md:grid-cols-4 md:py-12">
                @foreach ([
                    ['value' => $stats['members'], 'label' => 'Professionals'],
                    ['value' => $stats['countries'], 'label' => 'Countries'],
                    ['value' => $stats['sectors'], 'label' => 'Sectors'],
                    ['value' => $stats['lgas'], 'label' => 'Adamawa LGAs'],
                ] as $stat)
                    <div>
                        <dt class="text-sm text-muted">{{ $stat['label'] }}</dt>
                        <dd class="font-display mt-1 text-4xl text-primary md:text-5xl">{{ number_format($stat['value']) }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif

    {{-- 3. Why it matters --}}
    <section class="section bg-base-200">
        <div class="container-page">
            <div class="measure">
                <p class="eyebrow">Why GSPN</p>
                <h2 class="mt-4 text-3xl leading-tight md:text-[2.5rem]">The expertise Adamawa needs is often already ours.</h2>
                <p class="mt-6 text-muted">
                    Doctors in Riyadh, engineers in Toronto, lecturers in London, founders in Lagos and Abuja.
                    Adamawa’s sons and daughters are building careers everywhere. When the state needs a specialist,
                    it should be able to find its own people first, before it looks elsewhere.
                </p>
                <p class="mt-4 text-muted">
                    GSPN is the place where that expertise is recorded, kept up to date, and called upon when it matters.
                </p>
            </div>
        </div>
    </section>

    {{-- 4. How it works --}}
    <section id="how-it-works" class="section scroll-mt-8">
        <div class="container-page">
            <p class="eyebrow">How it works</p>
            <h2 class="mt-4 text-3xl md:text-[2.5rem]">Three steps, at your own pace.</h2>

            <ol class="mt-14 grid gap-12 md:grid-cols-3 md:gap-10">
                @foreach ([
                    ['icon' => 'user-plus', 'title' => 'Register in 3 minutes', 'text' => 'Your name, where you’re from in Adamawa, where you live now, and your field. That’s all it takes to join.'],
                    ['icon' => 'user-round-pen', 'title' => 'Complete your profile', 'text' => 'Add your qualifications, skills and experience whenever you have a moment. You decide what’s shared.'],
                    ['icon' => 'send', 'title' => 'Be called when it matters', 'text' => 'When a project needs your kind of expertise, GSPN reaches out to you directly. You choose whether to take part.'],
                ] as $i => $step)
                    <li>
                        <div class="flex items-center gap-4">
                            <span class="flex size-11 items-center justify-center rounded-full bg-green-50 text-primary">
                                <x-dynamic-component :component="'lucide-'.$step['icon']" class="size-5" stroke-width="1.5" />
                            </span>
                            <span class="text-sm text-hint">Step {{ $i + 1 }}</span>
                        </div>
                        <h3 class="mt-5 font-sans text-lg font-semibold tracking-normal">{{ $step['title'] }}</h3>
                        <p class="mt-2 text-muted">{{ $step['text'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- 5. Sectors --}}
    @if ($sectors->isNotEmpty())
        <section class="section bg-base-200">
            <div class="container-page">
                <div class="measure">
                    <p class="eyebrow">Every field counts</p>
                    <h2 class="mt-4 text-3xl md:text-[2.5rem]">From medicine to agribusiness.</h2>
                    <p class="mt-5 text-muted">Whatever your profession, there’s a place for it in the network.</p>
                </div>

                <ul class="mt-14 grid gap-x-10 gap-y-7 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($sectors as $sector)
                        <li class="flex items-start gap-4">
                            <x-dynamic-component :component="'lucide-'.($sector->icon ?: 'circle')" class="mt-0.5 size-5 shrink-0 text-accent" stroke-width="1.5" />
                            <span class="text-[15px] leading-snug md:text-base">{{ $sector->name }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- 6. Ways to contribute --}}
    @if ($contributionTypes->isNotEmpty())
        <section class="section">
            <div class="container-page grid gap-12 md:grid-cols-[1fr_1.4fr] md:gap-16">
                <div>
                    <p class="eyebrow">Ways to contribute</p>
                    <h2 class="mt-4 text-3xl md:text-[2.5rem]">Give what fits your life.</h2>
                    <p class="mt-5 text-muted">An hour of advice, a mentorship, a research partnership or an investment. Every kind of contribution helps.</p>
                </div>
                <ul class="grid gap-x-10 gap-y-4 sm:grid-cols-2">
                    @foreach ($contributionTypes as $type)
                        <li class="flex items-start gap-3 border-b border-base-300/80 pb-4">
                            <x-lucide-check class="mt-1 size-4 shrink-0 text-primary" stroke-width="2" />
                            <span class="text-[15px] md:text-base">{{ $type }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- 7. Image band (typographic until a photo of Adamawa is supplied) --}}
    <section class="relative overflow-hidden bg-primary text-primary-content">
        <div class="container-page py-20 md:py-28">
            <p class="font-display max-w-3xl text-[2rem] leading-tight text-primary-content md:text-5xl">
                Home is still calling.
            </p>
            <p class="mt-5 max-w-xl text-primary-content/75">
                From the Sukur terraces to the banks of the Benue, Adamawa’s future will be built by its people, including those far from home.
            </p>
        </div>
        <svg class="pointer-events-none absolute -right-24 -bottom-24 h-[420px] w-[620px] text-accent opacity-40" viewBox="0 0 620 420" fill="none" aria-hidden="true">
            <path d="M40 400 Q300 -60 600 300" stroke="currentColor" stroke-width="1.5" />
            <path d="M120 420 Q360 40 620 360" stroke="currentColor" stroke-width="1" />
        </svg>
    </section>

    {{-- 8. Privacy promise --}}
    <section class="section">
        <div class="container-page">
            <div class="mx-auto max-w-2xl text-center">
                <x-lucide-lock-keyhole class="mx-auto size-7 text-primary" stroke-width="1.5" />
                <h2 class="mt-6 text-3xl md:text-[2.5rem]">Your details stay yours.</h2>
                <p class="mt-5 text-muted">
                    Your phone number and email are never made public. You decide what’s shared and whether GSPN may contact you,
                    and you can download your data or leave at any time.
                </p>
                <a href="{{ route('privacy') }}" class="link-quiet mt-6 inline-block">Read our privacy policy</a>
            </div>
        </div>
    </section>

    {{-- 9. Closing call to action --}}
    <section class="section border-t border-base-300/70 bg-base-200">
        <div class="container-page flex flex-col items-start gap-8 md:flex-row md:items-end md:justify-between">
            <div class="measure">
                <h2 class="text-3xl md:text-[2.75rem] md:leading-tight">Add your expertise to the network.</h2>
                <p class="mt-4 text-muted">It takes about three minutes. You can complete the rest later.</p>
            </div>
            <a href="{{ url('/register') }}" class="btn btn-primary h-12 shrink-0 px-7 text-base font-medium">
                Register your profile
                <x-lucide-arrow-right class="size-4" stroke-width="2" />
            </a>
        </div>
    </section>
</x-layouts.public>
