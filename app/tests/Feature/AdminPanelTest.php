<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\ActivityParticipant;
use App\Models\ActivityScheme;
use App\Models\ActivitySession;
use App\Models\Certificate;
use App\Models\CertificationScheme;
use App\Models\ExamBlueprint;
use App\Models\ExamResult;
use App\Models\FieldOfTest;
use App\Models\Invoice;
use App\Models\Partner;
use App\Models\PaymentConfirmation;
use App\Models\TestMethod;
use App\Models\User;
use App\Models\WhatsAppIntegration;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk();
    }

    public function test_authenticated_admin_can_access_dashboard_list_and_edit_pages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@lspp.local')->firstOrFail();

        $fot = FieldOfTest::create(['code' => 'MR', 'name' => 'Manajemen Risiko']);
        $method = TestMethod::create(['code' => 'ETS', 'name' => 'E-Test']);
        $scheme = CertificationScheme::create(['field_of_test_id' => $fot->id, 'code' => 'MR1', 'name' => 'MR 1', 'priority' => 1]);
        $partner = Partner::create(['category' => 'asesi', 'name' => 'Smoke Test Partner']);
        $cert = Certificate::create(['partner_id' => $partner->id, 'certification_scheme_id' => $scheme->id, 'field_of_test_id' => $fot->id, 'status' => 'released']);
        $act = Activity::create(['name' => 'Smoke Act', 'exam_at' => now(), 'activity_type' => 'register']);
        $ses = ActivitySession::create(['activity_id' => $act->id, 'code' => '1', 'start_time' => 9, 'end_time' => 11, 'quota' => 10]);
        $actSch = ActivityScheme::create(['activity_id' => $act->id, 'activity_session_id' => $ses->id, 'certification_scheme_id' => $scheme->id, 'test_method_id' => $method->id]);
        $participant = ActivityParticipant::create(['activity_id' => $act->id, 'activity_session_id' => $ses->id, 'activity_scheme_id' => $actSch->id, 'partner_id' => $partner->id]);
        $bp = ExamBlueprint::create(['certification_scheme_id' => $scheme->id, 'code' => 'BP-SMK', 'questions_per_session' => 10]);
        $result = ExamResult::create(['activity_id' => $act->id, 'activity_participant_id' => $participant->id, 'partner_id' => $partner->id, 'certification_scheme_id' => $scheme->id, 'exam_blueprint_id' => $bp->id, 'score' => 80, 'status' => 'competent']);
        $invoice = Invoice::create([
            'invoice_number' => '0001INV/LSP-LSPP/MR1226',
            'field_of_test_id' => $fot->id,
            'payment_type' => 'perusahaan',
            'issued_at' => now(),
            'due_at' => now()->addDays(14),
            'status' => 'open',
        ]);
        $confirmation = PaymentConfirmation::create([
            'invoice_id' => $invoice->id,
            'amount' => 1_000_000,
            'paid_at' => now(),
            'status' => 'uploaded',
        ]);
        $wa = WhatsAppIntegration::create([
            'name' => 'Smoke WA',
            'provider' => 'verihubs',
            'mode' => 'sandbox',
            'sandbox_url' => 'https://example.test',
        ]);

        $this->actingAs($admin);

        foreach ([
            '/admin',
            '/admin/activities',
            "/admin/activities/{$act->id}/edit",
            '/admin/activity-participants',
            "/admin/activity-participants/{$participant->id}/edit",
            '/admin/activity-change-logs',
            '/admin/question-types',
            '/admin/exam-blueprints',
            "/admin/exam-blueprints/{$bp->id}/edit",
            '/admin/questions',
            '/admin/exam-compositions',
            '/admin/passing-scores',
            '/admin/grade-matrices',
            '/admin/exam-results',
            "/admin/exam-results/{$result->id}/edit",
            '/admin/invoices',
            "/admin/invoices/{$invoice->id}/edit",
            "/admin/invoices/{$invoice->id}/print",
            '/admin/payment-confirmations',
            "/admin/payment-confirmations/{$confirmation->id}/print",
            '/admin/payments',
            '/admin/app-notifications',
            '/admin/whats-app-integrations',
            "/admin/whats-app-integrations/{$wa->id}/edit",
            '/admin/certificates',
            "/admin/certificates/{$cert->id}/edit",
            '/admin/partners',
            "/admin/partners/{$partner->id}/edit",
            '/admin/institutions',
            '/admin/certification-schemes',
            '/admin/tuk-locations',
            '/admin/field-of-tests',
            '/admin/test-methods',
            '/admin/tax-schemes',
            '/admin/participant-notes',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
