@props(['tone' => 'default', 'size' => 'md'])
{{-- Brand lockup: the Adamawa PTDF mark with the name written in full beside it, as live text so it stays
     readable at header size. tone: default (green, on light) | light (white, on photos and dark bands).
     size: md (headers) | lg (footer). --}}
@php
    $light = $tone === 'light';
    $mark = [
        'md' => 'w-[4.5rem] lg:w-24',
        'lg' => 'w-28',
    ][$size];
    $text = [
        'md' => 'text-[13px] lg:text-[15px]',
        'lg' => 'text-[17px]',
    ][$size];
@endphp
<span {{ $attributes->merge(['class' => 'flex items-center gap-3 md:gap-3.5']) }}>
    <img
        src="{{ asset($light ? 'images/brand/adamawa-ptdf-wordmark-light.svg' : 'images/brand/adamawa-ptdf-wordmark.svg') }}"
        alt=""
        width="112"
        height="54"
        class="{{ $mark }} h-auto shrink-0"
    >
    <span @class([
        'font-display whitespace-nowrap border-l pl-3 leading-[1.15] md:pl-3.5',
        $text,
        'border-white/30 text-white' => $light,
        'border-base-300 text-primary' => ! $light,
    ])>Adamawa PTDF<br>Scholars and Professionals</span>
</span>
