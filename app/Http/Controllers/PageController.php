<?php

namespace App\Http\Controllers;

use App\Models\ContributionType;
use App\Models\Sector;
use App\Support\PublicStats;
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
        $sectors = Cache::remember('gspn.public-sectors.v2', now()->addMinutes(30),
            fn () => Sector::query()->active()->get(['name', 'icon'])
                ->map(fn (Sector $sector) => ['name' => $sector->name, 'icon' => $sector->icon])
                ->all());

        $contributionTypes = Cache::remember('gspn.public-contribution-types.v2', now()->addMinutes(30),
            fn () => ContributionType::query()->active()->pluck('name')->all());

        return view('pages.home', [
            'stats' => PublicStats::shouldShow() ? PublicStats::get() : null,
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
