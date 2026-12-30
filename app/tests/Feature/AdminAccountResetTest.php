<?php

namespace Tests\Feature;

use App\Mail\PortalPasswordResetMail;
use App\Models\Institution;
use App\Models\InstitutionPic;
use App\Models\Partner;
use App\Models\PortalPasswordReset;
use App\Models\User;
use App\Services\PortalAuthService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AdminAccountResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_set_password_for_partner_and_pic(): void
    {
        $service = app(PortalAuthService::class);
        $inst = Institution::create(['name' => 'Bank Reset Test']);

        $partner = Partner::create([
            'category' => 'asesi',
            'nia' => 'NIA-ADM-01',
            'name' => 'Partner Admin Reset',
            'email' => 'partner.adm@example.test',
            'institution_id' => $inst->id,
            'password' => null,
            'must_reset_password' => true,
            'remember_token' => 'old-partner-token',
            'is_active' => true,
        ]);

        $pic = InstitutionPic::create([
            'institution_id' => $inst->id,
            'name' => 'PIC Admin Reset',
            'email' => 'pic.adm@example.test',
            'password' => null,
            'must_reset_password' => true,
            'remember_token' => 'old-pic-token',
            'is_active' => true,
        ]);

        $openPartnerToken = PortalPasswordReset::create([
            'account_type' => 'partner',
            'account_id' => $partner->id,
            'email' => $partner->email,
            'token_hash' => hash('sha256', 'open-partner'),
            'expires_at' => now()->addHour(),
            'created_at' => now(),
        ]);

        $openPicToken = PortalPasswordReset::create([
            'account_type' => 'pic',
            'account_id' => $pic->id,
            'email' => $pic->email,
            'token_hash' => hash('sha256', 'open-pic'),
            'expires_at' => now()->addHour(),
            'created_at' => now(),
        ]);

        $service->adminSetPassword($partner, 'AdminSetPartner2026!', false);
        $service->adminSetPassword($pic, 'AdminSetPic2026!', false);

        $partner->refresh();
        $pic->refresh();

        $this->assertFalse($partner->must_reset_password);
        $this->assertNull($partner->remember_token);
        $this->assertTrue(Hash::check('AdminSetPartner2026!', $partner->password));
        $this->assertNotNull($openPartnerToken->fresh()->used_at);

        $this->assertFalse($pic->must_reset_password);
        $this->assertNull($pic->remember_token);
        $this->assertTrue(Hash::check('AdminSetPic2026!', $pic->password));
        $this->assertNotNull($openPicToken->fresh()->used_at);

        // Partner can log in immediately
        $this->post('/portal/login', [
            'account_type' => 'partner',
            'identifier' => 'NIA-ADM-01',
            'password' => 'AdminSetPartner2026!',
        ])->assertRedirect('/portal/peserta');
        $this->assertAuthenticatedAs($partner, 'partner');

        $this->post('/portal/logout');

        // PIC can log in immediately
        $this->post('/portal/login', [
            'account_type' => 'pic',
            'identifier' => 'pic.adm@example.test',
            'password' => 'AdminSetPic2026!',
        ])->assertRedirect('/portal/pic');
        $this->assertAuthenticatedAs($pic, 'pic');

        // Optional requireResetOnNextLogin = true
        $service->adminSetPassword($partner, 'TempPartner2026!', true);
        $partner->refresh();
        $this->assertTrue($partner->must_reset_password);
        $this->assertTrue(Hash::check('TempPartner2026!', $partner->password));
    }

    public function test_force_password_reset_clears_password_and_kicks_active_portal_session(): void
    {
        $service = app(PortalAuthService::class);
        $inst = Institution::create(['name' => 'Bank Force Reset']);

        $partner = Partner::create([
            'category' => 'asesi',
            'nia' => 'NIA-FRC-01',
            'name' => 'Partner Force Reset',
            'email' => 'partner.force@example.test',
            'institution_id' => $inst->id,
            'password' => Hash::make('OldPass2026!'),
            'must_reset_password' => false,
            'remember_token' => 'partner-remember',
            'is_active' => true,
        ]);

        $pic = InstitutionPic::create([
            'institution_id' => $inst->id,
            'name' => 'PIC Force Reset',
            'email' => 'pic.force@example.test',
            'password' => Hash::make('OldPicPass2026!'),
            'must_reset_password' => false,
            'remember_token' => 'pic-remember',
            'is_active' => true,
        ]);

        $openToken = PortalPasswordReset::create([
            'account_type' => 'partner',
            'account_id' => $partner->id,
            'email' => $partner->email,
            'token_hash' => hash('sha256', 'open-force-partner'),
            'expires_at' => now()->addHour(),
            'created_at' => now(),
        ]);

        // Simulate logged-in partner, then admin forces reset
        $this->actingAs($partner, 'partner');
        $service->forcePasswordReset($partner);

        $partner->refresh();
        $this->assertNull($partner->password);
        $this->assertTrue($partner->must_reset_password);
        $this->assertNull($partner->remember_token);
        $this->assertNotNull($openToken->fresh()->used_at);

        $this->get('/portal/peserta')->assertRedirect('/portal/activate');
        $this->assertGuest('partner');

        // Simulate logged-in PIC, then admin forces reset
        $this->actingAs($pic, 'pic');
        $service->forcePasswordReset($pic);

        $pic->refresh();
        $this->assertNull($pic->password);
        $this->assertTrue($pic->must_reset_password);
        $this->assertNull($pic->remember_token);

        $this->get('/portal/pic')->assertRedirect('/portal/activate');
        $this->assertGuest('pic');
    }

    public function test_issue_activation_link_for_account_emails_hashed_token_and_rejects_blank_email(): void
    {
        Mail::fake();
        $service = app(PortalAuthService::class);
        $inst = Institution::create(['name' => 'Bank Link']);

        $partnerNoEmail = Partner::create([
            'category' => 'asesi',
            'name' => 'No Email Partner',
            'email' => null,
            'password' => null,
            'must_reset_password' => true,
            'is_active' => true,
        ]);

        $thrown = false;
        try {
            $service->issueActivationLinkForAccount($partnerNoEmail);
        } catch (ValidationException $e) {
            $thrown = true;
            $this->assertArrayHasKey('email', $e->errors());
        }
        $this->assertTrue($thrown);
        Mail::assertNothingSent();

        $pic = InstitutionPic::create([
            'institution_id' => $inst->id,
            'name' => 'PIC With Email',
            'email' => 'pic.link@example.test',
            'password' => null,
            'must_reset_password' => true,
            'is_active' => true,
        ]);

        $url = $service->issueActivationLinkForAccount($pic);
        Mail::assertSent(PortalPasswordResetMail::class, 1);

        $rawToken = Str::afterLast($url, '/');
        $stored = PortalPasswordReset::query()
            ->where('account_type', 'pic')
            ->where('account_id', $pic->id)
            ->firstOrFail();

        $this->assertNotSame($rawToken, $stored->token_hash);
        $this->assertSame(hash('sha256', $rawToken), $stored->token_hash);

        $this->get($url)->assertOk();
        $this->post('/portal/reset-password', [
            'token' => $rawToken,
            'password' => 'ActivatedViaAdmin2026!',
            'password_confirmation' => 'ActivatedViaAdmin2026!',
        ])->assertRedirect('/portal/login');

        $pic->refresh();
        $this->assertFalse($pic->must_reset_password);
        $this->assertTrue(Hash::check('ActivatedViaAdmin2026!', $pic->password));
    }

    public function test_authenticated_admin_can_access_account_reset_and_user_pages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@lspp.local')->firstOrFail();

        $inst = Institution::create(['name' => 'Inst Admin Smoke']);
        $partner = Partner::create(['category' => 'asesi', 'name' => 'Partner Admin Smoke', 'institution_id' => $inst->id]);
        $pic = InstitutionPic::create(['institution_id' => $inst->id, 'name' => 'PIC Admin Smoke', 'email' => 'pic.smoke@example.test']);

        $this->actingAs($admin);

        foreach ([
            '/admin/institution-pics',
            "/admin/institution-pics/{$pic->id}/edit",
            '/admin/users',
            '/admin/users/create',
            "/admin/users/{$admin->id}/edit",
            "/admin/partners/{$partner->id}/edit",
            "/admin/institutions/{$inst->id}/edit",
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
