<?php

namespace App\Http\Controllers;

use App\Models\Programme;
use Illuminate\Support\Facades\Cache;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;
use Symfony\Component\HttpFoundation\Response;

/**
 * sitemap.xml for the public pages only (spec §10).
 */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $xml = Cache::remember('gspn.sitemap', now()->addDay(), function () {
            $sitemap = Sitemap::create()
                ->add(Url::create(route('home'))->setPriority(1.0)->setChangeFrequency('weekly'))
                ->add(Url::create(route('about'))->setPriority(0.8)->setChangeFrequency('monthly'))
                ->add(Url::create(url('/register'))->setPriority(0.9)->setChangeFrequency('monthly'))
                ->add(Url::create(route('contact'))->setPriority(0.5)->setChangeFrequency('yearly'))
                ->add(Url::create(route('privacy'))->setPriority(0.4)->setChangeFrequency('yearly'));

            Programme::query()->active()->each(fn (Programme $programme) => $sitemap->add(
                Url::create($programme->publicUrl())->setPriority(0.7)->setChangeFrequency('monthly')));

            return $sitemap->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
