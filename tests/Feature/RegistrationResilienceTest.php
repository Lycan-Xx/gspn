<?php

namespace Tests\Feature;

use App\Livewire\RegisterForm;
use App\Models\Lga;
use App\Models\User;
use App\Support\Resend\ResendGateway;
use Database\Seeders\ContributionTypeSeeder;
use Database\Seeders\LgaSeeder;
use Database\Seeders\SectorSeeder;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Fakes\FakeResendGateway;
use Tests\TestCase;

class RegistrationResilienceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate:fresh');
    }

    public function test_registration_succeeds_when_resend_contact_sync_fails(): void
    {
        $this->seed([LgaSeeder::class, SectorSeeder::class, ContributionTypeSeeder::class]);
        Notification::fake();
        config([
            'gspn.resend.segments.invitees' => 'seg_invitees',
            'gspn.resend.segments.members' => 'seg_members',
            'gspn.resend.segments.filtered' => 'seg_filtered',
        ]);

        $resend = new FakeResendGateway;
        $resend->failContacts = true;
        $this->app->instance(ResendGateway::class, $resend);

        Livewire::test(RegisterForm::class)
            ->set('name', 'Aisha Hamman')
            ->set('email', 'aisha.hamman@example.com')
            ->set('password', 'a-long-password-123')
            ->set('password_confirmation', 'a-long-password-123')
            ->set('lga_id', (string) Lga::where('name', 'Mubi North')->value('id'))
            ->set('country_code', 'GB')
            ->set('consent_data_processing', true)
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'aisha.hamman@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, $user->memberProfile()->count());
        $this->assertSame(1, $resend->contactAttempts);
    }
}