<?php

namespace Tests\Feature;

use App\Enums\ProgrammeType;
use App\Filament\Resources\Members\MemberResource;
use App\Filament\Resources\Members\Pages\ListMembers;
use App\Filament\Resources\Programmes\Pages\ManageProgrammes;
use App\Livewire\Account\ExpertiseForm;
use App\Livewire\RegisterForm;
use App\Models\Lga;
use App\Models\MemberProfile;
use App\Models\Programme;
use App\Models\User;
use Database\Seeders\ContributionTypeSeeder;
use Database\Seeders\LgaSeeder;
use Database\Seeders\ProgrammeSeeder;
use Database\Seeders\SectorSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Scholarships and events: the PTDF alumni form brought into the portal (client request, 11 Dec 2026).
 */
class ProgrammeTest extends TestCase
{
    use RefreshDatabase;

    private Programme $ptdf;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([LgaSeeder::class, SectorSeeder::class, ContributionTypeSeeder::class, ProgrammeSeeder::class]);
        $this->ptdf = Programme::where('slug', 'ptdf-scholarship')->firstOrFail();
    }

    public function test_the_home_page_features_the_programme_and_its_page_links_to_registration(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('PTDF Scholarship alumni: update your details here.')
            ->assertSee(route('programmes.show', 'ptdf-scholarship'));

        $this->get('/programmes/ptdf-scholarship')
            ->assertOk()
            ->assertSee('Petroleum Technology Development Fund')
            ->assertSee(route('register', ['programme' => 'ptdf-scholarship']), escape: false)
            ->assertDontSee('wire:', escape: false);

        $this->get('/sitemap.xml')->assertSee('/programmes/ptdf-scholarship');
    }

    public function test_closed_programmes_have_no_page_and_no_call_to_action(): void
    {
        $this->ptdf->update(['is_active' => false]);

        $this->get('/programmes/ptdf-scholarship')->assertNotFound();
        $this->get('/')->assertDontSee('PTDF Scholarship alumni');
    }

    public function test_registering_from_the_programme_link_adds_it_to_the_profile(): void
    {
        Livewire::withQueryParams(['programme' => 'ptdf-scholarship'])
            ->test(RegisterForm::class)
            ->assertSee('We’ll add')
            ->set('name', 'Aisha Hamman')
            ->set('email', 'aisha@example.com')
            ->set('password', 'a-long-password-123')
            ->set('password_confirmation', 'a-long-password-123')
            ->set('lga_id', (string) Lga::where('name', 'Mubi North')->value('id'))
            ->set('country_code', 'GB')
            ->set('consent_data_processing', true)
            ->call('register')
            ->assertHasNoErrors();

        $profile = User::where('email', 'aisha@example.com')->firstOrFail()->memberProfile;
        $this->assertTrue($profile->programmes()->whereKey($this->ptdf->id)->exists());
    }

    public function test_member_records_scholarship_years_university_and_course(): void
    {
        $profile = MemberProfile::factory()->create();
        $this->actingAs($profile->user);

        Livewire::test(ExpertiseForm::class)
            ->call('addProgramme')
            ->set('programmes.0.programme_id', (string) $this->ptdf->id)
            ->set('programmes.0.start_year', '2008')
            ->set('programmes.0.end_year', '2006')
            ->call('save')
            ->assertHasErrors(['programmes.0.end_year'])
            ->set('programmes.0.end_year', '2009')
            ->set('programmes.0.institution', 'University of Aberdeen')
            ->set('programmes.0.course', 'MSc Petroleum Engineering')
            ->call('save')
            ->assertHasNoErrors();

        $programme = $profile->programmes()->firstOrFail();
        $this->assertSame('PTDF Scholarship (2008–2009, University of Aberdeen, MSc Petroleum Engineering)', $programme->labelWithDetails());

        $this->get('/account/data')->assertOk();
        $this->assertStringContainsString('University of Aberdeen', $this->get('/account/data')->streamedContent());

        Livewire::test(ExpertiseForm::class)->call('removeProgramme', 0)->call('save');
        $this->assertFalse($profile->programmes()->exists());
    }

    public function test_admin_creates_a_programme_and_filters_members_by_it(): void
    {
        Filament::setCurrentPanel('admin');
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        Livewire::test(ManageProgrammes::class)
            ->callAction('create', data: [
                'name' => 'Adamawa State Overseas Scholarship',
                'type' => ProgrammeType::Scholarship->value,
                'slug' => 'adamawa-overseas-scholarship',
                'sort' => 20,
                'is_active' => true,
            ])
            ->assertHasNoActionErrors();
        $this->get('/programmes/adamawa-overseas-scholarship')->assertOk();

        $alumnus = MemberProfile::factory()->create();
        $alumnus->programmes()->attach($this->ptdf->id, ['start_year' => 2006, 'end_year' => 2007]);
        $other = MemberProfile::factory()->create();

        Livewire::test(ListMembers::class)
            ->filterTable('programmes', [$this->ptdf->id])
            ->assertCanSeeTableRecords([$alumnus])
            ->assertCanNotSeeTableRecords([$other]);

        $this->get(MemberResource::getUrl('view', ['record' => $alumnus]))
            ->assertOk()
            ->assertSee('PTDF Scholarship (2006–2007)');

        // A programme members have added can only be closed, not deleted
        $this->assertFalse($admin->can('delete', $this->ptdf));
    }
}
