<?php

namespace Tests\Feature;

use App\Enums\CampaignAudience;
use App\Enums\CampaignStatus;
use App\Enums\ContactStatus;
use App\Enums\Role;
use App\Filament\Resources\Campaigns\Pages\ViewCampaign;
use App\Jobs\SendCampaign;
use App\Models\Campaign;
use App\Models\Contact;
use App\Models\MemberProfile;
use App\Models\Sector;
use App\Models\User;
use App\Support\Outreach\AudienceResolver;
use App\Support\Outreach\CampaignHtml;
use App\Support\Outreach\ContactSync;
use App\Support\Resend\ResendGateway;
use App\Support\Resend\ResendSegments;
use Database\Seeders\ContributionTypeSeeder;
use Database\Seeders\LgaSeeder;
use Database\Seeders\SectorSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Fakes\FakeResendGateway;
use Tests\TestCase;

class OutreachSendTest extends TestCase
{
    use RefreshDatabase;

    private FakeResendGateway $resend;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([LgaSeeder::class, SectorSeeder::class, ContributionTypeSeeder::class]);
        $this->resend = new FakeResendGateway;
        $this->app->instance(ResendGateway::class, $this->resend);
        config([
            'gspn.resend.segments.invitees' => 'seg_invitees',
            'gspn.resend.segments.members' => 'seg_members',
            'gspn.resend.segments.filtered' => 'seg_filtered',
        ]);
    }

    private function optedInMember(array $profile = []): MemberProfile
    {
        return MemberProfile::factory()->create(['newsletter_opt_in' => true] + $profile);
    }

    private function runJob(Campaign $campaign): void
    {
        (new SendCampaign($campaign->id))->handle(
            app(ResendGateway::class),
            app(ResendSegments::class),
            app(CampaignHtml::class),
            app(AudienceResolver::class),
            app(ContactSync::class),
        );
    }

    public function test_sending_a_member_newsletter_creates_a_resend_broadcast_and_marks_it_sent(): void
    {
        $member = $this->optedInMember();
        $campaign = Campaign::factory()->create([
            'subject' => 'Autumn news',
            'preview_text' => 'What happened this season',
            'body_html' => '<p>Hello members</p>',
        ]);

        $this->assertSame(0, Contact::count());

        $this->runJob($campaign);

        $campaign->refresh();
        $this->assertSame(CampaignStatus::Sent, $campaign->status);
        $this->assertSame(1, $campaign->recipient_count);
        $this->assertSame('broadcast_1', $campaign->resend_broadcast_id);
        $this->assertSame('seg_members', $campaign->resend_segment_id);
        $this->assertNotNull($campaign->sent_at);
        $this->assertNull($campaign->error_message);

        $contact = Contact::where('email', $member->user->email)->firstOrFail();
        $this->assertNotNull($contact->resend_contact_id);
        $this->assertContains($contact->resend_contact_id, $this->resend->segments['seg_members']);

        $this->assertCount(1, $this->resend->broadcasts);
        $params = $this->resend->broadcasts[0];
        $this->assertSame('seg_members', $params['segment_id']);
        $this->assertSame('Network <hello@example.org>', $params['from']);
        $this->assertSame('inbox@example.org', $params['reply_to']);
        $this->assertSame('Autumn news', $params['subject']);
        $this->assertSame('What happened this season', $params['preview_text']);
        $this->assertTrue($params['send']);
        $this->assertArrayNotHasKey('scheduled_at', $params);
        $this->assertStringContainsString('<p>Hello members</p>', $params['html']);
        $this->assertStringContainsString('{{{RESEND_UNSUBSCRIBE_URL}}}', $params['html']);
    }

    public function test_filtered_campaigns_clear_and_refill_the_single_filtered_segment(): void
    {
        $gbMember = $this->optedInMember(['country_code' => 'GB']);
        $gbMember->sectors()->attach(Sector::firstOrFail()->id, ['is_primary' => true]);
        $usMember = $this->optedInMember(['country_code' => 'US']);
        $staleId = $this->resend->ensureContact('stale@example.com');
        $this->resend->addToSegment($staleId, 'seg_filtered');

        $campaign = Campaign::factory()->filtered(['countries' => ['GB']])->create(['subject' => 'UK meetup']);
        $this->runJob($campaign);

        $this->assertSame(CampaignStatus::Sent, $campaign->fresh()->status);
        $this->assertSame(1, $campaign->fresh()->recipient_count);

        $gbContact = Contact::where('email', $gbMember->user->email)->firstOrFail();
        $this->assertNotNull($gbContact->resend_contact_id);
        $this->assertSame([$gbContact->resend_contact_id], $this->resend->segments['seg_filtered']);
        $this->assertNull(Contact::where('email', $usMember->user->email)->first());

        $this->assertSame('seg_filtered', $this->resend->broadcasts[0]['segment_id']);
        $this->assertSame(1, $campaign->fresh()->recipient_count);

        // A second filtered send reuses the segment, replacing last time's recipients.
        $second = Campaign::factory()->filtered(['countries' => ['US']])->create(['subject' => 'US meetup']);
        $this->runJob($second);

        $usContact = Contact::where('email', $usMember->user->email)->firstOrFail();
        $this->assertNotNull($usContact->resend_contact_id);
        $this->assertSame([$usContact->resend_contact_id], $this->resend->segments['seg_filtered']);
        $this->assertSame(1, $second->fresh()->recipient_count);
    }

    public function test_selected_member_campaigns_clear_and_refill_the_shared_filtered_segment(): void
    {
        $first = $this->optedInMember();
        $second = $this->optedInMember();
        $unselected = $this->optedInMember();
        $optedOut = MemberProfile::factory()->create(['newsletter_opt_in' => false]);
        $suppressed = $this->optedInMember();
        Contact::factory()->create([
            'email' => $suppressed->user->email,
            'status' => ContactStatus::Unsubscribed,
            'user_id' => $suppressed->user_id,
            'registered_at' => now(),
        ]);

        $staleId = $this->resend->ensureContact('stale@example.com');
        $this->resend->addToSegment($staleId, 'seg_filtered');

        $campaign = Campaign::factory()->create([
            'subject' => 'Hand-picked members',
            'audience' => CampaignAudience::Selected,
            'filters' => [
                'member_ids' => [$first->id, $second->id, $optedOut->id, $suppressed->id],
            ],
        ]);

        $this->runJob($campaign);

        $campaign->refresh();
        $firstContact = Contact::where('email', $first->user->email)->firstOrFail();
        $secondContact = Contact::where('email', $second->user->email)->firstOrFail();

        $this->assertSame(CampaignStatus::Sent, $campaign->status);
        $this->assertSame(2, $campaign->recipient_count);
        $this->assertSame('seg_filtered', $campaign->resend_segment_id);
        $this->assertSame('seg_filtered', $this->resend->broadcasts[0]['segment_id']);
        $this->assertNotNull($firstContact->resend_contact_id);
        $this->assertNotNull($secondContact->resend_contact_id);
        $this->assertNull(Contact::where('email', $unselected->user->email)->first());
        $this->assertNull(Contact::where('email', $optedOut->user->email)->first());
        $this->assertEqualsCanonicalizing(
            [$firstContact->resend_contact_id, $secondContact->resend_contact_id],
            $this->resend->segments['seg_filtered'],
        );
        $this->assertNotContains($staleId, $this->resend->segments['seg_filtered']);
        $this->assertNotContains($suppressed->user->email, array_column($this->resend->contacts, 'email'));
    }

    public function test_scheduling_a_campaign_passes_scheduled_at_to_resend(): void
    {
        $this->optedInMember();
        $when = now()->addHours(2)->startOfSecond();
        $campaign = Campaign::factory()->create(['scheduled_at' => $when]);

        $this->runJob($campaign);

        $campaign->refresh();
        $this->assertSame(CampaignStatus::Scheduled, $campaign->status);
        $this->assertNull($campaign->sent_at);
        $this->assertNotNull($campaign->resend_broadcast_id);

        $params = $this->resend->broadcasts[0];
        $this->assertTrue($params['send']);
        $this->assertSame($when->toIso8601String(), $params['scheduled_at']);
    }

    public function test_a_failed_send_records_the_error_and_can_be_retried(): void
    {
        $this->optedInMember();
        $campaign = Campaign::factory()->create();
        $this->resend->failBroadcasts = true;

        $this->runJob($campaign);

        $campaign->refresh();
        $this->assertSame(CampaignStatus::Failed, $campaign->status);
        $this->assertStringContainsString('Resend is down', (string) $campaign->error_message);
        $this->assertNull($campaign->resend_broadcast_id);

        $this->resend->failBroadcasts = false;
        $this->runJob($campaign);

        $campaign->refresh();
        $this->assertSame(CampaignStatus::Sent, $campaign->status);
        $this->assertNull($campaign->error_message);
        $this->assertSame('broadcast_1', $campaign->resend_broadcast_id);
    }

    public function test_sending_is_refused_while_resend_is_not_switched_on(): void
    {
        $this->optedInMember();
        $campaign = Campaign::factory()->create();
        $this->resend->sendingEnabled = false;

        $this->runJob($campaign);

        $campaign->refresh();
        $this->assertSame(CampaignStatus::Failed, $campaign->status);
        $this->assertStringContainsString('Sending is not switched on yet', (string) $campaign->error_message);
        $this->assertSame([], $this->resend->broadcasts);
    }

    public function test_a_campaign_with_no_recipients_fails_with_a_clear_message(): void
    {
        $campaign = Campaign::factory()->create();

        $this->runJob($campaign);

        $campaign->refresh();
        $this->assertSame(CampaignStatus::Failed, $campaign->status);
        $this->assertStringContainsString('nobody to send', (string) $campaign->error_message);
        $this->assertSame([], $this->resend->broadcasts);
    }

    public function test_send_actions_are_disabled_until_sending_is_switched_on(): void
    {
        Filament::setCurrentPanel('admin');
        $admin = User::factory()->admin()->create(['role' => Role::Admin]);
        $campaign = Campaign::factory()->create();
        $this->resend->sendingEnabled = false;

        Livewire::actingAs($admin)
            ->test(ViewCampaign::class, ['record' => $campaign->getRouteKey()])
            ->assertActionDisabled('sendNow')
            ->assertActionDisabled('schedule')
            ->assertActionEnabled('sendTest');
    }
}
