<?php

namespace Tests\Feature;

use App\Actions\DeleteMember;
use App\Actions\RegisterMember;
use App\Enums\ConsentType;
use App\Enums\ContactStatus;
use App\Enums\Role;
use App\Filament\Resources\Contacts\ContactResource;
use App\Filament\Resources\Contacts\Pages\ListContacts;
use App\Jobs\SyncContactToResend;
use App\Livewire\Account\PrivacySettings;
use App\Models\Contact;
use App\Models\Lga;
use App\Models\MemberProfile;
use App\Models\User;
use App\Support\Outreach\ContactImport;
use App\Support\Outreach\ContactSync;
use App\Support\Resend\ResendGateway;
use App\Support\Resend\ResendSegments;
use Database\Seeders\ContributionTypeSeeder;
use Database\Seeders\LgaSeeder;
use Database\Seeders\SectorSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Fakes\FakeResendGateway;
use Tests\TestCase;

class OutreachContactsTest extends TestCase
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

    private function csv(string $content, string $name = 'contacts.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    public function test_import_normalises_and_marks_existing_members_while_skipping_invalid_and_duplicate_rows(): void
    {
        $member = MemberProfile::factory()->create(['newsletter_opt_in' => false]);
        $memberEmail = $member->user->email;

        $counts = app(ContactImport::class)->import($this->csv(implode("\n", [
            'email,first_name,last_name',
            'New.Person@Example.com, Ada , Lovelace',
            'not-an-email,,',
            '',
            $memberEmail.',,',
            'new.person@example.com,,',
            'second@example.com,Bob,',
        ])));

        $this->assertSame(['imported' => 3, 'skipped' => 1, 'duplicates' => 1], $counts);

        $imported = Contact::where('email', 'new.person@example.com')->firstOrFail();
        $this->assertSame('Ada', $imported->first_name);
        $this->assertSame('Lovelace', $imported->last_name);
        $this->assertSame('contacts.csv', $imported->source);
        $this->assertSame(ContactStatus::Imported, $imported->status);
        $this->assertNull($imported->user_id);

        $linked = Contact::where('email', $memberEmail)->firstOrFail();
        $this->assertSame(ContactStatus::Registered, $linked->status);
        $this->assertSame($member->user_id, $linked->user_id);
        $this->assertNotNull($linked->registered_at);

        // Imported invitees are in the invitees segment; the member did not opt in to the newsletter.
        $this->assertSame(
            [$this->resend->idForEmail('new.person@example.com'), $this->resend->idForEmail('second@example.com')],
            $this->resend->segments['seg_invitees'],
        );
        $this->assertSame([], $this->resend->segments['seg_members']);
        $this->assertSame([], $this->resend->segments['seg_filtered']);
    }

    public function test_reimporting_an_existing_contact_skips_it_as_a_duplicate(): void
    {
        Contact::factory()->create(['email' => 'known@example.com']);
        $this->resend = new FakeResendGateway;
        $this->app->instance(ResendGateway::class, $this->resend);

        $counts = app(ContactImport::class)->import($this->csv("email\nKNOWN@example.com\nfresh@example.com\n"));

        $this->assertSame(['imported' => 1, 'skipped' => 0, 'duplicates' => 1], $counts);
        $this->assertSame(2, Contact::count());
    }

    public function test_csv_without_an_email_column_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        app(ContactImport::class)->import($this->csv("name,phone\nAda,123\n"));
    }

    public function test_registration_links_an_imported_contact_and_moves_it_to_members(): void
    {
        Notification::fake();
        $contact = Contact::factory()->create([
            'email' => 'invitee@example.com',
            'first_name' => 'Imported',
            'last_name' => 'Person',
            'status' => ContactStatus::Imported,
        ]);
        $contact->forceFill(['resend_contact_id' => $this->resend->ensureContact($contact->email)])->save();
        $this->resend->addToSegment($contact->resend_contact_id, 'seg_invitees');

        $user = app(RegisterMember::class)->handle([
            'name' => 'New Member',
            'email' => 'Invitee@Example.com',
            'password' => 'a-long-password-123',
            'lga_id' => Lga::firstOrFail()->id,
            'country_code' => 'GB',
        ]);

        $contact->refresh();
        $this->assertSame(ContactStatus::Registered, $contact->status);
        $this->assertSame($user->id, $contact->user_id);
        $this->assertNotNull($contact->registered_at);
        $this->assertSame([], $this->resend->segments['seg_invitees']);
        $this->assertSame([$contact->resend_contact_id], $this->resend->segments['seg_members']);
        $this->assertFalse($this->resend->contacts[$contact->resend_contact_id]['unsubscribed']);
    }

    public function test_changing_newsletter_consent_syncs_segment_membership_and_unsubscribe_state(): void
    {
        $profile = MemberProfile::factory()->create(['newsletter_opt_in' => false]);
        $user = $profile->user;
        $this->actingAs($user);

        // A contact created at registration.
        app(ContactSync::class)->forProfile($profile, false);
        $contact = Contact::where('email', $user->email)->firstOrFail();
        $resendId = $contact->resend_contact_id;
        $this->assertNotNull($resendId);
        $this->assertSame([], $this->resend->segments['seg_members']);

        Livewire::test(PrivacySettings::class)
            ->set('newsletter_opt_in', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue($profile->fresh()->newsletter_opt_in);
        $this->assertSame([$resendId], $this->resend->segments['seg_members']);
        $this->assertFalse($this->resend->contacts[$resendId]['unsubscribed']);
        $this->assertTrue((bool) $user->consents()->where('type', ConsentType::Newsletter->value)->value('granted'));

        Livewire::test(PrivacySettings::class)
            ->set('newsletter_opt_in', false)
            ->call('save')
            ->assertHasNoErrors();

        $contact->refresh();
        $this->assertSame(ContactStatus::Unsubscribed, $contact->status);
        $this->assertNotNull($contact->unsubscribed_at);
        $this->assertSame([], $this->resend->segments['seg_members']);
        $this->assertTrue($this->resend->contacts[$resendId]['unsubscribed']);
        $this->assertFalse((bool) $user->consents()->where('type', ConsentType::Newsletter->value)->latest('id')->value('granted'));
    }

    public function test_deleting_a_member_removes_their_contact_locally_and_in_resend(): void
    {
        $profile = MemberProfile::factory()->create();
        $user = $profile->user;

        app(ContactSync::class)->forProfile($profile, false);
        $contact = Contact::where('email', $user->email)->firstOrFail();
        $resendId = $contact->resend_contact_id;

        app(DeleteMember::class)->handle($profile);

        $this->assertNull(Contact::find($contact->id));
        $this->assertContains($resendId, $this->resend->removedContacts);
        $this->assertNull($this->resend->idForEmail($user->email));
    }

    public function test_admin_contacts_page_lists_and_filters_contacts(): void
    {
        Filament::setCurrentPanel('admin');
        $admin = User::factory()->create(['role' => Role::Admin]);
        Contact::factory()->create(['email' => 'invitee@example.com', 'status' => ContactStatus::Imported]);
        Contact::factory()->create(['email' => 'gone@example.com', 'status' => ContactStatus::Unsubscribed]);

        $this->actingAs($admin)->get(ContactResource::getUrl('index'))
            ->assertOk()
            ->assertSee('invitee@example.com')
            ->assertSee('gone@example.com');

        Livewire::actingAs($admin)
            ->test(ListContacts::class)
            ->assertCanSeeTableRecords(Contact::all())
            ->set('activeTab', 'unsubscribed')
            ->assertSee('gone@example.com')
            ->assertDontSee('invitee@example.com');
    }

    public function test_sync_is_skipped_while_resend_is_not_configured(): void
    {
        $this->resend->configured = false;

        $contact = Contact::factory()->create(['email' => 'early@example.com']);
        (new SyncContactToResend($contact->id))->handle($this->resend, app(ResendSegments::class));

        $this->assertNull($contact->fresh()->resend_contact_id);
        $this->assertSame([], $this->resend->contacts);
    }
}
