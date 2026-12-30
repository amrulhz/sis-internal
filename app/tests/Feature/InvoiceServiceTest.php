<?php

namespace Tests\Feature;

use App\Mail\InvoiceNotificationMail;
use App\Mail\PaymentConfirmationMail;
use App\Models\Activity;
use App\Models\ActivityParticipant;
use App\Models\ActivityScheme;
use App\Models\ActivitySession;
use App\Models\CertificationScheme;
use App\Models\FieldOfTest;
use App\Models\Institution;
use App\Models\InstitutionPic;
use App\Models\Partner;
use App\Models\SystemSetting;
use App\Models\TaxScheme;
use App\Models\TestMethod;
use App\Services\InvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class InvoiceServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_official_cr_formula_numbering_auto_populate_single_email_and_payments(): void
    {
        Mail::fake();

        $tax = TaxScheme::create(['code' => 'V1', 'name' => 'PPN 11% PPh 2%']);
        $tax->details()->createMany([
            ['code' => 'ppn', 'name' => 'PPN 11%', 'rate_percent' => 11, 'is_active' => true],
            ['code' => 'pph', 'name' => 'PPh 2%', 'rate_percent' => 2, 'is_active' => true],
        ]);

        SystemSetting::create([
            'key' => 'invoice.signatories',
            'value' => ['name1' => 'Penandatangan 1', 'role1' => 'Kadiv Keuangan', 'name2' => 'Penandatangan 2', 'role2' => 'Direktur', 'limit1' => 10_000_000],
        ]);

        $fot = FieldOfTest::create(['code' => 'MR', 'name' => 'Manajemen Risiko']);
        $method = TestMethod::create(['code' => 'ETS', 'name' => 'E-Test']);
        $scheme = CertificationScheme::create(['field_of_test_id' => $fot->id, 'code' => 'MR7', 'name' => 'Jenjang 7', 'priority' => 7]);
        DB::table('exam_fees')->insert([
            'certification_scheme_id' => $scheme->id,
            'test_method_id' => $method->id,
            'currency_code' => 'IDR',
            'price' => 6_000_000,
            'status' => 'approved',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $inst = Institution::create(['name' => 'Bank Test', 'tax_scheme_id' => $tax->id]);
        $pic = InstitutionPic::create(['institution_id' => $inst->id, 'name' => 'PIC Test', 'email' => 'pic@banktest.local']);

        $act = Activity::create(['name' => 'Uji MR J7', 'exam_at' => '2026-12-28 09:00:00', 'activity_type' => 'register']);
        $ses = ActivitySession::create(['activity_id' => $act->id, 'code' => '1', 'start_time' => 9, 'end_time' => 12, 'quota' => 20]);
        $actSch = ActivityScheme::create(['activity_id' => $act->id, 'activity_session_id' => $ses->id, 'certification_scheme_id' => $scheme->id, 'test_method_id' => $method->id]);

        $p1 = Partner::create(['category' => 'asesi', 'name' => 'P1']);
        $p2 = Partner::create(['category' => 'asesi', 'name' => 'P2']);
        $p3 = Partner::create(['category' => 'asesi', 'name' => 'P3']);
        $pPrivate = Partner::create(['category' => 'asesi', 'name' => 'P Private']);

        foreach ([$p1, $p2, $p3, $pPrivate] as $p) {
            ActivityParticipant::create([
                'activity_id' => $act->id,
                'activity_session_id' => $ses->id,
                'activity_scheme_id' => $actSch->id,
                'partner_id' => $p->id,
                'registered_by_institution_id' => $inst->id,
                'status' => 'attend',
            ]);
        }

        $service = app(InvoiceService::class);

        // Invalid due date rejected
        try {
            $service->createInvoice([
                'activity_id' => $act->id,
                'field_of_test_id' => $fot->id,
                'issued_at' => '2026-12-28',
                'due_at' => '2026-12-20',
            ]);
            $this->fail('Expected due_at ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('due_at', $e->errors());
        }

        // Open personal invoice for pPrivate excludes them from corporate invoice
        $privateInv = $service->createInvoice([
            'activity_id' => $act->id,
            'field_of_test_id' => $fot->id,
            'payment_type' => 'pribadi',
            'customer_partner_id' => $pPrivate->id,
            'issued_at' => '2026-12-28',
            'due_at' => '2027-01-10',
            'status' => 'open',
            'auto_populate' => false,
        ]);
        $privateInv->participants()->create(['partner_id' => $pPrivate->id]);

        // Corporate invoice auto-populates p1, p2, p3 (NOT pPrivate!)
        $corpInv = $service->createInvoice([
            'activity_id' => $act->id,
            'field_of_test_id' => $fot->id,
            'payment_type' => 'perusahaan',
            'institution_id' => $inst->id,
            'pic_id' => $pic->id,
            'admin_fee' => 4_000_000,
            'discount_amount' => 1_500_000,
            'issued_at' => '2026-12-28',
            'due_at' => '2027-01-10',
        ]);

        // 2024+ numbering format
        $this->assertSame('0002INV/LSP-LSPP/MR1226', $corpInv->invoice_number);
        $this->assertSame('Penandatangan 1', $corpInv->signatory_1_name);
        $this->assertCount(3, $corpInv->participants);
        $this->assertCount(1, $corpInv->items);

        // Verify OFFICIAL CR MATH:
        //   3 * 6M = 18M, + 4M admin - 1.5M discount = 20.5M DPP
        //   PPN 11% = 2,255,000 -> Total = 22,755,000
        //   PPh 2%  =   410,000 -> Net   = 22,345,000
        $this->assertSame(18_000_000.0, $corpInv->subtotal);
        $this->assertSame(20_500_000.0, $corpInv->tax_base_amount);
        $this->assertSame(2_255_000.0, $corpInv->ppn_amount);
        $this->assertSame(22_755_000.0, $corpInv->total_amount);
        $this->assertSame(410_000.0, $corpInv->pph_amount);
        $this->assertSame(22_345_000.0, $corpInv->net_received_amount);

        // Refreshment invoice uses SUR display code & REF sequence code
        $refAct = Activity::create(['name' => 'Ref MR', 'exam_at' => '2026-12-28 09:00:00', 'activity_type' => 'refreshment']);
        $refInv = $service->createInvoice([
            'activity_id' => $refAct->id,
            'field_of_test_id' => $fot->id,
            'payment_type' => 'pribadi',
            'issued_at' => '2026-12-28',
            'due_at' => '2027-01-10',
            'auto_populate' => false,
        ]);
        $this->assertSame('0001INV/LSP-LSPP/SUR1226', $refInv->invoice_number);

        // SECURITY/BUG FIX: sendInvoice sends EXACTLY ONE email (not twice like legacy Odoo!)
        $sent = $service->sendInvoice($corpInv);
        $this->assertSame('open', $sent->status);
        $this->assertSame(1, $sent->sent_count);
        Mail::assertSent(InvoiceNotificationMail::class, 1);

        // Partial payment keeps invoice open
        $service->recordPayment($sent, ['amount' => 10_000_000, 'status' => 'success']);
        $this->assertSame('open', $sent->fresh()->status);

        // Accepting confirmation sends 1 email & marks invoice paid
        $conf = $sent->confirmations()->create([
            'amount' => 12_345_000,
            'paid_at' => now(),
            'status' => 'uploaded',
        ]);
        $accepted = $service->acceptPaymentConfirmation($conf);
        $this->assertSame('accepted', $accepted->status);
        $this->assertSame('paid', $sent->fresh()->status);
        Mail::assertSent(PaymentConfirmationMail::class, 1);
    }
}
