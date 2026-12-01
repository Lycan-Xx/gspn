@props(['title', 'description' => null])
<div class="mb-10 max-w-2xl">
    <h1 class="text-3xl leading-tight md:text-[2.5rem]">{{ $title }}</h1>
    @if ($description)
        <p class="mt-3 text-muted">{{ $description }}</p>
    @endif
</div>
