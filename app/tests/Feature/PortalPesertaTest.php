<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\ActivityParticipant;
use App\Models\ActivityScheme;
use App\Models\ActivitySession;
use App\Models\AppNotification;
use App\Models\Certificate;
use App\Models\CertificationScheme;
use App\Models\ExamResult;
use App\Models\FieldOfTest;
use App\Models\Invoice;
use App\Models\Partner;
use App\Models\TestMethod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PortalPesertaTest extends TestCase
{
    use RefreshDatabase;

    public function test_peserta_workflows_and_strict_idor_isolation(): void
    {
        $fot = FieldOfTest::create(['code' => 'MR', 'name' => 'Manajemen Risiko']);
        $method = TestMethod::create(['code' => 'TLS', 'name' => 'Tertulis']);
        $scheme = CertificationScheme::create(['field_of_test_id' => $fot->id, 'code' => 'MR1', 'name' => 'MR 1', 'priority' => 1]);

        $p1 = Partner::create([
            'category' => 'asesi',
            'name' => 'Peserta Satu',
            'email' => 'p1@example.test',
            'password' => Hash::make('Secret1234!'),
            'must_reset_password' => false,
            'is_active' => true,
        ]);
        $p2 = Partner::create([
            'category' => 'asesi',
            'name' => 'Peserta Dua',
            'email' => 'p2@example.test',
            'password' => Hash::make('Secret1234!'),
            'must_reset_password' => false,
            'is_active' => true,
        ]);

        $act = Activity::create([
            'name' => 'Public Uji MR',
            'exam_at' => now()->addDays(10),
            'activity_type' => 'register',
            'visibility' => 'public',
            'status' => 'approved',
            'is_active' => true,
        ]);
        $ses = ActivitySession::create(['activity_id' => $act->id, 'code' => '1', 'start_time' => 9, 'end_time' => 11, 'quota' => 10]);
        $sch = ActivityScheme::create(['activity_id' => $act->id, 'activity_session_id' => $ses->id, 'certification_scheme_id' => $scheme->id, 'test_method_id' => $method->id]);

        $p2Enrollment = ActivityParticipant::create(['activity_id' => $act->id, 'activity_session_id' => $ses->id, 'activity_scheme_id' => $sch->id, 'partner_id' => $p2->id]);
        $p2Result = ExamResult::create(['activity_id' => $act->id, 'partner_id' => $p2->id, 'certification_scheme_id' => $scheme->id, 'score' => 90, 'status' => 'competent']);
        $p2Invoice = Invoice::create([
            'invoice_number' => 'INV-P2-001',
            'field_of_test_id' => $fot->id,
            'payment_type' => 'pribadi',
            'customer_partner_id' => $p2->id,
            'issued_at' => now(),
            'due_at' => now()->addDays(7),
            'total_amount' => 1_000_000,
            'status' => 'open',
        ]);
        $p2Notif = AppNotification::create(['partner_id' => $p2->id, 'title' => 'Private', 'body' => 'Body', 'type' => 'test', 'sent_at' => now()]);

        $p1Result = ExamResult::create(['activity_id' => $act->id, 'partner_id' => $p1->id, 'certification_scheme_id' => $scheme->id, 'score' => 80, 'status' => 'competent']);
        Certificate::create(['partner_id' => $p1->id, 'certification_scheme_id' => $scheme->id, 'field_of_test_id' => $fot->id, 'status' => 'released']);
        $p1Invoice = Invoice::create([
            'invoice_number' => 'INV-P1-001',
            'field_of_test_id' => $fot->id,
            'payment_type' => 'pribadi',
            'customer_partner_id' => $p1->id,
            'issued_at' => now(),
            'due_at' => now()->addDays(7),
            'total_amount' => 1_500_000,
            'status' => 'open',
        ]);
        $p1Notif = AppNotification::create(['partner_id' => $p1->id, 'title' => 'P1 Notif', 'body' => 'Hello', 'type' => 'test', 'sent_at' => now()]);

        $this->actingAs($p1, 'partner');

        // Core pages return 200 OK
        foreach ([
            '/portal/peserta',
            '/portal/peserta/activities',
            '/portal/peserta/exam-results',
            "/portal/peserta/exam-results/{$p1Result->id}/transcript",
            '/portal/peserta/certificates',
            '/portal/peserta/invoices',
            '/portal/peserta/profile',
        ] as $url) {
            $this->get($url)->assertOk();
        }

        // Cannot access Admin or PIC portal
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/portal/pic')->assertRedirect('/portal/login');

        // Self-register & cancel
        $this->post('/portal/peserta/activities/register', [
            'activity_id' => $act->id,
            'activity_session_id' => $ses->id,
            'activity_scheme_id' => $sch->id,
        ])->assertSessionHas('status');

        $myEnrollment = ActivityParticipant::query()->where('partner_id', $p1->id)->firstOrFail();
        $this->post("/portal/peserta/activities/{$myEnrollment->id}/cancel")->assertSessionHas('status');
        $this->assertSame('cancelled', $myEnrollment->fresh()->status);

        // Personal invoice confirmation & notification read
        $this->post("/portal/peserta/invoices/{$p1Invoice->id}/confirmations", ['amount' => 1_500_000])
            ->assertSessionHas('status');
        $this->post("/portal/peserta/notifications/{$p1Notif->id}/read")->assertSessionHas('status');
        $this->assertTrue($p1Notif->fresh()->is_read);

        // Profile update & password change
        $this->put('/portal/peserta/profile', ['personal_mobile' => '081299998888'])->assertSessionHas('status');
        $this->assertSame('081299998888', $p1->fresh()->personal_mobile);

        // STRICT IDOR checks against Peserta 2 -> 403
        $this->post("/portal/peserta/activities/{$p2Enrollment->id}/cancel")->assertForbidden();
        $this->get("/portal/peserta/exam-results/{$p2Result->id}/transcript")->assertForbidden();
        $this->post("/portal/peserta/invoices/{$p2Invoice->id}/confirmations", ['amount' => 100])->assertForbidden();
        $this->post("/portal/peserta/notifications/{$p2Notif->id}/read")->assertForbidden();
    }
}
