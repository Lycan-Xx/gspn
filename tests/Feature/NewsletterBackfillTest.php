<?php

namespace Tests\Feature;

use App\Enums\ConsentType;
use App\Enums\ContactStatus;
use App\Filament\Resources\Campaigns\Schemas\CampaignForm;
use App\Models\Contact;
use App\Models\MemberProfile;
use App\Support\Resend\ResendGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakeResendGateway;
use Tests\TestCase;

class NewsletterBackfillTest extends TestCase
{
    use RefreshDatabase;

    private FakeResendGateway $resend;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resend = new FakeResendGateway;
        $this->app->instance(ResendGateway::class, $this->resend);
        config([
            'gspn.resend.segments.invitees' => 'seg_invitees',
            'gspn.resend.segments.members' => 'seg_members',
            'gspn.resend.segments.filtered' => 'seg_filtered',
        ]);
    }

    public function test_backfill_migration_opts_in_current_members_and_creates_or_relinks_contacts(): void
    {
        $withoutContact = MemberProfile::factory()->create(['newsletter_opt_in' => false]);
        $withImportedContact = MemberProfile::factory()->create(['newsletter_opt_in' => false]);
        $importedContact = Contact::factory()->create([
            'email' => $withImportedContact->user->email,
            'status' => ContactStatus::Imported,
            'user_id' => null,
            'resend_contact_id' => 'old_resend_id',
        ]);
        $deleting = MemberProfile::factory()->create([
            'newsletter_opt_in' => false,
            'deletion_requested_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_12_20_000002_backfill_member_newsletter_contacts.php');
        $migration->up();

        $withoutContact->refresh();
        $this->assertTrue($withoutContact->newsletter_opt_in);
        $this->assertTrue((bool) $withoutContact->user->consents()
            ->where('type', ConsentType::Newsletter->value)
            ->value('granted'));
        $newContact = Contact::where('email', $withoutContact->user->email)->firstOrFail();
        $this->assertSame(ContactStatus::Registered, $newContact->status);
        $this->assertSame($withoutContact->user_id, $newContact->user_id);
        $this->assertNotNull($newContact->registered_at);

        $withImportedContact->refresh();
        $importedContact->refresh();
        $this->assertTrue($withImportedContact->newsletter_opt_in);
        $this->assertSame(ContactStatus::Registered, $importedContact->status);
        $this->assertSame($withImportedContact->user_id, $importedContact->user_id);
        $this->assertNull($importedContact->resend_contact_id);

        $deleting->refresh();
        $this->assertFalse($deleting->newsletter_opt_in);
        $this->assertNull(Contact::where('email', $deleting->user->email)->first());
        $this->assertSame(0, $deleting->user->consents()->where('type', ConsentType::Newsletter->value)->count());
    }

    public function test_backfill_command_opts_in_members_and_syncs_their_contacts_to_resend(): void
    {
        $newMember = MemberProfile::factory()->create(['newsletter_opt_in' => false]);
        $existingMember = MemberProfile::factory()->create(['newsletter_opt_in' => true]);
        $existingContact = Contact::factory()->create([
            'email' => $existingMember->user->email,
            'status' => ContactStatus::Registered,
            'user_id' => $existingMember->user_id,
            'resend_contact_id' => null,
            'registered_at' => now(),
        ]);
        $alreadySynced = MemberProfile::factory()->create(['newsletter_opt_in' => true]);
        $syncedContact = Contact::factory()->create([
            'email' => $alreadySynced->user->email,
            'status' => ContactStatus::Registered,
            'user_id' => $alreadySynced->user_id,
            'resend_contact_id' => 'already_synced',
            'registered_at' => now(),
        ]);
        $deleting = MemberProfile::factory()->create([
            'newsletter_opt_in' => false,
            'deletion_requested_at' => now(),
        ]);

        $this->artisan('newsletter:backfill')->assertSuccessful();

        $newMember->refresh();
        $this->assertTrue($newMember->newsletter_opt_in);
        $this->assertTrue((bool) $newMember->user->consents()
            ->where('type', ConsentType::Newsletter->value)
            ->value('granted'));
        $newContact = Contact::where('email', $newMember->user->email)->firstOrFail();
        $this->assertNotNull($newContact->resend_contact_id);
        $this->assertSame($newContact->resend_contact_id, $this->resend->idForEmail($newMember->user->email));

        $existingContact->refresh();
        $this->assertNotNull($existingContact->resend_contact_id);
        $this->assertEqualsCanonicalizing(
            [$newContact->resend_contact_id, $existingContact->resend_contact_id],
            $this->resend->segments['seg_members'],
        );

        $syncedContact->refresh();
        $this->assertSame('already_synced', $syncedContact->resend_contact_id);
        $this->assertSame(2, $this->resend->contactAttempts);

        $pickerOptions = CampaignForm::searchMemberOptions('');
        $this->assertArrayHasKey($newContact->id, $pickerOptions);
        $this->assertArrayHasKey($existingContact->id, $pickerOptions);
        $this->assertArrayHasKey($syncedContact->id, $pickerOptions);

        $deleting->refresh();
        $this->assertFalse($deleting->newsletter_opt_in);
        $this->assertNull(Contact::where('email', $deleting->user->email)->first());
    }
}
