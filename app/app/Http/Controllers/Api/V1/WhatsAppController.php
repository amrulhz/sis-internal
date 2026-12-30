<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppIntegration;
use App\Services\WhatsAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WhatsAppController extends Controller
{
    public function send(Request $request, WhatsAppService $whatsAppService): JsonResponse
    {
        $validated = $request->validate([
            'integration_id' => ['nullable', 'integer', 'exists:whatsapp_integrations,id'],
            'recipient' => ['required', 'string', 'max:32'],
            'payload' => ['required', 'array'],
            'purpose' => ['nullable', 'string', 'max:64'],
            'template_name' => ['nullable', 'string', 'max:128'],
        ]);

        $integration = isset($validated['integration_id'])
            ? WhatsAppIntegration::query()->findOrFail($validated['integration_id'])
            : WhatsAppIntegration::query()->where('is_active', true)->orderBy('priority')->first();

        abort_if($integration === null, 422, 'Belum ada integrasi WhatsApp aktif yang dikonfigurasi.');

        $message = $whatsAppService->sendMessage(
            $integration,
            $validated['recipient'],
            $validated['payload'],
            $validated['purpose'] ?? 'notification',
            $validated['template_name'] ?? null,
        );

        return response()->json([
            'data' => [
                'id' => $message->id,
                'status' => $message->status,
                'external_session_id' => $message->external_session_id,
                'sent_at' => $message->sent_at?->toIso8601String(),
            ],
        ], 201);
    }

    public function webhook(Request $request, WhatsAppService $whatsAppService): JsonResponse
    {
        $signature = $request->header('X-Webhook-Signature');
        $message = $whatsAppService->handleWebhook($request->all(), $signature);

        return response()->json([
            'received' => true,
            'updated' => $message !== null,
            'status' => $message?->status,
        ]);
    }
}
