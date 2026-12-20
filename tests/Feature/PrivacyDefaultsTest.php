<?php

namespace Tests\Feature;

use App\Enums\ConsentType;
use App\Models\Consent;
use App\Models\MemberProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrivacyDefaultsTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_members_get_all_privacy_choices_enabled_and_logged(): void
    {
        $existing = MemberProfile::factory()->justRegistered()->create([
            'contactable_by_gspn' => false,
            'newsletter_opt_in' => false,
            'share_with_partners' => false,
        ]);
        $alreadyOn = MemberProfile::factory()->justRegistered()->create([
            'contactable_by_gspn' => true,
            'newsletter_opt_in' => true,
            'share_with_partners' => true,
        ]);
        $deleting = MemberProfile::factory()->justRegistered()->create([
            'contactable_by_gspn' => false,
            'newsletter_opt_in' => false,
            'share_with_partners' => false,
            'deletion_requested_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_12_20_000001_enable_privacy_choices_by_default.php');
        $migration->up();

        $existing->refresh();
        $this->assertTrue($existing->contactable_by_gspn);
        $this->assertTrue($existing->newsletter_opt_in);
        $this->assertTrue($existing->share_with_partners);

        foreach ([ConsentType::ContactByGspn, ConsentType::Newsletter, ConsentType::ShareWithPartners] as $type) {
            $this->assertTrue((bool) Consent::where('user_id', $existing->user_id)->where('type', $type->value)->value('granted'));
        }

        $this->assertSame(0, $alreadyOn->user->consents()->count());

        $deleting->refresh();
        $this->assertFalse($deleting->contactable_by_gspn);
        $this->assertFalse($deleting->newsletter_opt_in);
        $this->assertFalse($deleting->share_with_partners);
        $this->assertSame(0, $deleting->user->consents()->count());
    }
}
