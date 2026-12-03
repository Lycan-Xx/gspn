<x-layouts.public
    header-tone="dark"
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
        @vite(['resources/js/home.js'])
    </x-slot:head>

    {{-- 1. Hero: the world measured from Yola, and "Where do you live now?" --}}
    <section class="relative overflow-hidden bg-green-700 text-base-100" data-distance-hero>
        <div class="container-page grid gap-x-10 gap-y-10 pb-16 pt-10 md:grid-cols-[1.05fr_1fr] md:grid-rows-[auto_1fr] md:pb-20 md:pt-14 lg:gap-x-16">
            <div class="md:col-start-1 md:row-start-1">
                <h1 class="text-[2.6rem] font-normal leading-[1.04] text-base-100 md:text-[3.4rem] lg:text-[4rem]">
                    Adamawa’s expertise, wherever it lives.
                </h1>
                <p class="measure mt-6 text-lg text-green-100/85 md:text-xl">
                    GSPN is a register of Adamawa indigenes working across Nigeria and the world, so that home can find its own experts first.
                </p>
            </div>

            <x-home.distance-map class="mx-auto w-full max-w-[620px] self-center md:col-start-2 md:row-span-2 md:row-start-1" />

            <form action="{{ url('/register') }}" method="get" class="max-w-md md:col-start-1 md:row-start-2">
                <label for="hero-country" class="block text-[15px] font-medium text-green-50">Where do you live now?</label>
                <select
                    id="hero-country"
                    name="country"
                    data-country
                    class="select mt-2 h-12 w-full border-white/20 bg-green-800 text-base text-base-100 focus:border-ochre-300 focus:outline-ochre-300"
                >
                    <option value="">Choose a country</option>
                    @foreach (\App\Support\Countries::options() as $code => $name)
                        <option value="{{ $code }}">{{ $name }}</option>
                    @endforeach
                </select>

                <div class="mt-6 min-h-[7.5rem]" data-readout aria-live="polite">
                    <p class="text-green-100/70">Pick a country to see how far you are from home.</p>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-x-7 gap-y-4">
                    <button type="submit" class="btn h-12 border-0 bg-ochre-300 px-7 text-base font-medium text-green-900 shadow-none hover:bg-ochre-200" data-cta>
                        Register your profile
                    </button>
                    <a href="#how-it-works" class="text-green-50 underline decoration-ochre-300/70 decoration-2 underline-offset-4 hover:decoration-ochre-300">How it works</a>
                </div>
            </form>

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
                <h2 class="text-3xl leading-tight md:text-[2.5rem]">The expertise Adamawa needs is often already ours.</h2>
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
            <h2 class="text-3xl md:text-[2.5rem]">Three steps, at your own pace.</h2>

            <ol class="relative mt-14 grid gap-12 md:grid-cols-3 md:gap-10">
                <span class="absolute left-[1.6rem] top-14 bottom-0 w-px bg-base-300 md:left-0 md:right-0 md:top-[1.6rem] md:bottom-auto md:h-px md:w-auto" aria-hidden="true"></span>
                @foreach ([
                    ['when' => 'About 3 minutes', 'title' => 'Register', 'text' => 'Your name, where you’re from in Adamawa, where you live now, and your field. That’s all it takes to join.'],
                    ['when' => 'Whenever you like', 'title' => 'Complete your profile', 'text' => 'Add your qualifications, skills and experience when you have a moment. You decide what’s shared.'],
                    ['when' => 'When it matters', 'title' => 'Be called on', 'text' => 'When a project needs your kind of expertise, GSPN contacts you directly. You choose whether to take part.'],
                ] as $i => $step)
                    <li class="relative grid grid-cols-[3.2rem_1fr] gap-x-5 md:block">
                        <span class="relative z-10 flex size-[3.2rem] items-center justify-center rounded-full border border-base-300 bg-base-100 font-display text-2xl text-primary">{{ $i + 1 }}</span>
                        <div class="md:mt-7">
                            <p class="text-sm text-ochre-600">{{ $step['when'] }}</p>
                            <h3 class="mt-1 font-sans text-lg font-semibold tracking-normal">{{ $step['title'] }}</h3>
                            <p class="mt-2 text-muted">{{ $step['text'] }}</p>
                        </div>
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
                    <h2 class="text-3xl md:text-[2.5rem]">From medicine to agribusiness.</h2>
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
                    <h2 class="text-3xl md:text-[2.5rem]">Give what fits your life.</h2>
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
    <section class="relative overflow-hidden bg-green-700 text-primary-content">
        <div class="container-page relative z-10 py-20 md:py-32">
            <p class="font-display max-w-3xl text-[2rem] leading-tight text-primary-content md:text-5xl">
                Home is still calling.
            </p>
            <p class="mt-5 max-w-xl text-primary-content/75">
                From the Sukur terraces to the banks of the Benue, Adamawa’s future will be built by its people, including those far from home.
            </p>
        </div>
        {{-- Contour lines after the Sukur terraces, a UNESCO site in Adamawa --}}
        <svg class="pointer-events-none absolute inset-x-0 bottom-0 h-[340px] w-full text-ochre-300 md:left-auto md:w-[900px]" viewBox="0 0 900 360" preserveAspectRatio="xMaxYMax slice" fill="none" stroke-width="1.2" aria-hidden="true">
            <path d="M0 66 C120 48 220 70 330 52 S540 34 640 50 S820 68 900 46" stroke="currentColor" stroke-opacity="0.07" />
            <path d="M0 100 C120 82 220 104 330 86 S540 68 640 84 S820 102 900 80" stroke="currentColor" stroke-opacity="0.11" />
            <path d="M0 134 C120 116 220 138 330 120 S540 102 640 118 S820 136 900 114" stroke="currentColor" stroke-opacity="0.14" />
            <path d="M0 168 C120 150 220 172 330 154 S540 136 640 152 S820 170 900 148" stroke="currentColor" stroke-opacity="0.18" />
            <path d="M0 202 C120 184 220 206 330 188 S540 170 640 186 S820 204 900 182" stroke="currentColor" stroke-opacity="0.21" />
            <path d="M0 236 C120 218 220 240 330 222 S540 204 640 220 S820 238 900 216" stroke="currentColor" stroke-opacity="0.25" />
            <path d="M0 270 C120 252 220 274 330 256 S540 238 640 254 S820 272 900 250" stroke="currentColor" stroke-opacity="0.28" />
            <path d="M0 304 C120 286 220 308 330 290 S540 272 640 288 S820 306 900 284" stroke="currentColor" stroke-opacity="0.32" />
            <path d="M0 338 C120 320 220 342 330 324 S540 306 640 322 S820 340 900 318" stroke="currentColor" stroke-opacity="0.35" />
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
