<?php

namespace Tests\Feature;

use App\Filament\Resources\PtdfAlumni\Pages\ListPtdfAlumni;
use App\Filament\Resources\PtdfAlumni\Pages\ViewPtdfAlumniResponse;
use App\Filament\Resources\PtdfAlumni\PtdfAlumniResource;
use App\Models\MemberProfile;
use App\Models\PtdfAlumniResponse;
use App\Models\User;
use Database\Seeders\LgaSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The client's "Adamawa PTDF Scholars Alumni" Google Form, rebuilt as a standalone form (11 Dec 2026).
 */
class PtdfAlumniTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LgaSeeder::class);
    }

    /**
     * @return array<string, string>
     */
    private function answers(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Aisha Hamman',
            'local_government' => 'Mubi North',
            'scholarship_year' => '2006 to 2007',
            'university' => 'University of Aberdeen',
            'course_of_study' => 'MSc Petroleum Engineering',
            'area_of_specialization' => 'Reservoir engineering',
            'professional_bio' => 'Twelve years in upstream oil and gas.',
            'tag_support_areas' => 'Mentoring, energy policy',
            'phone' => '+44 7700 900123',
            'email' => 'Aisha@Example.com',
            'city_country' => 'Aberdeen, United Kingdom',
            'organisation' => 'North Sea Energy',
            'position' => 'Senior Engineer',
            'consent' => '1',
        ], $overrides);
    }

    public function test_the_page_and_home_card_use_the_forms_own_wording(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Adamawa PTDF Scholars Alumni')
            ->assertSee('The purpose of this form is to collect information on All Ex-PTDF Scholars from Adamawa State')
            ->assertSee(route('ptdf-alumni'));

        $page = $this->get('/ptdf-alumni')->assertOk()->assertDontSee('wire:', false);
        foreach (PtdfAlumniResponse::QUESTIONS as $label) {
            $page->assertSee($label);
        }
    }

    public function test_anyone_can_submit_without_an_account_and_it_is_not_a_member(): void
    {
        $this->post('/ptdf-alumni', $this->answers())
            ->assertRedirect('/ptdf-alumni')
            ->assertSessionHasNoErrors();

        $response = PtdfAlumniResponse::sole();
        $this->assertSame('aisha@example.com', $response->email);
        $this->assertSame(2006, $response->scholarship_start_year);
        $this->assertSame(0, User::count());
        $this->assertSame(0, MemberProfile::count());

        $this->followingRedirects()->get('/ptdf-alumni')->assertOk();
    }

    public function test_name_phone_email_and_consent_are_required(): void
    {
        $this->post('/ptdf-alumni', $this->answers(['full_name' => '', 'phone' => '', 'email' => 'nope', 'consent' => '']))
            ->assertSessionHasErrors(['full_name', 'phone', 'email', 'consent']);

        $this->post('/ptdf-alumni', ['full_name' => 'Only Required', 'phone' => '08031234567', 'email' => 'a@b.co', 'consent' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, PtdfAlumniResponse::count());
    }

    public function test_bots_filling_the_honeypot_are_ignored(): void
    {
        $this->post('/ptdf-alumni', $this->answers(['website' => 'spam']))->assertRedirect('/ptdf-alumni');

        $this->assertSame(0, PtdfAlumniResponse::count());
    }

    public function test_first_year_is_read_from_free_text(): void
    {
        $this->assertSame(2006, PtdfAlumniResponse::firstYear('2006 to 2007'));
        $this->assertSame(2011, PtdfAlumniResponse::firstYear('2011/12'));
        $this->assertNull(PtdfAlumniResponse::firstYear('a while ago'));
        $this->assertNull(PtdfAlumniResponse::firstYear(null));
    }

    public function test_admins_list_sort_filter_and_view_responses(): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->admin()->create());

        $this->post('/ptdf-alumni', $this->answers());
        $this->post('/ptdf-alumni', $this->answers([
            'full_name' => 'Yakubu Bello', 'local_government' => 'Yola South', 'scholarship_year' => '2012',
            'email' => 'yakubu@example.com',
        ]));
        [$aisha, $yakubu] = [PtdfAlumniResponse::firstWhere('full_name', 'Aisha Hamman'), PtdfAlumniResponse::firstWhere('full_name', 'Yakubu Bello')];

        $this->get(PtdfAlumniResource::getUrl('index'))->assertOk()->assertSee('PTDF Alumni');

        Livewire::test(ListPtdfAlumni::class)
            ->assertCanSeeTableRecords([$aisha, $yakubu])
            ->sortTable('scholarship_year')
            ->assertCanSeeTableRecords([$aisha, $yakubu], inOrder: true)
            ->sortTable('scholarship_year', 'desc')
            ->assertCanSeeTableRecords([$yakubu, $aisha], inOrder: true)
            ->filterTable('local_government', ['Yola South'])
            ->assertCanSeeTableRecords([$yakubu])
            ->assertCanNotSeeTableRecords([$aisha]);

        Livewire::test(ListPtdfAlumni::class)
            ->searchTable('aberdeen')
            ->assertCanSeeTableRecords([$aisha, $yakubu]);

        $this->get(PtdfAlumniResource::getUrl('view', ['record' => $aisha]))
            ->assertOk()
            ->assertSee('Areas I can support TAG Movement')
            ->assertSee('Mentoring, energy policy');

        Livewire::test(ViewPtdfAlumniResponse::class, ['record' => $aisha->getKey()])->assertOk();
    }

    public function test_members_cannot_see_responses(): void
    {
        $member = MemberProfile::factory()->create()->user;

        $this->actingAs($member)->get('/admin/ptdf-alumni')->assertForbidden();
    }

    public function test_the_google_form_export_imports_once_and_tidies_sheet_quirks(): void
    {
        $csv = tempnam(sys_get_temp_dir(), 'ptdf').'.csv';
        $header = 'Timestamp,Full Name,Local Government ,Scholarship Year e.g 2006 to 2007,University ,Course of Study ,'
            .'Area of Specialization ,Short Professional Bio,Areas I can support TAG Movement ,Phone number ,Email,'
            .'City and Country of Residence ,Current Organisation /Place of Work,Position/Rank';
        file_put_contents($csv, implode("\n", [
            $header,
            '2026-06-04 17:59:05,Sadiq Umar ,GIREI ,2013-2014,Cranfield,MSc,Energy,,,8034484677,Sadiq@Yahoo.com,,,',
            '2026-06-05 09:00:00,Sadiq Umar,Yola Soth,,Cranfield,MSc,Energy,,,08034484677,sadiq@yahoo.com,,,',
        ]));

        $this->artisan('ptdf:import', ['file' => $csv])->assertSuccessful();
        $this->artisan('ptdf:import', ['file' => $csv])->expectsOutputToContain('Imported 0 responses; skipped 2.');

        $this->assertSame(2, PtdfAlumniResponse::count());

        $first = PtdfAlumniResponse::orderBy('created_at')->first();
        $this->assertSame('Sadiq Umar', $first->full_name);
        $this->assertSame('Girei', $first->local_government);
        $this->assertSame('08034484677', $first->phone);
        $this->assertSame('sadiq@yahoo.com', $first->email);
        $this->assertSame(2013, $first->scholarship_start_year);
        $this->assertSame('2026-06-04 16:59:05', $first->created_at->format('Y-m-d H:i:s'));
        $this->assertSame('Yola South', PtdfAlumniResponse::latest()->first()->local_government);

        unlink($csv);
    }
}
