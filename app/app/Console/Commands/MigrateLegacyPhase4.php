<?php

namespace App\Console\Commands;

use App\Services\InvoiceTaxCalculator;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MigrateLegacyPhase4 extends Command
{
    protected $signature = 'sis:migrate-legacy-phase4 {--chunk=2000 : Batch size per upsert}';

    protected $description = 'Idempotent ETL migrating Phase 4 data (Invoice Config, Invoices, Items, Participants + backfill, Confirmations, Payments, Notifications) WITHOUT migrating legacy WhatsApp/SMTP/OAuth credentials.';

    public function handle(InvoiceTaxCalculator $taxCalculator): int
    {
        $chunkSize = max(200, (int) $this->option('chunk'));
        DB::disableQueryLog();
        DB::connection('legacy_odoo')->disableQueryLog();

        $t0 = microtime(true);
        $this->info('Starting idempotent ETL: legacy_odoo -> sis_lspp (Phase 4)...');
        $this->warn('Security: Skipping pts_whatsapp_integration (legacy API credentials are NOT migrated).');

        // 1. Invoice signatory config -> system_settings
        $this->migrateInvoiceConfig();

        // Load cursor maps
        $activityMap = $this->loadLegacyMap('activities');
        $sessionMap = $this->loadLegacyMap('activity_sessions');
        $fotMap = $this->loadLegacyMap('field_of_tests');
        $schemeMap = $this->loadLegacyMap('certification_schemes');
        $tukMap = $this->loadLegacyMap('tuk_locations');
        $cityMap = $this->loadLegacyMap('cities');
        $partnerMap = $this->loadLegacyMap('partners');
        $instMap = $this->loadLegacyMap('institutions');
        $picMap = $this->loadLegacyMap('institution_pics');
        $taxMap = $this->loadLegacyMap('tax_schemes');

        // 2. Invoices (19,760 rows)
        $this->migrateInvoices(
            $activityMap, $sessionMap, $fotMap, $schemeMap, $tukMap,
            $cityMap, $partnerMap, $instMap, $picMap, $taxMap,
            $taxCalculator, $chunkSize,
        );

        $invoiceMap = $this->loadLegacyMap('invoices');

        unset($activityMap, $sessionMap, $fotMap, $tukMap, $cityMap, $instMap, $taxMap);

        // 3. Invoice Items (26,190 rows)
        $this->migrateSimple(
            'sis_invoice_rincian',
            'invoice_items',
            fn ($r) => [
                'legacy_id' => (int) $r->id,
                'invoice_id' => $invoiceMap[$r->invoice] ?? null,
                'certification_scheme_id' => $schemeMap[$r->skema_sertifikasi] ?? null,
                'quantity' => (int) ($r->jumlah_pesanan ?? 1),
                'unit_price' => round((float) ($r->harga_satuan ?? 0), 2),
                'is_batch_fee' => (bool) ($r->biaya_per_batch ?? false),
                'subtotal' => round((float) ($r->subtotal ?? 0), 2),
                'tax_rate' => round((float) ($r->persen_pajak ?? 0), 2),
                'tax_amount' => round((float) ($r->pajak ?? 0), 2),
                'description' => $r->keterangan,
                'currency_code' => 'IDR',
            ],
            [
                'invoice_id', 'certification_scheme_id', 'quantity', 'unit_price',
                'is_batch_fee', 'subtotal', 'tax_rate', 'tax_amount', 'description', 'currency_code',
            ],
            $chunkSize,
        );

        // 4. Invoice Participants (177,552 rows) + backfill activity_participant_id
        $this->migrateInvoiceParticipants($invoiceMap, $partnerMap, $chunkSize);
        $this->backfillInvoiceActivityParticipants();

        // 5. Payment Confirmations (2,018 rows)
        $this->migrateSimple(
            'sis_invoice_konfirmasi',
            'payment_confirmations',
            fn ($r) => [
                'legacy_id' => (int) $r->id,
                'invoice_id' => $invoiceMap[$r->invoice] ?? null,
                'partner_id' => $partnerMap[$r->peserta] ?? null,
                'pic_id' => $picMap[$r->pic] ?? null,
                'paid_at' => $r->tanggal_pembayaran,
                'sender_bank_name' => $this->nullIfEmpty($r->nama_bank) ? Str::limit((string) $r->nama_bank, 128, '') : null,
                'sender_bank_branch' => $this->nullIfEmpty($r->cabang_bank) ? Str::limit((string) $r->cabang_bank, 255, '') : null,
                'sender_account_name' => $this->nullIfEmpty($r->nama_pemilik_bank) ? Str::limit((string) $r->nama_pemilik_bank, 255, '') : null,
                'sender_account_number' => $this->nullIfEmpty($r->norek_bank) ? Str::limit((string) $r->norek_bank, 64, '') : null,
                'receiver_bank_name' => $this->nullIfEmpty($r->nama_bank_tujuan) ? Str::limit((string) $r->nama_bank_tujuan, 128, '') : null,
                'receiver_bank_branch' => $this->nullIfEmpty($r->cabang_bank_tujuan) ? Str::limit((string) $r->cabang_bank_tujuan, 255, '') : null,
                'receiver_account_name' => $this->nullIfEmpty($r->nama_pemilik_bank_tujuan) ? Str::limit((string) $r->nama_pemilik_bank_tujuan, 255, '') : null,
                'receiver_account_number' => $this->nullIfEmpty($r->norek_bank_tujuan) ? Str::limit((string) $r->norek_bank_tujuan, 64, '') : null,
                'reference_no' => $this->nullIfEmpty($r->no_referensi) ? Str::limit((string) $r->no_referensi, 128, '') : null,
                'amount' => round((float) ($r->jumlah_pembayaran ?? 0), 2),
                'withhold_pph' => (bool) ($r->is_pph ?? false),
                'pph_amount' => round((float) ($r->jumlah_pph ?? 0), 2),
                'proof_path' => $this->nullIfEmpty($r->bukti_pembayaran) ? Str::limit((string) $r->bukti_pembayaran, 255, '') : null,
                'tax_receipt_path' => $this->nullIfEmpty($r->bukti_potong) ? Str::limit((string) $r->bukti_potong, 255, '') : null,
                'transaction_type' => $this->nullIfEmpty($r->tipe_transaksi) ?? 'PY',
                'ast_paid_date' => $this->nullIfEmpty($r->ast_tanggal_pembayaran) ? Str::limit((string) $r->ast_tanggal_pembayaran, 16, '') : null,
                'currency_code' => 'IDR',
                'status' => $this->nullIfEmpty($r->state) ?? 'uploaded',
            ],
            [
                'invoice_id', 'partner_id', 'pic_id', 'paid_at', 'sender_bank_name',
                'sender_bank_branch', 'sender_account_name', 'sender_account_number',
                'receiver_bank_name', 'receiver_bank_branch', 'receiver_account_name',
                'receiver_account_number', 'reference_no', 'amount', 'withhold_pph',
                'pph_amount', 'proof_path', 'tax_receipt_path', 'transaction_type',
                'ast_paid_date', 'currency_code', 'status',
            ],
            $chunkSize,
        );

        // 6. Payments (1,475 rows)
        $this->migrateSimple(
            'sis_invoice_pembayaran',
            'payments',
            fn ($r) => [
                'legacy_id' => (int) $r->id,
                'invoice_id' => $invoiceMap[$r->invoice] ?? null,
                'amount' => round((float) ($r->total_pembayaran ?? 0), 2),
                'paid_at' => $r->tanggal_pembayaran,
                'method' => $this->nullIfEmpty($r->metode_pembayaran) ? Str::limit((string) $r->metode_pembayaran, 64, '') : null,
                'gateway_transaction_id' => $this->nullIfEmpty($r->transaction_id) ? Str::limit((string) $r->transaction_id, 128, '') : null,
                'gateway_status' => $this->nullIfEmpty($r->status_midtrans) ? Str::limit((string) $r->status_midtrans, 64, '') : null,
                'masked_card' => $this->nullIfEmpty($r->cc) ? Str::limit((string) $r->cc, 64, '') : null,
                'acquiring_bank' => $this->nullIfEmpty($r->acquiring_bank) ? Str::limit((string) $r->acquiring_bank, 128, '') : null,
                'bank_response' => $this->nullIfEmpty($r->bank_response),
                'approval_code' => $this->nullIfEmpty($r->approval_code) ? Str::limit((string) $r->approval_code, 64, '') : null,
                'payment_link' => $this->nullIfEmpty($r->link_midtrans),
                'currency_code' => 'IDR',
                'status' => $this->nullIfEmpty($r->status) ?? 'pending',
                'notes' => $this->nullIfEmpty($r->keterangan),
            ],
            [
                'invoice_id', 'amount', 'paid_at', 'method', 'gateway_transaction_id',
                'gateway_status', 'masked_card', 'acquiring_bank', 'bank_response',
                'approval_code', 'payment_link', 'currency_code', 'status', 'notes',
            ],
            $chunkSize,
        );

        unset($invoiceMap, $schemeMap);

        // 7. Notifications (173,401 rows)
        $this->migrateNotifications($partnerMap, $picMap, $chunkSize);

        $this->info(sprintf('Phase 4 ETL completed in %.2fs.', microtime(true) - $t0));

        return self::SUCCESS;
    }

    private function migrateInvoiceConfig(): void
    {
        $row = DB::connection('legacy_odoo')->table('sis_invoice_config')->orderBy('id')->first();
        if ($row === null) {
            return;
        }

        $now = now()->toDateTimeString();
        DB::table('system_settings')->upsert([
            [
                'key' => 'invoice.signatories',
                'value' => json_encode([
                    'name1' => $row->name1,
                    'role1' => $row->role1,
                    'name2' => $row->name2,
                    'role2' => $row->role2,
                    'limit1' => (float) ($row->limit1 ?? 0),
                ]),
                'is_secret' => false,
                'description' => 'Konfigurasi penandatangan & limit persetujuan invoice (migrasi sis_invoice_config)',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['key'], ['value', 'description', 'updated_at']);

        $this->line(sprintf('  %-36s -> %-26s %9s rows', 'sis_invoice_config', 'system_settings', '1'));
    }

    /**
     * @param  array<int, int>  $activityMap
     * @param  array<int, int>  $sessionMap
     * @param  array<int, int>  $fotMap
     * @param  array<int, int>  $schemeMap
     * @param  array<int, int>  $tukMap
     * @param  array<int, int>  $cityMap
     * @param  array<int, int>  $partnerMap
     * @param  array<int, int>  $instMap
     * @param  array<int, int>  $picMap
     * @param  array<int, int>  $taxMap
     */
    private function migrateInvoices(
        array $activityMap,
        array $sessionMap,
        array $fotMap,
        array $schemeMap,
        array $tukMap,
        array $cityMap,
        array $partnerMap,
        array $instMap,
        array $picMap,
        array $taxMap,
        InvoiceTaxCalculator $taxCalculator,
        int $chunkSize,
    ): void {
        $start = microtime(true);
        $now = now()->toDateTimeString();
        $count = 0;

        $updateCols = [
            'invoice_number', 'sequence_number', 'category', 'billing_basis', 'payment_type',
            'activity_id', 'activity_session_id', 'field_of_test_id', 'certification_scheme_id',
            'tuk_location_id', 'city_id', 'customer_partner_id', 'institution_id', 'pic_id',
            'tax_scheme_id', 'currency_code', 'subtotal', 'discount_amount', 'admin_fee',
            'tax_base_amount', 'ppn_rate', 'ppn_amount', 'pph_rate', 'pph_amount',
            'total_amount', 'net_received_amount', 'is_batch_fee', 'exam_at', 'issued_at',
            'due_at', 'transaction_type', 'ast_issued_date', 'ast_due_date', 'bank_name',
            'reason', 'sent_count', 'sent_to', 'last_sent_at', 'sent_date_label',
            'signatory_1_name', 'signatory_1_role', 'signatory_2_name', 'signatory_2_role',
            'approval_limit', 'status', 'updated_at',
        ];

        DB::connection('legacy_odoo')
            ->table('sis_invoice')
            ->orderBy('id')
            ->chunkById($chunkSize, function ($rows) use (
                $activityMap, $sessionMap, $fotMap, $schemeMap, $tukMap,
                $cityMap, $partnerMap, $instMap, $picMap, $taxMap,
                $taxCalculator, $updateCols, $now, &$count
            ) {
                $batch = [];
                foreach ($rows as $r) {
                    $subtotal = round((float) ($r->total_sebelum_pajak ?? 0), 2);
                    $discount = round((float) ($r->diskon ?? 0), 2);
                    $adminFee = round((float) ($r->biaya_admin ?? 0), 2);
                    $ppnRate = round((float) ($r->persen_pajak ?? 11), 2);
                    $pphAmount = round((float) ($r->pph ?? 0), 2);
                    $totalAmount = round((float) ($r->total_setelah_pajak ?? 0), 2);

                    $taxBase = $r->dasar_pengenaan_pajak !== null
                        ? round((float) $r->dasar_pengenaan_pajak, 2)
                        : round(max(0, $subtotal + $adminFee - $discount), 2);

                    $ppnAmount = $r->total_pajak !== null
                        ? round((float) $r->total_pajak, 2)
                        : (float) $taxCalculator->calculate($subtotal, $adminFee, $discount, $ppnRate)['ppn_amount'];

                    $netReceived = $r->total_nominal_diterima !== null
                        ? round((float) $r->total_nominal_diterima, 2)
                        : (float) ceil($totalAmount - $pphAmount);

                    $pphRate = ($taxBase > 0 && $pphAmount > 0) ? round(($pphAmount / $taxBase) * 100, 2) : 0.0;

                    $sentLabel = $this->nullIfEmpty($r->invoice_sent_date);
                    $lastSentAt = $this->parseSentDateLabel($sentLabel);

                    $batch[] = [
                        'legacy_id' => (int) $r->id,
                        'invoice_number' => Str::limit((string) $r->nomor_invoice, 64, ''),
                        'sequence_number' => $this->nullIfEmpty($r->no_urut) ? Str::limit((string) $r->no_urut, 16, '') : null,
                        'category' => $this->nullIfEmpty($r->category) ?? 'pendaftaran',
                        'billing_basis' => $this->nullIfEmpty($r->ditagihkan_berdasarkan) ?? 'bidang',
                        'payment_type' => $this->nullIfEmpty($r->tipe_pembayaran) ?? 'perusahaan',
                        'activity_id' => $activityMap[$r->kegiatan] ?? null,
                        'activity_session_id' => $sessionMap[$r->sesi] ?? null,
                        'field_of_test_id' => $fotMap[$r->bidang_uji] ?? null,
                        'certification_scheme_id' => $schemeMap[$r->skema_sertifikasi] ?? null,
                        'tuk_location_id' => $tukMap[$r->tuk] ?? null,
                        'city_id' => $cityMap[$r->kota] ?? null,
                        'customer_partner_id' => $partnerMap[$r->customer] ?? null,
                        'institution_id' => $instMap[$r->institusi] ?? null,
                        'pic_id' => $picMap[$r->pic] ?? null,
                        'tax_scheme_id' => $taxMap[$r->skema_pajak] ?? null,
                        'currency_code' => 'IDR',
                        'subtotal' => $subtotal,
                        'discount_amount' => $discount,
                        'admin_fee' => $adminFee,
                        'tax_base_amount' => $taxBase,
                        'ppn_rate' => $ppnRate,
                        'ppn_amount' => $ppnAmount,
                        'pph_rate' => $pphRate,
                        'pph_amount' => $pphAmount,
                        'total_amount' => $totalAmount,
                        'net_received_amount' => $netReceived,
                        'is_batch_fee' => (bool) ($r->biaya_per_batch ?? false),
                        'exam_at' => $r->tanggal_uji,
                        'issued_at' => $r->tanggal_tagihan,
                        'due_at' => $r->tanggal_jatuh_tempo,
                        'transaction_type' => $this->nullIfEmpty($r->tipe_transaksi) ?? 'IV',
                        'ast_issued_date' => $this->nullIfEmpty($r->ast_tanggal_tagihan) ? Str::limit((string) $r->ast_tanggal_tagihan, 16, '') : null,
                        'ast_due_date' => $this->nullIfEmpty($r->ast_tanggal_jatuh_tempo) ? Str::limit((string) $r->ast_tanggal_jatuh_tempo, 16, '') : null,
                        'bank_name' => $this->nullIfEmpty($r->bank) ? Str::limit((string) $r->bank, 128, '') : null,
                        'reason' => $this->nullIfEmpty($r->reason),
                        'sent_count' => (int) ($r->qty_invoice_sent ?? 0),
                        'sent_to' => $this->nullIfEmpty($r->invoice_sent_to) ? Str::limit((string) $r->invoice_sent_to, 255, '') : null,
                        'last_sent_at' => $lastSentAt,
                        'sent_date_label' => $sentLabel ? Str::limit($sentLabel, 64, '') : null,
                        'signatory_1_name' => $this->nullIfEmpty($r->name1) ? Str::limit((string) $r->name1, 128, '') : null,
                        'signatory_1_role' => $this->nullIfEmpty($r->role1) ? Str::limit((string) $r->role1, 128, '') : null,
                        'signatory_2_name' => $this->nullIfEmpty($r->name2) ? Str::limit((string) $r->name2, 128, '') : null,
                        'signatory_2_role' => $this->nullIfEmpty($r->role2) ? Str::limit((string) $r->role2, 128, '') : null,
                        'approval_limit' => $r->limit1 !== null ? round((float) $r->limit1, 2) : null,
                        'status' => $this->nullIfEmpty($r->state) ?? 'draft',
                        'created_at' => $r->create_date ?? $now,
                        'updated_at' => $r->write_date ?? $now,
                    ];
                }

                if ($batch !== []) {
                    $safe = max(1, intdiv(50000, count($batch[0])));
                    foreach (array_chunk($batch, $safe) as $sub) {
                        DB::table('invoices')->upsert($sub, ['legacy_id'], $updateCols);
                    }
                    $count += count($batch);
                }
            }, 'id');

        $this->line(sprintf('  %-36s -> %-26s %9s rows (%.2fs)', 'sis_invoice', 'invoices', number_format($count), microtime(true) - $start));
    }

    /**
     * @param  array<int, int>  $invoiceMap
     * @param  array<int, int>  $partnerMap
     */
    private function migrateInvoiceParticipants(array $invoiceMap, array $partnerMap, int $chunkSize): void
    {
        $start = microtime(true);
        $now = now()->toDateTimeString();
        $count = 0;

        DB::connection('legacy_odoo')
            ->table('sis_invoice_peserta')
            ->select([
                'id', 'invoice', 'peserta', 'nama', 'nik', 'nia',
                'jabatan', 'lokasi_uji', 'tanggal_uji', 'create_date', 'write_date',
            ])
            ->orderBy('id')
            ->chunkById($chunkSize, function ($rows) use ($invoiceMap, $partnerMap, $now, &$count) {
                $bindings = [];
                $placeholders = [];
                foreach ($rows as $r) {
                    array_push(
                        $bindings,
                        $invoiceMap[$r->invoice] ?? null,
                        $partnerMap[$r->peserta] ?? null,
                        $this->nullIfEmpty($r->nama) ? Str::limit((string) $r->nama, 255, '') : null,
                        $this->nullIfEmpty($r->nik) ? Str::limit((string) $r->nik, 64, '') : null,
                        $this->nullIfEmpty($r->nia) ? Str::limit((string) $r->nia, 64, '') : null,
                        $this->nullIfEmpty($r->jabatan) ? Str::limit((string) $r->jabatan, 255, '') : null,
                        $this->nullIfEmpty($r->lokasi_uji) ? Str::limit((string) $r->lokasi_uji, 128, '') : null,
                        $r->tanggal_uji,
                        'IDR',
                        (int) $r->id,
                        $r->create_date ?? $now,
                        $r->write_date ?? $now,
                    );
                    $placeholders[] = '(?,?,?,?,?,?,?,?,?,?,?,?)';
                }

                if ($placeholders !== []) {
                    $sql = 'INSERT INTO invoice_participants (invoice_id, partner_id, snapshot_name, snapshot_nik, snapshot_nia, snapshot_position, exam_location, exam_date, currency_code, legacy_id, created_at, updated_at) VALUES '
                        .implode(', ', $placeholders)
                        .' ON CONFLICT (legacy_id) DO UPDATE SET'
                        .' invoice_id = EXCLUDED.invoice_id,'
                        .' partner_id = EXCLUDED.partner_id,'
                        .' snapshot_name = EXCLUDED.snapshot_name,'
                        .' snapshot_nik = EXCLUDED.snapshot_nik,'
                        .' snapshot_nia = EXCLUDED.snapshot_nia,'
                        .' snapshot_position = EXCLUDED.snapshot_position,'
                        .' exam_location = EXCLUDED.exam_location,'
                        .' exam_date = EXCLUDED.exam_date,'
                        .' updated_at = EXCLUDED.updated_at'
                        .' WHERE (invoice_participants.invoice_id, invoice_participants.partner_id, invoice_participants.snapshot_name, invoice_participants.snapshot_nik, invoice_participants.snapshot_nia, invoice_participants.snapshot_position, invoice_participants.exam_location, invoice_participants.exam_date)'
                        .' IS DISTINCT FROM (EXCLUDED.invoice_id, EXCLUDED.partner_id, EXCLUDED.snapshot_name, EXCLUDED.snapshot_nik, EXCLUDED.snapshot_nia, EXCLUDED.snapshot_position, EXCLUDED.exam_location, EXCLUDED.exam_date)';
                    DB::statement($sql, $bindings);
                    $count += count($placeholders);
                }
            }, 'id');

        $this->line(sprintf('  %-36s -> %-26s %9s rows (%.2fs)', 'sis_invoice_peserta', 'invoice_participants', number_format($count), microtime(true) - $start));
    }

    private function backfillInvoiceActivityParticipants(): void
    {
        $start = microtime(true);
        $updated = DB::affectingStatement('
            UPDATE invoice_participants ip
            SET activity_participant_id = sub.ap_id,
                certification_scheme_id = COALESCE(ip.certification_scheme_id, sub.scheme_id)
            FROM (
                SELECT DISTINCT ON (ip2.id) ip2.id AS ip_id, ap.id AS ap_id, ap.certification_scheme_id AS scheme_id
                FROM invoice_participants ip2
                JOIN invoices inv ON inv.id = ip2.invoice_id
                JOIN activity_participants ap
                  ON ap.activity_id = inv.activity_id
                 AND ap.partner_id = ip2.partner_id
                WHERE ip2.activity_participant_id IS NULL
                ORDER BY ip2.id, ap.id ASC
            ) sub
            WHERE ip.id = sub.ip_id
        ');

        $this->line(sprintf('  %-36s -> %-26s %9s rows (%.2fs)', 'backfill activity_participant_id', 'invoice_participants', number_format($updated), microtime(true) - $start));
    }

    /**
     * @param  array<int, int>  $partnerMap
     * @param  array<int, int>  $picMap
     */
    private function migrateNotifications(array $partnerMap, array $picMap, int $chunkSize): void
    {
        $start = microtime(true);
        $now = now()->toDateTimeString();
        $count = 0;

        DB::connection('legacy_odoo')
            ->table('sis_notifikasi')
            ->select(['id', 'user', 'pic', 'name', 'description', 'type', 'is_read', 'tanggal', 'create_date', 'write_date'])
            ->orderBy('id')
            ->chunkById($chunkSize, function ($rows) use ($partnerMap, $picMap, $now, &$count) {
                $bindings = [];
                $placeholders = [];
                foreach ($rows as $r) {
                    array_push(
                        $bindings,
                        $partnerMap[$r->user] ?? null,
                        $picMap[$r->pic] ?? null,
                        Str::limit((string) $r->name, 128, ''),
                        (string) $r->description,
                        Str::limit((string) $r->type, 32, ''),
                        (bool) ($r->is_read ?? false),
                        $r->tanggal,
                        (int) $r->id,
                        $r->create_date ?? $now,
                        $r->write_date ?? $now,
                    );
                    $placeholders[] = '(?,?,?,?,?,?,?,?,?,?)';
                }

                if ($placeholders !== []) {
                    $sql = 'INSERT INTO notifications (partner_id, pic_id, title, body, type, is_read, sent_at, legacy_id, created_at, updated_at) VALUES '
                        .implode(', ', $placeholders)
                        .' ON CONFLICT (legacy_id) DO UPDATE SET'
                        .' partner_id = EXCLUDED.partner_id,'
                        .' pic_id = EXCLUDED.pic_id,'
                        .' title = EXCLUDED.title,'
                        .' body = EXCLUDED.body,'
                        .' type = EXCLUDED.type,'
                        .' is_read = EXCLUDED.is_read,'
                        .' sent_at = EXCLUDED.sent_at,'
                        .' updated_at = EXCLUDED.updated_at'
                        .' WHERE (notifications.partner_id, notifications.pic_id, notifications.title, notifications.body, notifications.type, notifications.is_read, notifications.sent_at)'
                        .' IS DISTINCT FROM (EXCLUDED.partner_id, EXCLUDED.pic_id, EXCLUDED.title, EXCLUDED.body, EXCLUDED.type, EXCLUDED.is_read, EXCLUDED.sent_at)';
                    DB::statement($sql, $bindings);
                    $count += count($placeholders);
                }
            }, 'id');

        $this->line(sprintf('  %-36s -> %-26s %9s rows (%.2fs)', 'sis_notifikasi', 'notifications', number_format($count), microtime(true) - $start));
    }

    /**
     * @param  array<int, string>  $updateColumns
     */
    private function migrateSimple(
        string $legacyTable,
        string $targetTable,
        callable $mapper,
        array $updateColumns,
        int $chunkSize,
    ): void {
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
                    $safe = max(1, intdiv(50000, count($batch[0])));
                    foreach (array_chunk($batch, $safe) as $sub) {
                        DB::table($targetTable)->upsert($sub, ['legacy_id'], [...$updateColumns, 'updated_at']);
                    }
                    $count += count($batch);
                }
            }, 'id');

        $this->line(sprintf('  %-36s -> %-26s %9s rows (%.2fs)', $legacyTable, $targetTable, number_format($count), microtime(true) - $start));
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

    private function parseSentDateLabel(?string $label): ?string
    {
        if ($label === null) {
            return null;
        }
        $clean = trim(str_replace('WIB', '', $label));
        foreach (['d-m-Y H:i:s', 'Y-m-d H:i:s'] as $format) {
            try {
                return Carbon::createFromFormat($format, $clean, 'Asia/Jakarta')->toDateTimeString();
            } catch (\Throwable) {
                continue;
            }
        }

        return null;
    }
}
