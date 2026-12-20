<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use App\Models\MemberProfile;
use App\Notifications\NewEnquiryNotification;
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

    public function test_home_shows_fixed_facts_not_live_member_counts(): void
    {
        MemberProfile::factory()->count(30)->create();

        $this->get('/')
            ->assertOk()
            ->assertSee('LGAs of origin')
            ->assertSee('To register')
            ->assertDontSee('professionals in')
            ->assertDontSee('The network in numbers');
    }

    public function test_public_pages_never_show_member_contact_details(): void
    {
        $profile = MemberProfile::factory()->create(['phone' => '+447700900123']);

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

    public function test_public_pages_are_noindexed_outside_production(): void
    {
        $this->get('/')->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_public_pages_publish_favicon_manifest_and_social_metadata(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<link rel="icon" href="'.asset('favicon.ico').'" sizes="any">', false)
            ->assertSee('<link rel="manifest" href="'.asset('site.webmanifest').'">', false)
            ->assertSee('<link rel="apple-touch-icon" href="'.asset('apple-touch-icon.png').'">', false)
            ->assertSee('<link rel="canonical" href="'.url('/').'">', false)
            ->assertSee('<meta property="og:image" content="'.asset('images/og-default.jpg').'">', false)
            ->assertSee('<meta property="og:image:width" content="1600">', false)
            ->assertSee('<meta property="og:image:height" content="846">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);

        $this->assertFileExists(public_path('favicon.ico'));
        $this->assertFileExists(public_path('apple-touch-icon.png'));
        $this->assertFileExists(public_path('site.webmanifest'));
        $this->assertFileExists(public_path('images/og-default.jpg'));

        $this->assertSame([1600, 846, IMAGETYPE_JPEG], array_slice(getimagesize(public_path('images/og-default.jpg')), 0, 3));
        $this->assertSame([180, 180, IMAGETYPE_PNG], array_slice(getimagesize(public_path('apple-touch-icon.png')), 0, 3));

        $manifest = json_decode(file_get_contents(public_path('site.webmanifest')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('/favicon.ico', $manifest['icons'][0]['src']);
        $this->assertSame('16x16 32x32 48x48 64x64 128x128', $manifest['icons'][0]['sizes']);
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
