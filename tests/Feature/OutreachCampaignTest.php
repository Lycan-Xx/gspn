<?php

namespace Tests\Feature;

use App\Enums\CampaignAudience;
use App\Enums\CampaignStatus;
use App\Enums\CampaignType;
use App\Enums\ContactStatus;
use App\Enums\Role;
use App\Filament\Resources\Campaigns\CampaignResource;
use App\Filament\Resources\Campaigns\Pages\EditCampaign;
use App\Filament\Resources\Campaigns\Pages\ListCampaigns;
use App\Mail\CampaignMail;
use App\Models\Campaign;
use App\Models\Contact;
use App\Models\Lga;
use App\Models\MemberProfile;
use App\Models\Sector;
use App\Models\User;
use App\Support\Outreach\AudienceResolver;
use App\Support\Outreach\CampaignHtml;
use App\Support\Outreach\CampaignTester;
use Database\Seeders\ContributionTypeSeeder;
use Database\Seeders\LgaSeeder;
use Database\Seeders\SectorSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class OutreachCampaignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([LgaSeeder::class, SectorSeeder::class, ContributionTypeSeeder::class]);
        Filament::setCurrentPanel('admin');
    }

    private function optedInMember(array $profile = [], array $user = []): MemberProfile
    {
        $member = MemberProfile::factory()->create(['newsletter_opt_in' => true] + $profile);
        Contact::factory()->create([
            'email' => $member->user->email,
            'status' => ContactStatus::Registered,
            'user_id' => $member->user_id,
            'registered_at' => now(),
        ]);

        return $member;
    }

    public function test_audience_resolution_covers_invitees_opted_in_members_and_filters(): void
    {
        Contact::factory()->count(2)->create(['status' => ContactStatus::Imported]);
        Contact::factory()->create(['status' => ContactStatus::Invited]);
        Contact::factory()->create(['status' => ContactStatus::Unsubscribed]);
        Contact::factory()->create(['status' => ContactStatus::Bounced]);

        $sector = Sector::firstOrFail();
        $otherSector = Sector::skip(1)->firstOrFail();
        $lga = Lga::firstOrFail();
        $otherLga = Lga::skip(1)->firstOrFail();

        $matching = $this->optedInMember(['country_code' => 'GB', 'lga_id' => $lga->id]);
        $matching->sectors()->attach($sector->id, ['is_primary' => true]);

        $wrongSector = $this->optedInMember(['country_code' => 'GB', 'lga_id' => $lga->id]);
        $wrongSector->sectors()->attach($otherSector->id, ['is_primary' => true]);

        $this->optedInMember(['country_code' => 'US', 'lga_id' => $lga->id]);
        $this->optedInMember(['country_code' => 'GB', 'lga_id' => $otherLga->id]);

        // A member who has not opted in is not part of any newsletter audience.
        $notOptedIn = MemberProfile::factory()->create(['newsletter_opt_in' => false]);
        Contact::factory()->create([
            'email' => $notOptedIn->user->email,
            'status' => ContactStatus::Registered,
            'user_id' => $notOptedIn->user_id,
        ]);

        $resolver = app(AudienceResolver::class);

        $this->assertSame(3, $resolver->count(CampaignType::Invitation, CampaignAudience::Invitees));
        $this->assertSame(4, $resolver->count(CampaignType::Newsletter, CampaignAudience::Members));
        $this->assertSame(1, $resolver->count(CampaignType::Newsletter, CampaignAudience::Filtered, [
            'sectors' => [$sector->id],
            'countries' => ['gb'],
            'lgas' => [$lga->id],
        ]));
        $this->assertSame(2, $resolver->count(CampaignType::Newsletter, CampaignAudience::Filtered, [
            'countries' => ['GB'],
            'lgas' => [$lga->id],
        ]));
        $this->assertSame(4, $resolver->count(CampaignType::Newsletter, CampaignAudience::Filtered, []));
    }

    public function test_rendered_campaign_html_wraps_the_body_and_unsubscribe_link(): void
    {
        $campaign = Campaign::factory()->create([
            'subject' => 'Winter update',
            'preview_text' => 'News from the network',
            'body_html' => '<p>Hello <strong>everyone</strong></p>',
        ]);

        $html = app(CampaignHtml::class)->render($campaign);

        $this->assertStringContainsString('<p>Hello <strong>everyone</strong></p>', $html);
        $this->assertStringContainsString('{{{RESEND_UNSUBSCRIBE_URL}}}', $html);
        $this->assertStringContainsString(config('gspn.name'), $html);
        $this->assertStringContainsString('News from the network', $html);

        $testHtml = app(CampaignHtml::class)->render($campaign, CampaignHtml::testUnsubscribeUrl());
        $this->assertStringContainsString(route('account.privacy'), $testHtml);
        $this->assertStringNotContainsString('{{{RESEND_UNSUBSCRIBE_URL}}}', $testHtml);
    }

    public function test_invitation_html_includes_a_register_link(): void
    {
        $campaign = Campaign::factory()->invitation()->create(['body_html' => '<p>You are invited.</p>']);

        $html = app(CampaignHtml::class)->render($campaign);

        $this->assertStringContainsString(url('/register'), $html);
        $this->assertStringContainsString('Join the network', $html);
    }

    public function test_test_send_uses_laravel_mail_with_the_rendered_html_and_placeholder_link(): void
    {
        Mail::fake();
        config(['gspn.admin_inbox' => 'replies@example.com']);
        $campaign = Campaign::factory()->create(['subject' => 'Spring news']);

        app(CampaignTester::class)->send($campaign, 'admin@example.com');

        Mail::assertSent(CampaignMail::class, function (CampaignMail $mail): bool {
            $html = $mail->render();

            return $mail->hasTo('admin@example.com')
                && $mail->hasReplyTo('replies@example.com')
                && $mail->subject === '[Test] Spring news'
                && str_contains($html, route('account.privacy'))
                && str_contains($html, '<p>');
        });
    }

    public function test_admin_can_list_view_and_open_create_campaign_page(): void
    {
        $admin = User::factory()->admin()->create();
        $campaign = Campaign::factory()->create(['subject' => 'Welcome letter', 'created_by' => $admin->id]);

        $this->actingAs($admin)->get(CampaignResource::getUrl('index'))
            ->assertOk()
            ->assertSee('Welcome letter');

        $this->actingAs($admin)->get(CampaignResource::getUrl('view', ['record' => $campaign]))
            ->assertOk()
            ->assertSee('Welcome letter')
            ->assertSee('Draft');

        $this->actingAs($admin)->get(CampaignResource::getUrl('create'))
            ->assertOk()
            ->assertSee('Send to');

        Livewire::actingAs($admin)->test(ListCampaigns::class)
            ->assertCanSeeTableRecords([$campaign]);
    }

    public function test_sent_campaigns_cannot_be_edited(): void
    {
        $admin = User::factory()->admin()->create();
        $sent = Campaign::factory()->create(['status' => CampaignStatus::Sent, 'sent_at' => now()]);
        $draft = Campaign::factory()->create(['status' => CampaignStatus::Draft]);

        $this->actingAs($admin)->get(CampaignResource::getUrl('edit', ['record' => $draft]))->assertOk();
        $this->actingAs($admin)->get(CampaignResource::getUrl('edit', ['record' => $sent]))->assertForbidden();

        Livewire::actingAs($admin)->test(EditCampaign::class, ['record' => $draft->getRouteKey()])->assertOk();
    }

    public function test_campaign_members_are_only_admins(): void
    {
        $member = User::factory()->create(['role' => Role::Member]);
        $this->actingAs($member)->get(CampaignResource::getUrl('index'))->assertForbidden();
    }
}
