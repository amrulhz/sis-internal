<?php

namespace App\Services;

use App\Models\ExamResult;
use App\Models\GradeMatrix;
use App\Models\GradeTranscript;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GradeTranscriptService
{
    public function approveMatrix(GradeMatrix $matrix): GradeMatrix
    {
        $otherApproved = GradeMatrix::query()
            ->where('status', 'approved')
            ->whereKeyNot($matrix->id)
            ->exists();

        if ($otherApproved) {
            throw ValidationException::withMessages([
                'status' => 'Hanya satu matrix nilai yang dapat berstatus Disetujui.',
            ]);
        }

        $matrix->update(['status' => 'approved']);

        return $matrix->fresh();
    }

    /**
     * FIXED range check (legacy Odoo had range_score_high <= score AND range_score_low >= score inverted!).
     */
    public function lookupGrade(GradeMatrix $matrix, float $score): ?string
    {
        return $matrix->grades()
            ->where('min_score', '<=', $score)
            ->where('max_score', '>=', $score)
            ->orderByDesc('min_score')
            ->value('grade');
    }

    /**
     * FIXED range check (legacy Odoo had range_score_high <= score AND range_score_low >= score inverted!).
     */
    public function lookupPredicate(GradeMatrix $matrix, float $score): ?string
    {
        return $matrix->predicates()
            ->where('min_score', '<=', $score)
            ->where('max_score', '>=', $score)
            ->orderByDesc('min_score')
            ->value('predicate');
    }

    public function generateForExamResult(ExamResult $examResult): ?GradeTranscript
    {
        $answers = $examResult->answers()
            ->with(['question:id,competency_unit_id,question_type_id', 'question.competencyUnit:id,code'])
            ->get();

        if ($answers->isEmpty()) {
            return null;
        }

        return DB::transaction(function () use ($examResult, $answers): GradeTranscript {
            $total = $answers->count();
            $correct = $answers->where('is_correct', true)->count();
            $overallScore = round(($correct / $total) * 100, 2);

            $activeMatrix = GradeMatrix::query()->where('status', 'approved')->first();
            $predicate = $activeMatrix !== null ? $this->lookupPredicate($activeMatrix, $overallScore) : null;

            $transcript = GradeTranscript::query()->updateOrCreate(
                ['exam_result_id' => $examResult->id],
                [
                    'exam_blueprint_id' => $examResult->exam_blueprint_id,
                    'overall_score' => $overallScore,
                    'predicate' => $predicate,
                ],
            );

            $transcript->unitScores()->delete();
            $transcript->questionTypeScores()->delete();

            $byUnit = [];
            $byType = [];

            foreach ($answers as $answer) {
                $unitId = $answer->question?->competency_unit_id;
                $unitCode = $answer->question?->competencyUnit?->code;
                $typeId = $answer->question?->question_type_id;
                $hit = $answer->is_correct ? 1 : 0;

                $unitKey = $unitId ?? 'null';
                $byUnit[$unitKey] ??= ['id' => $unitId, 'code' => $unitCode, 'total' => 0, 'correct' => 0];
                $byUnit[$unitKey]['total']++;
                $byUnit[$unitKey]['correct'] += $hit;

                $typeKey = $typeId ?? 'null';
                $byType[$typeKey] ??= ['id' => $typeId, 'total' => 0, 'correct' => 0];
                $byType[$typeKey]['total']++;
                $byType[$typeKey]['correct'] += $hit;
            }

            foreach ($byUnit as $bucket) {
                $score = round(($bucket['correct'] / $bucket['total']) * 100, 2);
                $transcript->unitScores()->create([
                    'competency_unit_id' => $bucket['id'],
                    'unit_code' => $bucket['code'],
                    'score' => $score,
                    'grade' => $activeMatrix !== null ? $this->lookupGrade($activeMatrix, $score) : null,
                ]);
            }

            foreach ($byType as $bucket) {
                $score = round(($bucket['correct'] / $bucket['total']) * 100, 2);
                $transcript->questionTypeScores()->create([
                    'question_type_id' => $bucket['id'],
                    'score' => $score,
                    'grade' => $activeMatrix !== null ? $this->lookupGrade($activeMatrix, $score) : null,
                ]);
            }

            return $transcript->load(['unitScores', 'questionTypeScores']);
        });
    }
}
