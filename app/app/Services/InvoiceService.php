<?php

namespace App\Services;

use App\Mail\InvoiceNotificationMail;
use App\Mail\PaymentConfirmationMail;
use App\Models\Activity;
use App\Models\ActivityParticipant;
use App\Models\ActivityScheme;
use App\Models\AppNotification;
use App\Models\DocumentSequence;
use App\Models\FieldOfTest;
use App\Models\Institution;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentConfirmation;
use App\Models\SystemSetting;
use App\Models\TaxScheme;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    public function __construct(
        private readonly InvoiceTaxCalculator $taxCalculator,
    ) {}

    /**
     * Generates 2024+ invoice number format:
     *   {0001}INV/LSP-LSPP/{FIELD_OR_SUR}{MM}{YY}
     * Sequence code uses 'REF' for non-register activities (matching legacy DB).
     *
     * @return array{sequence_number: string, invoice_number: string}
     */
    public function generateInvoiceNumber(string $fieldCode, string $activityType = 'register', ?Carbon $date = null): array
    {
        $now = ($date ?? Carbon::now())->copy()->timezone('Asia/Jakarta');
        $year = $now->format('Y');
        $yy = $now->format('y');
        $mm = $now->format('m');

        $seqCode = $activityType === 'register' ? strtoupper($fieldCode) : 'REF';
        $displayCode = $activityType === 'register' ? strtoupper($fieldCode) : 'SUR';

        $sequence = DocumentSequence::query()
            ->where('scope', 'invoice')
            ->where('code', $seqCode)
            ->where('year', $year)
            ->lockForUpdate()
            ->first();

        if ($sequence === null) {
            $sequence = DocumentSequence::query()->create([
                'scope' => 'invoice',
                'code' => $seqCode,
                'year' => $year,
                'month' => 0,
                'last_number' => 1,
            ]);
        } else {
            $sequence->increment('last_number');
            $sequence->refresh();
        }

        $seqStr = str_pad((string) $sequence->last_number, 4, '0', STR_PAD_LEFT);

        return [
            'sequence_number' => $seqStr,
            'invoice_number' => "{$seqStr}INV/LSP-LSPP/{$displayCode}{$mm}{$yy}",
        ];
    }

    /**
     * @return array{ppn_rate: float, pph_rate: float}
     */
    public function resolveTaxRates(?TaxScheme $taxScheme): array
    {
        $ppnRate = 11.0;
        $pphRate = 0.0;

        if ($taxScheme !== null) {
            $taxScheme->loadMissing('details');
            foreach ($taxScheme->details as $detail) {
                if (! $detail->is_active) {
                    continue;
                }
                if (strtolower((string) $detail->code) === 'ppn') {
                    $ppnRate = (float) $detail->rate_percent;
                }
                if (strtolower((string) $detail->code) === 'pph') {
                    $pphRate = (float) $detail->rate_percent;
                }
            }
        }

        return [
            'ppn_rate' => $ppnRate,
            'pph_rate' => $pphRate,
        ];
    }

    public function recalculate(Invoice $invoice): Invoice
    {
        $invoice->loadMissing(['items', 'taxScheme.details', 'institution.taxScheme.details']);

        $subtotal = 0.0;
        $isBatchFee = (bool) $invoice->is_batch_fee;

        if ($invoice->items->isNotEmpty()) {
            foreach ($invoice->items as $item) {
                $lineSub = $item->is_batch_fee
                    ? (float) $item->unit_price
                    : (float) $item->unit_price * (int) $item->quantity;

                if ($item->is_batch_fee) {
                    $isBatchFee = true;
                }

                $subtotal += $lineSub;
            }
        } else {
            $subtotal = (float) $invoice->subtotal;
        }

        $rates = $this->resolveTaxRates($invoice->taxScheme ?? $invoice->institution?->taxScheme);
        $calc = $this->taxCalculator->calculate(
            $subtotal,
            (float) $invoice->admin_fee,
            (float) $invoice->discount_amount,
            $rates['ppn_rate'],
            $rates['pph_rate'],
        );

        foreach ($invoice->items as $item) {
            $lineSub = $item->is_batch_fee
                ? (float) $item->unit_price
                : (float) $item->unit_price * (int) $item->quantity;
            $item->update([
                'subtotal' => $lineSub,
                'tax_rate' => $calc['ppn_rate'],
                'tax_amount' => round(($lineSub * $calc['ppn_rate']) / 100, 2),
            ]);
        }

        $invoice->update([
            'subtotal' => $calc['subtotal'],
            'tax_base_amount' => $calc['tax_base'],
            'ppn_rate' => $calc['ppn_rate'],
            'ppn_amount' => $calc['ppn_amount'],
            'pph_rate' => $calc['pph_rate'],
            'pph_amount' => $calc['pph_amount'],
            'total_amount' => $calc['total_amount'],
            'net_received_amount' => $calc['net_received_amount'],
            'is_batch_fee' => $isBatchFee,
        ]);

        return $invoice->fresh(['items', 'participants']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createInvoice(array $data): Invoice
    {
        return DB::transaction(function () use ($data): Invoice {
            $issuedAt = Carbon::parse($data['issued_at'] ?? now());
            $dueAt = Carbon::parse($data['due_at'] ?? $issuedAt->copy()->addDays(14));

            if ($dueAt->lt($issuedAt)) {
                throw ValidationException::withMessages([
                    'due_at' => 'Tanggal jatuh tempo harus lebih besar atau sama dengan tanggal tagihan.',
                ]);
            }

            $activity = isset($data['activity_id']) && $data['activity_id']
                ? Activity::query()->find($data['activity_id'])
                : null;
            $field = isset($data['field_of_test_id']) && $data['field_of_test_id']
                ? FieldOfTest::query()->find($data['field_of_test_id'])
                : null;
            $institution = isset($data['institution_id']) && $data['institution_id']
                ? Institution::query()->with('taxScheme.details')->find($data['institution_id'])
                : null;

            $fieldCode = $field?->code ?? 'GEN';
            $activityType = $activity?->activity_type ?? 'register';
            $generated = $this->generateInvoiceNumber($fieldCode, $activityType, $issuedAt);

            $signatories = SystemSetting::query()->where('key', 'invoice.signatories')->value('value');
            $signatories = is_array($signatories) ? $signatories : [];

            $taxSchemeId = $data['tax_scheme_id'] ?? $institution?->tax_scheme_id;

            $invoice = Invoice::query()->create([
                'invoice_number' => $data['invoice_number'] ?? $generated['invoice_number'],
                'sequence_number' => $generated['sequence_number'],
                'category' => $data['category'] ?? 'pendaftaran',
                'billing_basis' => $data['billing_basis'] ?? 'bidang',
                'payment_type' => $data['payment_type'] ?? 'perusahaan',
                'activity_id' => $activity?->id,
                'activity_session_id' => $data['activity_session_id'] ?? null,
                'field_of_test_id' => $field?->id,
                'certification_scheme_id' => $data['certification_scheme_id'] ?? null,
                'tuk_location_id' => $activity?->tuk_location_id,
                'city_id' => $activity?->city_id,
                'customer_partner_id' => $data['customer_partner_id'] ?? null,
                'institution_id' => $institution?->id,
                'pic_id' => $data['pic_id'] ?? null,
                'tax_scheme_id' => $taxSchemeId,
                'currency_code' => 'IDR',
                'subtotal' => (float) ($data['subtotal'] ?? 0),
                'discount_amount' => (float) ($data['discount_amount'] ?? 0),
                'admin_fee' => (float) ($data['admin_fee'] ?? 0),
                'is_batch_fee' => (bool) ($data['is_batch_fee'] ?? false),
                'exam_at' => $activity?->exam_at,
                'issued_at' => $issuedAt,
                'due_at' => $dueAt,
                'transaction_type' => 'IV',
                'ast_issued_date' => $issuedAt->copy()->timezone('Asia/Jakarta')->format('Y/m/d'),
                'ast_due_date' => $dueAt->copy()->timezone('Asia/Jakarta')->format('Y/m/d'),
                'bank_name' => $data['bank_name'] ?? null,
                'reason' => $data['reason'] ?? null,
                'signatory_1_name' => $signatories['name1'] ?? null,
                'signatory_1_role' => $signatories['role1'] ?? null,
                'signatory_2_name' => $signatories['name2'] ?? null,
                'signatory_2_role' => $signatories['role2'] ?? null,
                'approval_limit' => $signatories['limit1'] ?? null,
                'status' => $data['status'] ?? 'draft',
            ]);

            if ($invoice->payment_type === 'perusahaan' && $activity !== null && $institution !== null && ($data['auto_populate'] ?? true)) {
                $this->autoPopulateCorporateInvoice($invoice, $activity, $institution);
            }

            return $this->recalculate($invoice);
        });
    }

    /**
     * Auto-populates participants and invoice line items for corporate invoices,
     * excluding participants already billed via open/paid personal ('pribadi') invoices.
     */
    private function autoPopulateCorporateInvoice(Invoice $invoice, Activity $activity, Institution $institution): void
    {
        $billedPrivatePartnerIds = Invoice::query()
            ->where('activity_id', $activity->id)
            ->where('payment_type', 'pribadi')
            ->whereIn('status', ['open', 'paid'])
            ->join('invoice_participants', 'invoice_participants.invoice_id', '=', 'invoices.id')
            ->pluck('invoice_participants.partner_id')
            ->filter()
            ->flip();

        $participants = ActivityParticipant::query()
            ->with(['partner:id,name,nik,nia', 'activityScheme.testMethod:id,name'])
            ->where('activity_id', $activity->id)
            ->where('registered_by_institution_id', $institution->id)
            ->whereIn('status', ['attend', 'cancelled'])
            ->when(
                $invoice->billing_basis === 'skema' && $invoice->certification_scheme_id !== null,
                fn ($q) => $q->where('certification_scheme_id', $invoice->certification_scheme_id),
                fn ($q) => $invoice->field_of_test_id !== null ? $q->where('field_of_test_id', $invoice->field_of_test_id) : $q,
            )
            ->get();

        $countsByScheme = [];

        foreach ($participants as $ap) {
            if ($billedPrivatePartnerIds->has($ap->partner_id)) {
                continue;
            }

            $invoice->participants()->create([
                'partner_id' => $ap->partner_id,
                'activity_participant_id' => $ap->id,
                'certification_scheme_id' => $ap->certification_scheme_id,
                'snapshot_name' => $ap->partner?->name,
                'snapshot_nik' => $ap->partner?->nik,
                'snapshot_nia' => $ap->partner?->nia,
                'exam_location' => $activity->tukLocation?->name,
                'exam_date' => $activity->exam_at?->toDateString(),
            ]);

            $key = $ap->activity_scheme_id;
            $countsByScheme[$key] ??= [
                'scheme_id' => $ap->certification_scheme_id,
                'test_method_id' => $ap->test_method_id,
                'method_name' => $ap->activityScheme?->testMethod?->name,
                'count' => 0,
            ];
            $countsByScheme[$key]['count']++;
        }

        foreach ($countsByScheme as $bucket) {
            $unitPrice = (float) (DB::table('exam_fees')
                ->where('certification_scheme_id', $bucket['scheme_id'])
                ->where('test_method_id', $bucket['test_method_id'])
                ->orderByDesc('id')
                ->value('price') ?? 0);

            $invoice->items()->create([
                'certification_scheme_id' => $bucket['scheme_id'],
                'quantity' => $bucket['count'],
                'unit_price' => $unitPrice,
                'is_batch_fee' => false,
                'subtotal' => $unitPrice * $bucket['count'],
                'description' => $bucket['method_name'],
            ]);
        }
    }

    /**
     * Marks invoice open and sends EXACTLY ONE email notification
     * (fixes legacy Odoo bug where action_send_invoice called send_mail twice).
     */
    public function sendInvoice(Invoice $invoice, ?string $recipientEmail = null): Invoice
    {
        $invoice->loadMissing(['pic', 'customer', 'institution', 'activity', 'items']);

        $email = $recipientEmail
            ?? ($invoice->payment_type === 'pribadi' ? $invoice->customer?->email : $invoice->pic?->email);

        if (blank($email)) {
            throw ValidationException::withMessages([
                'recipient_email' => 'Alamat email penerima tagihan belum tersedia.',
            ]);
        }

        Mail::to($email)->send(new InvoiceNotificationMail($invoice));

        $invoice->update([
            'status' => $invoice->status === 'paid' ? 'paid' : 'open',
            'sent_count' => (int) $invoice->sent_count + 1,
            'sent_to' => $email,
            'last_sent_at' => now(),
            'sent_date_label' => now()->timezone('Asia/Jakarta')->format('d-m-Y H:i:s').' WIB',
        ]);

        AppNotification::query()->create([
            'partner_id' => $invoice->payment_type === 'pribadi' ? $invoice->customer_partner_id : null,
            'pic_id' => $invoice->payment_type === 'perusahaan' ? $invoice->pic_id : null,
            'title' => 'Tagihan Diterbitkan',
            'body' => "Invoice {$invoice->invoice_number} sebesar Rp ".number_format($invoice->total_amount, 0, ',', '.').' telah dikirim.',
            'type' => 'payment',
            'is_read' => false,
            'sent_at' => now(),
        ]);

        return $invoice->fresh();
    }

    public function acceptPaymentConfirmation(PaymentConfirmation $confirmation, bool $markInvoicePaid = true): PaymentConfirmation
    {
        return DB::transaction(function () use ($confirmation, $markInvoicePaid): PaymentConfirmation {
            $confirmation->loadMissing(['invoice.pic', 'invoice.customer', 'invoice.institution']);
            $invoice = $confirmation->invoice;

            $confirmation->update(['status' => 'accepted']);

            $email = $invoice?->payment_type === 'pribadi'
                ? $invoice?->customer?->email
                : ($confirmation->pic?->email ?? $invoice?->pic?->email);

            if (filled($email)) {
                Mail::to($email)->send(new PaymentConfirmationMail($confirmation));
            }

            if ($markInvoicePaid && $invoice !== null) {
                $invoice->update(['status' => 'paid']);

                Payment::query()->create([
                    'invoice_id' => $invoice->id,
                    'amount' => $confirmation->amount,
                    'paid_at' => $confirmation->paid_at ?? now(),
                    'method' => 'transfer',
                    'status' => 'success',
                    'notes' => 'Dikonfirmasi dari konfirmasi pembayaran #'.$confirmation->id,
                ]);
            }

            AppNotification::query()->create([
                'partner_id' => $confirmation->partner_id ?? $invoice?->customer_partner_id,
                'pic_id' => $confirmation->pic_id ?? $invoice?->pic_id,
                'title' => 'Pembayaran Diterima',
                'body' => "Pembayaran untuk invoice {$invoice?->invoice_number} telah diverifikasi.",
                'type' => 'payment',
                'is_read' => false,
                'sent_at' => now(),
            ]);

            return $confirmation->fresh(['invoice']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordPayment(Invoice $invoice, array $data): Payment
    {
        return DB::transaction(function () use ($invoice, $data): Payment {
            $payment = $invoice->payments()->create([
                'amount' => (float) ($data['amount'] ?? 0),
                'paid_at' => $data['paid_at'] ?? now(),
                'method' => $data['method'] ?? 'transfer',
                'gateway_transaction_id' => $data['gateway_transaction_id'] ?? null,
                'gateway_status' => $data['gateway_status'] ?? null,
                'masked_card' => $data['masked_card'] ?? null,
                'acquiring_bank' => $data['acquiring_bank'] ?? null,
                'bank_response' => $data['bank_response'] ?? null,
                'approval_code' => $data['approval_code'] ?? null,
                'payment_link' => $data['payment_link'] ?? null,
                'status' => $data['status'] ?? 'success',
                'notes' => $data['notes'] ?? null,
            ]);

            if ($payment->status === 'success') {
                $paidTotal = (float) $invoice->payments()->where('status', 'success')->sum('amount');
                $targetAmount = (float) ($invoice->net_received_amount > 0 ? $invoice->net_received_amount : $invoice->total_amount);

                if ($targetAmount > 0 && $paidTotal >= $targetAmount) {
                    $invoice->update(['status' => 'paid']);
                }
            }

            return $payment;
        });
    }
}
