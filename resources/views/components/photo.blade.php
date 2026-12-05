@props([
    'name',                 // base file name in public/images/home, e.g. "benue-at-yola"
    'widths' => [640, 1024, 1600],
    'ratio' => 1.5,         // intrinsic width ÷ height, so the browser reserves space (no layout shift)
    'sizes' => '100vw',
    'alt' => '',
    'eager' => false,       // true for the first hero photo only
    'imgClass' => '',
])
@php
    $srcset = fn (string $ext) => collect($widths)
        ->map(fn (int $w) => asset("images/home/{$name}-{$w}.{$ext}")." {$w}w")
        ->implode(', ');
    $fallback = $widths[min(1, count($widths) - 1)];
@endphp
{{-- AVIF with a WebP fallback, at several widths (spec §9.5) --}}
<picture {{ $attributes }}>
    <source type="image/avif" srcset="{{ $srcset('avif') }}" sizes="{{ $sizes }}">
    <img
        src="{{ asset("images/home/{$name}-{$fallback}.webp") }}"
        srcset="{{ $srcset('webp') }}"
        sizes="{{ $sizes }}"
        alt="{{ $alt }}"
        width="{{ $fallback }}"
        height="{{ (int) round($fallback / $ratio) }}"
        @if ($eager) fetchpriority="high" @else loading="lazy" @endif
        decoding="async"
        class="{{ $imgClass }}"
    >
</picture>
