@props(['title' => 'Your account'])
@php
    $nav = [
        ['route' => 'account.overview', 'label' => 'Overview', 'icon' => 'layout-dashboard'],
        ['route' => 'account.profile', 'label' => 'Profile', 'icon' => 'user-round'],
        ['route' => 'account.expertise', 'label' => 'Expertise', 'icon' => 'graduation-cap'],
        ['route' => 'account.contribute', 'label' => 'Contribute', 'icon' => 'hand-heart'],
        ['route' => 'account.privacy', 'label' => 'Privacy', 'icon' => 'lock-keyhole'],
        ['route' => 'account.security', 'label' => 'Security', 'icon' => 'key-round'],
    ];
@endphp
<!DOCTYPE html>
<html lang="en" data-theme="gspn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F4C45">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · GSPN</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-dvh bg-base-100 pb-20 lg:pb-0">
    <header class="border-b border-base-300/70">
        <div class="container-page flex h-16 items-center justify-between gap-6">
            <a href="{{ route('home') }}" aria-label="GSPN home"><x-logo class="w-24" /></a>
            <div class="flex items-center gap-5 text-[15px]">
                <span class="hidden text-muted sm:inline">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="link-quiet">Sign out</button>
                </form>
            </div>
        </div>
    </header>

    <div class="container-page grid gap-10 py-10 lg:grid-cols-[220px_1fr] lg:gap-16 lg:py-16">
        {{-- Desktop sidebar --}}
        <nav class="hidden lg:block" aria-label="Account">
            <ul class="sticky top-10 space-y-1">
                @foreach ($nav as $item)
                    @php($active = request()->routeIs($item['route']))
                    <li>
                        <a href="{{ route($item['route']) }}" @class([
                            'flex items-center gap-3 rounded-field px-3 py-2.5 text-[15px] transition-colors',
                            'bg-green-50 font-medium text-primary' => $active,
                            'text-muted hover:bg-base-200 hover:text-base-content' => ! $active,
                        ]) @if ($active) aria-current="page" @endif>
                            <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-[18px]" stroke-width="1.5" />
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <main id="main" class="min-w-0">
            {{ $slot }}
        </main>
    </div>

    {{-- Mobile bottom tabs --}}
    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-base-300 bg-base-100 lg:hidden" aria-label="Account">
        <ul class="grid grid-cols-6">
            @foreach ($nav as $item)
                @php($active = request()->routeIs($item['route']))
                <li>
                    <a href="{{ route($item['route']) }}" @class([
                        'flex flex-col items-center gap-1 py-2.5 text-[11px]',
                        'font-medium text-primary' => $active,
                        'text-muted' => ! $active,
                    ]) @if ($active) aria-current="page" @endif>
                        <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-5" stroke-width="1.5" />
                        {{ $item['label'] }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
</body>
</html>
