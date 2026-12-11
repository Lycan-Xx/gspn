<x-layouts.public
    :title="$programme->name"
    :description="$programme->summary ?: $programme->heading"
>
    <section class="section pt-12 md:pt-20">
        <div class="container-page grid gap-14 lg:grid-cols-[1.3fr_1fr] lg:gap-20">
            <div class="measure">
                <p class="eyebrow">{{ $programme->type->getLabel() }}@if ($programme->sponsor) · {{ $programme->sponsor }}@endif</p>
                <h1 class="mt-5 text-[2.5rem] leading-[1.1] md:text-[3.25rem]">{{ $programme->heading }}</h1>
                @if ($programme->summary)
                    <p class="mt-6 text-lg text-muted">{{ $programme->summary }}</p>
                @endif

                <div class="mt-10 flex flex-wrap items-center gap-4">
                    @auth
                        <a href="{{ route('account.expertise') }}#programmes" class="btn btn-pill btn-primary">
                            Add it to your profile
                            <x-lucide-arrow-right class="size-4" stroke-width="2" />
                        </a>
                    @else
                        <a href="{{ route('register', ['programme' => $programme->slug]) }}" class="btn btn-pill btn-primary">
                            Register your profile
                            <x-lucide-arrow-right class="size-4" stroke-width="2" />
                        </a>
                        <a href="{{ route('account.expertise') }}#programmes" class="link-quiet">Already registered? Sign in to add it</a>
                    @endauth
                </div>
            </div>

            <div class="card-soft self-start p-7 md:p-9">
                <h2 class="font-sans text-lg font-semibold tracking-normal">What we’ll ask</h2>
                <ul class="mt-5 space-y-4 text-[15px] text-muted">
                    @foreach ([
                        ['icon' => 'user-plus', 'text' => 'Your name, LGA of origin and where you live now. About a minute.'],
                        ['icon' => 'graduation-cap', 'text' => $programme->type === \App\Enums\ProgrammeType::Event
                            ? 'When you took part, and where.'
                            : 'Your scholarship years, university and course.'],
                        ['icon' => 'briefcase', 'text' => 'Your work, specialisation and a short bio.'],
                        ['icon' => 'hand-heart', 'text' => 'The ways you could support Adamawa.'],
                    ] as $item)
                        <li class="flex gap-3">
                            <x-dynamic-component :component="'lucide-'.$item['icon']" class="mt-0.5 size-5 shrink-0 text-primary" stroke-width="1.5" />
                            {{ $item['text'] }}
                        </li>
                    @endforeach
                </ul>
                <p class="mt-7 flex gap-3 border-t border-base-300 pt-6 text-[15px] text-muted">
                    <x-lucide-lock-keyhole class="mt-0.5 size-5 shrink-0 text-primary" stroke-width="1.5" />
                    Your phone and email are never public, and you choose whether we may contact you.
                </p>
            </div>
        </div>
    </section>
</x-layouts.public>
