<?php

namespace App\Console\Commands;

use App\Models\Activity;
use App\Models\ActivityParticipant;
use App\Models\ActivityScheme;
use App\Models\ActivitySession;
use App\Models\CertificationScheme;
use App\Models\City;
use App\Models\Country;
use App\Models\EducationLevel;
use App\Models\FieldOfTest;
use App\Models\Institution;
use App\Models\JobClassification;
use App\Models\ParticipantType;
use App\Models\Partner;
use App\Models\PartnerEmployment;
use App\Models\Province;
use App\Models\TestMethod;
use App\Services\Excel\Biff8XlsReader;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class ImportExcelRecovery extends Command
{
    protected $signature = 'sis:import-excel-recovery
        {file? : Path file Excel BIFF8 (.xls) sumber pemulihan}
        {--dry-run : Simulasi validasi & hitung tanpa menulis ke database}
        {--report= : Path file laporan anomali markdown (bebas PII)}
        {--cutoff-id=597511 : Batas legacy_id backup SQL yang dilewati}';

    protected $description = 'Impor idempotent data pemulihan peserta & pendaftaran uji dari export Excel Odoo (.xls).';

    public function handle(Biff8XlsReader $reader): int
    {
        $filePath = (string) ($this->argument('file') ?: base_path('../legacy/excel-recovery/2_-_30_NOVEMBER_2026.xls'));
        $reportPath = (string) ($this->option('report') ?: base_path('../docs/laporan-anomali-impor-november-2026.md'));
        $dryRun = (bool) $this->option('dry-run');
        $cutoffId = (int) $this->option('cutoff-id');

        $this->info(($dryRun ? '[DRY-RUN] ' : '')."Membaca file Excel: {$filePath}");
        $sheet = $reader->readSheet($filePath, 0, true);

        $headerMap = [];
        foreach ($sheet['headers'] as $colIdx => $headerName) {
            $headerMap[$this->normalize($headerName)] = $colIdx;
        }

        $totalRows = count($sheet['rows']);
        $this->info("Sheet: {$sheet['sheet_name']} | Baris data: {$totalRows} | Datemode: {$sheet['datemode']}");

        // Preload master tables ordered by ID ascending (keep earliest ID for duplicates like S2).
        $fieldsByName = [];
        foreach (FieldOfTest::query()->orderBy('id')->get(['id', 'name']) as $fot) {
            $key = $this->normalize($fot->name);
            $fieldsByName[$key] ??= $fot->id;
        }

        $schemesByFieldLevel = [];
        $schemesByFieldName = [];
        $schemesByLevel = [];
        foreach (CertificationScheme::query()->orderBy('id')->get(['id', 'field_of_test_id', 'name', 'level']) as $cs) {
            $lvlKey = $this->normalize((string) $cs->level);
            $nameKey = $this->normalize((string) $cs->name);
            if ($lvlKey !== '') {
                $schemesByFieldLevel["{$cs->field_of_test_id}|{$lvlKey}"] ??= $cs->id;
                $schemesByLevel[$lvlKey] ??= $cs->id;
            }
            if ($nameKey !== '') {
                $schemesByFieldName["{$cs->field_of_test_id}|{$nameKey}"] ??= $cs->id;
            }
        }

        $institutionsByName = [];
        $institutionsByAlias = [];
        foreach (Institution::query()->orderBy('id')->get(['id', 'name', 'alias']) as $inst) {
            $nameKey = $this->normalize($inst->name);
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
            $key = $this->normalize($prov->name);
            if ($key !== '') {
                $provincesByName[$key] ??= $prov->id;
            }
        }

        $citiesByProvName = [];
        $citiesByName = [];
        foreach (City::query()->orderBy('id')->get(['id', 'province_id', 'name']) as $city) {
            $key = $this->normalize($city->name);
            if ($key !== '') {
                if ($city->province_id !== null) {
                    $citiesByProvName["{$city->province_id}|{$key}"] ??= $city->id;
                }
                $citiesByName[$key] ??= $city->id;
            }
        }

        $educationsByName = [];
        foreach (EducationLevel::query()->orderBy('id')->get(['id', 'name']) as $edu) {
            $key = $this->normalize($edu->name);
            if ($key !== '') {
                $educationsByName[$key] ??= $edu->id;
            }
        }

        $jobClassesByName = [];
        foreach (JobClassification::query()->orderBy('id')->get(['id', 'name']) as $jc) {
            $key = $this->normalize($jc->name);
            if ($key !== '') {
                $jobClassesByName[$key] ??= $jc->id;
            }
        }

        $participantTypesByName = [];
        foreach (ParticipantType::query()->orderBy('id')->get(['id', 'name']) as $pt) {
            $key = $this->normalize($pt->name);
            if ($key !== '') {
                $participantTypesByName[$key] ??= $pt->id;
            }
        }

        $indonesiaCountryId = Country::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', ['indonesia'])
            ->orderBy('id')
            ->value('id');

        $existingParticipantLegacyIds = ActivityParticipant::query()
            ->whereNotNull('legacy_id')
            ->where('legacy_id', '>', $cutoffId)
            ->pluck('legacy_id')
            ->flip()
            ->all();

        $partnersByNia = [];
        foreach (Partner::withTrashed()->whereNotNull('nia')->select(['id', 'nia'])->cursor() as $p) {
            $niaKey = trim((string) $p->nia);
            if ($niaKey !== '' && ! isset($partnersByNia[$niaKey])) {
                $partnersByNia[$niaKey] = $p->id;
            }
        }

        $rekonMethodId = TestMethod::query()->where('code', 'REKONSTRUKSI')->value('id');

        // Pre-validate every non-skipped row's field_of_test & certification_scheme BEFORE writing.
        $unmappedFields = [];
        $unmappedSchemes = [];
        $preparedRows = [];
        $stats = [
            'total_rows' => $totalRows,
            'skipped_cutoff' => 0,
            'skipped_existing_id' => 0,
            'participants_to_insert' => 0,
            'participants_inserted' => 0,
            'partners_existing_matched' => 0,
            'partners_new' => 0,
            'employments_new' => 0,
            'institutions_new' => 0,
            'activities_dates' => [],
            'activities_created' => 0,
            'sessions_created' => 0,
            'schemes_created' => 0,
            'unmapped_cities' => 0,
            'unmapped_provinces' => 0,
            'unmapped_educations' => 0,
            'unmapped_job_classes' => 0,
            'unmapped_participant_types' => 0,
        ];
        $createdInstitutions = [];
        $anomalyCounts = [];
        $anomalyRows = [];
        $plannedNewNias = [];
        $plannedNewInstitutions = [];

        $getVal = function (array $cells, string $col) use ($headerMap): mixed {
            $key = $this->normalize($col);
            if (! isset($headerMap[$key])) {
                return null;
            }

            return $cells[$headerMap[$key]] ?? null;
        };

        foreach ($sheet['rows'] as $rowEntry) {
            $rowNumber = $rowEntry['row_number'];
            $cells = $rowEntry['cells'];

            $rawId = $this->cleanString($getVal($cells, 'id'));
            if ($rawId === null || ! preg_match('/(\d+)$/', $rawId, $m)) {
                $this->recordAnomaly($anomalyCounts, $anomalyRows, $rowNumber, null, null, null, ['missing_or_bad_id']);

                continue;
            }
            $legacyId = (int) $m[1];

            if ($legacyId <= $cutoffId) {
                $stats['skipped_cutoff']++;

                continue;
            }

            if (isset($existingParticipantLegacyIds[$legacyId])) {
                $stats['skipped_existing_id']++;

                continue;
            }

            $examDate = Biff8XlsReader::excelDateToIso($getVal($cells, 'tanggal_uji'), $sheet['datemode']);
            if ($examDate === null) {
                throw new RuntimeException("Baris {$rowNumber} (legacy_id {$legacyId}) tidak memiliki tanggal_uji yang valid.");
            }

            $fieldName = $this->cleanString($getVal($cells, 'bidang_uji/name'));
            $fieldKey = $this->normalize((string) $fieldName);
            $fieldId = $fieldsByName[$fieldKey] ?? null;
            if ($fieldId === null) {
                $unmappedFields[$fieldName ?? '(kosong)'] = true;

                continue;
            }

            $levelName = $this->cleanString($getVal($cells, 'level'));
            $levelKey = $this->normalize((string) $levelName);
            $schemeId = $schemesByFieldLevel["{$fieldId}|{$levelKey}"]
                ?? $schemesByFieldName["{$fieldId}|{$levelKey}"]
                ?? $schemesByLevel[$levelKey]
                ?? null;
            if ($schemeId === null) {
                $unmappedSchemes["[{$fieldName}] {$levelName}"] = true;

                continue;
            }

            // Normalize NIA
            $niaRaw = $getVal($cells, 'nia');
            $nia = $this->cleanNia($niaRaw);
            $tags = [];
            if ($nia === null) {
                $tags[] = 'missing_nia';
            }

            // Clean NIK
            $nikRaw = $this->cleanString($getVal($cells, 'peserta/nik'));
            $nik = null;
            if ($nikRaw === null) {
                $tags[] = 'nik_empty';
            } else {
                if (str_starts_with($nikRaw, "'")) {
                    $nikRaw = ltrim($nikRaw, "'");
                    $tags[] = 'nik_leading_apostrophe_cleaned';
                }
                $nik = $nikRaw;
                if (stripos($nikRaw, 'LSPP') !== false) {
                    $tags[] = 'nik_lspp_placeholder';
                }
                if (! preg_match('/^\d{16}$/', $nikRaw)) {
                    $tags[] = 'nik_not_16_digits';
                }
            }

            // Clean DOB
            $dob = Biff8XlsReader::excelDateToIso($getVal($cells, 'peserta/dob'), $sheet['datemode']);
            $hasDateAnomaly = false;
            if ($dob === null) {
                $tags[] = 'dob_empty';
            } else {
                $yr = (int) substr($dob, 0, 4);
                if ($yr < 1945 || $yr > 2008) {
                    $dob = null;
                    $hasDateAnomaly = true;
                    $tags[] = 'dob_implausible_cleared';
                }
            }

            // Clean Email
            $name = $this->cleanString($getVal($cells, 'peserta/name'));
            $emailRaw = $this->cleanString($getVal($cells, 'peserta/email'));
            $email = null;
            if ($emailRaw === null) {
                $tags[] = 'email_empty';
            } else {
                $isEqualsName = ($name !== null && mb_strtolower($emailRaw) === mb_strtolower($name));
                $isInvalid = ! str_contains($emailRaw, '@') || str_contains($emailRaw, ' ') || filter_var($emailRaw, FILTER_VALIDATE_EMAIL) === false;
                if ($isEqualsName) {
                    $tags[] = 'email_equals_name';
                }
                if ($isInvalid || $isEqualsName) {
                    $email = null;
                    $tags[] = 'email_invalid_cleared';
                } else {
                    $email = $emailRaw;
                }
            }

            // Gender
            $genderRaw = mb_strtoupper((string) ($this->cleanString($getVal($cells, 'peserta/gender_BNSP')) ?? ''));
            $gender = match ($genderRaw) {
                'L' => 'Laki-laki',
                'P' => 'Perempuan',
                default => null,
            };
            if ($gender === null) {
                $tags[] = 'gender_empty';
            }

            // Contact & Address
            $phone = $this->cleanString($getVal($cells, 'peserta/personal_mobile'));
            if ($phone === null) {
                $tags[] = 'phone_empty';
            }

            $street = $this->cleanString($getVal($cells, 'peserta/street'));
            if ($street === null) {
                $tags[] = 'street_empty';
            }

            $pob = $this->cleanString($getVal($cells, 'peserta/pob'));
            $provName = $this->cleanString($getVal($cells, 'peserta/city/provinsi'));
            $cityName = $this->cleanString($getVal($cells, 'peserta/city/name'));

            $provinceId = $provName !== null ? ($provincesByName[$this->normalize($provName)] ?? null) : null;
            if ($provName !== null && $provinceId === null) {
                $stats['unmapped_provinces']++;
                $tags[] = 'province_unmapped';
            }

            $cityId = null;
            if ($cityName === null) {
                $tags[] = 'city_empty';
            } else {
                $cityKey = $this->normalize($cityName);
                $cityId = ($provinceId !== null ? ($citiesByProvName["{$provinceId}|{$cityKey}"] ?? null) : null)
                    ?? $citiesByName[$cityKey]
                    ?? null;
                if ($cityId === null) {
                    $stats['unmapped_cities']++;
                    $tags[] = 'city_unmapped';
                }
            }

            $instName = $this->cleanString($getVal($cells, 'institusi2/name'));
            $instAlias = $this->cleanString($getVal($cells, 'institusi2/alias'));
            $instKey = $this->normalize((string) $instName);
            $aliasKey = $this->normalize((string) $instAlias);
            $institutionId = ($instKey !== '' ? ($institutionsByName[$instKey] ?? null) : null)
                ?? ($aliasKey !== '' ? ($institutionsByAlias[$aliasKey] ?? $institutionsByName[$aliasKey] ?? null) : null);

            $needsNewInstitution = false;
            if ($institutionId === null && $instName !== null) {
                $needsNewInstitution = true;
                if (! isset($plannedNewInstitutions[$instKey])) {
                    $plannedNewInstitutions[$instKey] = ['name' => $instName, 'alias' => $instAlias];
                }
            }

            $eduName = $this->cleanString($getVal($cells, 'peserta/last_education/name'));
            $educationId = $eduName !== null ? ($educationsByName[$this->normalize($eduName)] ?? null) : null;
            if ($eduName !== null && $educationId === null) {
                $stats['unmapped_educations']++;
            }

            $workClsName = $this->cleanString($getVal($cells, 'peserta/current_work_classification/name'));
            $jobClsId = $workClsName !== null ? ($jobClassesByName[$this->normalize($workClsName)] ?? null) : null;
            if ($workClsName !== null && $jobClsId === null) {
                $stats['unmapped_job_classes']++;
            }

            $jobPosition = $this->cleanString($getVal($cells, 'peserta/pekerjaan/jabatan'));
            $jobWorkClsName = $this->cleanString($getVal($cells, 'peserta/pekerjaan/klasifikasi_pekerjaan'));
            $empJobClsId = $jobWorkClsName !== null
                ? ($jobClassesByName[$this->normalize($jobWorkClsName)] ?? $jobClsId)
                : $jobClsId;

            $tipeAsesi = $this->cleanString($getVal($cells, 'peserta/tipe_asesi/name'));
            $participantTypeId = $tipeAsesi !== null ? ($participantTypesByName[$this->normalize($tipeAsesi)] ?? null) : null;
            if ($tipeAsesi !== null && $participantTypeId === null) {
                $stats['unmapped_participant_types']++;
            }

            $stats['activities_dates'][$examDate] = true;
            $stats['participants_to_insert']++;

            if ($nia !== null && (isset($partnersByNia[$nia]) || isset($plannedNewNias[$nia]))) {
                $stats['partners_existing_matched']++;
            } else {
                if ($nia !== null) {
                    $plannedNewNias[$nia] = true;
                }
                if ($dryRun) {
                    $stats['partners_new']++;
                }
            }

            if ($tags !== []) {
                $this->recordAnomaly($anomalyCounts, $anomalyRows, $rowNumber, $legacyId, $nia, $examDate, $tags);
            }

            $preparedRows[] = [
                'row_number' => $rowNumber,
                'legacy_id' => $legacyId,
                'nia' => $nia,
                'name' => $name,
                'nik' => $nik,
                'pob' => $pob,
                'dob' => $dob,
                'gender' => $gender,
                'street' => $street,
                'city_id' => $cityId,
                'province_id' => $provinceId,
                'country_id' => $indonesiaCountryId,
                'personal_mobile' => $phone,
                'email' => $email,
                'last_education_id' => $educationId,
                'current_job_classification_id' => $jobClsId,
                'participant_type_id' => $participantTypeId,
                'institution_id' => $institutionId,
                'institution_name' => $instName,
                'institution_alias' => $instAlias,
                'needs_new_institution' => $needsNewInstitution,
                'job_position' => $jobPosition,
                'employment_job_class_id' => $empJobClsId,
                'exam_date' => $examDate,
                'field_of_test_id' => $fieldId,
                'certification_scheme_id' => $schemeId,
                'has_date_anomaly' => $hasDateAnomaly,
            ];
        }

        if ($unmappedFields !== [] || $unmappedSchemes !== []) {
            foreach (array_keys($unmappedFields) as $uf) {
                $this->error("Bidang uji tidak terpetakan: {$uf}");
            }
            foreach (array_keys($unmappedSchemes) as $us) {
                $this->error("Skema sertifikasi tidak terpetakan: {$us}");
            }

            return self::FAILURE;
        }

        $stats['activities_count'] = count($stats['activities_dates']);

        if ($dryRun) {
            $stats['institutions_new'] = count($plannedNewInstitutions);
            $createdInstitutions = array_values($plannedNewInstitutions);
            $this->renderSummary($stats, $anomalyCounts, $createdInstitutions, true);
            $this->info('Mode --dry-run selesai. Tidak ada perubahan ditulis ke database.');

            return self::SUCCESS;
        }

        // Write inside a single database transaction.
        DB::transaction(function () use (
            $preparedRows,
            &$partnersByNia,
            &$institutionsByName,
            &$institutionsByAlias,
            &$rekonMethodId,
            &$stats,
            &$createdInstitutions,
        ): void {
            if ($rekonMethodId === null) {
                $rekonMethod = TestMethod::query()->firstOrCreate(
                    ['code' => 'REKONSTRUKSI'],
                    ['name' => 'Rekonstruksi (Belum Tercatat)', 'is_active' => true],
                );
                $rekonMethodId = $rekonMethod->id;
            }

            $activitiesByDate = [];
            $sessionsByDate = [];
            $schemesByDateAndCs = [];

            foreach ($preparedRows as $data) {
                $institutionId = $data['institution_id'];
                if ($institutionId === null && $data['institution_name'] !== null) {
                    $instKey = $this->normalize($data['institution_name']);
                    $aliasKey = $this->normalize((string) $data['institution_alias']);
                    $institutionId = $institutionsByName[$instKey]
                        ?? ($aliasKey !== '' ? ($institutionsByAlias[$aliasKey] ?? null) : null);

                    if ($institutionId === null) {
                        $newInst = Institution::query()->create([
                            'name' => $data['institution_name'],
                            'alias' => $data['institution_alias'],
                            'is_active' => true,
                        ]);
                        $institutionId = $newInst->id;
                        $institutionsByName[$instKey] = $institutionId;
                        if ($aliasKey !== '') {
                            $institutionsByAlias[$aliasKey] = $institutionId;
                        }
                        $stats['institutions_new']++;
                        $createdInstitutions[] = [
                            'id' => $institutionId,
                            'name' => $data['institution_name'],
                            'alias' => $data['institution_alias'],
                        ];
                    }
                }

                // Resolve or create Partner by NIA without overwriting existing SQL backup profiles.
                $partnerId = null;
                $nia = $data['nia'];
                if ($nia !== null && isset($partnersByNia[$nia])) {
                    $partnerId = $partnersByNia[$nia];
                } else {
                    $partner = Partner::query()->create([
                        'category' => 'asesi',
                        'nia' => $nia,
                        'name' => $data['name'],
                        'nik' => $data['nik'],
                        'email' => $data['email'],
                        'pob' => $data['pob'],
                        'dob' => $data['dob'],
                        'gender' => $data['gender'],
                        'street' => $data['street'],
                        'city_id' => $data['city_id'],
                        'province_id' => $data['province_id'],
                        'country_id' => $data['country_id'],
                        'personal_mobile' => $data['personal_mobile'],
                        'institution_id' => $institutionId,
                        'registered_by_institution_id' => $institutionId,
                        'participant_type_id' => $data['participant_type_id'],
                        'last_education_id' => $data['last_education_id'],
                        'current_job_classification_id' => $data['current_job_classification_id'],
                        'password' => null,
                        'must_reset_password' => true,
                        'is_active' => true,
                        'legacy_id' => null,
                    ]);
                    $partnerId = $partner->id;
                    if ($nia !== null) {
                        $partnersByNia[$nia] = $partnerId;
                    }
                    $stats['partners_new']++;

                    if ($data['job_position'] !== null) {
                        PartnerEmployment::query()->firstOrCreate(
                            [
                                'partner_id' => $partnerId,
                                'institution_id' => $institutionId,
                                'position_title' => $data['job_position'],
                            ],
                            [
                                'job_classification_id' => $data['employment_job_class_id'],
                                'is_current' => true,
                            ],
                        );
                        $stats['employments_new']++;
                    }
                }

                // Resolve or create reconstruction Activity, Session, and ActivityScheme per exam_date.
                $examDate = $data['exam_date'];
                if (! isset($activitiesByDate[$examDate])) {
                    $activity = Activity::query()->firstOrCreate(
                        ['name' => "[REKONSTRUKSI EXCEL] Ujian {$examDate}"],
                        [
                            'exam_at' => "{$examDate} 08:00:00",
                            'activity_type' => 'register',
                            'visibility' => 'private',
                            'status' => 'approved',
                            'is_active' => true,
                            'coordinator_name' => 'Rekonstruksi Export Excel Nov 2026',
                        ],
                    );
                    if ($activity->wasRecentlyCreated) {
                        $stats['activities_created']++;
                    }
                    $activitiesByDate[$examDate] = $activity;

                    $session = ActivitySession::query()->firstOrCreate(
                        ['activity_id' => $activity->id, 'code' => 'REK-1'],
                        [
                            'name' => 'Sesi Rekonstruksi (Export Excel)',
                            'start_time' => 8,
                            'end_time' => 17,
                            'quota' => 0,
                        ],
                    );
                    if ($session->wasRecentlyCreated) {
                        $stats['sessions_created']++;
                    }
                    $sessionsByDate[$examDate] = $session;
                }

                $activity = $activitiesByDate[$examDate];
                $session = $sessionsByDate[$examDate];
                $schemeKey = "{$examDate}|{$data['certification_scheme_id']}";
                if (! isset($schemesByDateAndCs[$schemeKey])) {
                    $actScheme = ActivityScheme::query()->firstOrCreate(
                        [
                            'activity_id' => $activity->id,
                            'activity_session_id' => $session->id,
                            'certification_scheme_id' => $data['certification_scheme_id'],
                        ],
                        [
                            'field_of_test_id' => $data['field_of_test_id'],
                            'test_method_id' => $rekonMethodId,
                            'code' => "REK-{$examDate}-S{$data['certification_scheme_id']}",
                        ],
                    );
                    if ($actScheme->wasRecentlyCreated) {
                        $stats['schemes_created']++;
                    }
                    $schemesByDateAndCs[$schemeKey] = $actScheme;
                }
                $actScheme = $schemesByDateAndCs[$schemeKey];

                $ap = ActivityParticipant::query()->firstOrCreate(
                    ['legacy_id' => $data['legacy_id']],
                    [
                        'activity_id' => $activity->id,
                        'activity_session_id' => $session->id,
                        'activity_scheme_id' => $actScheme->id,
                        'certification_scheme_id' => $data['certification_scheme_id'],
                        'field_of_test_id' => $data['field_of_test_id'],
                        'test_method_id' => $rekonMethodId,
                        'partner_id' => $partnerId,
                        'institution_id' => $institutionId,
                        'registered_by_institution_id' => $institutionId,
                        'exam_date' => $examDate,
                        'status' => 'registered',
                        'has_date_anomaly' => $data['has_date_anomaly'],
                        'is_valid' => false,
                    ],
                );
                if ($ap->wasRecentlyCreated) {
                    $stats['participants_inserted']++;
                }
            }
        });

        $this->writeReport($reportPath, $filePath, $cutoffId, $stats, $anomalyCounts, $anomalyRows, $createdInstitutions);
        $this->renderSummary($stats, $anomalyCounts, $createdInstitutions, false);
        $this->info("Laporan anomali (bebas PII) disimpan ke: {$reportPath}");

        return self::SUCCESS;
    }

    /**
     * @param  array<string, int>  $anomalyCounts
     * @param  array<int, array{row: int, legacy_id: ?int, nia: ?string, exam_date: ?string, tags: array<int, string>}>  $anomalyRows
     * @param  array<int, string>  $tags
     */
    private function recordAnomaly(
        array &$anomalyCounts,
        array &$anomalyRows,
        int $rowNumber,
        ?int $legacyId,
        ?string $nia,
        ?string $examDate,
        array $tags,
    ): void {
        foreach ($tags as $tag) {
            $anomalyCounts[$tag] = ($anomalyCounts[$tag] ?? 0) + 1;
        }
        $anomalyRows[] = [
            'row' => $rowNumber,
            'legacy_id' => $legacyId,
            'nia' => $nia,
            'exam_date' => $examDate,
            'tags' => $tags,
        ];
    }

    /**
     * @param  array<string, mixed>  $stats
     * @param  array<string, int>  $anomalyCounts
     * @param  array<int, array<string, mixed>>  $createdInstitutions
     */
    private function renderSummary(array $stats, array $anomalyCounts, array $createdInstitutions, bool $dryRun): void
    {
        $rows = [
            ['Total baris data Excel', $stats['total_rows']],
            ['Dilewati (legacy_id <= cutoff)', $stats['skipped_cutoff']],
            ['Dilewati (sudah ada di DB)', $stats['skipped_existing_id']],
            [$dryRun ? 'Akan diimpor (pendaftaran)' : 'Pendaftaran baru diimpor', $dryRun ? $stats['participants_to_insert'] : $stats['participants_inserted']],
            ['NIA cocok partner eksisting', $stats['partners_existing_matched']],
            [$dryRun ? 'Partner baru akan dibuat' : 'Partner baru dibuat', $stats['partners_new']],
            ['Riwayat kerja baru dibuat', $stats['employments_new']],
            [$dryRun ? 'Institusi baru akan dibuat' : 'Institusi baru dibuat', $stats['institutions_new']],
            ['Tanggal kegiatan rekonstruksi', $stats['activities_count']],
            ['Kegiatan baru dibuat', $stats['activities_created']],
            ['Sesi baru dibuat', $stats['sessions_created']],
            ['Skema kegiatan baru dibuat', $stats['schemes_created']],
            ['Kota tidak terpetakan', $stats['unmapped_cities']],
            ['Provinsi tidak terpetakan', $stats['unmapped_provinces']],
        ];
        $this->table(['Metrik', 'Jumlah'], $rows);

        if ($createdInstitutions !== []) {
            $this->warn('Institusi baru (tidak ditemukan di master sebelumnya):');
            foreach ($createdInstitutions as $inst) {
                $this->line('  - '.$inst['name'].($inst['alias'] ? " ({$inst['alias']})" : ''));
            }
        }

        if ($anomalyCounts !== []) {
            ksort($anomalyCounts);
            $this->table(
                ['Kategori Anomali', 'Jumlah'],
                collect($anomalyCounts)->map(fn ($cnt, $k) => [$k, $cnt])->values()->all(),
            );
        }
    }

    /**
     * Write a PII-free markdown anomaly report for admin follow-up.
     *
     * @param  array<string, mixed>  $stats
     * @param  array<string, int>  $anomalyCounts
     * @param  array<int, array{row: int, legacy_id: ?int, nia: ?string, exam_date: ?string, tags: array<int, string>}>  $anomalyRows
     * @param  array<int, array<string, mixed>>  $createdInstitutions
     */
    private function writeReport(
        string $reportPath,
        string $filePath,
        int $cutoffId,
        array $stats,
        array $anomalyCounts,
        array $anomalyRows,
        array $createdInstitutions,
    ): void {
        File::ensureDirectoryExists(dirname($reportPath));
        ksort($anomalyCounts);

        $lines = [
            '# Laporan Anomali Impor Excel Pemulihan (November 2026)',
            '',
            '> **Catatan Privasi:** Laporan ini sengaja **tidak mencantumkan data pribadi peserta** (nama, NIK, email, nomor HP, atau alamat). Admin dapat menindaklanjuti tiap baris dengan mencari **NIA** di menu `/admin/partners` atau **Kegiatan Rekonstruksi** di `/admin/activities`.',
            '',
            '- **Waktu eksekusi:** '.now()->format('Y-m-d H:i:s'),
            '- **File sumber:** `'.basename($filePath).'`',
            "- **Cutoff backup SQL (`legacy_id`):** `<= {$cutoffId}` (dilewati agar backup asli tidak tertimpa)",
            '',
            '## 1. Ringkasan Impor',
            '',
            '| Metrik | Jumlah |',
            '|---|---:|',
            "| Total baris data Excel | {$stats['total_rows']} |",
            "| Dilewati (`legacy_id <= {$cutoffId}`) | {$stats['skipped_cutoff']} |",
            "| Dilewati (sudah ada di DB) | {$stats['skipped_existing_id']} |",
            "| Pendaftaran baru diimpor | {$stats['participants_inserted']} |",
            "| Partner baru dibuat | {$stats['partners_new']} |",
            "| Riwayat pekerjaan baru dibuat | {$stats['employments_new']} |",
            "| Institusi baru dibuat | {$stats['institutions_new']} |",
            "| Kegiatan rekonstruksi dibuat | {$stats['activities_created']} |",
            "| Sesi rekonstruksi dibuat | {$stats['sessions_created']} |",
            "| Skema kegiatan rekonstruksi dibuat | {$stats['schemes_created']} |",
            "| Tanggal kegiatan rekonstruksi (unik) | {$stats['activities_count']} |",
            "| Kota tidak terpetakan | {$stats['unmapped_cities']} |",
            "| Provinsi tidak terpetakan | {$stats['unmapped_provinces']} |",
            '',
        ];

        $lines[] = '## 2. Institusi Baru yang Dibuat';
        $lines[] = '';
        if ($createdInstitutions === []) {
            $lines[] = 'Tidak ada institusi baru (seluruh institusi cocok dengan master data eksisting).';
        } else {
            $lines[] = '| ID Baru | Nama Institusi | Alias |';
            $lines[] = '|---:|---|---|';
            foreach ($createdInstitutions as $inst) {
                $id = $inst['id'] ?? '-';
                $alias = $inst['alias'] ?? '-';
                $lines[] = "| {$id} | {$inst['name']} | {$alias} |";
            }
        }
        $lines[] = '';

        $lines[] = '## 3. Rekap Kategori Anomali';
        $lines[] = '';
        if ($anomalyCounts === []) {
            $lines[] = 'Tidak ada anomali terdeteksi.';
        } else {
            $lines[] = '| Kode Anomali | Jumlah | Penanganan Otomatis |';
            $lines[] = '|---|---:|---|';
            foreach ($anomalyCounts as $tag => $cnt) {
                $handling = match ($tag) {
                    'nik_leading_apostrophe_cleaned' => 'Tanda petik tunggal di depan NIK dibuang otomatis',
                    'nik_lspp_placeholder' => 'Disimpan apa adanya; perlu diganti NIK asli',
                    'nik_not_16_digits' => 'Disimpan apa adanya; perlu verifikasi admin',
                    'nik_empty' => 'Diset `null`',
                    'dob_empty' => 'Diset `null`',
                    'dob_implausible_cleared' => 'Diset `null` & `has_date_anomaly = true`',
                    'email_empty' => 'Diset `null`',
                    'email_equals_name' => 'Diset `null` (diduga kolom tergeser)',
                    'email_invalid_cleared' => 'Diset `null` agar aman untuk login/reset password',
                    'gender_empty' => 'Diset `null`',
                    'phone_empty' => 'Diset `null`',
                    'street_empty' => 'Diset `null`',
                    'city_empty' => 'Diset `null`',
                    'city_unmapped' => 'Diset `null` (cek master kota)',
                    'province_unmapped' => 'Diset `null` (cek master provinsi)',
                    default => 'Perlu pengecekan admin',
                };
                $lines[] = "| `{$tag}` | {$cnt} | {$handling} |";
            }
        }
        $lines[] = '';

        $lines[] = '## 4. Daftar Baris Anomali (Bebas PII)';
        $lines[] = '';
        if ($anomalyRows === []) {
            $lines[] = 'Tidak ada baris anomali pada eksekusi ini.';
        } else {
            $lines[] = '| Baris Excel | Legacy ID | NIA | Tgl Uji | Anomali |';
            $lines[] = '|---:|---:|---|---|---|';
            foreach ($anomalyRows as $ar) {
                $lid = $ar['legacy_id'] ?? '-';
                $nia = $ar['nia'] ?? '-';
                $dt = $ar['exam_date'] ?? '-';
                $tagsStr = implode(', ', array_map(fn (string $t): string => "`{$t}`", $ar['tags']));
                $lines[] = "| {$ar['row']} | {$lid} | {$nia} | {$dt} | {$tagsStr} |";
            }
        }
        $lines[] = '';

        File::put($reportPath, implode("\n", $lines));
    }

    private function cleanString(mixed $value): ?string
    {
        if ($value === null || $value === false) {
            return null;
        }
        $str = trim(preg_replace('/[\r\n\t]+/', ' ', (string) $value) ?? '');
        if ($str === '' || $str === '0' || strcasecmp($str, 'false') === 0) {
            return null;
        }

        return $str;
    }

    private function cleanNia(mixed $value): ?string
    {
        if ($value === null || $value === false) {
            return null;
        }
        $str = trim((string) $value);
        if (str_ends_with($str, '.0')) {
            $str = substr($str, 0, -2);
        }
        if ($str === '' || $str === '0' || strcasecmp($str, 'false') === 0) {
            return null;
        }

        return $str;
    }

    private function normalize(string $value): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', $value) ?? ''));
    }
}
