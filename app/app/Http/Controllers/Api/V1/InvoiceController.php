<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Invoice::query()
            ->with(['institution:id,name', 'activity:id,name', 'fieldOfTest:id,code,name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', (string) $request->string('status')))
            ->when($request->filled('payment_type'), fn ($q) => $q->where('payment_type', (string) $request->string('payment_type')))
            ->when($request->filled('institution_id'), fn ($q) => $q->where('institution_id', (int) $request->integer('institution_id')))
            ->when($request->filled('search'), function ($q) use ($request): void {
                $escaped = addcslashes((string) $request->string('search'), '\\%_');
                $q->where('invoice_number', 'ilike', '%'.$escaped.'%');
            })
            ->orderByDesc('issued_at');

        $perPage = min(100, max(1, (int) $request->integer('per_page', 20)));

        return response()->json($query->paginate($perPage));
    }

    public function show(Invoice $invoice): JsonResponse
    {
        $invoice->load([
            'activity:id,name,exam_at',
            'fieldOfTest:id,code,name',
            'institution:id,name',
            'pic:id,name,email',
            'items.certificationScheme:id,code,name',
            'confirmations',
            'payments',
        ]);

        return response()->json(['data' => array_merge($invoice->toArray(), ['terbilang' => $invoice->terbilang])]);
    }

    public function storeConfirmation(Request $request, Invoice $invoice): JsonResponse
    {
        $validated = $request->validate([
            'paid_at' => ['nullable', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'sender_bank_name' => ['nullable', 'string', 'max:128'],
            'sender_account_name' => ['nullable', 'string', 'max:255'],
            'sender_account_number' => ['nullable', 'string', 'max:64'],
            'reference_no' => ['nullable', 'string', 'max:128'],
            'withhold_pph' => ['nullable', 'boolean'],
            'pph_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $confirmation = $invoice->confirmations()->create([
            'paid_at' => $validated['paid_at'] ?? now(),
            'amount' => (float) $validated['amount'],
            'sender_bank_name' => $validated['sender_bank_name'] ?? null,
            'sender_account_name' => $validated['sender_account_name'] ?? null,
            'sender_account_number' => $validated['sender_account_number'] ?? null,
            'reference_no' => $validated['reference_no'] ?? null,
            'withhold_pph' => (bool) ($validated['withhold_pph'] ?? false),
            'pph_amount' => (float) ($validated['pph_amount'] ?? 0),
            'status' => 'uploaded',
            'transaction_type' => 'PY',
            'currency_code' => 'IDR',
        ]);

        return response()->json([
            'message' => 'Konfirmasi pembayaran berhasil diunggah.',
            'data' => $confirmation,
        ], 201);
    }
}
