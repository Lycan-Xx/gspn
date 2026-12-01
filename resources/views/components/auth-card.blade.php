@props(['title', 'subtitle' => null])
<section class="section pt-12 md:pt-20">
    <div class="container-page">
        <div class="mx-auto w-full max-w-md">
            <h1 class="text-3xl leading-tight md:text-[2.5rem]">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-3 text-muted">{{ $subtitle }}</p>
            @endif
            <div class="mt-10">
                {{ $slot }}
            </div>
        </div>
    </div>
</section>
