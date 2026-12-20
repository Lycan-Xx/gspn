<?php

namespace Tests\Feature;

use App\Enums\ConsentType;
use App\Livewire\RegisterForm;
use App\Models\Lga;
use App\Models\User;
use App\Notifications\WelcomeNotification;
use Database\Seeders\ContributionTypeSeeder;
use Database\Seeders\LgaSeeder;
use Database\Seeders\SectorSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([LgaSeeder::class, SectorSeeder::class, ContributionTypeSeeder::class]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validInput(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Aisha Hamman',
            'email' => 'Aisha.Hamman@Example.com',
            'password' => 'a-long-password-123',
            'password_confirmation' => 'a-long-password-123',
            'lga_id' => (string) Lga::where('name', 'Mubi North')->value('id'),
            'country_code' => 'GB',
            'consent_data_processing' => true,
        ], $overrides);
    }

    private function fillForm(array $input)
    {
        $component = Livewire::test(RegisterForm::class);
        foreach ($input as $key => $value) {
            $component->set($key, $value);
        }

        return $component;
    }

    public function test_register_page_renders_with_only_account_and_background(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSeeLivewire(RegisterForm::class)
            ->assertSee('Create my account')
            ->assertSee('Your background')
            ->assertDontSee('Phone number')
            ->assertDontSee('Highest qualification');
    }

    public function test_a_professional_can_register_with_account_and_background_only(): void
    {
        Notification::fake();

        $this->fillForm($this->validInput())
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'aisha.hamman@example.com')->firstOrFail();
        $profile = $user->memberProfile;

        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->isMember());
        $this->assertNull($user->email_verified_at);
        $this->assertSame('GB', $profile->country_code);
        $this->assertSame('Mubi North', $profile->lga->name);
        $this->assertNull($profile->phone);
        $this->assertNull($profile->city);
        $this->assertSame(0, $profile->sectors()->count());
        $this->assertTrue($profile->contactable_by_gspn);
        $this->assertTrue($profile->newsletter_opt_in);
        $this->assertTrue($profile->share_with_partners);
        $this->assertSame(0, $profile->completeness);

        $this->assertSame(4, $user->consents()->count());
        foreach (ConsentType::cases() as $type) {
            $this->assertTrue((bool) $user->consents()->where('type', $type->value)->value('granted'));
        }

        Notification::assertSentTo($user, VerifyEmail::class);
        Notification::assertNotSentTo($user, WelcomeNotification::class);
    }

    public function test_with_verification_switched_off_members_go_straight_to_their_account(): void
    {
        config(['gspn.require_email_verification' => false]);
        Notification::fake();

        $this->fillForm($this->validInput())
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('account.overview'));

        $user = User::where('email', 'aisha.hamman@example.com')->firstOrFail();

        Notification::assertNotSentTo($user, VerifyEmail::class);
        Notification::assertSentTo($user, WelcomeNotification::class);

        $this->get('/account')->assertOk()->assertSee('Let’s complete your profile', false);
    }

    public function test_data_processing_consent_is_required(): void
    {
        $this->fillForm($this->validInput(['consent_data_processing' => false]))
            ->call('register')
            ->assertHasErrors(['consent_data_processing' => 'accepted']);

        $this->assertSame(0, User::count());
    }

    public function test_duplicate_emails_are_rejected_case_insensitively(): void
    {
        User::factory()->create(['email' => 'aisha.hamman@example.com']);

        $this->fillForm($this->validInput())
            ->call('register')
            ->assertHasErrors(['email' => 'unique']);
    }

    public function test_required_fields_are_validated(): void
    {
        $this->fillForm(['consent_data_processing' => true])
            ->call('register')
            ->assertHasErrors(['name', 'email', 'password', 'lga_id', 'country_code'])
            ->assertHasNoErrors(['phone', 'city', 'primary_sector_id']);
    }

    public function test_honeypot_blocks_bots(): void
    {
        $this->fillForm($this->validInput(['website' => 'https://spam.example']))
            ->call('register');

        $this->assertSame(0, User::count());
    }

    public function test_signed_in_members_are_redirected_away_from_register(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/register')->assertRedirect('/account');
    }
}
