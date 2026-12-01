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
        return view('pages.home', [
            'stats' => PublicStats::shouldShow() ? PublicStats::get() : null,
            'sectors' => Cache::remember('gspn.public-sectors', now()->addMinutes(30),
                fn () => Sector::query()->active()->get(['id', 'name', 'icon'])),
            'contributionTypes' => Cache::remember('gspn.public-contribution-types', now()->addMinutes(30),
                fn () => ContributionType::query()->active()->pluck('name')),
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
