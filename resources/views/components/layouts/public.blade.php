@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'noindex' => false,
    'headerTone' => 'light',
])
<!DOCTYPE html>
<html lang="en" data-theme="adamawa-ptdf">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F4C45">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <x-seo :title="$title" :description="$description" :image="$image" :noindex="$noindex" />

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    @vite(['resources/css/app.css'])
    {{ $head ?? '' }}
</head>
<body class="flex min-h-dvh flex-col">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-field focus:bg-base-100 focus:px-4 focus:py-2">Skip to content</a>

    <x-site-header :tone="$headerTone" />

    <main id="main" class="flex-1">
        {{ $slot }}
    </main>

    <x-site-footer :credits="$credits ?? null" />
</body>
</html>
