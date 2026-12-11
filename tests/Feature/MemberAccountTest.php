<?php

namespace Tests\Feature;

use App\Enums\ConsentType;
use App\Livewire\Account\ContributeForm;
use App\Livewire\Account\ExpertiseForm;
use App\Livewire\Account\PrivacySettings;
use App\Livewire\Account\ProfileForm;
use App\Livewire\Account\SecuritySettings;
use App\Models\ContributionType;
use App\Models\MemberProfile;
use App\Models\Sector;
use App\Notifications\DeletionRequestedNotification;
use Database\Seeders\ContributionTypeSeeder;
use Database\Seeders\LgaSeeder;
use Database\Seeders\SectorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MemberAccountTest extends TestCase
{
    use RefreshDatabase;

    private MemberProfile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([LgaSeeder::class, SectorSeeder::class, ContributionTypeSeeder::class]);

        $this->profile = MemberProfile::factory()->create([
            'phone' => '+2348031234567', 'country_code' => 'NG', 'bio' => null, 'career_summary' => null,
            'skills' => null, 'linkedin_url' => null, 'photo_path' => null,
            'contactable_by_gspn' => false, 'newsletter_opt_in' => false,
        ]);
        $this->profile->sectors()->attach(Sector::first()->id, ['is_primary' => true]);
        $this->profile->refreshCompleteness();

        $this->actingAs($this->profile->user);
    }

    public function test_every_account_page_renders(): void
    {
        foreach (['/account', '/account/profile', '/account/expertise', '/account/contribute', '/account/privacy', '/account/security'] as $page) {
            $this->get($page)->assertOk();
        }

        $this->get('/account')->assertSee('Profile complete')->assertSee('Next steps');
    }

    public function test_profile_form_saves_details_and_sectors(): void
    {
        [$primary, $second] = Sector::orderBy('sort')->skip(2)->take(2)->pluck('id')->all();

        Livewire::test(ProfileForm::class)
            ->assertSet('phone', '8031234567')
            ->set('job_title', 'Hydrologist')
            ->set('bio', 'Water engineer from Numan.')
            ->set('career_summary', 'Ten years on river basin projects.')
            ->set('primary_sector_id', (string) $primary)
            ->set('second_sector_id', (string) $second)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('saved', true);

        $profile = $this->profile->fresh('sectors');
        $this->assertSame('Hydrologist', $profile->job_title);
        $this->assertEqualsCanonicalizing([$primary, $second], $profile->sectors->pluck('id')->all());
        $this->assertSame($primary, $profile->primarySector()->id);
        $this->assertSame(60, $profile->completeness);
    }

    public function test_profile_form_asks_for_the_field_when_other_sector_is_chosen(): void
    {
        $other = Sector::otherId();

        Livewire::test(ProfileForm::class)
            ->assertDontSee('Your field')
            ->set('primary_sector_id', (string) $other)
            ->assertSee('Your field')
            ->call('save')
            ->assertHasErrors(['other_sector_field' => 'required'])
            ->set('other_sector_field', 'Project Management')
            ->call('save')
            ->assertHasNoErrors();

        $profile = $this->profile->fresh('sectors');
        $this->assertSame($other, $profile->primarySector()->id);
        $this->assertSame('Project Management', $profile->primarySector()->pivot->specialisation);

        Livewire::test(ProfileForm::class)->assertSet('other_sector_field', 'Project Management');
        Livewire::test(ExpertiseForm::class)->assertSet("specialisations.{$other}", 'Project Management');
    }

    public function test_profile_photo_is_resized_and_stored_privately(): void
    {
        Storage::fake('local');
        config(['gspn.files_disk' => 'local']);

        Livewire::test(ProfileForm::class)
            ->set('photo', UploadedFile::fake()->image('me.jpg', 900, 600))
            ->call('save')
            ->assertHasNoErrors();

        $path = $this->profile->fresh()->photo_path;
        $this->assertNotNull($path);
        Storage::disk('local')->assertExists($path);
        [$width, $height] = getimagesizefromstring(Storage::disk('local')->get($path));
        $this->assertSame([400, 400], [$width, $height]);

        $this->get('/account/photo')->assertOk();
    }

    public function test_expertise_form_saves_qualifications_skills_and_links(): void
    {
        Livewire::test(ExpertiseForm::class)
            ->set('qualifications.0.title', 'MSc Hydrology')
            ->set('qualifications.0.institution', 'University of Leeds')
            ->set('qualifications.0.year', '2016')
            ->set('newSkill', 'GIS')->call('addSkill')
            ->set('newSkill', 'Flood modelling')->call('addSkill')
            ->set('newSkill', 'gis')->call('addSkill')
            ->set('newSkill', 'Python')
            ->set('linkedin_url', 'https://www.linkedin.com/in/example')
            ->call('save')
            ->assertHasNoErrors();

        $profile = $this->profile->fresh('qualifications');
        $this->assertSame('MSc Hydrology', $profile->qualifications->first()->title);
        $this->assertSame(['GIS', 'Flood modelling', 'Python'], $profile->skills);
        $this->assertSame(65, $profile->completeness); // 40 basics + 10 quals + 10 skills + 5 links
    }

    public function test_linkedin_must_be_a_linkedin_address(): void
    {
        Livewire::test(ExpertiseForm::class)
            ->set('linkedin_url', 'https://example.com/me')
            ->call('save')
            ->assertHasErrors(['linkedin_url']);
    }

    public function test_contribute_form_saves_types_and_availability(): void
    {
        $ids = ContributionType::take(2)->pluck('id')->map(fn ($id) => (int) $id)->all();

        Livewire::test(ContributeForm::class)
            ->set('contribution_type_ids', $ids)
            ->set('availability.virtual', true)
            ->set('term', 'short')
            ->call('save')
            ->assertHasNoErrors();

        $profile = $this->profile->fresh();
        $this->assertEqualsCanonicalizing($ids, $profile->contributionTypes()->pluck('contribution_types.id')->all());
        $this->assertTrue($profile->isAvailableFor('virtual'));
        $this->assertSame('short', $profile->availability['term']);
    }

    public function test_privacy_changes_are_saved_and_logged(): void
    {
        Livewire::test(PrivacySettings::class)
            ->set('contactable_by_gspn', true)
            ->set('newsletter_opt_in', true)
            ->call('save')
            ->assertSet('saved', true);

        $profile = $this->profile->fresh();
        $this->assertTrue($profile->contactable_by_gspn);
        $this->assertTrue($profile->newsletter_opt_in);

        $user = $this->profile->user;
        $this->assertTrue((bool) $user->consents()->where('type', ConsentType::ContactByGspn->value)->value('granted'));
        $this->assertSame(0, $user->consents()->where('type', ConsentType::ShareWithPartners->value)->count());
    }

    public function test_deletion_request_withdraws_consent_and_notifies(): void
    {
        Notification::fake();
        config(['gspn.admin_inbox' => 'admin@gspn.test']);
        $this->profile->update(['contactable_by_gspn' => true, 'newsletter_opt_in' => true]);

        Livewire::test(PrivacySettings::class)->call('requestDeletion');

        $profile = $this->profile->fresh();
        $this->assertNotNull($profile->deletion_requested_at);
        $this->assertFalse($profile->contactable_by_gspn);
        $this->assertFalse($profile->newsletter_opt_in);

        Notification::assertSentTo($this->profile->user, DeletionRequestedNotification::class);
        Notification::assertSentOnDemand(DeletionRequestedNotification::class);
    }

    public function test_data_download_contains_only_the_members_own_data(): void
    {
        $other = MemberProfile::factory()->create(['phone' => '+15551234567']);

        $response = $this->get('/account/data')->assertOk();
        $json = $response->streamedContent();

        $this->assertStringContainsString('+2348031234567', $json);
        $this->assertStringNotContainsString('+15551234567', $json);
        $this->assertStringNotContainsString($other->user->email, $json);
    }

    public function test_password_can_be_changed(): void
    {
        $this->profile->user->update(['password' => 'old-password-123']);

        Livewire::test(SecuritySettings::class)
            ->set('current_password', 'old-password-123')
            ->set('password', 'new-password-456')
            ->set('password_confirmation', 'new-password-456')
            ->call('updatePassword')
            ->assertHasNoErrors()
            ->assertSet('status', 'password-updated');

        $this->assertTrue(Hash::check('new-password-456', $this->profile->user->fresh()->password));
    }

    public function test_changing_email_requires_reverification(): void
    {
        Notification::fake();
        $this->profile->user->update(['password' => 'a-long-password-123']);

        Livewire::test(SecuritySettings::class)
            ->set('email', 'New.Address@Example.com')
            ->set('email_password', 'a-long-password-123')
            ->call('updateEmail')
            ->assertRedirect(route('verification.notice'));

        $user = $this->profile->user->fresh();
        $this->assertSame('new.address@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }
}
