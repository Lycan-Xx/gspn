<?php

namespace Tests\Feature;

use App\Enums\ConsentType;
use App\Enums\Role;
use App\Models\Consent;
use App\Models\ContributionType;
use App\Models\Lga;
use App\Models\MemberProfile;
use App\Models\Qualification;
use App\Models\Sector;
use App\Models\User;
use Database\Seeders\ContributionTypeSeeder;
use Database\Seeders\LgaSeeder;
use Database\Seeders\SectorSeeder;
use Database\Seeders\SuperAdminSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataModelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([LgaSeeder::class, SectorSeeder::class, ContributionTypeSeeder::class]);
    }

    public function test_lookup_seeders_create_all_lgas_sectors_and_contribution_types(): void
    {
        $this->assertSame(21, Lga::count());
        $this->assertSame(17, Sector::count());
        $this->assertSame(12, ContributionType::count());
        $this->assertTrue(Lga::where('name', 'Mubi North')->exists());
        $this->assertSame('stethoscope', Sector::where('slug', 'medicine-and-healthcare')->value('icon'));
    }

    public function test_lookup_seeders_are_idempotent(): void
    {
        $this->seed([LgaSeeder::class, SectorSeeder::class, ContributionTypeSeeder::class]);

        $this->assertSame(21, Lga::count());
        $this->assertSame(17, Sector::count());
    }

    public function test_super_admin_seeder_creates_an_admin_with_email_mfa(): void
    {
        config([
            'gspn.super_admin.email' => 'Musa@Example.com',
            'gspn.super_admin.password' => 'a-long-test-password',
        ]);

        $this->seed(SuperAdminSeeder::class);

        $admin = User::where('email', 'musa@example.com')->firstOrFail();
        $this->assertSame(Role::SuperAdmin, $admin->role);
        $this->assertTrue($admin->hasEmailAuthentication());
        $this->assertNotNull($admin->email_verified_at);
        $this->assertTrue($admin->canAccessPanel(Filament::getPanel('admin')));
    }

    public function test_members_and_suspended_admins_cannot_access_the_admin_panel(): void
    {
        $panel = Filament::getPanel('admin');

        $this->assertFalse(User::factory()->create()->canAccessPanel($panel));
        $this->assertFalse(User::factory()->admin()->suspended()->create()->canAccessPanel($panel));
        $this->assertTrue(User::factory()->admin()->create()->canAccessPanel($panel));
    }

    public function test_emails_are_stored_in_lowercase(): void
    {
        $user = User::factory()->create(['email' => '  Aisha.Hamman@Example.COM ']);

        $this->assertSame('aisha.hamman@example.com', $user->fresh()->email);
    }

    public function test_completeness_counts_only_the_basics_for_a_new_registration(): void
    {
        $profile = MemberProfile::factory()->create([
            'bio' => null, 'career_summary' => null, 'linkedin_url' => null, 'website_url' => null,
            'photo_path' => null, 'skills' => null, 'contribution_note' => null,
        ]);
        $profile->sectors()->attach(Sector::first()->id, ['is_primary' => true]);
        $profile->refreshCompleteness();

        $this->assertSame(40, $profile->fresh()->completeness);
    }

    public function test_a_fully_completed_profile_scores_100(): void
    {
        $profile = MemberProfile::factory()->create([
            'bio' => 'Civil engineer.',
            'career_summary' => 'Twelve years in infrastructure.',
            'linkedin_url' => 'https://www.linkedin.com/in/example',
            'photo_path' => 'photos/example.webp',
            'skills' => ['Bridges', 'AutoCAD', 'Project management'],
            'availability' => ['virtual' => true],
        ]);
        $profile->sectors()->attach(Sector::first()->id, ['is_primary' => true]);
        $profile->contributionTypes()->attach(ContributionType::first()->id);
        Qualification::factory()->create(['member_profile_id' => $profile->id]);
        $profile->refreshCompleteness();

        $this->assertSame(100, $profile->fresh()->completeness);
    }

    public function test_primary_sector_and_country_name_helpers(): void
    {
        $profile = MemberProfile::factory()->create(['country_code' => 'gb']);
        [$first, $second] = Sector::take(2)->pluck('id')->all();
        $profile->sectors()->attach([$first => ['is_primary' => false], $second => ['is_primary' => true]]);

        $profile->load('sectors');
        $this->assertSame($second, $profile->primarySector()->id);
        $this->assertSame('GB', $profile->country_code);
        $this->assertSame('United Kingdom', $profile->countryName());
    }

    public function test_consents_are_recorded_with_the_policy_version(): void
    {
        config(['gspn.policy_version' => '2026-12-01']);
        $user = User::factory()->create();

        Consent::record($user, ConsentType::DataProcessing, true);
        Consent::record($user, ConsentType::Newsletter, false);

        $this->assertSame(2, $user->consents()->count());
        $this->assertSame('2026-12-01', $user->consents()->first()->policy_version);
    }

    public function test_deleting_a_user_removes_their_profile_and_pivots(): void
    {
        $profile = MemberProfile::factory()->create();
        $profile->sectors()->attach(Sector::first()->id, ['is_primary' => true]);

        $profile->user->delete();

        $this->assertDatabaseMissing('member_profiles', ['id' => $profile->id]);
        $this->assertDatabaseMissing('member_sector', ['member_profile_id' => $profile->id]);
    }
}
