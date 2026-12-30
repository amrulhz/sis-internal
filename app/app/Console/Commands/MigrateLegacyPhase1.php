<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MigrateLegacyPhase1 extends Command
{
    protected $signature = 'sis:migrate-legacy-phase1 {--chunk=1000 : Batch size per upsert}';

    protected $description = 'Idempotent ETL migrating Phase 1 data (Master Data, Contacts, Certificates) from legacy_odoo to sis_lspp without copying plaintext passwords or credentials.';

    private int $chunkSize = 2000;

    public function handle(): int
    {
        $this->chunkSize = max(100, (int) $this->option('chunk'));
        DB::disableQueryLog();
        DB::connection('legacy_odoo')->disableQueryLog();

        $t0 = microtime(true);
        $this->info('Starting idempotent ETL: legacy_odoo -> sis_lspp (Phase 1)...');

        // 1. System placeholders & sequences
        $this->migrateSimple('sis_md_keterangan', 'participant_notes', fn ($r) => [
            'legacy_id' => $r->id,
            'name' => $r->name ?? "Keterangan Legacy #{$r->id}",
            'is_active' => (bool) ($r->active ?? true),
        ], ['name', 'is_active']);

        $this->migrateSequences();

        // 2. Geography & Master Data
        $countryMap = $this->migrateSimple('sis_md_negara', 'countries', fn ($r) => [
            'legacy_id' => $r->id,
            'code' => $r->code,
            'name' => $r->name,
            'is_active' => (bool) ($r->active ?? true),
        ], ['code', 'name', 'is_active']);

        $provinceMap = $this->migrateSimple('sis_md_provinsi', 'provinces', fn ($r) => [
            'legacy_id' => $r->id,
            'country_id' => $countryMap[$r->negara] ?? null,
            'code' => $r->code,
            'name' => $r->name,
            'is_active' => (bool) ($r->active ?? true),
        ], ['country_id', 'code', 'name', 'is_active']);

        $cityMap = $this->migrateSimple('sis_md_kota', 'cities', fn ($r) => [
            'legacy_id' => $r->id,
            'province_id' => $provinceMap[$r->provinsi] ?? null,
            'code' => $r->code,
            'name' => $r->name,
            'is_active' => (bool) ($r->active ?? true),
        ], ['province_id', 'code', 'name', 'is_active']);

        $tukMap = $this->migrateSimple('sis_md_tuk', 'tuk_locations', fn ($r) => [
            'legacy_id' => $r->id,
            'code' => $r->kode,
            'name' => $r->name,
            'province_id' => $provinceMap[$r->provinsi] ?? null,
            'city_id' => $cityMap[$r->kota] ?? null,
            'address' => $r->address1,
            'address2' => $r->address2,
            'postal_code' => $r->kode_pos,
            'phone' => $r->telepon,
            'fax' => $r->fax,
            'sk_number' => $r->no_sk,
            'tuk_date' => $this->normalizeDate($r->tanggal_tuk),
            'total_quota' => (int) ($r->total_kuota ?? 0),
            'timezone' => $r->zona_waktu,
            'group_code' => $r->group_ID ?? null,
            'is_active' => (bool) ($r->active ?? true),
        ], ['code', 'name', 'province_id', 'city_id', 'address', 'address2', 'postal_code', 'phone', 'fax', 'sk_number', 'tuk_date', 'total_quota', 'timezone', 'group_code', 'is_active']);

        $this->migrateSimple('sis_md_ruang_tuk', 'tuk_rooms', fn ($r) => [
            'legacy_id' => $r->id,
            'tuk_location_id' => $tukMap[$r->tuk_id] ?? null,
            'name' => $r->name,
            'size_label' => $r->ukuran,
            'capacity' => (int) ($r->kapasitas ?? 0),
            'is_active' => true,
        ], ['tuk_location_id', 'name', 'size_label', 'capacity', 'is_active']);

        $fotMap = $this->migrateSimple('sis_md_bidang_uji', 'field_of_tests', fn ($r) => [
            'legacy_id' => $r->id,
            'code' => $r->code,
            'name' => $r->name,
            'is_active' => (bool) ($r->active ?? true),
        ], ['code', 'name', 'is_active']);

        $kkniMap = $this->migrateSimple('sis_md_kualifikasi_kkni', 'kkni_levels', fn ($r) => [
            'legacy_id' => $r->id,
            'code' => $r->code,
            'name' => $r->name,
            'is_active' => (bool) ($r->active ?? true),
        ], ['code', 'name', 'is_active']);

        $methodMap = $this->migrateSimple('sis_md_metode_uji', 'test_methods', fn ($r) => [
            'legacy_id' => $r->id,
            'code' => $r->code,
            'name' => $r->name,
            'is_active' => (bool) ($r->active ?? true),
        ], ['code', 'name', 'is_active']);

        $partTypeMap = $this->migrateSimple('sis_md_tipe_asesi', 'participant_types', fn ($r) => [
            'legacy_id' => $r->id,
            'name' => $r->name,
            'is_active' => (bool) ($r->active ?? true),
        ], ['name', 'is_active']);

        $instTypeMap = $this->migrateSimple('sis_md_tipe_institusi', 'institution_types', fn ($r) => [
            'legacy_id' => $r->id,
            'name' => $r->name,
            'is_active' => (bool) ($r->active ?? true),
        ], ['name', 'is_active']);

        $purposeMap = $this->migrateSimple('sis_md_tujuan_asesmen', 'assessment_purposes', fn ($r) => [
            'legacy_id' => $r->id,
            'code' => $r->code,
            'name' => $r->name,
            'sequence' => (int) ($r->sequence ?? 0),
            'is_active' => (bool) ($r->active ?? true),
        ], ['code', 'name', 'sequence', 'is_active']);

        $taxMap = $this->migrateSimple('sis_invoice_skema_pajak', 'tax_schemes', fn ($r) => [
            'legacy_id' => $r->id,
            'code' => $r->code,
            'name' => $r->name,
            'is_active' => (bool) ($r->active ?? true),
        ], ['code', 'name', 'is_active']);

        $this->migrateSimple('sis_invoice_skema_pajak_detail', 'tax_scheme_details', fn ($r) => [
            'legacy_id' => $r->id,
            'tax_scheme_id' => $taxMap[$r->skema_pajak] ?? null,
            'code' => $r->code,
            'name' => $r->name,
            'rate_percent' => (float) ($r->value ?? 0),
            'is_active' => (bool) ($r->active ?? true),
        ], ['tax_scheme_id', 'code', 'name', 'rate_percent', 'is_active']);

        $schemeMap = $this->migrateSimple('sis_md_skema_sertifikasi', 'certification_schemes', fn ($r) => [
            'legacy_id' => $r->id,
            'field_of_test_id' => $fotMap[$r->bidang_uji] ?? null,
            'kkni_level_id' => $kkniMap[$r->kualifikasi_kkni] ?? null,
            'code' => $r->code,
            'schema_number' => $r->no_schema,
            'code_field' => $r->code_field,
            'name' => $r->name,
            'level' => $r->level,
            'priority' => (int) ($r->priority ?? 0),
            'standard_type' => $r->standard_type,
            'is_conventional' => (bool) ($r->convensional ?? false),
            'is_syariah' => (bool) ($r->syariah ?? false),
            'is_fast_track' => (bool) ($r->is_fast_track ?? false),
            'mapa1_url' => $r->mapa1,
            'mapa2_url' => $r->mapa2,
            'is_active' => (bool) ($r->active ?? true),
        ], ['field_of_test_id', 'kkni_level_id', 'code', 'schema_number', 'code_field', 'name', 'level', 'priority', 'standard_type', 'is_conventional', 'is_syariah', 'is_fast_track', 'mapa1_url', 'mapa2_url', 'is_active']);

        $unitMap = $this->migrateSimple('sis_md_unit_kompetensi', 'competency_units', fn ($r) => [
            'legacy_id' => $r->id,
            'certification_scheme_id' => $schemeMap[$r->id_schema] ?? null,
            'code' => $r->code,
            'name' => $r->title,
            'question' => $r->question,
            'is_active' => (bool) ($r->active ?? true),
        ], ['certification_scheme_id', 'code', 'name', 'question', 'is_active']);

        $this->migrateSimple('sis_md_element_uk', 'competency_elements', fn ($r) => [
            'legacy_id' => $r->id,
            'competency_unit_id' => $unitMap[$r->id_unit_kompetensi] ?? null,
            'name' => $r->name,
            'criteria' => $r->criteria,
            'is_active' => (bool) ($r->active ?? true),
        ], ['competency_unit_id', 'name', 'criteria', 'is_active']);

        $this->migrateSimple('sis_md_biaya_uji', 'exam_fees', fn ($r) => [
            'legacy_id' => $r->id,
            'certification_scheme_id' => $schemeMap[$r->id_schema] ?? null,
            'test_method_id' => $methodMap[$r->metode_uji] ?? null,
            'participant_type_id' => $partTypeMap[$r->tipe_asesi] ?? null,
            'assessment_purpose_id' => $purposeMap[$r->tujuan_asesmen] ?? null,
            'fee_type' => $r->tipe_biaya,
            'currency_code' => 'IDR',
            'price' => (float) ($r->price ?? 0),
            'status' => $r->state ?? 'draft',
            'is_active' => (bool) ($r->active ?? true),
        ], ['certification_scheme_id', 'test_method_id', 'participant_type_id', 'assessment_purpose_id', 'fee_type', 'currency_code', 'price', 'status', 'is_active']);

        $this->migrateSimple('sis_md_masa_berlaku_sertifikat', 'certificate_validities', fn ($r) => [
            'legacy_id' => $r->id,
            'certification_scheme_id' => $schemeMap[$r->id_schema] ?? null,
            'participant_type_id' => $partTypeMap[$r->tipe_asesi] ?? null,
            'name' => $r->name,
            'duration_years' => (int) ($r->expiry ?? 0),
            'is_active' => (bool) ($r->active ?? true),
        ], ['certification_scheme_id', 'participant_type_id', 'name', 'duration_years', 'is_active']);

        // 3. Contacts
        $eduMap = $this->migrateSimple('sis_kontak_strata_pendidikan', 'education_levels', fn ($r) => [
            'legacy_id' => $r->id,
            'code' => $r->code,
            'name' => $r->name,
            'is_active' => (bool) ($r->active ?? true),
        ], ['code', 'name', 'is_active']);

        $jobMap = $this->migrateSimple('sis_kontak_klasifikasi_pekerjaan', 'job_classifications', fn ($r) => [
            'legacy_id' => $r->id,
            'code' => $r->code,
            'name' => $r->name,
            'is_active' => (bool) ($r->active ?? true),
        ], ['code', 'name', 'is_active']);

        $instMap = $this->migrateSimple('sis_kontak_institusi', 'institutions', fn ($r) => [
            'legacy_id' => $r->id,
            'code' => $r->code,
            'institution_short_code' => $r->id_institusi,
            'code_kbli' => $r->code_kbli,
            'name' => $r->name,
            'alias' => $r->alias,
            'category' => $r->category,
            'institution_type_id' => $instTypeMap[$r->tipe_institusi] ?? null,
            'tax_scheme_id' => $taxMap[$r->skema_pajak] ?? null,
            'city_id' => $cityMap[$r->city] ?? null,
            'province_id' => $provinceMap[$r->state] ?? null,
            'country_id' => $countryMap[$r->country] ?? null,
            'street' => $r->street,
            'street2' => $r->street2,
            'zip' => $r->zip,
            'phone' => $r->phone,
            'fax' => $r->fax,
            'va_bank_name' => $r->nama_bank_va,
            'va_bank_branch' => $r->cabang_bank_va,
            'va_account_name' => $r->akun_bank_va,
            'va_account_number' => $r->norek_bank_va,
            'total_asset' => $r->total_asset,
            'is_active' => (bool) ($r->active ?? true),
        ], ['code', 'institution_short_code', 'code_kbli', 'name', 'alias', 'category', 'institution_type_id', 'tax_scheme_id', 'city_id', 'province_id', 'country_id', 'street', 'street2', 'zip', 'phone', 'fax', 'va_bank_name', 'va_bank_branch', 'va_account_name', 'va_account_number', 'total_asset', 'is_active']);

        // SECURITY: NEVER copy legacy plaintext password from sis_kontak_pic_institusi!
        $picMap = $this->migrateSimple('sis_kontak_pic_institusi', 'institution_pics', fn ($r) => [
            'legacy_id' => $r->id,
            'institution_id' => $instMap[$r->institusi] ?? null,
            'field_of_test_id' => $fotMap[$r->bidang_uji] ?? null,
            'name' => $r->name,
            'email' => $r->email,
            'password' => null,
            'must_reset_password' => true,
            'nik' => $r->nik,
            'passport' => $r->passport,
            'phone' => $r->phone,
            'mobile' => $r->mobile,
            'fax' => $r->fax,
            'street_invoice' => $r->street_invoice,
            'street2_invoice' => $r->street2_invoice,
            'city_invoice_id' => $cityMap[$r->city_invoice] ?? null,
            'state_invoice_id' => $provinceMap[$r->state_invoice] ?? null,
            'country_invoice_id' => $countryMap[$r->country_invoice] ?? null,
            'zip_invoice' => $r->zip_invoice,
            'street_affirmation' => $r->street_affirmation,
            'street2_affirmation' => $r->street2_affirmation,
            'city_affirmation_id' => $cityMap[$r->city_affirmation] ?? null,
            'state_affirmation_id' => $provinceMap[$r->state_affirmation] ?? null,
            'country_affirmation_id' => $countryMap[$r->country_affirmation] ?? null,
            'zip_affirmation' => $r->zip_affirmation,
            'is_atp' => (bool) ($r->is_atp ?? false),
            'is_active' => (bool) ($r->active ?? true),
        ], ['institution_id', 'field_of_test_id', 'name', 'email', 'password', 'must_reset_password', 'nik', 'passport', 'phone', 'mobile', 'fax', 'street_invoice', 'street2_invoice', 'city_invoice_id', 'state_invoice_id', 'country_invoice_id', 'zip_invoice', 'street_affirmation', 'street2_affirmation', 'city_affirmation_id', 'state_affirmation_id', 'country_affirmation_id', 'zip_affirmation', 'is_atp', 'is_active']);

        $this->migratePicFieldOfTests($picMap, $fotMap);

        // SECURITY: NEVER copy legacy plaintext password from sis_kontak_partner!
        $partnerMap = $this->migrateSimple('sis_kontak_partner', 'partners', fn ($r) => [
            'legacy_id' => $r->id,
            'category' => $r->category,
            'nia' => $r->nia,
            'nik' => $r->nik,
            'name' => $r->name,
            'email' => $r->email,
            'password' => null,
            'must_reset_password' => true,
            'pob' => $r->pob,
            'dob' => $this->normalizeDate($r->dob),
            'gender' => $r->gender,
            'mother_name' => $r->mother_name,
            'npwp' => $r->npwp,
            'passport' => $r->passport,
            'nationality' => $r->nationality,
            'no_met' => $r->no_met,
            'partner_code' => $r->no_id_partner,
            'personal_phone' => $r->personal_phone,
            'personal_mobile' => $r->personal_mobile,
            'work_phone' => $r->work_phone,
            'work_mobile' => $r->work_mobile,
            'work_fax' => $r->work_fax,
            'street' => $r->street,
            'street2' => $r->street2,
            'zip' => $r->zip,
            'city_id' => $cityMap[$r->city] ?? null,
            'province_id' => $provinceMap[$r->state] ?? null,
            'country_id' => $countryMap[$r->country] ?? null,
            'institution_id' => $instMap[$r->institusi] ?? null,
            'registered_by_institution_id' => $instMap[$r->registered_by] ?? null,
            'registered_by_pic_id' => $picMap[$r->registered_by_pic] ?? null,
            'participant_type_id' => $partTypeMap[$r->tipe_asesi] ?? null,
            'last_education_id' => $eduMap[$r->last_education] ?? null,
            'current_job_classification_id' => $jobMap[$r->current_work_classification] ?? null,
            'payment_type' => $r->payment,
            'is_active' => (bool) ($r->active ?? true),
        ], ['category', 'nia', 'nik', 'name', 'email', 'password', 'must_reset_password', 'pob', 'dob', 'gender', 'mother_name', 'npwp', 'passport', 'nationality', 'no_met', 'partner_code', 'personal_phone', 'personal_mobile', 'work_phone', 'work_mobile', 'work_fax', 'street', 'street2', 'zip', 'city_id', 'province_id', 'country_id', 'institution_id', 'registered_by_institution_id', 'registered_by_pic_id', 'participant_type_id', 'last_education_id', 'current_job_classification_id', 'payment_type', 'is_active']);

        $this->migrateSimple('sis_kontak_pekerjaan', 'partner_employments', fn ($r) => [
            'legacy_id' => $r->id,
            'partner_id' => $partnerMap[$r->partner] ?? null,
            'institution_id' => $instMap[$r->institusi] ?? null,
            'job_classification_id' => $jobMap[$r->klasifikasi_pekerjaan] ?? null,
            'position_title' => $r->jabatan,
            'start_date' => $this->normalizeDate($r->year_in),
            'end_date' => $this->normalizeDate($r->year_out),
            'is_current' => (bool) ($r->is_current ?? false),
            'is_internship' => (bool) ($r->is_magang ?? false),
            'internship_sk_number' => $r->no_sk_magang,
            'is_one_level_below_director' => (bool) ($r->is_one_level_below_director ?? false),
        ], ['partner_id', 'institution_id', 'job_classification_id', 'position_title', 'start_date', 'end_date', 'is_current', 'is_internship', 'internship_sk_number', 'is_one_level_below_director'], returnMap: false);

        $this->migrateSimple('sis_kontak_pendidikan', 'partner_educations', fn ($r) => [
            'legacy_id' => $r->id,
            'partner_id' => $partnerMap[$r->partner] ?? null,
            'institution_id' => $instMap[$r->institusi] ?? null,
            'education_level_id' => $eduMap[$r->strata_pendidikan] ?? null,
            'major' => $r->kompetensi,
            'year_in' => $r->year_in,
            'year_out' => $r->year_out,
            'is_current' => (bool) ($r->is_current ?? false),
        ], ['partner_id', 'institution_id', 'education_level_id', 'major', 'year_in', 'year_out', 'is_current'], returnMap: false);

        $this->migrateSimple('sis_kontak_dokumen', 'partner_documents', fn ($r) => [
            'legacy_id' => $r->id,
            'partner_id' => $partnerMap[$r->partner] ?? null,
            'name' => $r->name,
            'url' => $r->url,
            'description' => $r->description,
            'missing_legacy_file' => true,
            'is_active' => (bool) ($r->active ?? true),
        ], ['partner_id', 'name', 'url', 'description', 'missing_legacy_file', 'is_active'], returnMap: false);

        $this->migrateSimple('sis_kontak_klasifikasi', 'partner_classifications', fn ($r) => [
            'legacy_id' => $r->id,
            'partner_id' => $partnerMap[$r->partner] ?? null,
            'certification_scheme_id' => $schemeMap[$r->skema_sertifikasi] ?? null,
            'is_active' => (bool) ($r->active ?? true),
        ], ['partner_id', 'certification_scheme_id', 'is_active'], returnMap: false);

        // 4. Certificates (preserve existing verification_token on re-run!)
        $this->migrateCertificates($partnerMap, $instMap, $schemeMap, $fotMap);

        $this->info(sprintf('Phase 1 ETL completed in %.2fs.', microtime(true) - $t0));

        return self::SUCCESS;
    }

    /**
     * @param  callable(object): array<string, mixed>  $mapper
     * @param  array<int, string>  $updateCols
     * @return array<int, int>
     */
    private function migrateSimple(
        string $sourceTable,
        string $targetTable,
        callable $mapper,
        array $updateCols,
        bool $returnMap = true,
    ): array {
        $start = microtime(true);
        $now = now()->toDateTimeString();
        $count = 0;

        DB::connection('legacy_odoo')
            ->table($sourceTable)
            ->orderBy('id')
            ->chunkById($this->chunkSize, function ($rows) use ($targetTable, $mapper, $updateCols, $now, &$count) {
                $batch = [];
                foreach ($rows as $row) {
                    $item = $mapper($row);
                    $item['created_at'] = $row->create_date ?? $now;
                    $item['updated_at'] = $row->write_date ?? $now;
                    $batch[] = $item;
                }
                if ($batch !== []) {
                    $colCount = max(1, count($batch[0]));
                    $safeBatchSize = max(1, intdiv(50000, $colCount));
                    foreach (array_chunk($batch, $safeBatchSize) as $subBatch) {
                        DB::table($targetTable)->upsert($subBatch, ['legacy_id'], array_merge($updateCols, ['updated_at']));
                    }
                    $count += count($batch);
                }
            }, 'id');

        $this->line(sprintf('  %-36s -> %-26s %9s rows (%.2fs)', $sourceTable, $targetTable, number_format($count), microtime(true) - $start));

        if (! $returnMap) {
            return [];
        }

        $map = [];
        foreach (DB::table($targetTable)->select('id', 'legacy_id')->cursor() as $r) {
            if ($r->legacy_id !== null) {
                $map[(int) $r->legacy_id] = (int) $r->id;
            }
        }

        return $map;
    }

    private function migrateSequences(): void
    {
        $now = now()->toDateTimeString();
        $certSeq = DB::connection('legacy_odoo')->table('sis_test_sertifikat_sequence')->get();
        $batch = [];
        foreach ($certSeq as $r) {
            $batch[] = [
                'scope' => 'certificate',
                'code' => $r->jenis_sertifikat,
                'year' => (string) $r->tahun,
                'month' => 0,
                'last_number' => (int) $r->no_urut,
                'legacy_id' => $r->id,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        $invSeq = DB::connection('legacy_odoo')->table('sis_invoice_sequence')->get();
        foreach ($invSeq as $r) {
            $batch[] = [
                'scope' => 'invoice',
                'code' => (string) $r->name,
                'year' => (string) $r->tahun,
                'month' => (int) ($r->bulan ?? 0),
                'last_number' => (int) $r->no_urut,
                'legacy_id' => $r->id,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        if ($batch !== []) {
            DB::table('document_sequences')->upsert($batch, ['scope', 'code', 'year'], ['month', 'last_number', 'legacy_id', 'updated_at']);
        }
        $this->line(sprintf('  %-36s -> %-26s %9s rows', 'sis_*_sequence', 'document_sequences', number_format(count($batch))));
    }

    /**
     * @param  array<int, int>  $picMap
     * @param  array<int, int>  $fotMap
     */
    private function migratePicFieldOfTests(array $picMap, array $fotMap): void
    {
        $rows = DB::connection('legacy_odoo')
            ->table('sis_kontak_pic_institusi_sis_md_bidang_uji_rel')
            ->get();

        $batch = [];
        foreach ($rows as $r) {
            $picId = $picMap[$r->sis_kontak_pic_institusi_id] ?? null;
            $fotId = $fotMap[$r->sis_md_bidang_uji_id] ?? null;
            if ($picId && $fotId) {
                $batch[] = ['institution_pic_id' => $picId, 'field_of_test_id' => $fotId];
            }
        }
        foreach (array_chunk($batch, 2000) as $chunk) {
            DB::table('institution_pic_field_of_test')->insertOrIgnore($chunk);
        }
        $this->line(sprintf('  %-36s -> %-26s %9s rows', 'pic_bidang_uji_rel', 'institution_pic_field_of_test', number_format(count($batch))));
    }

    /**
     * @param  array<int, int>  $partnerMap
     * @param  array<int, int>  $instMap
     * @param  array<int, int>  $schemeMap
     * @param  array<int, int>  $fotMap
     */
    private function migrateCertificates(array $partnerMap, array $instMap, array $schemeMap, array $fotMap): void
    {
        $start = microtime(true);
        $now = now()->toDateTimeString();
        $count = 0;
        $anomalies = 0;

        // Omit verification_token from update columns so re-runs never rotate existing QR tokens!
        $updateCols = [
            'legacy_hash', 'legacy_exam_result_id', 'partner_id', 'institution_id',
            'certification_scheme_id', 'field_of_test_id', 'certificate_type', 'code',
            'reg_number', 'blanko_number', 'skkni_number', 'sequence_number',
            'business_field_code', 'job_field_code', 'kkni_code', 'exam_at', 'exam_year',
            'sk_date', 'expires_at', 'has_date_anomaly', 'title', 'status', 'is_active',
            'updated_at',
        ];

        DB::connection('legacy_odoo')
            ->table('sis_test_sertifikat')
            ->orderBy('id')
            ->chunkById($this->chunkSize, function ($rows) use ($partnerMap, $instMap, $schemeMap, $fotMap, $updateCols, $now, &$count, &$anomalies) {
                $batch = [];
                foreach ($rows as $r) {
                    $expires = $this->normalizeDate($r->kadaluarsa);
                    $examDate = $r->waktu_ujian ? substr((string) $r->waktu_ujian, 0, 10) : null;
                    $hasAnomaly = ($expires !== null && $expires < '2000-01-01')
                        || ($examDate !== null && $examDate < '2000-01-01');
                    if ($hasAnomaly) {
                        $anomalies++;
                    }
                    $regNumber = trim(implode(' ', array_filter([
                        $r->no_skkni ?? null,
                        $r->nia_peserta_uji ?? null,
                        $r->tahun_ujian ?? null,
                    ])));

                    $batch[] = [
                        'legacy_id' => $r->id,
                        'verification_token' => (string) Str::uuid(),
                        'legacy_hash' => $r->hash,
                        'legacy_exam_result_id' => $r->hasil_uji,
                        'partner_id' => $partnerMap[$r->peserta_uji] ?? null,
                        'institution_id' => $instMap[$r->institusi] ?? null,
                        'certification_scheme_id' => $schemeMap[$r->skema_sertifikasi] ?? null,
                        'field_of_test_id' => $fotMap[$r->bidang_uji] ?? null,
                        'certificate_type' => $r->jenis_sertifikat,
                        'code' => $r->code,
                        'reg_number' => $regNumber !== '' ? $regNumber : null,
                        'blanko_number' => $r->no_blanko,
                        'skkni_number' => $r->no_skkni,
                        'sequence_number' => $r->no_urut,
                        'business_field_code' => $r->kode_lap_usaha,
                        'job_field_code' => $r->kode_bid_pekerjaan,
                        'kkni_code' => $r->kode_kkni,
                        'exam_at' => $r->waktu_ujian,
                        'exam_year' => $r->tahun_ujian,
                        'sk_date' => $this->normalizeDate($r->tanggal_sk),
                        'expires_at' => $expires,
                        'has_date_anomaly' => $hasAnomaly,
                        'title' => $r->title,
                        'status' => $r->state ?? 'draft',
                        'is_active' => (bool) ($r->active ?? true),
                        'created_at' => $r->create_date ?? $now,
                        'updated_at' => $r->write_date ?? $now,
                    ];
                }
                if ($batch !== []) {
                    $colCount = max(1, count($batch[0]));
                    $safeBatchSize = max(1, intdiv(50000, $colCount));
                    foreach (array_chunk($batch, $safeBatchSize) as $subBatch) {
                        DB::table('certificates')->upsert($subBatch, ['legacy_id'], $updateCols);
                    }
                    $count += count($batch);
                }
            }, 'id');

        $this->line(sprintf('  %-36s -> %-26s %9s rows (%.2fs, date anomalies: %d)', 'sis_test_sertifikat', 'certificates', number_format($count), microtime(true) - $start, $anomalies));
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
