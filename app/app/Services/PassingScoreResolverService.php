<?php

namespace App\Services;

use App\Models\CertificationScheme;
use App\Models\ExamBlueprint;
use App\Models\PassingScore;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class PassingScoreResolverService
{
    private const SPECIAL_SCHEME_NAMES = [
        'Kepatuhan Perbankan - Executive',
        'Kepatuhan Perbankan - Executive Syariah',
    ];

    /**
     * Resolves passing score with legacy priority:
     *   1. Approved PassingScore override for (exam_blueprint, institution|null, date in range)
     *   2. ExamBlueprint.standard_score (if > 0)
     *   3. 67.0 for special schemes (Treasury Dealer / Kepatuhan Perbankan Executive), else 66.0
     *
     * @return array{standard_score: float, passing_score_id: int|null, is_visible: bool}
     */
    public function resolve(
        ?ExamBlueprint $blueprint,
        ?CertificationScheme $scheme,
        ?int $institutionId,
        ?Carbon $examDate = null,
    ): array {
        $dateStr = ($examDate ?? Carbon::now())->toDateString();

        if ($blueprint !== null) {
            $override = PassingScore::query()
                ->where('exam_blueprint_id', $blueprint->id)
                ->where('status', 'approved')
                ->whereDate('start_date', '<=', $dateStr)
                ->whereDate('end_date', '>=', $dateStr)
                ->where(function ($q) use ($institutionId): void {
                    if ($institutionId !== null) {
                        $q->where('institution_id', $institutionId)
                            ->orWhereNull('institution_id');
                    } else {
                        $q->whereNull('institution_id');
                    }
                })
                // Prefer institution-specific override over global (NULL)
                ->orderByRaw('CASE WHEN institution_id IS NOT NULL THEN 0 ELSE 1 END')
                ->orderByDesc('id')
                ->first();

            if ($override !== null && (float) $override->standard_score > 0) {
                return [
                    'standard_score' => (float) $override->standard_score,
                    'passing_score_id' => $override->id,
                    'is_visible' => (bool) $override->show_result,
                ];
            }

            if ((float) $blueprint->standard_score > 0) {
                return [
                    'standard_score' => (float) $blueprint->standard_score,
                    'passing_score_id' => null,
                    'is_visible' => false,
                ];
            }
        }

        $scheme?->loadMissing('fieldOfTest:id,name');
        $isSpecial = $scheme !== null && (
            $scheme->fieldOfTest?->name === 'Treasury Dealer'
            || in_array($scheme->name, self::SPECIAL_SCHEME_NAMES, true)
        );

        return [
            'standard_score' => $isSpecial ? 67.0 : 66.0,
            'passing_score_id' => null,
            'is_visible' => false,
        ];
    }

    public function validateDateRange(
        ?int $institutionId,
        int $blueprintId,
        Carbon $startDate,
        Carbon $endDate,
        ?int $ignoreId = null,
    ): void {
        if ($endDate->lt($startDate)) {
            throw ValidationException::withMessages([
                'end_date' => 'Tanggal berakhir tidak boleh lebih kecil dari tanggal mulai.',
            ]);
        }

        $startStr = $startDate->toDateString();
        $endStr = $endDate->toDateString();

        $overlap = PassingScore::query()
            ->where('exam_blueprint_id', $blueprintId)
            ->when(
                $institutionId !== null,
                fn ($q) => $q->where('institution_id', $institutionId),
                fn ($q) => $q->whereNull('institution_id'),
            )
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->whereDate('start_date', '<=', $endStr)
            ->whereDate('end_date', '>=', $startStr)
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages([
                'start_date' => 'Rentang tanggal bertabrakan dengan konfigurasi standar nilai yang sudah ada.',
            ]);
        }
    }
}
