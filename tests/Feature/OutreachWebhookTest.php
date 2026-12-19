<?php

namespace Tests\Feature;

use App\Enums\ConsentType;
use App\Enums\ContactStatus;
use App\Models\Consent;
use App\Models\Contact;
use App\Models\MemberProfile;
use App\Models\ResendEvent;
use App\Models\User;
use App\Support\Resend\ResendGateway;
use Database\Seeders\ContributionTypeSeeder;
use Database\Seeders\LgaSeeder;
use Database\Seeders\SectorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Fakes\FakeResendGateway;
use Tests\TestCase;

class OutreachWebhookTest extends TestCase
{
    use RefreshDatabase;

    private FakeResendGateway $resend;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([LgaSeeder::class, SectorSeeder::class, ContributionTypeSeeder::class]);
        $this->resend = new FakeResendGateway;
        $this->app->instance(ResendGateway::class, $this->resend);
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function webhook(array $event, string $signature = 'valid', string $id = 'evt_1'): TestResponse
    {
        return $this->postJson(route('webhooks.resend'), $event, [
            'svix-id' => $id,
            'svix-signature' => $signature,
        ]);
    }

    /**
     * @return array{0: User, 1: MemberProfile, 2: Contact}
     */
    private function optedInMember(): array
    {
        $profile = MemberProfile::factory()->create(['newsletter_opt_in' => true]);
        $user = $profile->user;
        $contact = Contact::factory()->create([
            'email' => $user->email,
            'status' => ContactStatus::Registered,
            'user_id' => $user->id,
            'registered_at' => now(),
        ]);

        return [$user, $profile, $contact];
    }

    public function test_a_contact_unsubscribe_webhook_suppresses_the_contact_and_withdraws_member_consent(): void
    {
        [$user, $profile, $contact] = $this->optedInMember();

        $this->webhook([
            'type' => 'contact.updated',
            'created_at' => now()->toIso8601String(),
            'data' => [
                'id' => 'contact_99',
                'email' => mb_strtoupper($user->email),
                'unsubscribed' => true,
            ],
        ])->assertOk()->assertJson(['received' => true]);

        $contact->refresh();
        $this->assertSame(ContactStatus::Unsubscribed, $contact->status);
        $this->assertNotNull($contact->unsubscribed_at);
        $this->assertSame('contact_99', $contact->resend_contact_id);
        $this->assertFalse($profile->fresh()->newsletter_opt_in);

        $consent = Consent::where('user_id', $user->id)->where('type', ConsentType::Newsletter)->latest('id')->firstOrFail();
        $this->assertFalse($consent->granted);

        $stored = ResendEvent::where('resend_event_id', 'evt_1')->firstOrFail();
        $this->assertSame('contact.updated', $stored->type);
        $this->assertNotNull($stored->processed_at);
    }

    public function test_a_repeated_webhook_is_stored_once_and_not_processed_again(): void
    {
        [, $profile, $contact] = $this->optedInMember();
        $event = [
            'type' => 'contact.updated',
            'data' => ['id' => 'contact_1', 'email' => $contact->email, 'unsubscribed' => true],
        ];

        $this->webhook($event, 'valid', 'evt_same')->assertOk();
        $this->assertFalse($profile->fresh()->newsletter_opt_in);
        $consentCount = Consent::where('type', ConsentType::Newsletter)->count();

        // The member opted back in, but Resend's retry of the same event must not undo it.
        $profile->refresh()->update(['newsletter_opt_in' => true]);
        $contact->refresh()->update(['status' => ContactStatus::Registered, 'unsubscribed_at' => null]);

        $this->webhook($event, 'valid', 'evt_same')->assertOk();

        $this->assertSame(1, ResendEvent::count());
        $this->assertTrue($profile->fresh()->newsletter_opt_in);
        $this->assertSame(ContactStatus::Registered, $contact->fresh()->status);
        $this->assertSame($consentCount, Consent::where('type', ConsentType::Newsletter)->count());
    }

    public function test_a_webhook_with_a_bad_signature_is_rejected_without_changes(): void
    {
        [, $profile, $contact] = $this->optedInMember();

        $this->webhook([
            'type' => 'contact.updated',
            'data' => ['email' => $contact->email, 'unsubscribed' => true],
        ], 'forged')->assertStatus(400);

        $this->assertSame(ContactStatus::Registered, $contact->fresh()->status);
        $this->assertTrue($profile->fresh()->newsletter_opt_in);
        $this->assertSame(0, ResendEvent::count());
    }

    public function test_a_permanent_bounce_marks_the_contact_bounced_and_withdraws_consent(): void
    {
        [$user, $profile, $contact] = $this->optedInMember();

        $this->webhook([
            'type' => 'email.bounced',
            'data' => [
                'to' => [mb_strtoupper($contact->email)],
                'bounce' => ['type' => 'Permanent', 'subType' => 'General', 'message' => 'Mailbox does not exist'],
            ],
        ])->assertOk();

        $contact->refresh();
        $this->assertSame(ContactStatus::Bounced, $contact->status);
        $this->assertFalse($profile->fresh()->newsletter_opt_in);
        $this->assertDatabaseHas('consents', ['user_id' => $user->id, 'type' => ConsentType::Newsletter->value, 'granted' => false]);
    }

    public function test_a_temporary_bounce_is_ignored(): void
    {
        [, $profile, $contact] = $this->optedInMember();

        $this->webhook([
            'type' => 'email.bounced',
            'data' => [
                'to' => [$contact->email],
                'bounce' => ['type' => 'Temporary', 'message' => 'Mailbox full'],
            ],
        ])->assertOk();

        $this->assertSame(ContactStatus::Registered, $contact->fresh()->status);
        $this->assertTrue($profile->fresh()->newsletter_opt_in);
    }

    public function test_a_spam_complaint_marks_the_contact_complained_and_withdraws_consent(): void
    {
        [, $profile, $contact] = $this->optedInMember();

        $this->webhook([
            'type' => 'email.complained',
            'data' => ['to' => [$contact->email]],
        ])->assertOk();

        $this->assertSame(ContactStatus::Complained, $contact->fresh()->status);
        $this->assertFalse($profile->fresh()->newsletter_opt_in);
    }

    public function test_a_suppression_added_event_maps_the_origin_to_a_contact_status(): void
    {
        [, $profile, $contact] = $this->optedInMember();

        $this->webhook([
            'type' => 'suppression.added',
            'data' => ['email' => $contact->email, 'origin' => 'bounce'],
        ])->assertOk();

        $this->assertSame(ContactStatus::Bounced, $contact->fresh()->status);
        $this->assertFalse($profile->fresh()->newsletter_opt_in);
    }

    public function test_re_subscribing_in_resend_restores_a_member_who_is_still_opted_in(): void
    {
        [$user, $profile, $contact] = $this->optedInMember();
        $profile->update(['newsletter_opt_in' => true]);
        $contact->update([
            'status' => ContactStatus::Unsubscribed,
            'unsubscribed_at' => now()->subDay(),
        ]);

        $this->webhook([
            'type' => 'contact.updated',
            'data' => ['email' => $user->email, 'unsubscribed' => false],
        ])->assertOk();

        $contact->refresh();
        $this->assertSame(ContactStatus::Registered, $contact->status);
        $this->assertNull($contact->unsubscribed_at);
    }

    public function test_nightly_reconcile_marks_unsubscribed_resend_contacts_and_links_ids(): void
    {
        [$user, $profile, $contact] = $this->optedInMember();
        $remoteMemberId = $this->resend->ensureContact($user->email);
        $this->resend->setContactUnsubscribed($remoteMemberId, true);

        $imported = Contact::factory()->create([
            'email' => 'new.invitee@example.com',
            'status' => ContactStatus::Imported,
        ]);
        $remoteImportedId = $this->resend->ensureContact($imported->email);

        $this->artisan('newsletter:reconcile')
            ->expectsOutputToContain('Checked 2 Resend contacts; marked 1 as unsubscribed.')
            ->assertSuccessful();

        $contact->refresh();
        $this->assertSame(ContactStatus::Unsubscribed, $contact->status);
        $this->assertNotNull($contact->unsubscribed_at);
        $this->assertSame($remoteMemberId, $contact->resend_contact_id);
        $this->assertFalse($profile->fresh()->newsletter_opt_in);
        $this->assertDatabaseHas('consents', [
            'user_id' => $user->id,
            'type' => ConsentType::Newsletter->value,
            'granted' => false,
        ]);

        $imported->refresh();
        $this->assertSame(ContactStatus::Imported, $imported->status);
        $this->assertSame($remoteImportedId, $imported->resend_contact_id);
    }

    public function test_nightly_reconcile_skips_resend_while_not_configured(): void
    {
        $this->resend->configured = false;

        $this->artisan('newsletter:reconcile')
            ->expectsOutputToContain('RESEND_API_KEY is not set')
            ->assertSuccessful();
    }
}
