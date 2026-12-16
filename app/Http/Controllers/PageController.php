<?php

namespace App\Http\Controllers;

use App\Models\ContributionType;
use App\Models\Sector;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;

/**
 * Static-feeling public pages. Server-rendered, no Livewire (spec §11).
 */
class PageController extends Controller
{
    public function home(): View
    {
        // Laravel 13 refuses to unserialize objects from the cache (cache.serializable_classes),
        // so only plain arrays are cached here and turned back into collections afterwards.
        $palette = [
            ['bg' => 'bg-green-100', 'text' => 'text-green-800', 'border' => 'border-green-200/60', 'icon' => 'text-green-700'],
            ['bg' => 'bg-ochre-100', 'text' => 'text-ochre-800', 'border' => 'border-ochre-200/60', 'icon' => 'text-ochre-700'],
            ['bg' => 'bg-green-50', 'text' => 'text-green-700', 'border' => 'border-green-200/40', 'icon' => 'text-green-600'],
            ['bg' => 'bg-ochre-50', 'text' => 'text-ochre-700', 'border' => 'border-ochre-200/40', 'icon' => 'text-ochre-600'],
        ];

        $sectors = Cache::remember('gspn.public-sectors.v2', now()->addMinutes(30),
            fn () => Sector::query()->active()->withCount('memberProfiles')
                ->get(['name', 'icon', 'slug'])
                ->map(fn (Sector $sector, int $i) => [
                    'name' => $sector->name,
                    'icon' => $sector->icon,
                    'slug' => $sector->slug,
                    'member_count' => (int) $sector->member_profiles_count,
                    'color' => $palette[$i % count($palette)],
                ])
                ->all());

        $contributionTypes = Cache::remember('gspn.public-contribution-types.v2', now()->addMinutes(30),
            fn () => ContributionType::query()->active()->pluck('name')->all());

        return view('pages.home', [
            'sectors' => collect($sectors)->map(fn (array $sector) => (object) $sector),
            'contributionTypes' => collect($contributionTypes),
        ]);
    }

    public function about(): View
    {
        return view('pages.about');
    }

    public function privacy(): View
    {
        return view('pages.privacy');
    }
}
