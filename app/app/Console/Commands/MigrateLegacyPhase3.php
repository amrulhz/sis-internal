<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MigrateLegacyPhase3 extends Command
{
    protected $signature = 'sis:migrate-legacy-phase3
        {--chunk=2000 : Batch size for exam_results and small tables}
        {--answers-chunk=4000 : Batch size for 3.23M exam_result_answers}
        {--skip-answers : Skip migrating exam_result_answers}';

    protected $description = 'Idempotent ETL migrating Phase 3 data (Bank Soal, Passing Scores, Exam Results + activity_participant_id backfill, and 3.23M Exam Result Answers) from legacy_odoo to sis_lspp with zero MVCC bloat on unchanged re-runs.';

    private const STATUS_MAP = [
        'absen' => 'absent',
        'abort' => 'aborted',
        'not_continued' => 'not_continued',
        'rescheduled' => 'rescheduled',
        'not_competent' => 'not_competent',
        'competent' => 'competent',
    ];

    public function handle(): int
    {
        $chunkSize = max(200, (int) $this->option('chunk'));
        $answersChunk = max(500, min(6000, (int) $this->option('answers-chunk')));

        DB::disableQueryLog();
        DB::connection('legacy_odoo')->disableQueryLog();

        $t0 = microtime(true);
        $this->info('Starting idempotent ETL: legacy_odoo -> sis_lspp (Phase 3)...');

        $schemeMap = $this->loadLegacyMap('certification_schemes');
        $unitMap = $this->loadLegacyMap('competency_units');
        $instMap = $this->loadLegacyMap('institutions');

        // 1. Question Types (3 rows)
        $questionTypeMap = $this->migrateSimple(
            'sis_bs_jenis_soal',
            'question_types',
            fn ($r) => [
                'legacy_id' => $r->id,
                'code' => Str::limit((string) $r->code, 32, ''),
                'name' => Str::limit((string) $r->name, 128, ''),
                'is_active' => (bool) ($r->active ?? true),
            ],
            ['code', 'name', 'is_active'],
            $chunkSize,
            true
        );

        // 2. Exam Blueprints (47 rows)
        $blueprintMap = $this->migrateSimple(
            'sis_bs_skema_uji',
            'exam_blueprints',
            fn ($r) => [
                'legacy_id' => $r->id,
                'certification_scheme_id' => $schemeMap[$r->skema_sertifikasi] ?? null,
                'code' => Str::limit((string) $r->code, 32, ''),
                'language_code' => 'id_ID',
                'duration_hours' => round((float) ($r->duration ?? 0), 2),
                'standard_score' => round((float) ($r->standard_score ?? 66), 2),
                'min_questions' => $r->min_pertanyaan !== null ? (int) $r->min_pertanyaan : null,
                'questions_per_session' => (int) ($r->total_questions_displayed ?? 0),
                'terms_html' => $r->ketentuan,
                'randomize_questions' => (bool) ($r->is_random_questions ?? true),
                'randomize_answers' => (bool) ($r->is_random_answers ?? true),
                'has_active_composition' => (bool) ($r->is_had_komposisi ?? false),
                'sector' => (int) ($r->sector ?? 2),
                'status' => $r->state ?: 'draft',
                'is_active' => (bool) ($r->active ?? true),
            ],
            [
                'certification_scheme_id', 'code', 'language_code', 'duration_hours',
                'standard_score', 'min_questions', 'questions_per_session', 'terms_html',
                'randomize_questions', 'randomize_answers', 'has_active_composition',
                'sector', 'status', 'is_active',
            ],
            $chunkSize,
            true
        );

        // 3. Questions (3,284 rows) - raw upsert bypasses Eloquent saved hook to preserve legacy blueprint status
        $questionMap = $this->migrateSimple(
            'sis_bs_pertanyaan',
            'questions',
            fn ($r) => [
                'legacy_id' => $r->id,
                'exam_blueprint_id' => $blueprintMap[$r->skema_uji] ?? null,
                'question_type_id' => $questionTypeMap[$r->jenis_soal] ?? null,
                'competency_unit_id' => $unitMap[$r->unit_kompetensi] ?? null,
                'code' => Str::limit((string) $r->code, 32, ''),
                'question_text' => (string) $r->question,
                'question_format' => $r->type ?: 'pilihan_ganda',
                'is_active' => (bool) ($r->active ?? true),
            ],
            [
                'exam_blueprint_id', 'question_type_id', 'competency_unit_id',
                'code', 'question_text', 'question_format', 'is_active',
            ],
            $chunkSize,
            true
        );

        // 4. Question Options (17,502 rows; 4,242 have NULL question_id)
        $optionMap = $this->migrateSimple(
            'sis_bs_opsi_jawaban',
            'question_options',
            fn ($r) => [
                'legacy_id' => $r->id,
                'question_id' => $questionMap[$r->pertanyaan] ?? null,
                'answer_text' => (string) $r->answer,
                'is_correct' => (bool) ($r->is_correct ?? false),
                'is_active' => (bool) ($r->active ?? true),
            ],
            ['question_id', 'answer_text', 'is_correct', 'is_active'],
            $chunkSize,
            true
        );

        // 5. Compositions & Lines (1 + 1 rows)
        $compMap = $this->migrateSimple(
            'sis_bs_komposisi',
            'exam_compositions',
            fn ($r) => [
                'legacy_id' => $r->id,
                'exam_blueprint_id' => $blueprintMap[$r->skema_uji] ?? null,
                'language_code' => 'id_ID',
                'status' => $r->state ?: 'draft',
                'is_active' => ($r->state === 'approved'),
                'confirmed_at' => $r->tanggal_confirm,
                'approved_at' => $r->tanggal_approve,
            ],
            ['exam_blueprint_id', 'language_code', 'status', 'is_active', 'confirmed_at', 'approved_at'],
            $chunkSize,
            true
        );

        $this->migrateSimple(
            'sis_bs_komposisi_line',
            'exam_composition_lines',
            fn ($r) => [
                'legacy_id' => $r->id,
                'exam_composition_id' => $compMap[$r->komposisi] ?? null,
                'competency_unit_id' => $unitMap[$r->unit_kompetensi] ?? null,
                'question_type_id' => $questionTypeMap[$r->jenis_soal] ?? null,
                'question_count' => (int) ($r->jumlah_soal ?? 0),
            ],
            ['exam_composition_id', 'competency_unit_id', 'question_type_id', 'question_count'],
            $chunkSize,
            false
        );

        // 6. Passing Scores (8 rows)
        $passingScoreMap = $this->migrateSimple(
            'sis_bs_score',
            'passing_scores',
            fn ($r) => [
                'legacy_id' => $r->id,
                'institution_id' => $instMap[$r->institusi] ?? null,
                'exam_blueprint_id' => $blueprintMap[$r->skema_uji] ?? null,
                'standard_score' => round((float) ($r->standard_score ?? 66), 2),
                'start_date' => $r->tanggal_mulai,
                'end_date' => $r->tanggal_berakhir,
                'show_result' => (bool) ($r->is_show ?? true),
                'status' => $r->state ?: 'draft',
                'confirmed_at' => $r->tanggal_confirm,
                'approved_at' => $r->tanggal_approve,
            ],
            [
                'institution_id', 'exam_blueprint_id', 'standard_score',
                'start_date', 'end_date', 'show_result', 'status', 'confirmed_at', 'approved_at',
            ],
            $chunkSize,
            true
        );

        unset($unitMap, $questionTypeMap, $compMap);

        // 7. Exam Results (208,010 rows)
        $activityMap = $this->loadLegacyMap('activities');
        $partnerMap = $this->loadLegacyMap('partners');

        $this->migrateExamResults(
            $activityMap,
            $partnerMap,
            $instMap,
            $schemeMap,
            $blueprintMap,
            $passingScoreMap,
            $chunkSize,
        );

        unset($activityMap, $partnerMap, $instMap, $schemeMap, $blueprintMap, $passingScoreMap);

        // 8. Backfill exam_results.activity_participant_id
        $this->backfillActivityParticipantIds();

        // 9. Exam Result Answers (3,229,180 rows)
        if (! $this->option('skip-answers')) {
            $examResultMap = $this->loadLegacyMap('exam_results');
            $this->migrateExamResultAnswers($examResultMap, $questionMap, $optionMap, $answersChunk);
        }

        $this->info(sprintf('Phase 3 ETL completed in %.2fs.', microtime(true) - $t0));

        return self::SUCCESS;
    }

    /**
     * @param  array<int, int>  $activityMap
     * @param  array<int, int>  $partnerMap
     * @param  array<int, int>  $instMap
     * @param  array<int, int>  $schemeMap
     * @param  array<int, int>  $blueprintMap
     * @param  array<int, int>  $passingScoreMap
     */
    private function migrateExamResults(
        array $activityMap,
        array $partnerMap,
        array $instMap,
        array $schemeMap,
        array $blueprintMap,
        array $passingScoreMap,
        int $chunkSize,
    ): void {
        $start = microtime(true);
        $now = now()->toDateTimeString();
        $count = 0;
        $anomalies = 0;

        $cols = [
            'verification_token', 'legacy_hash', 'activity_id', 'partner_id',
            'institution_id', 'certification_scheme_id', 'exam_blueprint_id',
            'passing_score_id', 'assessor_1_id', 'assessor_2_id', 'reviewer_id',
            'score', 'standard_score', 'total_correct', 'total_wrong',
            'started_at', 'finished_at', 'status', 'is_approved', 'is_visible',
            'is_fast_track', 'is_dpt', 'has_score_anomaly', 'notes', 'is_active',
            'legacy_id', 'created_at', 'updated_at',
        ];
        // Never overwrite verification_token on re-run so QR tokens stay immutable.
        $updateCols = array_values(array_diff($cols, ['verification_token', 'legacy_id', 'created_at']));
        $safeChunk = min($chunkSize, max(1, intdiv(50000, count($cols))));

        $colList = implode(', ', $cols);
        $setClause = implode(', ', array_map(fn ($c) => "{$c} = EXCLUDED.{$c}", $updateCols));
        $diffLeft = implode(', ', array_map(fn ($c) => "exam_results.{$c}", array_diff($updateCols, ['updated_at'])));
        $diffRight = implode(', ', array_map(fn ($c) => "EXCLUDED.{$c}", array_diff($updateCols, ['updated_at'])));
        $rowPlaceholder = '('.implode(', ', array_fill(0, count($cols), '?')).')';

        DB::connection('legacy_odoo')
            ->table('sis_test_hasil_uji')
            ->select([
                'id', 'hash', 'kegiatan', 'peserta_uji', 'institusi',
                'skema_sertifikasi', 'skema_uji', 'standard_score_config',
                'asesor1', 'asesor2', 'peninjau', 'score', 'standard_score',
                'total_correct', 'total_wrong', 'start_time', 'end_time',
                'state', 'is_approved', 'is_show', 'is_fast_track', 'is_dpt',
                'keterangan', 'active', 'create_date', 'write_date',
            ])
            ->orderBy('id')
            ->chunkById($safeChunk, function ($rows) use (
                $activityMap, $partnerMap, $instMap, $schemeMap, $blueprintMap, $passingScoreMap,
                $colList, $setClause, $diffLeft, $diffRight, $rowPlaceholder,
                $now, &$count, &$anomalies
            ) {
                $bindings = [];
                $placeholders = [];
                foreach ($rows as $r) {
                    $score = round((float) ($r->score ?? 0), 2);
                    $hasAnomaly = $score > 100.0;
                    if ($hasAnomaly) {
                        $anomalies++;
                    }
                    $rawState = trim((string) ($r->state ?? 'not_competent'));
                    $status = self::STATUS_MAP[$rawState] ?? 'not_competent';
                    $hash = $r->hash !== null && trim((string) $r->hash) !== '' ? trim((string) $r->hash) : null;

                    array_push(
                        $bindings,
                        (string) Str::uuid(),
                        $hash,
                        $activityMap[$r->kegiatan] ?? null,
                        $partnerMap[$r->peserta_uji] ?? null,
                        $instMap[$r->institusi] ?? null,
                        $schemeMap[$r->skema_sertifikasi] ?? null,
                        $blueprintMap[$r->skema_uji] ?? null,
                        $passingScoreMap[$r->standard_score_config] ?? null,
                        $partnerMap[$r->asesor1] ?? null,
                        $partnerMap[$r->asesor2] ?? null,
                        $partnerMap[$r->peninjau] ?? null,
                        $score,
                        round((float) ($r->standard_score ?? 66), 2),
                        (int) round((float) ($r->total_correct ?? 0)),
                        (int) round((float) ($r->total_wrong ?? 0)),
                        $r->start_time,
                        $r->end_time,
                        $status,
                        (bool) ($r->is_approved ?? true),
                        (bool) ($r->is_show ?? false),
                        (bool) ($r->is_fast_track ?? false),
                        $r->is_dpt === null ? null : (bool) $r->is_dpt,
                        $hasAnomaly,
                        $r->keterangan,
                        (bool) ($r->active ?? true),
                        (int) $r->id,
                        $r->create_date ?? $now,
                        $r->write_date ?? $now,
                    );
                    $placeholders[] = $rowPlaceholder;
                }

                if ($placeholders !== []) {
                    $sql = "INSERT INTO exam_results ({$colList}) VALUES ".implode(', ', $placeholders)
                        ." ON CONFLICT (legacy_id) DO UPDATE SET {$setClause}"
                        ." WHERE ({$diffLeft}) IS DISTINCT FROM ({$diffRight})";
                    DB::statement($sql, $bindings);
                    $count += count($placeholders);
                }
            }, 'id');

        $this->line(sprintf(
            '  %-36s -> %-26s %9s rows (%.2fs, score anomalies: %d)',
            'sis_test_hasil_uji',
            'exam_results',
            number_format($count),
            microtime(true) - $start,
            $anomalies
        ));
    }

    private function backfillActivityParticipantIds(): void
    {
        $start = microtime(true);
        $updated = DB::affectingStatement('
            UPDATE exam_results er
            SET activity_participant_id = sub.ap_id
            FROM (
                SELECT DISTINCT ON (er2.id) er2.id AS er_id, ap.id AS ap_id
                FROM exam_results er2
                JOIN activity_participants ap
                  ON ap.activity_id = er2.activity_id
                 AND ap.partner_id = er2.partner_id
                WHERE er2.activity_participant_id IS NULL
                ORDER BY er2.id, (ap.certification_scheme_id = er2.certification_scheme_id) DESC, ap.id ASC
            ) sub
            WHERE er.id = sub.er_id
        ');

        $this->line(sprintf(
            '  %-36s -> %-26s %9s rows (%.2fs)',
            'backfill activity_participant_id',
            'exam_results',
            number_format($updated),
            microtime(true) - $start
        ));
    }

    /**
     * @param  array<int, int>  $examResultMap
     * @param  array<int, int>  $questionMap
     * @param  array<int, int>  $optionMap
     */
    private function migrateExamResultAnswers(
        array $examResultMap,
        array $questionMap,
        array $optionMap,
        int $answersChunk,
    ): void {
        $start = microtime(true);
        $now = now()->toDateTimeString();
        $count = 0;
        $lastLog = 0;

        $rowPlaceholder = '(?,?,?,?,?,?,?,?)';

        DB::connection('legacy_odoo')
            ->table('sis_test_hasil_uji_jawaban')
            ->select(['id', 'hasil_uji', 'soal', 'jawaban', 'correct', 'active', 'create_date', 'write_date'])
            ->orderBy('id')
            ->chunkById($answersChunk, function ($rows) use (
                $examResultMap, $questionMap, $optionMap,
                $rowPlaceholder, $now, $start, &$count, &$lastLog
            ) {
                $bindings = [];
                $placeholders = [];
                foreach ($rows as $r) {
                    $bindings[] = $examResultMap[$r->hasil_uji] ?? null;
                    $bindings[] = $questionMap[$r->soal] ?? null;
                    $bindings[] = $optionMap[$r->jawaban] ?? null;
                    $bindings[] = (bool) ($r->correct ?? false);
                    $bindings[] = (bool) ($r->active ?? true);
                    $bindings[] = (int) $r->id;
                    $bindings[] = $r->create_date ?? $now;
                    $bindings[] = $r->write_date ?? $now;
                    $placeholders[] = $rowPlaceholder;
                }

                if ($placeholders !== []) {
                    $sql = 'INSERT INTO exam_result_answers (exam_result_id, question_id, question_option_id, is_correct, is_active, legacy_id, created_at, updated_at) VALUES '
                        .implode(', ', $placeholders)
                        .' ON CONFLICT (legacy_id) DO UPDATE SET'
                        .' exam_result_id = EXCLUDED.exam_result_id,'
                        .' question_id = EXCLUDED.question_id,'
                        .' question_option_id = EXCLUDED.question_option_id,'
                        .' is_correct = EXCLUDED.is_correct,'
                        .' is_active = EXCLUDED.is_active,'
                        .' updated_at = EXCLUDED.updated_at'
                        .' WHERE (exam_result_answers.exam_result_id, exam_result_answers.question_id, exam_result_answers.question_option_id, exam_result_answers.is_correct, exam_result_answers.is_active)'
                        .' IS DISTINCT FROM (EXCLUDED.exam_result_id, EXCLUDED.question_id, EXCLUDED.question_option_id, EXCLUDED.is_correct, EXCLUDED.is_active)';
                    DB::statement($sql, $bindings);
                    $count += count($placeholders);
                }

                if ($count - $lastLog >= 500000) {
                    $lastLog = $count;
                    $this->line(sprintf('    ... exam_result_answers progress: %s rows (%.1fs)', number_format($count), microtime(true) - $start));
                }
            }, 'id');

        $this->line(sprintf(
            '  %-36s -> %-26s %9s rows (%.2fs)',
            'sis_test_hasil_uji_jawaban',
            'exam_result_answers',
            number_format($count),
            microtime(true) - $start
        ));
    }

    /**
     * @param  array<int, string>  $updateColumns
     * @return array<int, int>
     */
    private function migrateSimple(
        string $legacyTable,
        string $targetTable,
        callable $mapper,
        array $updateColumns,
        int $chunkSize,
        bool $returnMap,
    ): array {
        $start = microtime(true);
        $now = now()->toDateTimeString();
        $count = 0;

        DB::connection('legacy_odoo')
            ->table($legacyTable)
            ->orderBy('id')
            ->chunkById($chunkSize, function ($rows) use ($targetTable, $mapper, $updateColumns, $now, &$count) {
                $batch = [];
                foreach ($rows as $r) {
                    $row = $mapper($r);
                    $row['created_at'] = $r->create_date ?? $now;
                    $row['updated_at'] = $r->write_date ?? $now;
                    $batch[] = $row;
                }

                if ($batch !== []) {
                    $colCount = max(1, count($batch[0]));
                    $safeBatch = max(1, intdiv(50000, $colCount));
                    foreach (array_chunk($batch, $safeBatch) as $subBatch) {
                        DB::table($targetTable)->upsert($subBatch, ['legacy_id'], [...$updateColumns, 'updated_at']);
                    }
                    $count += count($batch);
                }
            }, 'id');

        $this->line(sprintf('  %-36s -> %-26s %9s rows (%.2fs)', $legacyTable, $targetTable, number_format($count), microtime(true) - $start));

        return $returnMap ? $this->loadLegacyMap($targetTable) : [];
    }

    /**
     * @return array<int, int>
     */
    private function loadLegacyMap(string $table): array
    {
        $map = [];
        foreach (DB::table($table)->select('id', 'legacy_id')->whereNotNull('legacy_id')->cursor() as $row) {
            $map[(int) $row->legacy_id] = (int) $row->id;
        }

        return $map;
    }
}
