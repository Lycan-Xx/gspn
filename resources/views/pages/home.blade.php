<x-layouts.public
    header-tone="overlay"
    description="Adamawa PTDF Scholars and Professionals brings together scholars and professionals of Adamawa origin worldwide. Register your expertise so home can find its own experts before it looks elsewhere."
>
    <x-slot:head>
        <script type="application/ld+json">
            {!! json_encode([
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'Organization',
                        'name' => config('gspn.name'),
                        'alternateName' => config('gspn.short_name'),
                        'url' => url('/'),
                        'logo' => asset('images/brand/adamawa-ptdf-mark.svg'),
                        'slogan' => config('gspn.tagline'),
                    ],
                    [
                        '@type' => 'WebSite',
                        'name' => config('gspn.name'),
                        'alternateName' => config('gspn.short_name'),
                        'url' => url('/'),
                    ],
                ],
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
        </script>
        @vite(['resources/js/home.js'])
    </x-slot:head>

    <x-slot:credits>
        Photos from Wikimedia Commons:
        <a href="https://commons.wikimedia.org/wiki/File:Mandara_Mountains_from_Yola.jpg" rel="noopener">Mandara Mountains from Yola</a> by Leigh Bowden (free use);
        <a href="https://commons.wikimedia.org/wiki/File:Sukur_from_Above.jpg" rel="noopener">Sukur from Above</a> and
        <a href="https://commons.wikimedia.org/wiki/File:First_Gate_viewpoint.jpg" rel="noopener">First Gate viewpoint</a> by Aminucrus
        (<a href="https://creativecommons.org/licenses/by-sa/4.0/" rel="noopener license">CC BY-SA 4.0</a>);
        <a href="https://commons.wikimedia.org/wiki/File:Benue_SE_Yola.jpg" rel="noopener">The Benue at Yola</a> (public domain).
    </x-slot:credits>

    {{-- 1. Hero: Adamawa landscapes behind, the globe and "Where do you live now?" in front --}}
    <section class="relative isolate overflow-hidden bg-green-900 text-white" data-home-hero>
        <div class="absolute inset-0 -z-10" aria-hidden="true">
            <x-photo name="mandara-from-yola" :widths="[640, 1024, 1600, 2400]" :ratio="1.557" eager class="hero-slide" />
            <x-photo name="sukur-from-above" :widths="[640, 1024, 1600, 2400]" :ratio="1.5" class="hero-slide" />
            <div class="hero-scrim absolute inset-0"></div>
        </div>

        <div class="container-page flex flex-col pb-6 pt-24 md:pt-28 lg:min-h-[100svh] lg:pb-8">
            <div class="grid flex-1 items-center gap-x-10 gap-y-7 lg:grid-cols-[1.3fr_1fr] lg:grid-rows-[auto_auto] lg:content-center">
                <div class="lg:col-start-1 lg:row-start-1">
                    <p class="glass inline-flex items-center gap-2.5 rounded-full py-1.5 pl-1.5 pr-4 text-sm text-white/90">
                        <span class="flex size-7 items-center justify-center rounded-full bg-ochre-300 text-green-900">
                            <x-lucide-earth class="size-4" stroke-width="1.75" />
                        </span>
                        For professionals of Adamawa origin, at home and abroad
                    </p>

                    <h1 class="text-on-photo mt-5 text-balance text-[2.6rem] font-normal leading-[1.04] text-white md:text-[3.4rem] xl:text-[3.75rem]">
                        {{ config('gspn.tagline') }}.
                    </h1>
                    <p class="text-on-photo measure mt-4 text-lg text-white/85">
                        A global network of scholars and professionals of Adamawa origin, putting their expertise within reach of the opportunities that need it.
                    </p>
                </div>

                <x-home.globe class="mx-auto w-full max-w-[360px] sm:max-w-[440px] lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:max-w-[500px]" />

                <form action="{{ url('/register') }}" method="get" class="glass max-w-lg rounded-[1.75rem] p-5 lg:col-start-1 lg:row-start-2">
                    <label for="hero-country" class="block text-[15px] font-medium text-white">Where do you live now?</label>
                    <select
                        id="hero-country"
                        name="country"
                        data-country
                        class="select mt-2 h-12 w-full rounded-full border-white/25 bg-white/10 px-5 text-base text-white focus:border-ochre-300 focus:outline-ochre-300 [&>option]:bg-base-100 [&>option]:text-base-content"
                    >
                        <option value="">Choose a country</option>
                        @foreach (\App\Support\Countries::options() as $code => $name)
                            <option value="{{ $code }}">{{ $name }}</option>
                        @endforeach
                    </select>

                    <div class="mt-3 min-h-[3rem]" data-readout aria-live="polite">
                        <p class="text-[15px] text-white/75">Pick a country to see how far you are from home.</p>
                    </div>

                    <div class="mt-2 flex flex-wrap items-center gap-3">
                        <button type="submit" class="btn btn-pill bg-ochre-300 text-green-900 hover:bg-ochre-200" data-cta>
                            Register your profile
                        </button>
                        <a href="#how-it-works" class="btn btn-pill glass text-white hover:bg-white/20">How it works</a>
                    </div>
                </form>
            </div>

            {{-- 2. Facts strip --}}
            <div class="mt-10 flex flex-col gap-5 lg:mt-6 lg:flex-row lg:items-end lg:justify-between">
                <ul class="glass-deep grid grid-cols-3 gap-x-8 gap-y-3 rounded-[1.75rem] px-6 py-4 md:flex md:gap-14 md:rounded-full md:px-10">
                    @foreach ([
                        ['value' => '21', 'label' => 'LGAs of origin'],
                        ['value' => $sectors->count() ?: '17', 'label' => 'Sectors'],
                        ['value' => '1 min', 'label' => 'To register'],
                    ] as $fact)
                        <li class="flex flex-col md:items-center">
                            <span class="font-display text-3xl leading-tight text-white">{{ $fact['value'] }}</span>
                            <span class="text-sm text-white/70">{{ $fact['label'] }}</span>
                        </li>
                    @endforeach
                </ul>

                <div class="flex items-center gap-3 self-start text-sm text-white/80 lg:self-end">
                    <span class="grid" aria-hidden="true">
                        <span class="hero-caption flex items-center gap-1.5"><x-lucide-map-pin class="size-4" stroke-width="1.75" /> Mandara Mountains from Yola</span>
                        <span class="hero-caption flex items-center gap-1.5"><x-lucide-map-pin class="size-4" stroke-width="1.75" /> Sukur, Madagali</span>
                    </span>
                    <button type="button" class="glass flex size-9 items-center justify-center rounded-full text-white hover:bg-white/20" data-slides-toggle aria-pressed="false" aria-label="Pause background photos">
                        <x-lucide-pause class="size-4 in-[.is-paused]:hidden" stroke-width="2" />
                        <x-lucide-play class="hidden size-4 in-[.is-paused]:block" stroke-width="2" />
                    </button>
                </div>
            </div>
        </div>
    </section>

    {{-- The client's PTDF alumni form, in its own wording --}}
    <section class="section pb-0" aria-labelledby="ptdf-alumni">
        <div class="container-page">
            <div class="card-soft flex flex-col gap-6 p-7 md:flex-row md:items-center md:justify-between md:gap-12 md:p-10">
                <div class="flex gap-5">
                    <span class="hidden size-12 shrink-0 items-center justify-center rounded-full bg-ochre-50 text-ochre-600 sm:flex">
                        <x-lucide-graduation-cap class="size-6" stroke-width="1.5" />
                    </span>
                    <div class="measure">
                        <h2 id="ptdf-alumni" class="text-2xl md:text-3xl">{{ \App\Models\PtdfAlumniResponse::TITLE }}</h2>
                        <p class="mt-3 text-muted">{{ \App\Models\PtdfAlumniResponse::DESCRIPTION }}</p>
                    </div>
                </div>
                <a href="{{ route('ptdf-alumni') }}" class="btn btn-pill btn-primary shrink-0">
                    Fill in the form
                    <x-lucide-arrow-right class="size-4" stroke-width="2" />
                </a>
            </div>
        </div>
    </section>

    {{-- 3. Why it matters --}}
    <section class="section">
        <div class="container-page grid items-center gap-12 lg:grid-cols-[1fr_1.05fr] lg:gap-20">
            <div class="measure">
                <p class="eyebrow">Why it matters</p>
                <h2 class="mt-4 text-3xl leading-tight md:text-[2.5rem]">The expertise Adamawa needs is often already ours.</h2>
                <p class="mt-6 text-muted">
                    Doctors in Riyadh, engineers in Toronto, lecturers in London, founders in Lagos and Abuja.
                    Adamawa’s sons and daughters are building careers everywhere. When the state needs a specialist,
                    it should be able to find its own people first, before it looks elsewhere.
                </p>
                <p class="mt-4 text-muted">
                    Adamawa PTDF Scholars and Professionals is the place where that expertise is recorded, kept up to date, and called upon when it matters.
                </p>
            </div>

            <figure class="relative">
                <x-photo
                    name="sukur-first-gate"
                    :widths="[640, 1024, 1280]"
                    :ratio="1.5"
                    sizes="(min-width: 1024px) 560px, calc(100vw - 3rem)"
                    alt="The view from the first gate at Sukur, over the Mandara Mountains at sunset"
                    class="block overflow-hidden rounded-[2rem]"
                    img-class="aspect-[4/3] w-full object-cover"
                />
                <figcaption class="glass-deep absolute bottom-4 left-4 rounded-full px-4 py-2 text-sm text-white">
                    Sukur, Madagali · UNESCO World Heritage Site
                </figcaption>
            </figure>
        </div>
    </section>

    {{-- 4. How it works --}}
    <section id="how-it-works" class="section scroll-mt-8 bg-base-200">
        <div class="container-page">
            <div class="mx-auto max-w-2xl text-center">
                <p class="eyebrow">How it works</p>
                <h2 class="mt-4 text-3xl md:text-[2.5rem]">Three steps, at your own pace.</h2>
            </div>

            <ol class="mt-14 grid gap-5 md:grid-cols-3">
                @foreach ([
                    ['icon' => 'user-plus', 'when' => 'About a minute', 'title' => 'Register', 'text' => 'Your name and email, your LGA of origin, and the country you live in now. That’s all it takes to join.'],
                    ['icon' => 'list-checks', 'when' => 'At your own pace', 'title' => 'Complete your profile', 'text' => 'We walk you through your contact details, work and skills, one short step at a time. Save and come back whenever you like.'],
                    ['icon' => 'phone-call', 'when' => 'When it matters', 'title' => 'Be called on', 'text' => 'When a project needs your kind of expertise, we contact you directly. You choose whether to take part.'],
                ] as $i => $step)
                    <li class="card-soft p-7 md:p-8">
                        <div class="flex items-center justify-between">
                            <span class="flex size-12 items-center justify-center rounded-full bg-green-50 text-primary">
                                <x-dynamic-component :component="'lucide-'.$step['icon']" class="size-5" stroke-width="1.75" />
                            </span>
                            <span class="rounded-full bg-base-200 px-3 py-1 text-xs font-medium text-muted">Step {{ $i + 1 }}</span>
                        </div>
                        <p class="mt-7 text-sm text-ochre-600">{{ $step['when'] }}</p>
                        <h3 class="mt-1 font-sans text-lg font-semibold tracking-normal">{{ $step['title'] }}</h3>
                        <p class="mt-2 text-muted">{{ $step['text'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- 5. Sectors --}}
    @if ($sectors->isNotEmpty())
        <section class="section">
            <div class="container-page">
                <div class="measure">
                    <p class="eyebrow">Sectors</p>
                    <h2 class="mt-4 text-3xl md:text-[2.5rem]">From medicine to agribusiness.</h2>
                    <p class="mt-5 text-muted">Whatever your profession, there’s a place for it in the network.</p>
                </div>

                <ul class="mt-12 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach ($sectors as $sector)
                        <li>
                            <a href="#" class="sector-card {{ $sector->color['bg'] }} {{ $sector->color['border'] }} rounded-xl p-5 flex flex-col items-center gap-3 text-center transition-all duration-200 hover:translate-y-[-2px] hover:shadow-[0_4px_12px_-4px_rgb(6_33_30_/_0_/_0_/_0.10)] group block">
                                <x-dynamic-component :component="'lucide-'.($sector->icon ?: 'circle')" class="size-6 shrink-0 {{ $sector->color['icon'] }} group-hover:scale-110 transition-transform duration-200" stroke-width="1.75" />
                                <span class="font-semibold {{ $sector->color['text'] }} leading-snug">{{ $sector->name }}</span>
                                <span class="text-xs text-muted/70">{{ $sector->member_count }} members</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- 6. Ways to contribute --}}
    @if ($contributionTypes->isNotEmpty())
        <section class="section pt-0">
            <div class="container-page">
                <div class="card-soft grid overflow-hidden md:grid-cols-[1fr_1.4fr]">
                    <div class="bg-green-700 p-8 text-white md:p-12">
                        <x-lucide-hand-heart class="size-8 text-ochre-300" stroke-width="1.5" />
                        <h2 class="mt-6 text-3xl text-white md:text-[2.4rem]">Give what fits your life.</h2>
                        <p class="mt-5 text-green-100/85">An hour of advice, a mentorship, a research partnership or an investment. Every kind of contribution helps.</p>
                    </div>
                    <ul class="grid content-center gap-x-8 gap-y-4 p-8 sm:grid-cols-2 md:p-12">
                        @foreach ($contributionTypes as $type)
                            <li class="flex items-start gap-3">
                                <span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full bg-green-50 text-primary">
                                    <x-lucide-check class="size-3.5" stroke-width="2.5" />
                                </span>
                                <span class="text-[15px] md:text-base">{{ $type }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </section>
    @endif

    {{-- 7. Image band: the Benue at Yola --}}
    <section class="px-3 md:px-6">
        <div class="relative isolate flex min-h-[440px] items-end overflow-hidden rounded-[2rem] md:min-h-[580px] md:rounded-[2.5rem]">
            <x-photo
                name="benue-at-yola"
                :widths="[640, 1024, 1600, 2400]"
                :ratio="2.128"
                alt="The River Benue winding past Yola, with the hills beyond"
                class="absolute inset-0 -z-10"
                img-class="size-full object-cover"
            />
            <div class="absolute inset-0 -z-10 bg-gradient-to-t from-green-900/70 via-green-900/5 to-transparent"></div>

            <div class="container-page py-8 md:py-14">
                <div class="glass-deep max-w-xl rounded-[1.75rem] p-7 text-white md:p-9">
                    <p class="font-display text-[2rem] leading-tight text-white md:text-5xl">Home is still calling.</p>
                    <p class="mt-4 text-white/80">
                        From the Sukur terraces to the banks of the Benue, Adamawa’s future will be built by its people, including those far from home.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- 8. Privacy promise --}}
    <section class="section">
        <div class="container-page">
            <div class="card-soft mx-auto max-w-3xl px-6 py-12 text-center md:px-14 md:py-16">
                <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-green-50 text-primary">
                    <x-lucide-lock-keyhole class="size-6" stroke-width="1.5" />
                </span>
                <h2 class="mt-6 text-3xl md:text-[2.5rem]">Your details stay yours.</h2>
                <p class="mx-auto mt-5 max-w-xl text-muted">
                    Your phone number and email are never made public. You decide what’s shared and whether we may contact you,
                    and you can download your data or leave at any time.
                </p>
                <a href="{{ route('privacy') }}" class="link-quiet mt-6 inline-block">Read our privacy policy</a>
            </div>
        </div>
    </section>

    {{-- 9. Closing call to action --}}
    <section class="px-3 pb-3 md:px-6 md:pb-6">
        <div class="relative isolate overflow-hidden rounded-[2rem] md:rounded-[2.5rem]">
            <x-photo
                name="mandara-from-yola"
                :widths="[640, 1024, 1600]"
                :ratio="1.557"
                class="absolute inset-0 -z-10"
                img-class="size-full object-cover object-[center_35%]"
            />
            <div class="absolute inset-0 -z-10 bg-gradient-to-r from-green-900/85 via-green-900/55 to-green-900/20"></div>

            <div class="container-page flex flex-col items-start gap-8 py-20 text-white md:flex-row md:items-end md:justify-between md:py-28">
                <div class="measure">
                    <h2 class="text-on-photo text-3xl text-white md:text-[2.75rem] md:leading-tight">Add your expertise to the network.</h2>
                    <p class="mt-4 text-white/80">It takes about a minute. You can complete the rest of your profile at your own pace.</p>
                </div>
                <a href="{{ url('/register') }}" class="btn btn-pill shrink-0 bg-base-100 text-green-800 hover:bg-green-50">
                    Register your profile
                    <x-lucide-arrow-right class="size-4" stroke-width="2" />
                </a>
            </div>
        </div>
    </section>
</x-layouts.public>
