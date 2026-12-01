@props(['variant' => 'default'])
{{-- GSPN wordmark. variant: default (green on light) | white (for dark backgrounds) --}}
<img
    src="{{ asset($variant === 'white' ? 'images/brand/gspn-logo-white.svg' : 'images/brand/gspn-wordmark.svg') }}"
    alt="GSPN"
    width="{{ $variant === 'white' ? 220 : 112 }}"
    height="{{ $variant === 'white' ? 96 : 54 }}"
    {{ $attributes->merge(['class' => 'h-auto']) }}
>
