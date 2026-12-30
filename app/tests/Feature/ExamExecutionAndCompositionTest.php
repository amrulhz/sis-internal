<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\ActivityScheme;
use App\Models\ActivitySession;
use App\Models\CertificationScheme;
use App\Models\CompetencyUnit;
use App\Models\ExamBlueprint;
use App\Models\ExamComposition;
use App\Models\FieldOfTest;
use App\Models\Partner;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\QuestionType;
use App\Models\TestMethod;
use App\Services\ActivityRegistrationService;
use App\Services\ExamCompositionService;
use App\Services\ExamExecutionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ExamExecutionAndCompositionTest extends TestCase
{
    use RefreshDatabase;

    public function test_composition_validation_question_reset_hook_server_grading_and_no_answer_leak(): void
    {
        $fot = FieldOfTest::create(['code' => 'MR', 'name' => 'Manajemen Risiko']);
        $methodEts = TestMethod::create(['code' => 'ETS', 'name' => 'E-Test']);
        $scheme = CertificationScheme::create(['field_of_test_id' => $fot->id, 'code' => 'MR1', 'name' => 'MR Level 1', 'priority' => 1]);
        $unit = CompetencyUnit::create(['certification_scheme_id' => $scheme->id, 'code' => 'UK-01', 'name' => 'Unit 1']);
        $qType = QuestionType::create(['code' => '03', 'name' => 'Knowledge']);

        $bp = ExamBlueprint::create([
            'certification_scheme_id' => $scheme->id,
            'code' => 'BP-MR1',
            'duration_hours' => 1.5,
            'standard_score' => 50,
            'questions_per_session' => 2,
            'randomize_questions' => false,
            'randomize_answers' => false,
            'status' => 'approved',
        ]);

        $q1 = Question::create(['exam_blueprint_id' => $bp->id, 'competency_unit_id' => $unit->id, 'question_type_id' => $qType->id, 'code' => 'Q1', 'question_text' => 'Soal 1?']);
        // Creating a question resets approved blueprint back to draft
        $this->assertSame('draft', $bp->fresh()->status);

        $q1Wrong = QuestionOption::create(['question_id' => $q1->id, 'answer_text' => 'Salah', 'is_correct' => false]);
        $q1Right = QuestionOption::create(['question_id' => $q1->id, 'answer_text' => 'Benar', 'is_correct' => true]);

        $q2 = Question::create(['exam_blueprint_id' => $bp->id, 'competency_unit_id' => $unit->id, 'question_type_id' => $qType->id, 'code' => 'Q2', 'question_text' => 'Soal 2?']);
        $q2Right = QuestionOption::create(['question_id' => $q2->id, 'answer_text' => 'Benar 2', 'is_correct' => true]);
        QuestionOption::create(['question_id' => $q2->id, 'answer_text' => 'Salah 2', 'is_correct' => false]);

        $bp->update(['status' => 'approved']);
        // Updating an option resets blueprint back to draft
        $q1Wrong->update(['answer_text' => 'Salah Diubah']);
        $this->assertSame('draft', $bp->fresh()->status);

        // Composition validation
        $compService = app(ExamCompositionService::class);
        $comp = ExamComposition::create(['exam_blueprint_id' => $bp->id, 'status' => 'draft']);
        $comp->lines()->create(['competency_unit_id' => $unit->id, 'question_type_id' => $qType->id, 'question_count' => 5]);

        try {
            $compService->confirm($comp);
            $this->fail('Expected insufficient questions ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('lines', $e->errors());
        }

        $comp->lines()->update(['question_count' => 2]);
        $compService->confirm($comp->fresh());
        $compService->approve($comp->fresh());
        $this->assertTrue($bp->fresh()->has_active_composition);

        // SECURITY: getExamQuestions NEVER exposes is_correct
        $examService = app(ExamExecutionService::class);
        $payload = $examService->getExamQuestions($bp->fresh());
        $this->assertSame(2, $payload['total_questions']);
        $this->assertStringNotContainsString('is_correct', json_encode($payload));

        // Server-side grading
        $act = Activity::create(['name' => 'Uji MR Exam', 'exam_at' => now(), 'activity_type' => 'register']);
        $ses = ActivitySession::create(['activity_id' => $act->id, 'code' => '1', 'start_time' => 9, 'end_time' => 11, 'quota' => 10]);
        $sch = ActivityScheme::create(['activity_id' => $act->id, 'activity_session_id' => $ses->id, 'certification_scheme_id' => $scheme->id, 'test_method_id' => $methodEts->id]);
        $partner = Partner::create(['category' => 'asesi', 'name' => 'Peserta Ujian']);
        $participant = app(ActivityRegistrationService::class)->register([
            'activity_id' => $act->id,
            'activity_session_id' => $ses->id,
            'activity_scheme_id' => $sch->id,
            'partner_id' => $partner->id,
        ]);

        $result = $examService->submitExam($participant, [
            ['question_id' => $q1->id, 'option_id' => $q1Right->id],
            ['question_id' => $q2->id, 'option_id' => $q2Right->id],
        ], $bp->fresh());

        $this->assertSame(100.0, $result->score);
        $this->assertSame('competent', $result->status);
        $this->assertTrue($participant->fresh()->is_taken);
        $this->assertNotNull($result->transcript);

        // Explicit special outcome without magic scores
        $partner2 = Partner::create(['category' => 'asesi', 'name' => 'Peserta Absen']);
        $p2 = app(ActivityRegistrationService::class)->register([
            'activity_id' => $act->id,
            'activity_session_id' => $ses->id,
            'activity_scheme_id' => $sch->id,
            'partner_id' => $partner2->id,
        ]);
        $absent = $examService->recordSpecialOutcome($p2, 'absent', 'Tidak hadir');
        $this->assertSame('absent', $absent->status);
        $this->assertSame(0.0, $absent->score);
    }

    public function test_part_a_regressions_fast_track_reschedule_and_scheme_sync(): void
    {
        $fot = FieldOfTest::create(['code' => 'MR', 'name' => 'Manajemen Risiko']);
        $methodTls = TestMethod::create(['code' => 'TLS', 'name' => 'Tertulis']);
        $methodEts = TestMethod::create(['code' => 'ETS', 'name' => 'E-Test']);
        $scheme1 = CertificationScheme::create(['field_of_test_id' => $fot->id, 'code' => 'MR1', 'name' => 'MR 1', 'priority' => 1]);
        $scheme2 = CertificationScheme::create(['field_of_test_id' => $fot->id, 'code' => 'MR2', 'name' => 'MR 2', 'priority' => 2]);

        $act = Activity::create(['name' => 'Fast Track Act', 'exam_at' => now()->addDays(2), 'activity_type' => 'register']);
        $ses1 = ActivitySession::create(['activity_id' => $act->id, 'code' => '1', 'start_time' => 9, 'end_time' => 11, 'quota' => 10]);
        $ses2 = ActivitySession::create(['activity_id' => $act->id, 'code' => '2', 'start_time' => 13, 'end_time' => 15, 'quota' => 10]);
        $sch1 = ActivityScheme::create(['activity_id' => $act->id, 'activity_session_id' => $ses1->id, 'certification_scheme_id' => $scheme1->id, 'test_method_id' => $methodTls->id]);
        $sch2 = ActivityScheme::create(['activity_id' => $act->id, 'activity_session_id' => $ses2->id, 'certification_scheme_id' => $scheme1->id, 'test_method_id' => $methodTls->id]);
        $schEts = ActivityScheme::create(['activity_id' => $act->id, 'activity_session_id' => $ses1->id, 'certification_scheme_id' => $scheme2->id, 'test_method_id' => $methodEts->id]);

        // Updating session start_time regenerates auto-name
        $ses2->update(['start_time' => 14.0]);
        $this->assertStringContainsString('14:00', $ses2->fresh()->name);

        $partner = Partner::create(['category' => 'asesi', 'name' => 'Fast Track Participant']);
        $service = app(ActivityRegistrationService::class);
        $ap = $service->register([
            'activity_id' => $act->id,
            'activity_session_id' => $ses1->id,
            'activity_scheme_id' => $sch1->id,
            'partner_id' => $partner->id,
            'is_fast_track' => true,
            'status' => 'attend',
        ]);

        // Regression A.1: rescheduling an 'attend' fast-track MR participant does not self-collide
        $moved = $service->rescheduleParticipant($ap, $ses2, 'Pindah sesi');
        $this->assertSame($ses2->id, $moved->activity_session_id);
        $this->assertSame('attend', $moved->status);

        // Regression A.2: changing activity_scheme_id syncs derived columns
        $moved->update(['activity_scheme_id' => $schEts->id]);
        $moved->refresh();
        $this->assertSame($scheme2->id, $moved->certification_scheme_id);
        $this->assertSame($methodEts->id, $moved->test_method_id);
        $this->assertSame(2, $moved->scheme_priority);
        $this->assertTrue($moved->is_e_test);
    }
}
