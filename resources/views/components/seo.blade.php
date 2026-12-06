@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'noindex' => false,
    'type' => 'website',
])

@php
    $siteName = config('gspn.name');
    $fullTitle = $title ? $title.' · '.$siteName : $siteName.' · '.config('gspn.tagline');
    $description ??= 'The Global Scholars & Professionals Network connects professionals of Adamawa origin, at home and abroad, with opportunities to contribute their expertise.';
    $canonical = url()->current();
    $image = $image ? url($image) : asset('images/og-default.png');
@endphp

<title>{{ $fullTitle }}</title>
<meta name="description" content="{{ $description }}">
<link rel="canonical" href="{{ $canonical }}">
@if ($noindex || ! app()->isProduction())
    <meta name="robots" content="noindex, nofollow">
@endif

<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:type" content="{{ $type }}">
<meta property="og:title" content="{{ $fullTitle }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ $image }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:locale" content="en_NG">

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $fullTitle }}">
<meta name="twitter:description" content="{{ $description }}">
<meta name="twitter:image" content="{{ $image }}">
