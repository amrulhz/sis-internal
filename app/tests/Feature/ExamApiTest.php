<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\ActivityParticipant;
use App\Models\ActivityScheme;
use App\Models\ActivitySession;
use App\Models\CertificationScheme;
use App\Models\ExamBlueprint;
use App\Models\FieldOfTest;
use App\Models\Partner;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\TestMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExamApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_exam_api_enforces_auth_hides_answer_keys_and_supports_public_verify(): void
    {
        $fot = FieldOfTest::create(['code' => 'MR', 'name' => 'MR']);
        $method = TestMethod::create(['code' => 'ETS', 'name' => 'E-Test']);
        $scheme = CertificationScheme::create(['field_of_test_id' => $fot->id, 'code' => 'MR1', 'name' => 'MR 1', 'priority' => 1]);
        $bp = ExamBlueprint::create([
            'certification_scheme_id' => $scheme->id,
            'code' => 'BP1',
            'duration_hours' => 1.0,
            'standard_score' => 50,
            'questions_per_session' => 1,
            'randomize_questions' => false,
            'randomize_answers' => false,
        ]);
        $q = Question::create(['exam_blueprint_id' => $bp->id, 'code' => 'Q1', 'question_text' => 'Test Question?']);
        $optRight = QuestionOption::create(['question_id' => $q->id, 'answer_text' => 'Correct Option', 'is_correct' => true]);
        QuestionOption::create(['question_id' => $q->id, 'answer_text' => 'Wrong Option', 'is_correct' => false]);

        $act = Activity::create(['name' => 'Exam API Act', 'exam_at' => now(), 'activity_type' => 'register']);
        $ses = ActivitySession::create(['activity_id' => $act->id, 'code' => '1', 'start_time' => 9, 'end_time' => 11, 'quota' => 10]);
        $sch = ActivityScheme::create(['activity_id' => $act->id, 'activity_session_id' => $ses->id, 'certification_scheme_id' => $scheme->id, 'test_method_id' => $method->id]);
        $partner = Partner::create(['category' => 'asesi', 'name' => 'API Asesi', 'nik' => '1234567890123456', 'email' => 'secret@example.com']);
        $participant = ActivityParticipant::create([
            'activity_id' => $act->id,
            'activity_session_id' => $ses->id,
            'activity_scheme_id' => $sch->id,
            'partner_id' => $partner->id,
        ]);

        // Protected endpoints require auth
        $this->getJson("/api/v1/exam-blueprints/{$scheme->id}")->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create());

        // SECURITY: blueprint payload MUST NOT contain is_correct
        $bpResponse = $this->getJson("/api/v1/exam-blueprints/{$scheme->id}")->assertOk();
        $this->assertStringNotContainsString('is_correct', $bpResponse->getContent());

        // Intro endpoint
        $this->getJson("/api/v1/exams/{$participant->id}/intro")
            ->assertOk()
            ->assertJsonPath('data.exam_blueprint.code', 'BP1');

        // Submit & grade server-side
        $submit = $this->postJson("/api/v1/exams/{$participant->id}/submit", [
            'exam_blueprint_id' => $bp->id,
            'answers' => [
                ['question_id' => $q->id, 'option_id' => $optRight->id],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.status', 'competent')
            ->assertJsonPath('data.is_competent', true);

        $resultId = $submit->json('data.exam_result_id');
        $token = $submit->json('data.verification_token');

        // Transcript endpoint
        $this->getJson("/api/v1/exam-results/{$resultId}/transcript")
            ->assertOk()
            ->assertJsonPath('data.overall_score', 100);

        // Public verification endpoint exposes NO PII
        $verify = $this->getJson("/api/v1/exam-results/verify/{$token}")
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('data.status', 'competent');

        $this->assertStringNotContainsString('1234567890123456', $verify->getContent());
        $this->assertStringNotContainsString('secret@example.com', $verify->getContent());
    }
}
