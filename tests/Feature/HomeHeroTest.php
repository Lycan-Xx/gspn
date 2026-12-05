<?php

namespace Tests\Feature;

use App\Livewire\RegisterForm;
use Database\Seeders\ContributionTypeSeeder;
use Database\Seeders\LgaSeeder;
use Database\Seeders\SectorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HomeHeroTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([LgaSeeder::class, SectorSeeder::class, ContributionTypeSeeder::class]);
    }

    public function test_home_hero_has_the_country_picker_globe_and_photos(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Where do you live now?')
            ->assertSee('id="country-points"', false)
            ->assertSee('globe-poster.svg', false)
            ->assertSee('mandara-from-yola-1600.avif', false);
    }

    public function test_map_points_carry_true_distances_from_yola(): void
    {
        $points = json_decode(file_get_contents(resource_path('data/country-points.json')), true);

        $this->assertArrayHasKey('NG', $points);
        $this->assertArrayHasKey('GB', $points);
        $this->assertSame(4840, $points['GB'][2]);
    }

    public function test_register_page_prefills_country_from_the_hero(): void
    {
        Livewire::withQueryParams(['country' => 'gb'])
            ->test(RegisterForm::class)
            ->assertSet('country_code', 'GB');
    }

    public function test_unknown_country_in_the_link_is_ignored(): void
    {
        Livewire::withQueryParams(['country' => 'XX'])
            ->test(RegisterForm::class)
            ->assertSet('country_code', '');
    }
}
