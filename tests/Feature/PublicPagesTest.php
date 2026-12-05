<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use App\Models\MemberProfile;
use App\Notifications\NewEnquiryNotification;
use App\Support\PublicStats;
use Database\Seeders\ContributionTypeSeeder;
use Database\Seeders\LgaSeeder;
use Database\Seeders\SectorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([LgaSeeder::class, SectorSeeder::class, ContributionTypeSeeder::class]);
    }

    public function test_home_page_tells_the_story_and_lists_sectors(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Connecting Minds, Expertise and Opportunities.')
            ->assertSee('Register your profile')
            ->assertSee('Medicine and Healthcare')
            ->assertSee('Mentorship and coaching')
            ->assertSee('application/ld+json', false)
            ->assertDontSee('livewire', false);
    }

    public function test_home_stats_stay_hidden_below_the_threshold(): void
    {
        config(['gspn.public_stats_threshold' => 25]);
        MemberProfile::factory()->count(3)->create();
        PublicStats::forget();

        $this->get('/')->assertOk()->assertDontSee('The network in numbers');
    }

    public function test_home_stats_appear_once_the_threshold_is_reached(): void
    {
        config(['gspn.public_stats_threshold' => 2]);
        MemberProfile::factory()->count(3)->create(['country_code' => 'GB']);
        PublicStats::forget();

        $this->get('/')
            ->assertOk()
            ->assertSee('The network in numbers')
            ->assertSee('Professionals');

        $this->assertSame(3, PublicStats::get()['members']);
        $this->assertSame(1, PublicStats::get()['countries']);
    }

    public function test_public_pages_never_show_member_contact_details(): void
    {
        config(['gspn.public_stats_threshold' => 1]);
        $profile = MemberProfile::factory()->create(['phone' => '+447700900123']);
        PublicStats::forget();

        foreach (['/', '/about', '/privacy', '/contact'] as $page) {
            $this->get($page)
                ->assertOk()
                ->assertDontSee('+447700900123')
                ->assertDontSee($profile->user->email);
        }
    }

    public function test_about_privacy_and_contact_pages_render(): void
    {
        $this->get('/about')->assertOk()->assertSee('How you take part');
        $this->get('/privacy')->assertOk()->assertSee('Nigeria Data Protection Act 2023')->assertSee(config('gspn.policy_version'));
        $this->get('/contact')->assertOk()->assertSee('Send message');
    }

    public function test_pages_are_noindexed_outside_production(): void
    {
        $this->get('/')->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_contact_form_stores_the_enquiry_and_notifies_the_admin_inbox(): void
    {
        Notification::fake();
        config(['gspn.admin_inbox' => 'admin@gspn.test']);

        $this->post('/contact', [
            'name' => 'Aisha Hamman',
            'email' => 'Aisha@Example.com',
            'subject' => 'Partnership',
            'message' => 'We are looking for a hydrologist for a project in Numan.',
        ])->assertRedirect('/contact')->assertSessionHas('status', 'sent');

        $enquiry = Enquiry::sole();
        $this->assertSame('aisha@example.com', $enquiry->email);
        Notification::assertSentOnDemand(NewEnquiryNotification::class);
    }

    public function test_contact_form_validates_input(): void
    {
        $this->from('/contact')
            ->post('/contact', ['name' => '', 'email' => 'not-an-email', 'subject' => '', 'message' => 'short'])
            ->assertRedirect('/contact')
            ->assertSessionHasErrors(['name', 'email', 'subject', 'message']);

        $this->assertSame(0, Enquiry::count());
    }

    public function test_contact_honeypot_silently_drops_bots(): void
    {
        $this->post('/contact', [
            'name' => 'Bot', 'email' => 'bot@example.com', 'subject' => 'Buy now',
            'message' => 'Cheap followers available today.', 'website' => 'https://spam.example',
        ])->assertRedirect('/contact');

        $this->assertSame(0, Enquiry::count());
    }

    public function test_sitemap_lists_public_pages(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('about'), false)
            ->assertSee(route('privacy'), false);
    }

    public function test_robots_blocks_everything_outside_production(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
    }
}
