<?php

namespace App\Services;

use App\Models\ExamComposition;
use App\Models\Question;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExamCompositionService
{
    public function confirm(ExamComposition $composition): ExamComposition
    {
        $composition->loadMissing(['examBlueprint', 'lines']);
        $blueprint = $composition->examBlueprint;

        $total = 0;
        foreach ($composition->lines as $line) {
            $available = Question::query()
                ->where('exam_blueprint_id', $blueprint->id)
                ->where('is_active', true)
                ->where('competency_unit_id', $line->competency_unit_id)
                ->where('question_type_id', $line->question_type_id)
                ->count();

            if ($available < $line->question_count) {
                throw ValidationException::withMessages([
                    'lines' => "Jumlah soal aktif ({$available}) kurang dari kebutuhan komposisi ({$line->question_count}).",
                ]);
            }

            $total += (int) $line->question_count;
        }

        if ((int) $blueprint->questions_per_session !== $total) {
            throw ValidationException::withMessages([
                'lines' => "Total komposisi soal ({$total}) harus sama dengan jumlah soal per sesi skema uji ({$blueprint->questions_per_session}).",
            ]);
        }

        $composition->update([
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);

        return $composition->fresh();
    }

    public function approve(ExamComposition $composition): ExamComposition
    {
        return DB::transaction(function () use ($composition): ExamComposition {
            $composition->loadMissing(['examBlueprint', 'lines']);
            $blueprint = $composition->examBlueprint;

            $total = (int) $composition->lines->sum('question_count');
            if ((int) $blueprint->questions_per_session !== $total) {
                throw ValidationException::withMessages([
                    'lines' => "Total komposisi soal ({$total}) harus sama dengan jumlah soal per sesi skema uji ({$blueprint->questions_per_session}).",
                ]);
            }

            ExamComposition::query()
                ->where('exam_blueprint_id', $blueprint->id)
                ->whereKeyNot($composition->id)
                ->update(['is_active' => false]);

            $composition->update([
                'status' => 'approved',
                'is_active' => true,
                'approved_at' => now(),
            ]);

            $blueprint->update(['has_active_composition' => true]);

            return $composition->fresh();
        });
    }
}
