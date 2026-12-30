<?php

namespace App\Console\Commands;

use App\Models\City;
use App\Models\EducationLevel;
use App\Models\Institution;
use App\Models\JobClassification;
use App\Models\ParticipantType;
use App\Models\Partner;
use App\Models\PartnerEmployment;
use App\Models\Province;
use App\Services\Excel\Biff8XlsReader;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class SyncExcelProfiles extends Command
{
    protected $signature = 'sis:sync-excel-profiles
        {file? : Path file Excel (.xls) sumber pembaruan profil}
        {--dry-run : Simulasi tanpa menulis ke database}
        {--report= : Path laporan markdown bebas PII}';

    protected $description = 'Sinkronisasi idempotent seluruh kolom profil valid terbaru dari export Excel ke partners eksisting (backup SQL) dengan menjaga histori institusi.';

    public function handle(Biff8XlsReader $reader): int
    {
        $filePath = (string) ($this->argument('file') ?: base_path('../legacy/excel-recovery/2_-_30_NOVEMBER_2026.xls'));
        $reportPath = (string) ($this->option('report') ?: base_path('../docs/laporan-sync-profil-november-2026.md'));
        $dryRun = (bool) $this->option('dry-run');

        $this->info(($dryRun ? '[DRY-RUN] ' : '')."Membaca file Excel: {$filePath}");
        $sheet = $reader->readSheet($filePath, 0, true);

        $headerMap = [];
        foreach ($sheet['headers'] as $colIdx => $headerName) {
            $headerMap[$this->normalize((string) $headerName)] = $colIdx;
        }

        $getVal = function (array $cells, string $col) use ($headerMap): mixed {
            $key = $this->normalize($col);
            if (! isset($headerMap[$key])) {
                return null;
            }

            return $cells[$headerMap[$key]] ?? null;
        };

        // Preload master lookups ordered by id ascending (match ImportExcelRecovery).
        $institutionsByName = [];
        $institutionsByAlias = [];
        foreach (Institution::query()->orderBy('id')->get(['id', 'name', 'alias']) as $inst) {
            $nameKey = $this->normalize((string) $inst->name);
            $aliasKey = $this->normalize((string) $inst->alias);
            if ($nameKey !== '') {
                $institutionsByName[$nameKey] ??= $inst->id;
            }
            if ($aliasKey !== '') {
                $institutionsByAlias[$aliasKey] ??= $inst->id;
            }
        }

        $provincesByName = [];
        foreach (Province::query()->orderBy('id')->get(['id', 'name']) as $prov) {
            $key = $this->normalize((string) $prov->name);
            if ($key !== '') {
                $provincesByName[$key] ??= $prov->id;
            }
        }

        $citiesByProvName = [];
        $citiesByName = [];
        foreach (City::query()->orderBy('id')->get(['id', 'province_id', 'name']) as $city) {
            $key = $this->normalize((string) $city->name);
            if ($key !== '') {
                if ($city->province_id !== null) {
                    $citiesByProvName["{$city->province_id}|{$key}"] ??= $city->id;
                }
                $citiesByName[$key] ??= $city->id;
            }
        }

        $educationsByName = [];
        foreach (EducationLevel::query()->orderBy('id')->get(['id', 'name']) as $edu) {
            $key = $this->normalize((string) $edu->name);
            if ($key !== '') {
                $educationsByName[$key] ??= $edu->id;
            }
        }

        $jobClassesByName = [];
        foreach (JobClassification::query()->orderBy('id')->get(['id', 'name']) as $jc) {
            $key = $this->normalize((string) $jc->name);
            if ($key !== '') {
                $jobClassesByName[$key] ??= $jc->id;
            }
        }

        $participantTypesByName = [];
        foreach (ParticipantType::query()->orderBy('id')->get(['id', 'name']) as $pt) {
            $key = $this->normalize((string) $pt->name);
            if ($key !== '') {
                $participantTypesByName[$key] ??= $pt->id;
            }
        }

        // Keep the latest row (highest legacy_id) per normalized 7-digit NIA across all rows.
        $excelLatest = [];
        foreach ($sheet['rows'] as $rowEntry) {
            $cells = $rowEntry['cells'];
            $rawId = $this->cleanString($getVal($cells, 'id'));
            $legacyId = ($rawId !== null && preg_match('/(\d+)$/', $rawId, $m)) ? (int) $m[1] : 0;

            $nia = $this->cleanNia($getVal($cells, 'nia'));
            if ($nia === null) {
                continue;
            }

            if (! isset($excelLatest[$nia]) || $legacyId >= $excelLatest[$nia]['legacy_id']) {
                $excelLatest[$nia] = [
                    'legacy_id' => $legacyId,
                    'cells' => $cells,
                ];
            }
        }

        // Scope strictly to backup-SQL partners (legacy_id IS NOT NULL).
        $partnersByNia = Partner::withTrashed()
            ->whereNotNull('legacy_id')
            ->whereIn('nia', array_keys($excelLatest))
            ->orderBy('id')
            ->get()
            ->groupBy(fn (Partner $p): string => trim((string) $p->nia));

        $plannedUpdates = [];
        $skippedAmbiguous = 0;
        $alreadySynced = 0;
        $fieldCounts = [];
        $skippedInvalidCounts = [
            'nik_invalid_ignored' => 0,
            'email_invalid_ignored' => 0,
            'dob_implausible_ignored' => 0,
            'institution_unmapped' => 0,
            'province_unmapped' => 0,
            'city_unmapped' => 0,
            'education_unmapped' => 0,
            'job_class_unmapped' => 0,
            'participant_type_unmapped' => 0,
        ];

        foreach ($partnersByNia as $nia => $group) {
            if ($group->count() > 1) {
                $skippedAmbiguous += $group->count();

                continue;
            }

            /** @var Partner $partner */
            $partner = $group->first();
            $cells = $excelLatest[$nia]['cells'];
            $changes = [];

            // 1. Name
            $exName = $this->cleanString($getVal($cells, 'peserta/name'));
            $dbName = $partner->name !== null ? trim((string) $partner->name) : null;
            if ($exName !== null && $exName !== $dbName) {
                $changes['name'] = $exName;
            }

            // 2. NIK (never downgrade valid 16-digit DB NIK to placeholder/short/invalid Excel NIK)
            $exNikRaw = $this->cleanString($getVal($cells, 'peserta/nik'));
            $exNik = $exNikRaw !== null ? ltrim($exNikRaw, "'") : null;
            $dbNik = $partner->nik !== null ? trim((string) $partner->nik) : null;
            if ($exNik !== null) {
                $exIs16 = preg_match('/^\d{16}$/', $exNik) === 1;
                if ($exIs16) {
                    if ($exNik !== $dbNik) {
                        $changes['nik'] = $exNik;
                    }
                } elseif ($dbNik === null || $dbNik === '') {
                    $changes['nik'] = $exNik;
                } else {
                    $skippedInvalidCounts['nik_invalid_ignored']++;
                }
            }

            // 3. Email (guard against invalid format & shifted-column email == name)
            $exEmailRaw = $this->cleanString($getVal($cells, 'peserta/email'));
            if ($exEmailRaw !== null) {
                $refName = $exName ?? $dbName;
                $isEqualsName = ($refName !== null && mb_strtolower($exEmailRaw) === mb_strtolower($refName));
                $isValidEmail = str_contains($exEmailRaw, '@')
                    && ! str_contains($exEmailRaw, ' ')
                    && filter_var($exEmailRaw, FILTER_VALIDATE_EMAIL) !== false;
                if ($isValidEmail && ! $isEqualsName) {
                    $dbEmail = $partner->email !== null ? trim((string) $partner->email) : null;
                    if ($dbEmail === null || mb_strtolower($exEmailRaw) !== mb_strtolower($dbEmail)) {
                        $changes['email'] = $exEmailRaw;
                    }
                } else {
                    $skippedInvalidCounts['email_invalid_ignored']++;
                }
            }

            // 4. POB
            $exPob = $this->cleanString($getVal($cells, 'peserta/pob'));
            $dbPob = $partner->pob !== null ? trim((string) $partner->pob) : null;
            if ($exPob !== null && $exPob !== $dbPob) {
                $changes['pob'] = $exPob;
            }

            // 5. DOB (only plausible dates 1945..2008)
            $exDobRaw = $getVal($cells, 'peserta/dob');
            $exDob = Biff8XlsReader::excelDateToIso($exDobRaw, $sheet['datemode']);
            if ($exDob !== null) {
                $yr = (int) substr($exDob, 0, 4);
                if ($yr >= 1945 && $yr <= 2008) {
                    $dbDob = $partner->dob?->format('Y-m-d');
                    if ($exDob !== $dbDob) {
                        $changes['dob'] = $exDob;
                    }
                } else {
                    $skippedInvalidCounts['dob_implausible_ignored']++;
                }
            }

            // 6. Gender
            $genderRaw = mb_strtoupper((string) ($this->cleanString($getVal($cells, 'peserta/gender_BNSP')) ?? ''));
            $exGender = match ($genderRaw) {
                'L' => 'Laki-laki',
                'P' => 'Perempuan',
                default => null,
            };
            if ($exGender !== null && $exGender !== $partner->gender) {
                $changes['gender'] = $exGender;
            }

            // 7. Personal mobile
            $exPhone = $this->cleanString($getVal($cells, 'peserta/personal_mobile'));
            $dbPhone = $partner->personal_mobile !== null ? trim((string) $partner->personal_mobile) : null;
            if ($exPhone !== null && $exPhone !== $dbPhone) {
                $changes['personal_mobile'] = $exPhone;
            }

            // 8. Street
            $exStreet = $this->cleanString($getVal($cells, 'peserta/street'));
            $dbStreet = $partner->street !== null ? trim((string) $partner->street) : null;
            if ($exStreet !== null && $exStreet !== $dbStreet) {
                $changes['street'] = $exStreet;
            }

            // 9. Province
            $provName = $this->cleanString($getVal($cells, 'peserta/city/provinsi'));
            $exProvId = $provName !== null ? ($provincesByName[$this->normalize($provName)] ?? null) : null;
            if ($provName !== null && $exProvId === null) {
                $skippedInvalidCounts['province_unmapped']++;
            }
            if ($exProvId !== null && $exProvId !== $partner->province_id) {
                $changes['province_id'] = $exProvId;
            }

            // 10. City
            $cityName = $this->cleanString($getVal($cells, 'peserta/city/name'));
            $exCityId = null;
            if ($cityName !== null) {
                $cityKey = $this->normalize($cityName);
                $lookupProvId = $exProvId ?? $partner->province_id;
                $exCityId = ($lookupProvId !== null ? ($citiesByProvName["{$lookupProvId}|{$cityKey}"] ?? null) : null)
                    ?? $citiesByName[$cityKey]
                    ?? null;
                if ($exCityId === null) {
                    $skippedInvalidCounts['city_unmapped']++;
                }
            }
            if ($exCityId !== null && $exCityId !== $partner->city_id) {
                $changes['city_id'] = $exCityId;
            }

            // 11. Institution
            $instName = $this->cleanString($getVal($cells, 'institusi2/name'));
            $instAlias = $this->cleanString($getVal($cells, 'institusi2/alias'));
            $instKey = $this->normalize((string) $instName);
            $aliasKey = $this->normalize((string) $instAlias);
            $exInstId = ($instKey !== '' ? ($institutionsByName[$instKey] ?? null) : null)
                ?? ($aliasKey !== '' ? ($institutionsByAlias[$aliasKey] ?? $institutionsByName[$aliasKey] ?? null) : null);
            if ($instName !== null && $exInstId === null) {
                $skippedInvalidCounts['institution_unmapped']++;
            }
            $oldInstId = $partner->institution_id;
            $instChanged = false;
            if ($exInstId !== null && $exInstId !== $oldInstId) {
                $changes['institution_id'] = $exInstId;
                $instChanged = true;
            }

            // 12. Last education
            $eduName = $this->cleanString($getVal($cells, 'peserta/last_education/name'));
            $exEduId = $eduName !== null ? ($educationsByName[$this->normalize($eduName)] ?? null) : null;
            if ($eduName !== null && $exEduId === null) {
                $skippedInvalidCounts['education_unmapped']++;
            }
            if ($exEduId !== null && $exEduId !== $partner->last_education_id) {
                $changes['last_education_id'] = $exEduId;
            }

            // 13. Current job classification
            $workClsName = $this->cleanString($getVal($cells, 'peserta/current_work_classification/name'));
            $exJobClsId = $workClsName !== null ? ($jobClassesByName[$this->normalize($workClsName)] ?? null) : null;
            if ($workClsName !== null && $exJobClsId === null) {
                $skippedInvalidCounts['job_class_unmapped']++;
            }
            if ($exJobClsId !== null && $exJobClsId !== $partner->current_job_classification_id) {
                $changes['current_job_classification_id'] = $exJobClsId;
            }

            // 14. Participant type
            $tipeAsesi = $this->cleanString($getVal($cells, 'peserta/tipe_asesi/name'));
            $exParticipantTypeId = $tipeAsesi !== null ? ($participantTypesByName[$this->normalize($tipeAsesi)] ?? null) : null;
            if ($tipeAsesi !== null && $exParticipantTypeId === null) {
                $skippedInvalidCounts['participant_type_unmapped']++;
            }
            if ($exParticipantTypeId !== null && $exParticipantTypeId !== $partner->participant_type_id) {
                $changes['participant_type_id'] = $exParticipantTypeId;
            }

            if ($changes === []) {
                $alreadySynced++;

                continue;
            }

            foreach (array_keys($changes) as $col) {
                $fieldCounts[$col] = ($fieldCounts[$col] ?? 0) + 1;
            }

            $jobPosition = $this->cleanString($getVal($cells, 'peserta/pekerjaan/jabatan'));
            $jobWorkClsName = $this->cleanString($getVal($cells, 'peserta/pekerjaan/klasifikasi_pekerjaan'));
            $empJobClsId = $jobWorkClsName !== null
                ? ($jobClassesByName[$this->normalize($jobWorkClsName)] ?? $exJobClsId ?? $partner->current_job_classification_id)
                : ($exJobClsId ?? $partner->current_job_classification_id);

            $plannedUpdates[] = [
                'partner' => $partner,
                'partner_id' => $partner->id,
                'nia' => $nia,
                'changes' => $changes,
                'changed_fields' => array_keys($changes),
                'inst_changed' => $instChanged,
                'old_inst_id' => $oldInstId,
                'new_inst_id' => $exInstId,
                'job_position' => $jobPosition,
                'emp_job_class_id' => $empJobClsId,
            ];
        }

        $updatedCount = 0;
        $empArchivedCount = 0;
        $empCreatedCount = 0;
        $empUpdatedCount = 0;

        if (! $dryRun && $plannedUpdates !== []) {
            DB::transaction(function () use (
                $plannedUpdates,
                &$updatedCount,
                &$empArchivedCount,
                &$empCreatedCount,
                &$empUpdatedCount,
            ): void {
                foreach ($plannedUpdates as $item) {
                    /** @var Partner $partner */
                    $partner = $item['partner'];
                    $partner->update($item['changes']);
                    $updatedCount++;

                    if ($item['inst_changed'] && $item['new_inst_id'] !== null) {
                        $oldInstId = $item['old_inst_id'];
                        $newInstId = $item['new_inst_id'];

                        // Mark any existing current employment rows for other institutions as historical.
                        PartnerEmployment::query()
                            ->where('partner_id', $partner->id)
                            ->where('is_current', true)
                            ->where(function ($q) use ($newInstId): void {
                                $q->whereNull('institution_id')
                                    ->orWhere('institution_id', '!=', $newInstId);
                            })
                            ->update(['is_current' => false]);

                        // Ensure the previous institution is preserved in partner_employments.
                        if ($oldInstId !== null) {
                            $hasOld = PartnerEmployment::query()
                                ->where('partner_id', $partner->id)
                                ->where('institution_id', $oldInstId)
                                ->exists();
                            if (! $hasOld) {
                                PartnerEmployment::query()->create([
                                    'partner_id' => $partner->id,
                                    'institution_id' => $oldInstId,
                                    'is_current' => false,
                                ]);
                                $empArchivedCount++;
                            }
                        }

                        // Upsert the new current employment row.
                        $existingNew = PartnerEmployment::query()
                            ->where('partner_id', $partner->id)
                            ->where('institution_id', $newInstId)
                            ->orderByDesc('id')
                            ->first();

                        if ($existingNew !== null) {
                            $empPatch = ['is_current' => true];
                            if ($item['job_position'] !== null) {
                                $empPatch['position_title'] = $item['job_position'];
                            }
                            if ($item['emp_job_class_id'] !== null) {
                                $empPatch['job_classification_id'] = $item['emp_job_class_id'];
                            }
                            $existingNew->update($empPatch);
                            $empUpdatedCount++;
                        } else {
                            PartnerEmployment::query()->create([
                                'partner_id' => $partner->id,
                                'institution_id' => $newInstId,
                                'position_title' => $item['job_position'],
                                'job_classification_id' => $item['emp_job_class_id'],
                                'is_current' => true,
                            ]);
                            $empCreatedCount++;
                        }
                    }
                }
            });
        }

        $this->table(
            ['Metrik', 'Jumlah'],
            [
                ['Total NIA unik di Excel', count($excelLatest)],
                ['Partner backup SQL cocok (unik)', $partnersByNia->count()],
                ['Dilewati (duplikat / ambigu di DB)', $skippedAmbiguous],
                ['Partner sudah sinkron (tidak berubah)', $alreadySynced],
                [$dryRun ? 'Partner akan diperbarui' : 'Partner diperbarui', $dryRun ? count($plannedUpdates) : $updatedCount],
                ['Histori bank lama dicatat (partner_employments)', $dryRun ? count(array_filter($plannedUpdates, fn ($u) => $u['inst_changed'] && $u['old_inst_id'] !== null)) : $empArchivedCount],
                ['Riwayat kerja baru ditambahkan', $dryRun ? count(array_filter($plannedUpdates, fn ($u) => $u['inst_changed'])) : $empCreatedCount],
                ['Riwayat kerja eksisting diaktifkan', $empUpdatedCount],
            ],
        );

        if ($fieldCounts !== []) {
            arsort($fieldCounts);
            $this->table(
                ['Kolom Diperbarui', 'Jumlah'],
                collect($fieldCounts)->map(fn (int $cnt, string $col): array => [$col, $cnt])->values()->all(),
            );
        }

        $nonZeroSkipped = array_filter($skippedInvalidCounts, fn (int $cnt): bool => $cnt > 0);
        if ($nonZeroSkipped !== []) {
            $this->table(
                ['Data Excel Dilewati (Guard Kualitas)', 'Jumlah'],
                collect($nonZeroSkipped)->map(fn (int $cnt, string $k): array => [$k, $cnt])->values()->all(),
            );
        }

        if (! $dryRun) {
            $this->writeReport(
                $reportPath,
                $filePath,
                count($excelLatest),
                $partnersByNia->count(),
                $skippedAmbiguous,
                $alreadySynced,
                $updatedCount,
                $empArchivedCount,
                $empCreatedCount,
                $empUpdatedCount,
                $fieldCounts,
                $skippedInvalidCounts,
                $plannedUpdates,
            );
            $this->info("Laporan sinkronisasi (bebas PII) disimpan ke: {$reportPath}");
        } else {
            $this->info('Mode --dry-run selesai. Tidak ada perubahan ditulis ke database.');
        }

        return self::SUCCESS;
    }

    private function normalize(string $value): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/', ' ', $value)));
    }

    private function cleanString(mixed $value): ?string
    {
        if ($value === null || is_bool($value)) {
            return null;
        }
        $str = trim((string) $value);
        if ($str === '' || strtolower($str) === 'false') {
            return null;
        }

        return $str;
    }

    private function cleanNia(mixed $value): ?string
    {
        if ($value === null || is_bool($value)) {
            return null;
        }
        if (is_int($value) || is_float($value)) {
            $str = (string) (int) round($value);
        } else {
            $str = trim((string) $value);
        }
        $str = ltrim($str, "'");
        if ($str === '' || strtolower($str) === 'false') {
            return null;
        }
        if (ctype_digit($str) && strlen($str) < 7) {
            $str = str_pad($str, 7, '0', STR_PAD_LEFT);
        }

        return $str;
    }

    /**
     * @param  array<string, int>  $fieldCounts
     * @param  array<string, int>  $skippedInvalidCounts
     * @param  array<int, array<string, mixed>>  $updates
     */
    private function writeReport(
        string $reportPath,
        string $filePath,
        int $totalExcelNias,
        int $matchedPartners,
        int $skippedAmbiguous,
        int $alreadySynced,
        int $updatedCount,
        int $empArchivedCount,
        int $empCreatedCount,
        int $empUpdatedCount,
        array $fieldCounts,
        array $skippedInvalidCounts,
        array $updates,
    ): void {
        File::ensureDirectoryExists(dirname($reportPath));
        arsort($fieldCounts);

        $lines = [
            '# Laporan Sinkronisasi Profil Peserta dari Excel (November 2026)',
            '',
            '> **Catatan Privasi:** Laporan ini **bebas PII** — tidak memuat nama, NIK, email, nomor HP, maupun alamat peserta. Admin dapat meninjau tiap baris dengan mencari **NIA** di `/admin/partners`.',
            '',
            '- **Waktu eksekusi:** '.now()->format('Y-m-d H:i:s'),
            '- **File sumber:** `'.basename($filePath).'`',
            '- **Cakupan:** Hanya partner eksisting dari backup SQL (`legacy_id IS NOT NULL`) yang cocok unik ke 1 baris via `NIA`. Baris Excel terbaru dipilih berdasarkan `legacy_id` tertinggi.',
            '- **Aturan keamanan:** Nilai valid di DB tidak ditimpa oleh nilai kosong/tidak valid di Excel (NIK non-16 digit, email rusak/tergeser, DOB di luar 1945–2008). Saat `institution_id` berubah, bank lama dipertahankan di `partner_employments` (`is_current = false`).',
            '',
            '## 1. Ringkasan Eksekusi',
            '',
            '| Metrik | Jumlah |',
            '|---|---:|',
            "| Total NIA unik di Excel | {$totalExcelNias} |",
            "| Partner backup SQL cocok | {$matchedPartners} |",
            "| Dilewati (duplikat / ambigu di DB) | {$skippedAmbiguous} |",
            "| Partner sudah sinkron | {$alreadySynced} |",
            "| **Partner diperbarui** | **{$updatedCount}** |",
            "| Histori bank lama dicatat (`partner_employments`) | {$empArchivedCount} |",
            "| Riwayat kerja baru ditambahkan | {$empCreatedCount} |",
            "| Riwayat kerja eksisting diaktifkan | {$empUpdatedCount} |",
            '',
            '## 2. Rekap Per Kolom Diperbarui',
            '',
        ];

        if ($fieldCounts === []) {
            $lines[] = 'Tidak ada pembaruan (seluruh profil sudah sinkron).';
        } else {
            $lines[] = '| Kolom | Jumlah Partner Diperbarui |';
            $lines[] = '|---|---:|';
            foreach ($fieldCounts as $col => $cnt) {
                $lines[] = "| `{$col}` | {$cnt} |";
            }
        }

        $nonZeroSkipped = array_filter($skippedInvalidCounts, fn (int $cnt): bool => $cnt > 0);
        if ($nonZeroSkipped !== []) {
            $lines[] = '';
            $lines[] = '## 3. Data Excel Dilewati (Guard Kualitas)';
            $lines[] = '';
            $lines[] = '| Kategori Guard | Jumlah |';
            $lines[] = '|---|---:|';
            foreach ($nonZeroSkipped as $k => $cnt) {
                $lines[] = "| `{$k}` | {$cnt} |";
            }
        }

        $lines[] = '';
        $lines[] = '## 4. Daftar Partner Diperbarui (Bebas PII)';
        $lines[] = '';
        if ($updates === []) {
            $lines[] = 'Tidak ada baris yang diperbarui pada eksekusi ini.';
        } else {
            $lines[] = '| Partner ID | NIA | Kolom Diperbarui |';
            $lines[] = '|---:|---|---|';
            foreach ($updates as $item) {
                $cols = implode(', ', $item['changed_fields']);
                $lines[] = "| {$item['partner_id']} | {$item['nia']} | `{$cols}` |";
            }
        }
        $lines[] = '';

        File::put($reportPath, implode("\n", $lines));
    }
}
