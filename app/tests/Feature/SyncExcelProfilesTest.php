<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\EducationLevel;
use App\Models\Institution;
use App\Models\JobClassification;
use App\Models\ParticipantType;
use App\Models\Partner;
use App\Models\PartnerEmployment;
use App\Models\Province;
use App\Services\Excel\Biff8XlsReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SyncExcelProfilesTest extends TestCase
{
    use RefreshDatabase;

    private function bindFakeReader(array $rows): void
    {
        $fake = new class($rows) extends Biff8XlsReader
        {
            /** @param array<int, array<string, mixed>> $fakeRows */
            public function __construct(private array $fakeRows) {}

            public function readSheet(string $filePath, int $sheetIndex = 0, bool $hasHeader = true): array
            {
                $headers = [
                    'id',
                    'nia',
                    'peserta/name',
                    'peserta/nik',
                    'peserta/email',
                    'peserta/pob',
                    'peserta/dob',
                    'peserta/gender_BNSP',
                    'peserta/personal_mobile',
                    'peserta/street',
                    'peserta/city/provinsi',
                    'peserta/city/name',
                    'institusi2/name',
                    'institusi2/alias',
                    'peserta/last_education/name',
                    'peserta/current_work_classification/name',
                    'peserta/pekerjaan/jabatan',
                    'peserta/pekerjaan/klasifikasi_pekerjaan',
                    'peserta/tipe_asesi/name',
                ];

                return [
                    'sheet_name' => 'Sheet1',
                    'datemode' => 0,
                    'headers' => $headers,
                    'rows' => array_map(
                        fn (array $r, int $i): array => [
                            'row_number' => $i + 2,
                            'cells' => array_map(fn (string $h) => $r[$h] ?? null, $headers),
                        ],
                        $this->fakeRows,
                        array_keys($this->fakeRows),
                    ),
                ];
            }
        };

        $this->app->instance(Biff8XlsReader::class, $fake);
    }

    public function test_sync_excel_profiles_updates_valid_fields_preserves_history_and_guards_data(): void
    {
        $bankA = Institution::create(['name' => 'Bank Alpha', 'alias' => 'ALPHA']);
        $bankB = Institution::create(['name' => 'Bank Beta', 'alias' => 'BETA']);
        $provOld = Province::create(['name' => 'Jawa Barat']);
        $provNew = Province::create(['name' => 'DKI Jakarta']);
        $cityOld = City::create(['name' => 'Bandung', 'province_id' => $provOld->id]);
        $cityNew = City::create(['name' => 'Jakarta Selatan', 'province_id' => $provNew->id]);
        $eduOld = EducationLevel::create(['name' => 'S1']);
        $eduNew = EducationLevel::create(['name' => 'S2']);
        $jobOld = JobClassification::create(['name' => 'Staf']);
        $jobNew = JobClassification::create(['name' => 'Manajer']);
        $typeOld = ParticipantType::create(['name' => 'Pegawai Lama']);
        $typeNew = ParticipantType::create(['name' => 'Pegawai Baru']);

        // 1. Backup-SQL partner with old bank A and outdated profile fields
        $pUpdate = Partner::create([
            'legacy_id' => 1001,
            'category' => 'asesi',
            'nia' => '1000026',
            'name' => 'Old Synthetic Name',
            'nik' => 'LSPP1000026',
            'email' => 'old.user@example.test',
            'pob' => 'Bandung',
            'dob' => '1990-01-10',
            'gender' => 'Laki-laki',
            'personal_mobile' => '08110000001',
            'street' => 'Jalan Lama 1',
            'province_id' => $provOld->id,
            'city_id' => $cityOld->id,
            'institution_id' => $bankA->id,
            'last_education_id' => $eduOld->id,
            'current_job_classification_id' => $jobOld->id,
            'participant_type_id' => $typeOld->id,
            'is_active' => true,
        ]);

        // 2. Backup-SQL partner whose Excel row contains blank/shifted/placeholder/implausible data
        $pGuarded = Partner::create([
            'legacy_id' => 1002,
            'category' => 'asesi',
            'nia' => '0200026',
            'name' => 'Guarded Synthetic',
            'nik' => '3171010101010002',
            'email' => 'keep.valid@example.test',
            'dob' => '1992-05-20',
            'personal_mobile' => '08120000002',
            'institution_id' => $bankA->id,
            'is_active' => true,
        ]);

        // 3. Excel-imported partner (legacy_id = null) must be ignored
        $pExcelOnly = Partner::create([
            'legacy_id' => null,
            'category' => 'asesi',
            'nia' => '3000026',
            'name' => 'Excel Only Synthetic',
            'nik' => '3171010101010003',
            'is_active' => true,
        ]);

        // 4. Ambiguous duplicate NIA in backup SQL must be skipped
        $pDupA = Partner::create(['legacy_id' => 1004, 'category' => 'asesi', 'nia' => '4000026', 'name' => 'Dup A', 'nik' => '-', 'is_active' => true]);
        $pDupB = Partner::create(['legacy_id' => 1005, 'category' => 'asesi', 'nia' => '4000026', 'name' => 'Dup B', 'nik' => 'LSPP4000026', 'is_active' => true]);

        $this->bindFakeReader([
            [
                'id' => 'ext_598001',
                'nia' => '1000026',
                'peserta/name' => 'New Synthetic Name',
                'peserta/nik' => "'3171010101010099",
                'peserta/email' => 'new.user@example.test',
                'peserta/pob' => 'Jakarta',
                'peserta/dob' => '1991-06-15',
                'peserta/gender_BNSP' => 'P',
                'peserta/personal_mobile' => '08119999999',
                'peserta/street' => 'Jalan Baru 99',
                'peserta/city/provinsi' => 'DKI Jakarta',
                'peserta/city/name' => 'Jakarta Selatan',
                'institusi2/name' => 'Bank Beta',
                'institusi2/alias' => 'BETA',
                'peserta/last_education/name' => 'S2',
                'peserta/current_work_classification/name' => 'Manajer',
                'peserta/pekerjaan/jabatan' => 'VP Risk',
                'peserta/pekerjaan/klasifikasi_pekerjaan' => 'Manajer',
                'peserta/tipe_asesi/name' => 'Pegawai Baru',
            ],
            [
                'id' => 'ext_598002',
                'nia' => '200026', // unpadded -> matches 0200026
                'peserta/name' => 'Guarded Synthetic',
                'peserta/nik' => 'LSPP-INVALID',
                'peserta/email' => 'Guarded Synthetic', // shifted column email == name
                'peserta/dob' => '1900-01-01', // implausible DOB
                'peserta/personal_mobile' => '', // blank
                'institusi2/name' => '',
            ],
            [
                'id' => 'ext_598003',
                'nia' => '3000026',
                'peserta/name' => 'Should Not Overwrite',
                'peserta/nik' => '3171010101010088',
            ],
            [
                'id' => 'ext_598004',
                'nia' => '4000026',
                'peserta/name' => 'Dup Should Skip',
                'peserta/nik' => '3171010101010044',
            ],
        ]);

        $reportPath = storage_path('framework/testing/sync-profiles-report.md');
        @unlink($reportPath);

        // 1. Dry-run makes zero changes
        $this->artisan('sis:sync-excel-profiles', ['--dry-run' => true, '--report' => $reportPath])
            ->assertSuccessful();

        $this->assertSame('Old Synthetic Name', $pUpdate->fresh()->name);
        $this->assertSame($bankA->id, $pUpdate->fresh()->institution_id);
        $this->assertFileDoesNotExist($reportPath);

        // 2. Live run applies valid updates & preserves bank A history
        $this->artisan('sis:sync-excel-profiles', ['--report' => $reportPath])
            ->assertSuccessful();

        $fresh = $pUpdate->fresh();
        $this->assertSame('New Synthetic Name', $fresh->name);
        $this->assertSame('3171010101010099', $fresh->nik);
        $this->assertSame('new.user@example.test', $fresh->email);
        $this->assertSame('Jakarta', $fresh->pob);
        $this->assertSame('1991-06-15', $fresh->dob->format('Y-m-d'));
        $this->assertSame('Perempuan', $fresh->gender);
        $this->assertSame('08119999999', $fresh->personal_mobile);
        $this->assertSame('Jalan Baru 99', $fresh->street);
        $this->assertSame($provNew->id, $fresh->province_id);
        $this->assertSame($cityNew->id, $fresh->city_id);
        $this->assertSame($bankB->id, $fresh->institution_id);
        $this->assertSame($eduNew->id, $fresh->last_education_id);
        $this->assertSame($jobNew->id, $fresh->current_job_classification_id);
        $this->assertSame($typeNew->id, $fresh->participant_type_id);

        // Employment history check: bank A archived (is_current=false), bank B current (is_current=true)
        $empA = PartnerEmployment::where('partner_id', $pUpdate->id)->where('institution_id', $bankA->id)->first();
        $empB = PartnerEmployment::where('partner_id', $pUpdate->id)->where('institution_id', $bankB->id)->first();
        $this->assertNotNull($empA);
        $this->assertFalse((bool) $empA->is_current);
        $this->assertNotNull($empB);
        $this->assertTrue((bool) $empB->is_current);
        $this->assertSame('VP Risk', $empB->position_title);

        // Guarded partner remains intact
        $guardedFresh = $pGuarded->fresh();
        $this->assertSame('3171010101010002', $guardedFresh->nik);
        $this->assertSame('keep.valid@example.test', $guardedFresh->email);
        $this->assertSame('1992-05-20', $guardedFresh->dob->format('Y-m-d'));
        $this->assertSame('08120000002', $guardedFresh->personal_mobile);

        // Excel-only & duplicate NIA untouched
        $this->assertSame('Excel Only Synthetic', $pExcelOnly->fresh()->name);
        $this->assertSame('3171010101010003', $pExcelOnly->fresh()->nik);
        $this->assertSame('-', $pDupA->fresh()->nik);
        $this->assertSame('LSPP4000026', $pDupB->fresh()->nik);

        // Report exists and is PII-free
        $this->assertFileExists($reportPath);
        $content = File::get($reportPath);
        $this->assertStringNotContainsString('@', $content);
        $this->assertStringNotContainsString('3171010101010099', $content);
        $this->assertStringNotContainsString('New Synthetic Name', $content);
        $this->assertStringContainsString('institution_id', $content);

        // 3. Re-run is 100% idempotent
        $this->artisan('sis:sync-excel-profiles', ['--report' => $reportPath])
            ->expectsOutputToContain('Partner diperbarui')
            ->assertSuccessful();
        $this->assertSame(2, PartnerEmployment::where('partner_id', $pUpdate->id)->count());

        @unlink($reportPath);
    }
}
