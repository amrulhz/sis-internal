<?php

namespace Tests\Unit;

use App\Models\CertificationScheme;
use App\Models\CompetencyUnit;
use App\Models\ExamBlueprint;
use App\Models\ExamResult;
use App\Models\FieldOfTest;
use App\Models\GradeMatrix;
use App\Models\Question;
use App\Models\QuestionType;
use App\Services\GradeTranscriptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GradeTranscriptServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_fixed_matrix_range_lookup_and_single_approved_matrix_and_transcript_generation(): void
    {
        $service = app(GradeTranscriptService::class);

        $matrix1 = GradeMatrix::create(['name' => 'Matrix 2026', 'status' => 'draft']);
        $matrix1->grades()->createMany([
            ['min_score' => 0, 'max_score' => 49.99, 'grade' => 'D'],
            ['min_score' => 50, 'max_score' => 79.99, 'grade' => 'B'],
            ['min_score' => 80, 'max_score' => 100, 'grade' => 'A'],
        ]);
        $matrix1->predicates()->createMany([
            ['min_score' => 0, 'max_score' => 65.99, 'predicate' => 'Belum Memuaskan'],
            ['min_score' => 66, 'max_score' => 84.99, 'predicate' => 'Baik'],
            ['min_score' => 85, 'max_score' => 100, 'predicate' => 'Sangat Baik'],
        ]);

        $service->approveMatrix($matrix1);
        $this->assertSame('approved', $matrix1->fresh()->status);

        // Second approved matrix must be rejected
        $matrix2 = GradeMatrix::create(['name' => 'Matrix Duplicate', 'status' => 'draft']);
        try {
            $service->approveMatrix($matrix2);
            $this->fail('Expected single approved matrix ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        // FIXED range checks (legacy Odoo had range_score_high <= score AND range_score_low >= score!)
        $this->assertSame('D', $service->lookupGrade($matrix1, 25));
        $this->assertSame('B', $service->lookupGrade($matrix1, 66.67));
        $this->assertSame('A', $service->lookupGrade($matrix1, 100));
        $this->assertSame('Belum Memuaskan', $service->lookupPredicate($matrix1, 50));
        $this->assertSame('Baik', $service->lookupPredicate($matrix1, 66.67));
        $this->assertSame('Sangat Baik', $service->lookupPredicate($matrix1, 90));

        // Transcript breakdown by unit & question type
        $fot = FieldOfTest::create(['code' => 'MR', 'name' => 'MR']);
        $scheme = CertificationScheme::create(['field_of_test_id' => $fot->id, 'code' => 'MR1', 'name' => 'MR 1', 'priority' => 1]);
        $unitA = CompetencyUnit::create(['certification_scheme_id' => $scheme->id, 'code' => 'UK-A', 'name' => 'Unit A']);
        $unitB = CompetencyUnit::create(['certification_scheme_id' => $scheme->id, 'code' => 'UK-B', 'name' => 'Unit B']);
        $typeK = QuestionType::create(['code' => '03', 'name' => 'Knowledge']);
        $typeS = QuestionType::create(['code' => '01', 'name' => 'Skill']);
        $bp = ExamBlueprint::create(['certification_scheme_id' => $scheme->id, 'code' => 'BP1', 'questions_per_session' => 3]);

        $q1 = Question::create(['exam_blueprint_id' => $bp->id, 'competency_unit_id' => $unitA->id, 'question_type_id' => $typeK->id, 'code' => 'Q1', 'question_text' => 'Q1?']);
        $q2 = Question::create(['exam_blueprint_id' => $bp->id, 'competency_unit_id' => $unitA->id, 'question_type_id' => $typeK->id, 'code' => 'Q2', 'question_text' => 'Q2?']);
        $q3 = Question::create(['exam_blueprint_id' => $bp->id, 'competency_unit_id' => $unitB->id, 'question_type_id' => $typeS->id, 'code' => 'Q3', 'question_text' => 'Q3?']);

        $result = ExamResult::create(['exam_blueprint_id' => $bp->id, 'certification_scheme_id' => $scheme->id, 'score' => 66.67, 'status' => 'competent']);
        $result->answers()->createMany([
            ['question_id' => $q1->id, 'is_correct' => true],
            ['question_id' => $q2->id, 'is_correct' => true],
            ['question_id' => $q3->id, 'is_correct' => false],
        ]);

        $transcript = $service->generateForExamResult($result);
        $this->assertNotNull($transcript);
        $this->assertSame(66.67, $transcript->overall_score);
        $this->assertSame('Baik', $transcript->predicate);
        $this->assertCount(2, $transcript->unitScores);
        $this->assertCount(2, $transcript->questionTypeScores);
        $this->assertSame('A', $transcript->unitScores->firstWhere('unit_code', 'UK-A')->grade);
        $this->assertSame('D', $transcript->unitScores->firstWhere('unit_code', 'UK-B')->grade);
    }
}
