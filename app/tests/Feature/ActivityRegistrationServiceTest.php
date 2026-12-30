<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\ActivityScheme;
use App\Models\ActivitySession;
use App\Models\ActivitySupervisor;
use App\Models\Certificate;
use App\Models\CertificationScheme;
use App\Models\FieldOfTest;
use App\Models\Institution;
use App\Models\Partner;
use App\Models\PartnerEmployment;
use App\Models\TestMethod;
use App\Models\TukLocation;
use App\Models\TukRoom;
use App\Services\ActivityRegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ActivityRegistrationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_enforces_quota_duplicate_and_certificate_hierarchy_rules(): void
    {
        $fot = FieldOfTest::create(['code' => 'MR', 'name' => 'Manajemen Risiko']);
        $methodTls = TestMethod::create(['code' => 'TLS', 'name' => 'Tertulis']);
        $scheme1 = CertificationScheme::create(['field_of_test_id' => $fot->id, 'code' => 'MR1', 'name' => 'MR Level 1', 'priority' => 1]);
        $scheme2 = CertificationScheme::create(['field_of_test_id' => $fot->id, 'code' => 'MR2', 'name' => 'MR Level 2', 'priority' => 2]);

        $activity = Activity::create([
            'name' => 'Uji MR',
            'exam_at' => now()->addDays(7),
            'activity_type' => 'register',
        ]);
        $session = ActivitySession::create([
            'activity_id' => $activity->id,
            'code' => '1',
            'start_time' => 9.0,
            'end_time' => 11.0,
            'quota' => 1,
        ]);
        $actScheme = ActivityScheme::create([
            'activity_id' => $activity->id,
            'activity_session_id' => $session->id,
            'certification_scheme_id' => $scheme1->id,
            'test_method_id' => $methodTls->id,
        ]);

        $p1 = Partner::create(['category' => 'asesi', 'name' => 'Peserta Satu']);
        $p2 = Partner::create(['category' => 'asesi', 'name' => 'Peserta Dua']);

        $service = app(ActivityRegistrationService::class);
        $enrolled = $service->register([
            'activity_id' => $activity->id,
            'activity_session_id' => $session->id,
            'activity_scheme_id' => $actScheme->id,
            'partner_id' => $p1->id,
        ]);

        // TLS marks is_dpt = true automatically
        $this->assertTrue($enrolled->is_dpt);

        // Quota exceeded
        try {
            $service->register([
                'activity_id' => $activity->id,
                'activity_session_id' => $session->id,
                'activity_scheme_id' => $actScheme->id,
                'partner_id' => $p2->id,
            ]);
            $this->fail('Expected quota ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('activity_session_id', $e->errors());
        }

        // Raise quota, check duplicate
        $session->update(['quota' => 5]);
        try {
            $service->register([
                'activity_id' => $activity->id,
                'activity_session_id' => $session->id,
                'activity_scheme_id' => $actScheme->id,
                'partner_id' => $p1->id,
            ]);
            $this->fail('Expected duplicate ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('partner_id', $e->errors());
        }

        // Higher-priority active certificate blocks non-refreshment registration
        Certificate::create([
            'partner_id' => $p2->id,
            'field_of_test_id' => $fot->id,
            'certification_scheme_id' => $scheme2->id,
            'status' => 'released',
            'expires_at' => now()->addYear(),
            'is_active' => true,
        ]);

        try {
            $service->register([
                'activity_id' => $activity->id,
                'activity_session_id' => $session->id,
                'activity_scheme_id' => $actScheme->id,
                'partner_id' => $p2->id,
            ]);
            $this->fail('Expected certificate hierarchy ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('partner_id', $e->errors());
        }

        // Refreshment activity allows participant with existing certificate
        $refActivity = Activity::create([
            'name' => 'Refreshment MR',
            'exam_at' => now()->addDays(10),
            'activity_type' => 'refreshment',
        ]);
        $refSession = ActivitySession::create([
            'activity_id' => $refActivity->id,
            'code' => '1',
            'start_time' => 9.0,
            'end_time' => 11.0,
            'quota' => 10,
        ]);
        $refScheme = ActivityScheme::create([
            'activity_id' => $refActivity->id,
            'activity_session_id' => $refSession->id,
            'certification_scheme_id' => $scheme1->id,
            'test_method_id' => $methodTls->id,
        ]);
        $refEnrolled = $service->register([
            'activity_id' => $refActivity->id,
            'activity_session_id' => $refSession->id,
            'activity_scheme_id' => $refScheme->id,
            'partner_id' => $p2->id,
        ]);
        $this->assertSame('registered', $refEnrolled->status);
    }

    public function test_approve_etest_default_assessor_attendance_and_supervisor_auth_codes(): void
    {
        $lspp = Institution::create(['name' => 'LSPP', 'alias' => 'LSPP']);
        $director = Partner::create(['category' => 'asesor', 'name' => 'Direktur Uji']);
        PartnerEmployment::create([
            'partner_id' => $director->id,
            'institution_id' => $lspp->id,
            'position_title' => 'Direktur Bidang Sertifikasi & Surveilan',
        ]);

        $fot = FieldOfTest::create(['code' => 'CO', 'name' => 'Kepatuhan']);
        $methodEts = TestMethod::create(['code' => 'ETS', 'name' => 'E-Test']);
        $scheme = CertificationScheme::create(['field_of_test_id' => $fot->id, 'code' => 'CO1', 'name' => 'CO Level 1', 'priority' => 1]);
        $tuk = TukLocation::create(['name' => 'TUK Jakarta', 'timezone' => 'WIB']);
        $tukRoom = TukRoom::create(['tuk_location_id' => $tuk->id, 'name' => 'Lab 1', 'capacity' => 20]);

        $examDate = Carbon::parse('2027-03-10 00:00:00', 'Asia/Jakarta');
        $activity = Activity::create([
            'name' => 'Uji E-Test CO',
            'exam_at' => $examDate,
            'activity_type' => 'register',
            'tuk_location_id' => $tuk->id,
        ]);
        $session = ActivitySession::create([
            'activity_id' => $activity->id,
            'code' => '1',
            'start_time' => 9.0,
            'end_time' => 11.0,
            'quota' => 20,
        ]);
        $actScheme = ActivityScheme::create([
            'activity_id' => $activity->id,
            'activity_session_id' => $session->id,
            'certification_scheme_id' => $scheme->id,
            'test_method_id' => $methodEts->id,
        ]);
        $actRoom = $activity->rooms()->create([
            'activity_session_id' => $session->id,
            'activity_scheme_id' => $actScheme->id,
            'tuk_room_id' => $tukRoom->id,
            'quota' => 20,
        ]);
        $supervisor = ActivitySupervisor::create([
            'activity_id' => $activity->id,
            'activity_room_id' => $actRoom->id,
            'name' => 'Pengawas E-Test',
            'max_participants' => 20,
        ]);

        // Auto-generated auth codes match YY-NNNNNN format
        $this->assertMatchesRegularExpression('/^\d{2}-\d{6}$/', $supervisor->auth_code_1);
        $this->assertMatchesRegularExpression('/^\d{2}-\d{6}$/', $supervisor->auth_code_2);
        $this->assertMatchesRegularExpression('/^\d{2}-\d{6}$/', $supervisor->auth_code_3);

        $partner = Partner::create(['category' => 'asesi', 'name' => 'Asesi E-Test']);
        $service = app(ActivityRegistrationService::class);
        $participant = $service->register([
            'activity_id' => $activity->id,
            'activity_session_id' => $session->id,
            'activity_scheme_id' => $actScheme->id,
            'partner_id' => $partner->id,
            'dpt_method' => 'E-Asesmen (Portofolio)',
        ]);

        $this->assertTrue($participant->is_e_test);
        $this->assertTrue($participant->is_dpt);
        $this->assertSame($director->id, $participant->assessor_1_id);

        $approved = $service->approve($participant);
        $this->assertSame('approved', $approved['participant']->status);
        $this->assertStringContainsString('/LSPP/UK/', $approved['letter_number']);

        // Late beyond 20 minutes rejected
        try {
            $service->markAttendance($approved['participant'], true, Carbon::parse('2027-03-10 09:30:00', 'Asia/Jakarta'));
            $this->fail('Expected late window ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        // Within 20 minutes succeeds
        $attended = $service->markAttendance($approved['participant'], true, Carbon::parse('2027-03-10 09:15:00', 'Asia/Jakarta'));
        $this->assertSame('attend', $attended->status);
    }

    public function test_cancel_and_reschedule_participants(): void
    {
        $fot = FieldOfTest::create(['code' => 'GB', 'name' => 'General Banking']);
        $method = TestMethod::create(['code' => 'TLS', 'name' => 'Tertulis']);
        $scheme = CertificationScheme::create(['field_of_test_id' => $fot->id, 'code' => 'GB1', 'name' => 'GB 1', 'priority' => 1]);

        $act1 = Activity::create(['name' => 'Act 1', 'exam_at' => now()->addDays(5), 'activity_type' => 'register']);
        $ses1 = ActivitySession::create(['activity_id' => $act1->id, 'code' => '1', 'start_time' => 9, 'end_time' => 11, 'quota' => 10]);
        $sch1 = ActivityScheme::create(['activity_id' => $act1->id, 'activity_session_id' => $ses1->id, 'certification_scheme_id' => $scheme->id, 'test_method_id' => $method->id]);

        $act2 = Activity::create(['name' => 'Act 2', 'exam_at' => now()->addDays(12), 'activity_type' => 'register']);
        $ses2 = ActivitySession::create(['activity_id' => $act2->id, 'code' => '1', 'start_time' => 9, 'end_time' => 11, 'quota' => 10]);
        ActivityScheme::create(['activity_id' => $act2->id, 'activity_session_id' => $ses2->id, 'certification_scheme_id' => $scheme->id, 'test_method_id' => $method->id]);

        $p1 = Partner::create(['category' => 'asesi', 'name' => 'Peserta Cancel']);
        $p2 = Partner::create(['category' => 'asesi', 'name' => 'Peserta Resched']);

        $service = app(ActivityRegistrationService::class);
        $ap1 = $service->register(['activity_id' => $act1->id, 'activity_session_id' => $ses1->id, 'activity_scheme_id' => $sch1->id, 'partner_id' => $p1->id]);
        $ap2 = $service->register(['activity_id' => $act1->id, 'activity_session_id' => $ses1->id, 'activity_scheme_id' => $sch1->id, 'partner_id' => $p2->id]);

        $cancelLog = $service->cancelParticipant($ap1, 'Sakit');
        $this->assertSame('cancel', $cancelLog->change_type);
        $this->assertSame('cancelled', $ap1->fresh()->status);
        $this->assertTrue($ap1->fresh()->is_taken);

        $newAp = $service->rescheduleParticipant($ap2, $ses2, 'Jadwal bentrok');
        $this->assertSame($act2->id, $newAp->activity_id);
        $this->assertSame('registered', $newAp->status);
        $this->assertSame('cancelled', $ap2->fresh()->status);
        $this->assertDatabaseHas('activity_change_logs', [
            'partner_id' => $p2->id,
            'old_activity_id' => $act1->id,
            'new_activity_id' => $act2->id,
            'change_type' => 'reschedule',
        ]);
    }
}
