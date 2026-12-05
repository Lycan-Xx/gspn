<?php

namespace Tests\Feature;

use App\Models\MemberProfile;
use App\Models\User;
use Database\Seeders\LgaSeeder;
use Database\Seeders\SectorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([LgaSeeder::class, SectorSeeder::class]);
    }

    public function test_auth_pages_render(): void
    {
        $this->get('/login')->assertOk()->assertSee('Welcome back');
        $this->get('/forgot-password')->assertOk()->assertSee('Send reset link');
    }

    public function test_a_member_can_sign_in_and_reach_their_account(): void
    {
        $profile = MemberProfile::factory()->create();
        $profile->user->update(['password' => 'a-long-password-123']);

        $this->post('/login', ['email' => strtoupper($profile->user->email), 'password' => 'a-long-password-123'])
            ->assertRedirect('/account');

        $this->assertAuthenticatedAs($profile->user);
        $this->assertNotNull($profile->user->fresh()->last_login_at);
    }

    public function test_admins_cannot_sign_in_through_the_member_login(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'a-long-password-123']);

        $this->post('/login', ['email' => $admin->email, 'password' => 'a-long-password-123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_suspended_members_cannot_sign_in(): void
    {
        $profile = MemberProfile::factory()->create();
        $profile->user->update(['password' => 'a-long-password-123', 'status' => 'suspended']);

        $this->post('/login', ['email' => $profile->user->email, 'password' => 'a-long-password-123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_unverified_members_are_sent_to_verify_their_email(): void
    {
        $profile = MemberProfile::factory()->create();
        $profile->user->update(['email_verified_at' => null]);

        $this->actingAs($profile->user)->get('/account')->assertRedirect(route('verification.notice'));
        $this->actingAs($profile->user)->get(route('verification.notice'))->assertOk()->assertSee('Check your inbox');
    }

    public function test_with_verification_switched_off_unverified_members_get_straight_in(): void
    {
        config(['gspn.require_email_verification' => false]);

        $profile = MemberProfile::factory()->create();
        $profile->user->update(['email_verified_at' => null]);

        $this->actingAs($profile->user)->get('/account')->assertOk();
        $this->actingAs($profile->user)->get(route('verification.notice'))->assertRedirect('/account');
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get('/account')->assertRedirect('/login');
    }

    public function test_admins_visiting_the_member_area_go_to_the_admin_panel(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/account')->assertRedirect('/admin');
    }
}
