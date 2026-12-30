<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MigrateLegacyPhase2 extends Command
{
    protected $signature = 'sis:migrate-legacy-phase2 {--chunk=1000 : Batch size per upsert}';

    protected $description = 'Idempotent ETL migrating Phase 2 data (Activities, Sessions, Schemes, Rooms, Supervisors, Participants + DPT, Change Logs, Affirmation Sequences) from legacy_odoo to sis_lspp.';

    private int $chunkSize = 1000;

    public function handle(): int
    {
        $this->chunkSize = max(100, (int) $this->option('chunk'));
        DB::disableQueryLog();
        DB::connection('legacy_odoo')->disableQueryLog();

        $t0 = microtime(true);
        $this->info('Starting idempotent ETL: legacy_odoo -> sis_lspp (Phase 2)...');

        // 1. Affirmation letter sequences
        $this->migrateAffirmationSequences();

        // 2. Load Phase 1 cursor maps (memory-efficient)
        $cityMap = $this->loadLegacyMap('cities');
        $tukMap = $this->loadLegacyMap('tuk_locations');
        $tukRoomMap = $this->loadLegacyMap('tuk_rooms');
        $instMap = $this->loadLegacyMap('institutions');
        $picMap = $this->loadLegacyMap('institution_pics');
        $partnerMap = $this->loadLegacyMap('partners');
        $schemeMap = $this->loadLegacyMap('certification_schemes');
        $fotMap = $this->loadLegacyMap('field_of_tests');
        $methodMap = $this->loadLegacyMap('test_methods');
        $noteMap = $this->loadLegacyMap('participant_notes');

        // 3. Activities
        $activityMap = $this->migrateChunked(
            'sis_kegiatan',
            'activities',
            fn ($r) => [
                'legacy_id' => $r->id,
                'name' => (string) $r->name,
                'exam_at' => $r->tanggal_uji,
                'registration_open_at' => $r->waktu_pendaftaran,
                'activity_type' => $this->nullIfEmpty($r->tipe_kegiatan) ?? 'register',
                'visibility' => $this->nullIfEmpty($r->jenis_kegiatan) ?? 'public',
                'refreshment_category' => $this->nullIfEmpty($r->cat_refreshment),
                'organizer_institution_id' => $instMap[$r->organizer] ?? null,
                'coordinator_name' => $this->nullIfEmpty($r->koordinator_kegiatan),
                'city_id' => $cityMap[$r->kota] ?? null,
                'tuk_location_id' => $tukMap[$r->tuk] ?? null,
                'host_tuk_location_id' => $tukMap[$r->host] ?? null,
                'currency_code' => 'IDR',
                'budget_source_code' => $this->nullIfEmpty($r->kode_sumber_anggaran) ?? '4',
                'ministry_code' => $this->nullIfEmpty($r->kode_kementrian) ?? '100',
                'status' => $this->nullIfEmpty($r->state) ?? 'draft',
                'is_active' => (bool) ($r->active ?? true),
            ],
            [
                'name', 'exam_at', 'registration_open_at', 'activity_type', 'visibility',
                'refreshment_category', 'organizer_institution_id', 'coordinator_name',
                'city_id', 'tuk_location_id', 'host_tuk_location_id', 'currency_code',
                'budget_source_code', 'ministry_code', 'status', 'is_active',
            ],
            true
        );

        // 4. Activity Sessions
        $sessionMap = $this->migrateChunked(
            'sis_kegiatan_sesi',
            'activity_sessions',
            fn ($r) => [
                'legacy_id' => $r->id,
                'activity_id' => $activityMap[$r->kegiatan] ?? null,
                'code' => Str::limit((string) ($r->kode ?? ''), 64, ''),
                'name' => $this->nullIfEmpty($r->name) ? Str::limit((string) $r->name, 128, '') : null,
                'onsite_reg_window' => $this->nullIfEmpty($r->waktu_registrasi_onsite),
                'start_time' => round((float) ($r->waktu_uji_mulai ?? 0), 2),
                'end_time' => round((float) ($r->waktu_uji_akhir ?? 0), 2),
                'quota' => (int) ($r->kuota ?? 0),
                'assessor_1_id' => $partnerMap[$r->asesor_1] ?? null,
                'assessor_2_id' => $partnerMap[$r->asesor_2] ?? null,
                'expert_id' => $partnerMap[$r->expert] ?? null,
                'meeting_url' => $this->nullIfEmpty($r->meet_url),
                'meeting_description' => $this->nullIfEmpty($r->meet_description),
            ],
            [
                'activity_id', 'code', 'name', 'onsite_reg_window', 'start_time', 'end_time',
                'quota', 'assessor_1_id', 'assessor_2_id', 'expert_id', 'meeting_url', 'meeting_description',
            ],
            true
        );

        // 5. Activity Schemes (also capture legacy activity_scheme_id -> new test_method_id)
        $activitySchemeMethodMap = [];
        $activitySchemeMap = $this->migrateChunked(
            'sis_kegiatan_skema_sertifikasi',
            'activity_schemes',
            function ($r) use ($activityMap, $sessionMap, $schemeMap, $fotMap, $methodMap, &$activitySchemeMethodMap) {
                $newMethodId = $methodMap[$r->metode_uji] ?? null;
                $activitySchemeMethodMap[$r->id] = $newMethodId;

                return [
                    'legacy_id' => $r->id,
                    'activity_id' => $activityMap[$r->kegiatan] ?? null,
                    'activity_session_id' => $sessionMap[$r->sesi] ?? null,
                    'certification_scheme_id' => $schemeMap[$r->skema_sertifikasi] ?? null,
                    'field_of_test_id' => $fotMap[$r->bidang_uji] ?? null,
                    'test_method_id' => $newMethodId,
                    'code' => $this->nullIfEmpty($r->kode_kegiatan) ? Str::limit((string) $r->kode_kegiatan, 255, '') : null,
                ];
            },
            [
                'activity_id', 'activity_session_id', 'certification_scheme_id',
                'field_of_test_id', 'test_method_id', 'code',
            ],
            true
        );

        // 6. Activity Rooms
        $roomMap = $this->migrateChunked(
            'sis_kegiatan_ruang',
            'activity_rooms',
            fn ($r) => [
                'legacy_id' => $r->id,
                'activity_id' => $activityMap[$r->kegiatan] ?? null,
                'activity_session_id' => $sessionMap[$r->sesi] ?? null,
                'activity_scheme_id' => $activitySchemeMap[$r->skema_sertifikasi] ?? null,
                'tuk_room_id' => $tukRoomMap[$r->ruang] ?? null,
                'code' => $this->nullIfEmpty($r->kode) ? Str::limit((string) $r->kode, 64, '') : null,
                'quota' => (int) ($r->kuota ?? 0),
                'scheme_priority' => (int) ($r->skema_prioritas ?? 0),
            ],
            [
                'activity_id', 'activity_session_id', 'activity_scheme_id',
                'tuk_room_id', 'code', 'quota', 'scheme_priority',
            ],
            true
        );

        // 7. Activity Supervisors (preserve legacy auth_code_1..3 verbatim)
        $supervisorMap = $this->migrateChunked(
            'sis_kegiatan_pengawas',
            'activity_supervisors',
            fn ($r) => [
                'legacy_id' => $r->id,
                'activity_id' => $activityMap[$r->kegiatan] ?? null,
                'activity_room_id' => $roomMap[$r->ruang] ?? null,
                'name' => Str::limit((string) $r->name, 128, ''),
                'max_participants' => (int) ($r->jumlah_peserta ?? 0),
                'auth_code_1' => $this->nullIfEmpty($r->auth_code_1),
                'auth_code_2' => $this->nullIfEmpty($r->auth_code_2),
                'auth_code_3' => $this->nullIfEmpty($r->auth_code_3),
            ],
            [
                'activity_id', 'activity_room_id', 'name', 'max_participants',
                'auth_code_1', 'auth_code_2', 'auth_code_3',
            ],
            true
        );

        // 8. Activity Participants (238,879 rows)
        $this->migrateParticipants(
            $activityMap,
            $sessionMap,
            $activitySchemeMap,
            $activitySchemeMethodMap,
            $schemeMap,
            $fotMap,
            $roomMap,
            $supervisorMap,
            $partnerMap,
            $instMap,
            $picMap,
            $noteMap,
        );

        // 9. Activity Change Logs (271 rows)
        $this->migrateChunked(
            'sis_kegiatan_cancel_log',
            'activity_change_logs',
            fn ($r) => [
                'legacy_id' => $r->id,
                'partner_id' => $partnerMap[$r->peserta] ?? null,
                'old_activity_id' => $activityMap[$r->kegiatan_old] ?? null,
                'new_activity_id' => $activityMap[$r->kegiatan_new] ?? null,
                'old_session_id' => $sessionMap[$r->sesi_old] ?? null,
                'new_session_id' => $sessionMap[$r->sesi_new] ?? null,
                'certification_scheme_id' => $schemeMap[$r->skema_sertifikasi] ?? null,
                'change_type' => $this->nullIfEmpty($r->type) ?? 'cancel',
                'legacy_exam_result_id' => $r->hasil_uji ? (int) $r->hasil_uji : null,
                'reason' => null,
                'performed_by_user_id' => null,
            ],
            [
                'partner_id', 'old_activity_id', 'new_activity_id', 'old_session_id',
                'new_session_id', 'certification_scheme_id', 'change_type', 'legacy_exam_result_id',
            ],
            false
        );

        $this->info(sprintf('Phase 2 ETL completed in %.2fs.', microtime(true) - $t0));

        return self::SUCCESS;
    }

    private function migrateAffirmationSequences(): void
    {
        $now = now()->toDateTimeString();
        $rows = DB::connection('legacy_odoo')
            ->table('sis_kegiatan_penegasan_sequence')
            ->orderBy('id')
            ->get();

        $batch = [];
        foreach ($rows as $r) {
            $batch[] = [
                'scope' => 'affirmation',
                'code' => 'UK',
                'year' => (string) $r->tahun,
                'month' => 0,
                'last_number' => (int) ($r->no_urut ?? 0),
                'legacy_id' => $r->id,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($batch !== []) {
            DB::table('document_sequences')->upsert($batch, ['scope', 'code', 'year'], ['last_number', 'legacy_id', 'updated_at']);
        }

        $this->line(sprintf('  %-36s -> %-26s %9s rows', 'sis_kegiatan_penegasan_sequence', 'document_sequences', number_format(count($batch))));
    }

    /**
     * @param  array<int, int>  $activityMap
     * @param  array<int, int>  $sessionMap
     * @param  array<int, int>  $activitySchemeMap
     * @param  array<int, int|null>  $activitySchemeMethodMap
     * @param  array<int, int>  $schemeMap
     * @param  array<int, int>  $fotMap
     * @param  array<int, int>  $roomMap
     * @param  array<int, int>  $supervisorMap
     * @param  array<int, int>  $partnerMap
     * @param  array<int, int>  $instMap
     * @param  array<int, int>  $picMap
     * @param  array<int, int>  $noteMap
     */
    private function migrateParticipants(
        array $activityMap,
        array $sessionMap,
        array $activitySchemeMap,
        array $activitySchemeMethodMap,
        array $schemeMap,
        array $fotMap,
        array $roomMap,
        array $supervisorMap,
        array $partnerMap,
        array $instMap,
        array $picMap,
        array $noteMap,
    ): void {
        $start = microtime(true);
        $now = now()->toDateTimeString();
        $count = 0;
        $anomalies = 0;
        $dptCount = 0;

        $updateCols = [
            'activity_id', 'activity_session_id', 'activity_scheme_id', 'certification_scheme_id',
            'field_of_test_id', 'test_method_id', 'activity_room_id', 'room_name_snapshot',
            'supervisor_id', 'verified_by_supervisor_id', 'validated_by_supervisor_id',
            'partner_id', 'institution_id', 'registered_by_institution_id', 'pic_id',
            'assessor_1_id', 'assessor_2_id', 'expert_id', 'reviewer_id',
            'seat_number', 'scheme_priority', 'payment_type', 'approved_by',
            'is_fast_track', 'is_e_test', 'is_dpt', 'dpt_method',
            'is_being_taken', 'is_taken', 'is_valid', 'is_invoiced', 'participant_note_id',
            'assessor_1_notified', 'assessor_2_notified', 'expert_notified',
            'meeting_url', 'meeting_description', 'sector', 'status', 'exam_date',
            'has_date_anomaly', 'session_start_time', 'tuk_timezone', 'ip_address',
            'mac_address', 'updated_at',
        ];

        DB::connection('legacy_odoo')
            ->table('sis_kegiatan_peserta')
            ->orderBy('id')
            ->chunkById($this->chunkSize, function ($rows) use (
                $activityMap, $sessionMap, $activitySchemeMap, $activitySchemeMethodMap,
                $schemeMap, $fotMap, $roomMap, $supervisorMap, $partnerMap,
                $instMap, $picMap, $noteMap, $updateCols, $now, &$count, &$anomalies, &$dptCount
            ) {
                $batch = [];
                foreach ($rows as $r) {
                    $examDate = $this->normalizeDate($r->tanggal_uji);
                    $hasAnomaly = $examDate !== null && $examDate < '2000-01-01';
                    if ($hasAnomaly) {
                        $anomalies++;
                    }

                    $dptMethod = $this->nullIfEmpty($r->metode_dpt);
                    $isDpt = ($dptMethod !== null) || (strtoupper((string) ($r->metode_uji_code ?? '')) === 'TLS');
                    if ($isDpt) {
                        $dptCount++;
                    }

                    $batch[] = [
                        'legacy_id' => $r->id,
                        'activity_id' => $activityMap[$r->kegiatan] ?? null,
                        'activity_session_id' => $sessionMap[$r->sesi] ?? null,
                        'activity_scheme_id' => $activitySchemeMap[$r->skema_sertifikasi] ?? null,
                        'certification_scheme_id' => $schemeMap[$r->skema] ?? null,
                        'field_of_test_id' => $fotMap[$r->bidang_uji] ?? null,
                        'test_method_id' => $activitySchemeMethodMap[$r->skema_sertifikasi] ?? null,
                        'activity_room_id' => $roomMap[$r->ruang] ?? null,
                        'room_name_snapshot' => $this->nullIfEmpty($r->nama_ruang) ? Str::limit((string) $r->nama_ruang, 128, '') : null,
                        'supervisor_id' => $supervisorMap[$r->pengawas] ?? null,
                        'verified_by_supervisor_id' => $supervisorMap[$r->verified_by] ?? null,
                        'validated_by_supervisor_id' => $supervisorMap[$r->validated_by] ?? null,
                        'partner_id' => $partnerMap[$r->peserta] ?? null,
                        'institution_id' => $instMap[$r->institusi2] ?? null,
                        'registered_by_institution_id' => $instMap[$r->registered_by] ?? null,
                        'pic_id' => $picMap[$r->pic] ?? null,
                        'assessor_1_id' => $partnerMap[$r->asesor_1] ?? null,
                        'assessor_2_id' => $partnerMap[$r->asesor_2] ?? null,
                        'expert_id' => $partnerMap[$r->expert] ?? null,
                        'reviewer_id' => $partnerMap[$r->peninjau] ?? null,
                        'seat_number' => $this->nullIfEmpty($r->nomor_kursi),
                        'scheme_priority' => (int) ($r->skema_prioritas ?? 0),
                        'payment_type' => $this->nullIfEmpty($r->tipe_pembayaran),
                        'approved_by' => $this->nullIfEmpty($r->approved_by),
                        'is_fast_track' => (bool) ($r->is_fast_track ?? false),
                        'is_e_test' => (bool) ($r->is_e_test ?? false),
                        'is_dpt' => $isDpt,
                        'dpt_method' => $dptMethod ? Str::limit($dptMethod, 64, '') : null,
                        'is_being_taken' => (bool) ($r->is_being_taken ?? false),
                        'is_taken' => (bool) ($r->is_taken ?? false),
                        'is_valid' => (bool) ($r->is_valid ?? false),
                        'is_invoiced' => $r->ditagihkan === null ? null : (bool) $r->ditagihkan,
                        'participant_note_id' => $noteMap[$r->keterangan] ?? null,
                        'assessor_1_notified' => (bool) ($r->asesor_1_sent ?? false),
                        'assessor_2_notified' => (bool) ($r->asesor_2_sent ?? false),
                        'expert_notified' => (bool) ($r->expert_sent ?? false),
                        'meeting_url' => $this->nullIfEmpty($r->meet_url),
                        'meeting_description' => $this->nullIfEmpty($r->meet_description),
                        'sector' => $r->sector !== null ? (int) $r->sector : null,
                        'status' => $this->nullIfEmpty($r->state) ?? 'registered',
                        'exam_date' => $examDate,
                        'has_date_anomaly' => $hasAnomaly,
                        'session_start_time' => $r->sesi_start_time !== null ? round((float) $r->sesi_start_time, 2) : null,
                        'tuk_timezone' => $this->nullIfEmpty($r->tz_tuk),
                        'ip_address' => $this->nullIfEmpty($r->ip_address),
                        'mac_address' => $this->nullIfEmpty($r->mac_address),
                        'created_at' => $r->create_date ?? $now,
                        'updated_at' => $r->write_date ?? $now,
                    ];
                }

                if ($batch !== []) {
                    $colCount = max(1, count($batch[0]));
                    $safeBatchSize = max(1, intdiv(50000, $colCount));
                    foreach (array_chunk($batch, $safeBatchSize) as $subBatch) {
                        DB::table('activity_participants')->upsert($subBatch, ['legacy_id'], $updateCols);
                    }
                    $count += count($batch);
                }
            }, 'id');

        $this->line(sprintf(
            '  %-36s -> %-26s %9s rows (%.2fs, DPT: %s, anomalies: %d)',
            'sis_kegiatan_peserta',
            'activity_participants',
            number_format($count),
            microtime(true) - $start,
            number_format($dptCount),
            $anomalies
        ));
    }

    /**
     * @param  array<int, string>  $updateColumns
     * @return array<int, int>
     */
    private function migrateChunked(
        string $legacyTable,
        string $targetTable,
        callable $mapper,
        array $updateColumns,
        bool $returnMap,
    ): array {
        $start = microtime(true);
        $now = now()->toDateTimeString();
        $count = 0;

        DB::connection('legacy_odoo')
            ->table($legacyTable)
            ->orderBy('id')
            ->chunkById($this->chunkSize, function ($rows) use ($targetTable, $mapper, $updateColumns, $now, &$count) {
                $batch = [];
                foreach ($rows as $r) {
                    $row = $mapper($r);
                    $row['created_at'] = $r->create_date ?? $now;
                    $row['updated_at'] = $r->write_date ?? $now;
                    $batch[] = $row;
                }

                if ($batch !== []) {
                    $colCount = max(1, count($batch[0]));
                    $safeBatchSize = max(1, intdiv(50000, $colCount));
                    foreach (array_chunk($batch, $safeBatchSize) as $subBatch) {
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

    private function nullIfEmpty(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function normalizeDate(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        $date = substr(trim($value), 0, 10);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : null;
    }
}
