<?php

namespace Tests\Feature;

use App\Models\MemberProfile;
use App\Support\AdminStats;
use App\Support\PublicStats;
use Database\Seeders\ContributionTypeSeeder;
use Database\Seeders\LgaSeeder;
use Database\Seeders\SectorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Tests normally use the array cache, which never serializes anything. Real environments
 * use the database or file cache, and Laravel 13 refuses to unserialize objects there
 * (cache.serializable_classes = false). These tests read cached values back from a
 * serializing store, so a cached model or collection fails here instead of in production.
 */
class CachedPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cache.default' => 'file',
            'cache.stores.file.path' => storage_path('framework/testing/cache'),
            'cache.serializable_classes' => false,
        ]);
        Cache::flush();

        $this->seed([LgaSeeder::class, SectorSeeder::class, ContributionTypeSeeder::class]);
    }

    protected function tearDown(): void
    {
        Cache::flush();

        parent::tearDown();
    }

    public function test_home_page_renders_from_a_warm_serializing_cache(): void
    {
        $this->get('/')->assertOk();

        // Second request is served from the cache written by the first
        $this->get('/')->assertOk()->assertSee('Agriculture', false);
    }

    public function test_public_and_admin_stats_survive_a_cache_round_trip(): void
    {
        MemberProfile::factory()->count(3)->create();

        $this->assertSame(PublicStats::get(), PublicStats::get());
        $this->assertSame(AdminStats::overview(), AdminStats::overview());
        $this->assertSame(AdminStats::bySector(), AdminStats::bySector());
        $this->assertSame(AdminStats::registrationsPerWeek(), AdminStats::registrationsPerWeek());
    }

    public function test_sitemap_renders_from_a_warm_serializing_cache(): void
    {
        $this->get('/sitemap.xml')->assertOk();
        $this->get('/sitemap.xml')->assertOk();
    }
}
