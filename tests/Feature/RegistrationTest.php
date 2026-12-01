<?php

namespace Tests\Feature;

use App\Enums\ConsentType;
use App\Livewire\RegisterForm;
use App\Models\Lga;
use App\Models\Sector;
use App\Models\User;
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
        [$primary, $second] = Sector::orderBy('sort')->take(2)->pluck('id')->all();

        return array_merge([
            'name' => 'Aisha Hamman',
            'email' => 'Aisha.Hamman@Example.com',
            'password' => 'a-long-password-123',
            'password_confirmation' => 'a-long-password-123',
            'phone_country' => 'GB',
            'phone' => '07700 900123',
            'preferred_contact' => 'whatsapp',
            'lga_id' => (string) Lga::where('name', 'Mubi North')->value('id'),
            'hometown' => 'Mubi',
            'country_code' => 'GB',
            'city' => 'Leeds',
            'is_returnee' => false,
            'primary_sector_id' => (string) $primary,
            'second_sector_id' => (string) $second,
            'highest_qualification' => 'masters',
            'experience_band' => '6_10',
            'consent_data_processing' => true,
            'consent_contact' => true,
            'consent_newsletter' => false,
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

    public function test_register_page_renders(): void
    {
        $this->get('/register')->assertOk()->assertSeeLivewire(RegisterForm::class)->assertSee('Create my profile');
    }

    public function test_a_professional_can_register(): void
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
        $this->assertSame('+447700900123', $profile->phone);
        $this->assertSame('GB', $profile->country_code);
        $this->assertSame(2, $profile->sectors()->count());
        $this->assertTrue((bool) $profile->sectors()->wherePivot('is_primary', true)->exists());
        $this->assertTrue($profile->contactable_by_gspn);
        $this->assertFalse($profile->newsletter_opt_in);
        $this->assertSame(40, $profile->completeness);

        $this->assertSame(3, $user->consents()->count());
        $this->assertTrue($user->consents()->where('type', ConsentType::DataProcessing->value)->value('granted'));

        Notification::assertSentTo($user, VerifyEmail::class);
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
            ->assertHasErrors(['name', 'email', 'password', 'phone', 'lga_id', 'hometown', 'country_code', 'city',
                'primary_sector_id', 'highest_qualification', 'experience_band']);
    }

    public function test_sectors_must_be_different(): void
    {
        $input = $this->validInput();
        $input['second_sector_id'] = $input['primary_sector_id'];

        $this->fillForm($input)->call('register')->assertHasErrors(['second_sector_id']);
    }

    public function test_invalid_phone_numbers_are_rejected(): void
    {
        $this->fillForm($this->validInput(['phone' => '12']))
            ->call('register')
            ->assertHasErrors(['phone']);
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
