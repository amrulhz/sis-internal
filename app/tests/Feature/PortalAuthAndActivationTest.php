<?php

namespace Tests\Feature;

use App\Mail\PortalPasswordResetMail;
use App\Models\Institution;
use App\Models\InstitutionPic;
use App\Models\Partner;
use App\Models\PortalPasswordReset;
use App\Services\PortalAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PortalAuthAndActivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrated_null_password_partner_cannot_login_until_activated_via_hashed_token(): void
    {
        Mail::fake();

        $partner = Partner::create([
            'category' => 'asesi',
            'nia' => 'NIA-TEST-1',
            'name' => 'Legacy Asesi',
            'email' => 'legacy.asesi@example.test',
            'password' => null,
            'must_reset_password' => true,
            'is_active' => true,
        ]);

        // Null password / must_reset_password cannot sign in
        $this->post('/portal/login', [
            'account_type' => 'partner',
            'identifier' => 'legacy.asesi@example.test',
            'password' => 'anything123',
        ])->assertSessionHasErrors('identifier');
        $this->assertGuest('partner');

        // Unknown email gives generic non-enumerating success message and sends no mail
        $this->post('/portal/activate', [
            'account_type' => 'partner',
            'email' => 'nobody@example.test',
        ])->assertSessionHas('status');
        Mail::assertNothingSent();

        // Real email triggers activation email & stores ONLY SHA-256 hash
        $rawToken = app(PortalAuthService::class)->requestPasswordReset('partner', 'legacy.asesi@example.test');
        $this->assertNotNull($rawToken);
        Mail::assertSent(PortalPasswordResetMail::class, 1);

        $stored = PortalPasswordReset::query()->firstOrFail();
        $this->assertNotSame($rawToken, $stored->token_hash);
        $this->assertSame(hash('sha256', $rawToken), $stored->token_hash);

        // Reset password form loads cleanly
        $this->get("/portal/reset-password/{$rawToken}")->assertOk();

        // Completing reset clears must_reset_password and hashes password
        $this->post('/portal/reset-password', [
            'token' => $rawToken,
            'password' => 'NewSecurePass2026!',
            'password_confirmation' => 'NewSecurePass2026!',
        ])->assertRedirect('/portal/login');

        $partner->refresh();
        $this->assertFalse($partner->must_reset_password);
        $this->assertNotNull($partner->password);

        // Token reuse MUST be rejected
        $this->post('/portal/reset-password', [
            'token' => $rawToken,
            'password' => 'AnotherPass2026!',
            'password_confirmation' => 'AnotherPass2026!',
        ])->assertSessionHasErrors('token');

        // Login with NIA succeeds and writes PartnerLoginLog
        $this->post('/portal/login', [
            'account_type' => 'partner',
            'identifier' => 'NIA-TEST-1',
            'password' => 'NewSecurePass2026!',
        ])->assertRedirect('/portal/peserta');

        $this->assertAuthenticatedAs($partner, 'partner');
        $this->assertDatabaseHas('partner_login_logs', [
            'partner_id' => $partner->id,
            'access_type' => 'portal_peserta',
        ]);
    }

    public function test_pic_activation_and_login_flow(): void
    {
        Mail::fake();

        $inst = Institution::create(['name' => 'Bank Aktivasi']);
        $pic = InstitutionPic::create([
            'institution_id' => $inst->id,
            'name' => 'Legacy PIC',
            'email' => 'pic.legacy@example.test',
            'password' => null,
            'must_reset_password' => true,
            'is_active' => true,
        ]);

        $rawToken = app(PortalAuthService::class)->requestPasswordReset('pic', 'pic.legacy@example.test');
        $this->assertNotNull($rawToken);
        Mail::assertSent(PortalPasswordResetMail::class, 1);

        $this->post('/portal/reset-password', [
            'token' => $rawToken,
            'password' => 'PicSecurePass2026!',
            'password_confirmation' => 'PicSecurePass2026!',
        ])->assertRedirect('/portal/login');

        $this->post('/portal/login', [
            'account_type' => 'pic',
            'identifier' => 'pic.legacy@example.test',
            'password' => 'PicSecurePass2026!',
        ])->assertRedirect('/portal/pic');

        $this->assertAuthenticatedAs($pic->fresh(), 'pic');
        $this->assertDatabaseHas('partner_login_logs', [
            'pic_id' => $pic->id,
            'access_type' => 'portal_pic',
        ]);
    }
}
