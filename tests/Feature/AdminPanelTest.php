<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\EnquiryStatus;
use App\Enums\Role;
use App\Enums\VerificationStatus;
use App\Filament\Pages\Newsletter;
use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Filament\Resources\Admins\AdminResource;
use App\Filament\Resources\Admins\Pages\ManageAdmins;
use App\Filament\Resources\ContributionTypes\ContributionTypeResource;
use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Filament\Resources\Enquiries\Pages\ViewEnquiry;
use App\Filament\Resources\Members\MemberResource;
use App\Filament\Resources\Members\Pages\ListMembers;
use App\Filament\Resources\Members\Pages\ViewMember;
use App\Filament\Resources\Sectors\SectorResource;
use App\Filament\Widgets\AvailabilityChart;
use App\Filament\Widgets\ExperienceChart;
use App\Filament\Widgets\MembersByCountryChart;
use App\Filament\Widgets\MembersByLgaChart;
use App\Filament\Widgets\MembersBySectorChart;
use App\Filament\Widgets\NetworkStats;
use App\Filament\Widgets\QualificationsChart;
use App\Filament\Widgets\RegistrationsChart;
use App\Models\AdminNote;
use App\Models\Enquiry;
use App\Models\MemberProfile;
use App\Models\Sector;
use App\Models\User;
use App\Notifications\AdminInvitationNotification;
use App\Notifications\MessageFromGspnNotification;
use App\Notifications\ProfileReviewedNotification;
use Database\Seeders\ContributionTypeSeeder;
use Database\Seeders\LgaSeeder;
use Database\Seeders\SectorSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([LgaSeeder::class, SectorSeeder::class, ContributionTypeSeeder::class]);
        Filament::setCurrentPanel('admin');

        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_email_code_follows_the_verification_switch(): void
    {
        $panel = Filament::getPanel('admin');

        config(['gspn.require_email_verification' => true]);
        $this->assertTrue($panel->isMultiFactorAuthenticationRequired());
        $this->assertNotEmpty($panel->getMultiFactorAuthenticationProviders());

        config(['gspn.require_email_verification' => false]);
        $this->assertFalse($panel->isMultiFactorAuthenticationRequired());
        $this->assertSame([], $panel->getMultiFactorAuthenticationProviders());
    }

    public function test_members_cannot_open_the_admin_panel(): void
    {
        $member = MemberProfile::factory()->create()->user;

        $this->actingAs($member)->get('/admin')->assertForbidden();
    }

    public function test_suspended_admins_cannot_open_the_admin_panel(): void
    {
        $this->admin->update(['status' => AccountStatus::Suspended]);

        $this->actingAs($this->admin)->get('/admin')->assertForbidden();
    }

    public function test_dashboard_renders_with_charts(): void
    {
        MemberProfile::factory()->count(5)->create();

        // The page renders placeholders; each widget loads lazily on its own request
        $this->actingAs($this->admin)->get('/admin')->assertOk();

        Livewire::test(NetworkStats::class)
            ->assertSee('Registered professionals')
            ->assertSee('Countries represented');

        foreach ([
            RegistrationsChart::class, MembersByCountryChart::class, MembersBySectorChart::class,
            MembersByLgaChart::class, QualificationsChart::class, ExperienceChart::class, AvailabilityChart::class,
        ] as $chart) {
            Livewire::test($chart)->assertOk();
        }
    }

    public function test_dashboard_renders_with_no_members(): void
    {
        $this->actingAs($this->admin)->get('/admin')->assertOk();
    }

    public function test_admin_can_list_search_and_view_members(): void
    {
        $profiles = MemberProfile::factory()->count(3)->create();
        $this->actingAs($this->admin);

        $this->get(MemberResource::getUrl('index'))->assertOk();
        $this->get(MemberResource::getUrl('view', ['record' => $profiles[0]]))->assertOk()->assertSee($profiles[0]->user->name);

        Livewire::test(ListMembers::class)
            ->assertCanSeeTableRecords($profiles)
            ->searchTable($profiles[1]->user->email)
            ->assertCanSeeTableRecords([$profiles[1]])
            ->assertCanNotSeeTableRecords([$profiles[0], $profiles[2]]);
    }

    public function test_members_table_shows_and_searches_the_other_sector_field(): void
    {
        $manager = MemberProfile::factory()->create();
        $manager->sectors()->attach(Sector::otherId(), ['is_primary' => true, 'specialisation' => 'Project Management']);
        $engineer = MemberProfile::factory()->create();
        $engineer->sectors()->attach(Sector::where('slug', 'engineering-and-infrastructure')->value('id'), ['is_primary' => true]);

        $this->actingAs($this->admin);

        Livewire::test(ListMembers::class)
            ->assertTableColumnStateSet('primary_sector', 'Other Professional Areas: Project Management', $manager)
            ->searchTable('project man')
            ->assertCanSeeTableRecords([$manager])
            ->assertCanNotSeeTableRecords([$engineer]);

        $this->get(MemberResource::getUrl('view', ['record' => $manager]))
            ->assertOk()
            ->assertSee('Other Professional Areas — Project Management');
    }

    public function test_members_table_filters_by_country(): void
    {
        $nigeria = MemberProfile::factory()->create(['country_code' => 'NG']);
        $uk = MemberProfile::factory()->create(['country_code' => 'GB']);

        $this->actingAs($this->admin);

        Livewire::test(ListMembers::class)
            ->filterTable('country_code', 'GB')
            ->assertCanSeeTableRecords([$uk])
            ->assertCanNotSeeTableRecords([$nigeria]);
    }

    public function test_admin_can_verify_a_member_and_notify_them(): void
    {
        Notification::fake();
        $profile = MemberProfile::factory()->create(['verification_status' => VerificationStatus::Pending]);

        $this->actingAs($this->admin);

        Livewire::test(ViewMember::class, ['record' => $profile->getRouteKey()])
            ->callAction('verify', data: ['notify' => true])
            ->assertHasNoActionErrors();

        $profile->refresh();
        $this->assertSame(VerificationStatus::Verified, $profile->verification_status);
        $this->assertSame($this->admin->id, $profile->verified_by);
        Notification::assertSentTo($profile->user, ProfileReviewedNotification::class);
        $this->assertTrue(Activity::where('event', 'member.verified')->where('causer_id', $this->admin->id)->exists());
    }

    public function test_admin_can_request_a_correction(): void
    {
        Notification::fake();
        $profile = MemberProfile::factory()->create(['verification_status' => VerificationStatus::Pending]);

        $this->actingAs($this->admin);

        Livewire::test(ViewMember::class, ['record' => $profile->getRouteKey()])
            ->callAction('requestCorrection', data: ['note' => 'Please add your highest qualification.'])
            ->assertHasNoActionErrors();

        $profile->refresh();
        $this->assertSame(VerificationStatus::Rejected, $profile->verification_status);
        $this->assertSame('Please add your highest qualification.', $profile->verification_note);
        Notification::assertSentTo($profile->user, ProfileReviewedNotification::class);
    }

    public function test_admin_can_email_a_member_who_agreed_to_contact(): void
    {
        Notification::fake();
        $profile = MemberProfile::factory()->create(['contactable_by_gspn' => true]);

        $this->actingAs($this->admin);

        Livewire::test(ViewMember::class, ['record' => $profile->getRouteKey()])
            ->callAction('contact', data: ['subject' => 'Health summit', 'body' => 'Would you speak at the summit?'])
            ->assertHasNoActionErrors();

        Notification::assertSentTo($profile->user, MessageFromGspnNotification::class);
    }

    public function test_contact_is_disabled_for_members_who_did_not_agree(): void
    {
        $profile = MemberProfile::factory()->create(['contactable_by_gspn' => false]);

        $this->actingAs($this->admin);

        Livewire::test(ViewMember::class, ['record' => $profile->getRouteKey()])
            ->assertActionDisabled('contact');
    }

    public function test_admin_can_add_a_note_and_suspend_a_member(): void
    {
        $profile = MemberProfile::factory()->create();

        $this->actingAs($this->admin);

        Livewire::test(ViewMember::class, ['record' => $profile->getRouteKey()])
            ->callAction('addNote', data: ['body' => 'Met at the Yola summit.'])
            ->callAction('suspend');

        $this->assertTrue(AdminNote::where('member_profile_id', $profile->id)->where('author_id', $this->admin->id)->exists());
        $this->assertSame(AccountStatus::Suspended, $profile->user->fresh()->status);
    }

    public function test_deleting_a_member_needs_the_word_delete(): void
    {
        $profile = MemberProfile::factory()->create();
        $userId = $profile->user_id;

        $this->actingAs($this->admin);

        Livewire::test(ViewMember::class, ['record' => $profile->getRouteKey()])
            ->callAction('deletePermanently', data: ['confirm' => 'delete'])
            ->assertHasActionErrors(['confirm']);

        $this->assertDatabaseHas('users', ['id' => $userId]);

        Livewire::test(ViewMember::class, ['record' => $profile->getRouteKey()])
            ->callAction('deletePermanently', data: ['confirm' => 'DELETE'])
            ->assertHasNoActionErrors();

        $this->assertDatabaseMissing('users', ['id' => $userId]);
        $this->assertDatabaseMissing('member_profiles', ['id' => $profile->id]);
        $this->assertTrue(Activity::where('event', 'member.deleted')->exists());
    }

    public function test_opening_an_enquiry_marks_it_read(): void
    {
        $enquiry = Enquiry::create([
            'name' => 'Amina Bello', 'email' => 'amina@example.com', 'subject' => 'Partnership',
            'message' => 'We would like to partner.', 'status' => EnquiryStatus::New,
        ]);

        $this->actingAs($this->admin);
        $this->get(EnquiryResource::getUrl('index'))->assertOk()->assertSee('Amina Bello');

        Livewire::test(ViewEnquiry::class, ['record' => $enquiry->getRouteKey()]);

        $this->assertNotSame(EnquiryStatus::New, $enquiry->fresh()->status);
    }

    public function test_settings_are_only_for_super_admins(): void
    {
        $this->actingAs($this->admin);

        $this->get(SectorResource::getUrl('index'))->assertForbidden();
        $this->get(ContributionTypeResource::getUrl('index'))->assertForbidden();
        $this->get(AdminResource::getUrl('index'))->assertForbidden();
        $this->get(ActivityLogResource::getUrl('index'))->assertForbidden();

        $this->actingAs(User::factory()->superAdmin()->create());

        $this->get(SectorResource::getUrl('index'))->assertOk();
        $this->get(ContributionTypeResource::getUrl('index'))->assertOk();
        $this->get(AdminResource::getUrl('index'))->assertOk();
        $this->get(ActivityLogResource::getUrl('index'))->assertOk();
    }

    public function test_admins_list_never_shows_members(): void
    {
        $member = MemberProfile::factory()->create()->user;
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(ManageAdmins::class)
            ->assertCanSeeTableRecords([$this->admin])
            ->assertCanNotSeeTableRecords([$member]);
    }

    public function test_super_admin_can_invite_an_admin(): void
    {
        Notification::fake();
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(ManageAdmins::class)
            ->callAction('create', data: ['name' => 'Musa Admin', 'email' => 'Musa@Example.com', 'role' => Role::Admin->value])
            ->assertHasNoActionErrors();

        $invited = User::where('email', 'musa@example.com')->firstOrFail();
        $this->assertSame(Role::Admin, $invited->role);
        $this->assertTrue((bool) $invited->has_email_authentication);
        $this->assertNotNull($invited->email_verified_at);
        Notification::assertSentTo($invited, AdminInvitationNotification::class);
    }

    public function test_newsletter_section_is_listed_but_marked_in_development(): void
    {
        $this->actingAs($this->admin)->get('/admin')
            ->assertOk()
            ->assertSee('Newsletter')
            ->assertSee('In development');

        $this->actingAs($this->admin)->get('/admin/newsletter')
            ->assertOk()
            ->assertSee('Email newsletter')
            ->assertSee('In development')
            ->assertSee('Not available yet');

        Livewire::actingAs($this->admin)->test(Newsletter::class)
            ->assertActionDisabled('compose');

        $member = MemberProfile::factory()->create()->user;
        $this->actingAs($member)->get('/admin/newsletter')->assertForbidden();
    }

    public function test_list_pages_keep_export_beside_the_title(): void
    {
        MemberProfile::factory()->count(2)->create();

        Livewire::actingAs($this->admin)->test(ListMembers::class)
            ->assertActionVisible('export')
            ->assertCanSeeTableRecords(MemberProfile::all());
    }
}
