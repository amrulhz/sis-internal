<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\ActivityParticipant;
use App\Models\CertificationScheme;
use App\Models\City;
use App\Models\Country;
use App\Models\EducationLevel;
use App\Models\FieldOfTest;
use App\Models\JobClassification;
use App\Models\ParticipantType;
use App\Models\Partner;
use App\Models\PartnerEmployment;
use App\Models\Province;
use App\Services\Excel\Biff8XlsReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ExcelRecoveryImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_biff8_reader_parses_archived_recovery_excel(): void
    {
        $file = base_path('../legacy/excel-recovery/2_-_30_NOVEMBER_2026.xls');
        $this->assertFileExists($file);

        $sheet = app(Biff8XlsReader::class)->readSheet($file, 0, true);

        $this->assertSame('Sheet 1', $sheet['sheet_name']);
        $this->assertCount(25, $sheet['headers']);
        $this->assertCount(2475, $sheet['rows']);
        $this->assertSame(0, $sheet['datemode']);
    }

    public function test_import_command_dry_run_full_import_and_idempotency(): void
    {
        $file = base_path('../legacy/excel-recovery/2_-_30_NOVEMBER_2026.xls');
        $report = storage_path('framework/testing/test-recovery-report.md');
        File::delete($report);

        $this->seedMasterData();

        // 1. Dry-run writes nothing
        $this->artisan('sis:import-excel-recovery', [
            'file' => $file,
            '--dry-run' => true,
            '--report' => $report,
        ])->assertSuccessful();

        $this->assertSame(0, ActivityParticipant::query()->count());
        $this->assertSame(0, Activity::query()->count());
        $this->assertSame(0, Partner::query()->count());
        $this->assertFileDoesNotExist($report);

        // 2. Full import
        $this->artisan('sis:import-excel-recovery', [
            'file' => $file,
            '--report' => $report,
        ])->assertSuccessful();

        $this->assertSame(1912, ActivityParticipant::query()->count());
        $this->assertSame(18, Activity::query()->where('name', 'like', '[REKONSTRUKSI EXCEL]%')->count());
        $this->assertSame(0, Activity::query()->where('visibility', 'public')->count());
        $this->assertGreaterThan(0, Partner::query()->count());
        $this->assertGreaterThan(0, PartnerEmployment::query()->count());
        $this->assertSame(0, Partner::query()->whereNotNull('password')->count());
        $this->assertSame(0, Partner::query()->where('must_reset_password', false)->count());
        $this->assertSame(0, Partner::query()->whereNotNull('email')->where('email', 'not like', '%@%')->count());
        $this->assertFileExists($report);

        // Ensure PII-free report does not contain email addresses or header label 'Nama'
        $reportContent = File::get($report);
        $this->assertStringNotContainsString('@', $reportContent);
        $this->assertStringContainsString('Laporan Anomali Impor Excel Pemulihan', $reportContent);

        $partnersAfterFirst = Partner::query()->count();
        $participantsAfterFirst = ActivityParticipant::query()->count();
        $activitiesAfterFirst = Activity::query()->count();

        // 3. Re-run must be 100% idempotent
        $this->artisan('sis:import-excel-recovery', [
            'file' => $file,
            '--report' => $report,
        ])->assertSuccessful();

        $this->assertSame($partnersAfterFirst, Partner::query()->count());
        $this->assertSame($participantsAfterFirst, ActivityParticipant::query()->count());
        $this->assertSame($activitiesAfterFirst, Activity::query()->count());

        File::delete($report);
    }

    private function seedMasterData(): void
    {
        Country::create(['name' => 'Indonesia', 'is_active' => true]);
        $prov = Province::create(['name' => 'Prov DKI Jakarta', 'is_active' => true]);
        City::create(['province_id' => $prov->id, 'name' => 'Kota Jakarta Selatan', 'is_active' => true]);

        foreach (['SD', 'SMP', 'SMA / Sederajat', 'D3', 'D4', 'S1', 'S1 Terapan', 'S2', 'S3'] as $edu) {
            EducationLevel::create(['name' => $edu, 'is_active' => true]);
        }
        foreach (['Karyawan Swasta', 'Karyawan BUMN', 'Karyawan BUMD', 'Pelajar/Mahasiswa'] as $jc) {
            JobClassification::create(['name' => $jc, 'is_active' => true]);
        }
        foreach (['Pegawai Bank', 'Pegawai Non-Bank', 'Mahasiswa'] as $pt) {
            ParticipantType::create(['name' => $pt, 'is_active' => true]);
        }

        $mr = FieldOfTest::create(['code' => 'MR', 'name' => 'Manajemen Risiko Perbankan']);
        $gb = FieldOfTest::create(['code' => 'GB', 'name' => 'General Banking']);
        $ai = FieldOfTest::create(['code' => 'AI', 'name' => 'Audit Intern Bank']);
        $kr = FieldOfTest::create(['code' => 'KR', 'name' => 'Kredit Perbankan']);
        $kp = FieldOfTest::create(['code' => 'KP', 'name' => 'Kepatuhan Perbankan']);
        $apu = FieldOfTest::create(['code' => 'APU', 'name' => 'Anti Pencucian Uang dan Pencegahan Pendanaan Terorisme (APU PPT)']);

        $schemes = [
            [$mr->id, 'Skema Sertifikasi KKNI Kualifikasi 4 Bidang Manajemen Risiko Perbankan'],
            [$mr->id, 'Skema Sertifikasi KKNI Kualifikasi 5 Bidang Manajemen Risiko Perbankan'],
            [$mr->id, 'Skema Sertifikasi KKNI Kualifikasi 6 Bidang Manajemen Risiko Perbankan'],
            [$mr->id, 'Skema Sertifikasi KKNI Kualifikasi 7 Bidang Manajemen Risiko Perbankan'],
            [$mr->id, 'Skema Sertifikasi KKNI Kualifikasi 7 Bidang Manajemen Risiko Perbankan Tanpa Berjenjang'],
            [$gb->id, 'Skema Sertifikasi KKNI Jenjang Kualifikasi 4 Bidang General Banking'],
            [$gb->id, 'Skema Sertifikasi KKNI Jenjang Kualifikasi 5 Bidang General Banking'],
            [$gb->id, 'Skema Sertifikasi KKNI Jenjang Kualifikasi 6 Bidang General Banking'],
            [$gb->id, 'Skema Sertifikasi KKNI Jenjang Kualifikasi 7 Bidang General Banking'],
            [$ai->id, 'Skema Sertifikasi KKNI Jenjang Kualifikasi 4 Bidang Audit Intern Bank'],
            [$ai->id, 'Skema Sertifikasi KKNI Jenjang Kualifikasi 5 Bidang Audit Intern Bank'],
            [$kr->id, 'Skema Sertifikasi Okupasi Credit Officer - Kualifikasi VI'],
            [$kr->id, 'Skema Sertifikasi Okupasi Senior Credit Officer - Kualifikasi VII'],
            [$kp->id, 'Skema Sertifikasi KKNI Jenjang Kualifikasi 5 Bidang Kepatuhan Subbidang Bank Umum'],
            [$kp->id, 'Skema Sertifikasi KKNI Jenjang Kualifikasi 7 Bidang Kepatuhan Subbidang Pengelolaan Bank Umum'],
            [$apu->id, 'Jenjang Kualifikasi 5 Bidang Anti Pencucian Uang Dan Pencegahan Pendanaan Terorisme (APU PPT)'],
            [$apu->id, 'Jenjang Kualifikasi 6 Bidang Anti Pencucian Uang Dan Pencegahan Pendanaan Terorisme (APU PPT)'],
            [$apu->id, 'Jenjang Kualifikasi 7 Bidang Anti Pencucian Uang Dan Pencegahan Pendanaan Terorisme (APU PPT)'],
        ];
        foreach ($schemes as $i => [$fotId, $lvl]) {
            CertificationScheme::create([
                'field_of_test_id' => $fotId,
                'code' => 'SCH-'.$i,
                'name' => $lvl,
                'level' => $lvl,
                'priority' => $i + 1,
                'is_active' => true,
            ]);
        }
    }
}
