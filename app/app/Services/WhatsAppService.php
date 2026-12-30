<?php

namespace App\Services;

use App\Models\WhatsAppIntegration;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class WhatsAppService
{
    /**
     * Sends a WhatsApp message using encrypted credentials.
     * SECURITY: NEVER logs App-ID, API-Key, or Authorization headers!
     *
     * @param  array<string, mixed>  $payload
     */
    public function sendMessage(
        WhatsAppIntegration $integration,
        string $recipient,
        array $payload,
        string $purpose = 'notification',
        ?string $templateName = null,
    ): WhatsAppMessage {
        $baseUrl = $integration->resolveBaseUrl();
        $endpoint = (string) ($integration->endpoints['message'] ?? '/v1/whatsapp/message/send');
        $url = $baseUrl.'/'.ltrim($endpoint, '/');

        $body = array_merge($payload, ['msisdn' => $recipient]);
        if (filled($integration->callback_url)) {
            $body['callback_url'] = $integration->callback_url;
        }
        if ($templateName !== null) {
            $body['template_name'] = $templateName;
        }

        $record = WhatsAppMessage::query()->create([
            'whatsapp_integration_id' => $integration->id,
            'recipient' => $recipient,
            'template_name' => $templateName,
            'purpose' => $purpose,
            'message' => isset($payload['message']) ? (string) $payload['message'] : null,
            'payload' => $body,
            'status' => 'queued',
        ]);

        try {
            $response = Http::timeout(15)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'App-ID' => (string) ($integration->app_id ?? ''),
                    'API-Key' => (string) ($integration->app_key ?? ''),
                    'Content-Type' => 'application/json',
                ])
                ->post($url, $body);

            $decoded = $response->json();

            Log::info('WhatsApp dispatch completed', [
                'integration_id' => $integration->id,
                'provider' => $integration->provider,
                'mode' => $integration->mode,
                'status_code' => $response->status(),
                'message_id' => $record->id,
            ]);

            if ($response->successful()) {
                $record->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                    'response' => is_array($decoded) ? $decoded : ['raw' => $response->body()],
                    'external_session_id' => is_array($decoded) ? ($decoded['session_id'] ?? $decoded['id'] ?? null) : null,
                ]);
            } else {
                $record->update([
                    'status' => 'failed',
                    'failed_at' => now(),
                    'response' => is_array($decoded) ? $decoded : ['raw' => $response->body()],
                    'error_message' => 'HTTP '.$response->status(),
                ]);
            }
        } catch (Throwable $e) {
            Log::warning('WhatsApp dispatch failed', [
                'integration_id' => $integration->id,
                'message_id' => $record->id,
                'error' => $e->getMessage(),
            ]);

            $record->update([
                'status' => 'failed',
                'failed_at' => now(),
                'error_message' => $e->getMessage(),
            ]);
        }

        return $record->fresh();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function handleWebhook(array $payload, ?string $signatureHeader = null): ?WhatsAppMessage
    {
        $sessionId = (string) ($payload['session_id'] ?? $payload['message_id'] ?? '');
        if ($sessionId === '') {
            return null;
        }

        $message = WhatsAppMessage::query()
            ->with('integration')
            ->where('external_session_id', $sessionId)
            ->first();

        if ($message === null) {
            return null;
        }

        $secret = $message->integration?->webhook_secret;
        if (filled($secret) && ! hash_equals((string) $secret, (string) $signatureHeader)) {
            throw ValidationException::withMessages([
                'signature' => 'Signature webhook WhatsApp tidak valid.',
            ]);
        }

        $status = strtolower((string) ($payload['status'] ?? ''));
        $updates = ['response' => $payload];

        if ($status === 'delivered' || $status === 'received') {
            $updates['status'] = 'delivered';
            $updates['received_at'] = now();
        } elseif ($status === 'read') {
            $updates['status'] = 'read';
            $updates['read_at'] = now();
        } elseif ($status === 'failed') {
            $updates['status'] = 'failed';
            $updates['failed_at'] = now();
            $updates['error_message'] = isset($payload['error']) ? (string) $payload['error'] : null;
        }

        $message->update($updates);

        return $message->fresh();
    }
}
