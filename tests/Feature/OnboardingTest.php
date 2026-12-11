<?php

namespace Tests\Feature;

use App\Enums\ConsentType;
use App\Livewire\Account\OnboardingWizard;
use App\Models\ContributionType;
use App\Models\MemberProfile;
use App\Models\Sector;
use App\Support\Onboarding;
use Database\Seeders\ContributionTypeSeeder;
use Database\Seeders\LgaSeeder;
use Database\Seeders\SectorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OnboardingTest extends TestCase
{
    use RefreshDatabase;

    private MemberProfile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([LgaSeeder::class, SectorSeeder::class, ContributionTypeSeeder::class]);

        $this->profile = MemberProfile::factory()->justRegistered()->create(['country_code' => 'GB']);
        $this->actingAs($this->profile->user);
    }

    public function test_the_overview_prompts_once_per_sign_in_until_the_basics_are_in(): void
    {
        $this->get('/account')
            ->assertOk()
            ->assertSee('Let’s complete your profile', false)
            ->assertSee('0 of 6 steps done');

        // Same session: the banner stays, the dialog doesn't open again
        $this->get('/account')
            ->assertOk()
            ->assertDontSee('Let’s complete your profile', false)
            ->assertSee('Complete your profile');
    }

    public function test_the_wizard_starts_at_the_first_unfinished_step(): void
    {
        $this->get('/account/onboarding')->assertOk()->assertSeeLivewire(OnboardingWizard::class);

        Livewire::test(OnboardingWizard::class)
            ->assertSet('step', 'contact')
            ->assertSet('phone_country', 'GB'); // dialling code follows the country they live in

        $this->profile->update(['phone' => '+447700900123']);

        Livewire::test(OnboardingWizard::class)->assertSet('step', 'location');
    }

    public function test_contact_step_saves_phone_and_logs_consent(): void
    {
        Livewire::test(OnboardingWizard::class)
            ->set('phone', '07700 900123')
            ->set('preferred_contact', 'whatsapp')
            ->set('contactable_by_gspn', true)
            ->call('saveAndContinue')
            ->assertHasNoErrors()
            ->assertSet('step', 'location');

        $profile = $this->profile->fresh();
        $this->assertSame('+447700900123', $profile->phone);
        $this->assertTrue($profile->contactable_by_gspn);
        $this->assertTrue($profile->user->consents()->where('type', ConsentType::ContactByGspn->value)->value('granted'));
        $this->assertSame(0, $profile->user->consents()->where('type', ConsentType::Newsletter->value)->count());
    }

    public function test_essential_steps_need_their_key_details(): void
    {
        Livewire::test(OnboardingWizard::class)
            ->call('saveAndContinue')
            ->assertHasErrors(['phone' => 'required'])
            ->assertSet('step', 'contact')
            ->set('phone', '12')
            ->call('saveAndContinue')
            ->assertHasErrors(['phone'])
            ->call('skip')
            ->assertSet('step', 'contact'); // essential steps can't be skipped
    }

    public function test_work_step_saves_sectors_qualification_and_experience(): void
    {
        [$primary, $second] = Sector::orderBy('sort')->take(2)->pluck('id')->all();

        Livewire::test(OnboardingWizard::class)
            ->call('goTo', 'work')
            ->set('primary_sector_id', (string) $primary)
            ->set('second_sector_id', (string) $primary)
            ->call('saveAndContinue')
            ->assertHasErrors(['second_sector_id', 'highest_qualification', 'experience_band'])
            ->set('second_sector_id', (string) $second)
            ->set('highest_qualification', 'masters')
            ->set('experience_band', '6_10')
            ->set('job_title', 'Civil engineer')
            ->call('saveAndContinue')
            ->assertHasNoErrors()
            ->assertSet('step', 'expertise');

        $profile = $this->profile->fresh();
        $this->assertSame(2, $profile->sectors()->count());
        $this->assertSame($primary, $profile->sectors()->wherePivot('is_primary', true)->value('sectors.id'));
        $this->assertSame('Civil engineer', $profile->job_title);
    }

    public function test_choosing_other_sector_asks_for_the_members_field(): void
    {
        $other = Sector::otherId();
        $engineering = Sector::where('slug', 'engineering-and-infrastructure')->value('id');

        $wizard = Livewire::test(OnboardingWizard::class)
            ->call('goTo', 'work')
            ->set('primary_sector_id', (string) $engineering)
            ->assertDontSee('Your field')
            ->set('second_sector_id', (string) $other)
            ->assertSee('Your field')
            ->set('highest_qualification', 'masters')
            ->set('experience_band', '6_10')
            ->call('saveAndContinue')
            ->assertHasErrors(['other_sector_field' => 'required'])
            ->assertSee('Tell us your field, e.g. Project Management.')
            ->set('other_sector_field', '  Project Management ')
            ->call('saveAndContinue')
            ->assertHasNoErrors()
            ->assertSet('step', 'expertise');

        $profile = $this->profile->fresh('sectors');
        $this->assertSame('Project Management', $profile->sectors->firstWhere('id', $other)->pivot->specialisation);
        $this->assertSame('Other Professional Areas: Project Management', $profile->sectors->firstWhere('id', $other)->labelWithField());

        // Coming back to the step shows what they wrote
        Livewire::test(OnboardingWizard::class)->call('goTo', 'work')->assertSet('other_sector_field', 'Project Management');

        // Choosing a listed sector instead drops "Other" and its field
        $wizard->call('goTo', 'work')->set('second_sector_id', '')->call('saveAndContinue')->assertHasNoErrors();
        $this->assertSame([$engineering], $this->profile->fresh('sectors')->sectors->pluck('id')->all());
    }

    public function test_finish_later_does_not_insist_on_the_other_field(): void
    {
        Livewire::test(OnboardingWizard::class)
            ->call('goTo', 'work')
            ->set('primary_sector_id', (string) Sector::otherId())
            ->call('finishLater')
            ->assertHasNoErrors()
            ->assertRedirect(route('account.overview'));

        $this->assertNull($this->profile->fresh('sectors')->sectors->first()->pivot->specialisation);
    }

    public function test_finish_later_keeps_partial_answers_and_returns_to_the_overview(): void
    {
        Livewire::test(OnboardingWizard::class)
            ->call('goTo', 'location')
            ->set('hometown', 'Mubi')
            ->call('finishLater')
            ->assertHasNoErrors()
            ->assertRedirect(route('account.overview'));

        $profile = $this->profile->fresh();
        $this->assertSame('Mubi', $profile->hometown);
        $this->assertNull($profile->city);
        $this->assertFalse(Onboarding::isStepDone($profile, 'location'));

        $this->get('/account')->assertSee('Saved. Carry on whenever you like', false);
    }

    public function test_a_member_can_complete_every_step(): void
    {
        $sector = Sector::first()->id;
        $types = ContributionType::query()->take(2)->pluck('id')->map(fn ($id) => (int) $id)->all();

        Livewire::test(OnboardingWizard::class)
            ->set('phone', '07700 900123')
            ->call('saveAndContinue')
            ->set('hometown', 'Mubi')
            ->set('city', 'Leeds')
            ->call('saveAndContinue')
            ->set('primary_sector_id', (string) $sector)
            ->set('highest_qualification', 'doctorate')
            ->set('experience_band', '11_15')
            ->call('saveAndContinue')
            ->set('newSkill', 'Public health')->call('addSkill')
            ->set('newSkill', 'Epidemiology')->call('addSkill')
            ->set('newSkill', 'Grant writing') // typed but not added: still saved
            ->call('saveAndContinue')
            ->set('contribution_type_ids', $types)
            ->set('availability.virtual', true)
            ->call('saveAndContinue')
            ->set('bio', 'Epidemiologist working on malaria control.')
            ->call('saveAndContinue')
            ->assertHasNoErrors()
            ->assertSet('step', 'done')
            ->assertSee('Your profile is ready.');

        $profile = $this->profile->fresh();
        $this->assertTrue(Onboarding::isFinished($profile));
        $this->assertSame(['Public health', 'Epidemiology', 'Grant writing'], $profile->skills);
        $this->assertSame(70, $profile->completeness); // basics, skills, contribution and bio

        $this->get('/account')->assertDontSee('steps done');
    }

    public function test_optional_steps_can_be_skipped(): void
    {
        Livewire::test(OnboardingWizard::class)
            ->call('goTo', 'expertise')
            ->call('skip')
            ->assertSet('step', 'contribute')
            ->call('skip')
            ->assertSet('step', 'about')
            ->call('skip')
            ->assertSet('step', 'done');
    }

    public function test_admins_can_list_members_still_onboarding(): void
    {
        $complete = MemberProfile::factory()->create();
        $complete->sectors()->attach(Sector::first()->id, ['is_primary' => true]);

        $this->assertSame([$this->profile->id], MemberProfile::query()->onboardingIncomplete()->pluck('id')->all());
    }
}
