<?php

namespace App\Console\Commands;

use App\Models\Activity;
use App\Models\ActivityParticipant;
use App\Models\ActivityScheme;
use App\Models\ActivitySession;
use App\Models\Certificate;
use App\Models\CertificationScheme;
use App\Models\FieldOfTest;
use App\Models\Institution;
use App\Models\InstitutionPic;
use App\Models\Invoice;
use App\Models\Partner;
use App\Models\TaxScheme;
use App\Models\TestMethod;
use App\Models\TukLocation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class SeedPortalDemo extends Command
{
    protected $signature = 'sis:seed-portal-demo';

    protected $description = 'Seeds strictly dev-only Portal Peserta & PIC demo accounts (legacy_id = null). NEVER touches migrated legacy rows.';

    public function handle(): int
    {
        $tax = TaxScheme::query()->where('code', 'V2')->first() ?? TaxScheme::query()->first();
        $fot = FieldOfTest::query()->where('code', 'MR')->first() ?? FieldOfTest::query()->first();
        $scheme = CertificationScheme::query()->where('field_of_test_id', $fot?->id)->first() ?? CertificationScheme::query()->first();
        $method = TestMethod::query()->where('code', 'ETS')->first() ?? TestMethod::query()->first();
        $tuk = TukLocation::query()->first();

        $inst = Institution::query()->updateOrCreate(
            ['code' => 'DEMO-BANK', 'legacy_id' => null],
            [
                'name' => 'Bank Demo LSPP',
                'alias' => 'DEMO',
                'tax_scheme_id' => $tax?->id,
                'is_active' => true,
            ],
        );

        $pic = InstitutionPic::query()->updateOrCreate(
            ['email' => 'pic.demo@lspp.local', 'legacy_id' => null],
            [
                'institution_id' => $inst->id,
                'field_of_test_id' => $fot?->id,
                'name' => 'PIC Demo LSPP',
                'password' => Hash::make('PicDemo2026!'),
                'must_reset_password' => false,
                'is_active' => true,
            ],
        );

        $peserta = Partner::query()->updateOrCreate(
            ['email' => 'peserta.demo@lspp.local', 'legacy_id' => null],
            [
                'category' => 'asesi',
                'nia' => 'DEMO0001',
                'name' => 'Peserta Demo LSPP',
                'password' => Hash::make('PesertaDemo2026!'),
                'must_reset_password' => false,
                'institution_id' => $inst->id,
                'registered_by_institution_id' => $inst->id,
                'registered_by_pic_id' => $pic->id,
                'personal_mobile' => '081200000001',
                'is_active' => true,
            ],
        );

        if ($fot && $scheme && $method) {
            $activity = Activity::query()->updateOrCreate(
                ['name' => '[DEMO] Uji Kompetensi Manajemen Risiko', 'legacy_id' => null],
                [
                    'exam_at' => now()->addDays(14)->setTime(9, 0),
                    'registration_open_at' => now()->subDays(2),
                    'activity_type' => 'register',
                    'visibility' => 'public',
                    'organizer_institution_id' => $inst->id,
                    'city_id' => $tuk?->city_id,
                    'tuk_location_id' => $tuk?->id,
                    'status' => 'approved',
                    'is_active' => true,
                ],
            );

            $session = ActivitySession::query()->firstOrCreate(
                ['activity_id' => $activity->id, 'code' => '1'],
                ['start_time' => 9.0, 'end_time' => 12.0, 'quota' => 30, 'onsite_reg_window' => '08:00-09:00'],
            );

            $actScheme = ActivityScheme::query()->firstOrCreate(
                [
                    'activity_id' => $activity->id,
                    'activity_session_id' => $session->id,
                    'certification_scheme_id' => $scheme->id,
                    'test_method_id' => $method->id,
                ],
            );

            ActivityParticipant::query()->firstOrCreate(
                [
                    'activity_id' => $activity->id,
                    'activity_session_id' => $session->id,
                    'partner_id' => $peserta->id,
                ],
                [
                    'activity_scheme_id' => $actScheme->id,
                    'institution_id' => $inst->id,
                    'registered_by_institution_id' => $inst->id,
                    'pic_id' => $pic->id,
                    'payment_type' => 'perusahaan',
                    'status' => 'approved',
                ],
            );

            Certificate::query()->firstOrCreate(
                ['code' => 'DEMO-CERT-0001', 'legacy_id' => null],
                [
                    'partner_id' => $peserta->id,
                    'institution_id' => $inst->id,
                    'certification_scheme_id' => $scheme->id,
                    'field_of_test_id' => $fot->id,
                    'certificate_type' => 'kompetensi',
                    'exam_at' => now()->subMonths(2),
                    'expires_at' => now()->addYears(3),
                    'status' => 'released',
                    'is_active' => true,
                ],
            );

            Invoice::query()->firstOrCreate(
                ['invoice_number' => 'DEMO-INV/LSP-LSPP/MR1226', 'legacy_id' => null],
                [
                    'sequence_number' => 'DEMO',
                    'category' => 'pendaftaran',
                    'billing_basis' => 'bidang',
                    'payment_type' => 'perusahaan',
                    'activity_id' => $activity->id,
                    'field_of_test_id' => $fot->id,
                    'institution_id' => $inst->id,
                    'pic_id' => $pic->id,
                    'subtotal' => 18_000_000,
                    'admin_fee' => 4_000_000,
                    'discount_amount' => 1_500_000,
                    'tax_base_amount' => 20_500_000,
                    'ppn_rate' => 11,
                    'ppn_amount' => 2_255_000,
                    'total_amount' => 22_755_000,
                    'net_received_amount' => 22_755_000,
                    'issued_at' => now(),
                    'due_at' => now()->addDays(14),
                    'status' => 'open',
                ],
            );
        }

        $this->info('Portal demo accounts ready (dev-only, legacy_id = null):');
        $this->line('  Peserta : peserta.demo@lspp.local / PesertaDemo2026! (NIA: DEMO0001)');
        $this->line('  PIC     : pic.demo@lspp.local     / PicDemo2026!');

        return self::SUCCESS;
    }
}
