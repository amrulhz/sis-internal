<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\ActivityParticipant;
use App\Models\ActivityScheme;
use App\Models\ActivitySession;
use App\Models\CertificationScheme;
use App\Models\FieldOfTest;
use App\Models\Institution;
use App\Models\InstitutionPic;
use App\Models\Invoice;
use App\Models\Partner;
use App\Models\TestMethod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PortalPicTest extends TestCase
{
    use RefreshDatabase;

    public function test_pic_workflows_and_strict_cross_institution_idor_isolation(): void
    {
        $fot = FieldOfTest::create(['code' => 'MR', 'name' => 'Manajemen Risiko']);
        $method = TestMethod::create(['code' => 'ETS', 'name' => 'E-Test']);
        $scheme = CertificationScheme::create(['field_of_test_id' => $fot->id, 'code' => 'MR1', 'name' => 'MR 1', 'priority' => 1]);

        $instA = Institution::create(['name' => 'Bank A']);
        $instB = Institution::create(['name' => 'Bank B']);

        $picA = InstitutionPic::create([
            'institution_id' => $instA->id,
            'name' => 'PIC A',
            'email' => 'pica@banka.test',
            'password' => Hash::make('PicSecret123!'),
            'must_reset_password' => false,
            'is_active' => true,
        ]);

        $empB = Partner::create(['category' => 'asesi', 'name' => 'Employee B', 'institution_id' => $instB->id]);

        $act = Activity::create([
            'name' => 'Uji MR Corp',
            'exam_at' => now()->addDays(10),
            'activity_type' => 'register',
            'visibility' => 'public',
            'status' => 'approved',
            'is_active' => true,
        ]);
        $ses = ActivitySession::create(['activity_id' => $act->id, 'code' => '1', 'start_time' => 9, 'end_time' => 11, 'quota' => 20]);
        $sch = ActivityScheme::create(['activity_id' => $act->id, 'activity_session_id' => $ses->id, 'certification_scheme_id' => $scheme->id, 'test_method_id' => $method->id]);

        $invA = Invoice::create([
            'invoice_number' => 'INV-BANKA-001',
            'field_of_test_id' => $fot->id,
            'payment_type' => 'perusahaan',
            'institution_id' => $instA->id,
            'pic_id' => $picA->id,
            'issued_at' => now(),
            'due_at' => now()->addDays(14),
            'total_amount' => 22_755_000,
            'net_received_amount' => 22_345_000,
            'status' => 'open',
        ]);
        $invB = Invoice::create([
            'invoice_number' => 'INV-BANKB-001',
            'field_of_test_id' => $fot->id,
            'payment_type' => 'perusahaan',
            'institution_id' => $instB->id,
            'issued_at' => now(),
            'due_at' => now()->addDays(14),
            'total_amount' => 5_000_000,
            'status' => 'open',
        ]);
        $enrollmentB = ActivityParticipant::create([
            'activity_id' => $act->id,
            'activity_session_id' => $ses->id,
            'activity_scheme_id' => $sch->id,
            'partner_id' => $empB->id,
            'registered_by_institution_id' => $instB->id,
        ]);

        $this->actingAs($picA, 'pic');

        // Core pages return 200 OK
        foreach ([
            '/portal/pic',
            '/portal/pic/employees',
            '/portal/pic/activities',
            '/portal/pic/results',
            '/portal/pic/certificates',
            '/portal/pic/invoices',
            "/portal/pic/invoices/{$invA->id}",
            "/portal/pic/invoices/{$invA->id}/print",
            '/portal/pic/profile',
        ] as $url) {
            $this->get($url)->assertOk();
        }

        // Cannot access Admin or Peserta portal
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/portal/peserta')->assertRedirect('/portal/login');

        // Add employee (must_reset_password = true, password = null)
        $this->post('/portal/pic/employees', [
            'name' => 'Pegawai Baru A',
            'email' => 'baru@banka.test',
            'nia' => 'BANKA-001',
        ])->assertSessionHas('status');

        $empA = Partner::query()->where('nia', 'BANKA-001')->firstOrFail();
        $this->assertSame($instA->id, $empA->institution_id);
        $this->assertNull($empA->password);
        $this->assertTrue($empA->must_reset_password);

        // Enroll & approve employee A
        $this->post('/portal/pic/activities/enroll', [
            'partner_id' => $empA->id,
            'activity_id' => $act->id,
            'activity_session_id' => $ses->id,
            'activity_scheme_id' => $sch->id,
        ])->assertSessionHas('status');

        $enrollmentA = ActivityParticipant::query()->where('partner_id', $empA->id)->firstOrFail();
        $this->post("/portal/pic/activities/participants/{$enrollmentA->id}/approve")->assertSessionHas('status');
        $this->assertSame('approved', $enrollmentA->fresh()->status);
        $this->assertSame('institusi', $enrollmentA->fresh()->approved_by);

        // Corporate confirmation with PPh
        $this->post("/portal/pic/invoices/{$invA->id}/confirmations", [
            'amount' => 22_345_000,
            'withhold_pph' => true,
            'pph_amount' => 410_000,
            'reference_no' => 'CORP-REF-1',
        ])->assertSessionHas('status');

        // STRICT IDOR checks against Bank B -> 403
        $this->post('/portal/pic/activities/enroll', [
            'partner_id' => $empB->id,
            'activity_id' => $act->id,
            'activity_session_id' => $ses->id,
            'activity_scheme_id' => $sch->id,
        ])->assertForbidden();
        $this->post("/portal/pic/activities/participants/{$enrollmentB->id}/approve")->assertForbidden();
        $this->get("/portal/pic/invoices/{$invB->id}")->assertForbidden();
        $this->get("/portal/pic/invoices/{$invB->id}/print")->assertForbidden();
        $this->post("/portal/pic/invoices/{$invB->id}/confirmations", ['amount' => 100])->assertForbidden();
    }
}
