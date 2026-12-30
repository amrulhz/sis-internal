<?php

namespace Tests\Feature;

use App\Models\WhatsAppIntegration;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WhatsAppServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_encrypts_credentials_selects_mode_url_never_logs_secrets_and_verifies_webhook(): void
    {
        $integration = WhatsAppIntegration::create([
            'name' => 'Verihubs Main',
            'provider' => 'verihubs',
            'mode' => 'sandbox',
            'sandbox_url' => 'https://sandbox.example.test',
            'production_url' => 'https://prod.example.test',
            'app_id' => 'TOP-SECRET-APP-ID',
            'app_key' => 'TOP-SECRET-API-KEY',
            'webhook_secret' => 'WEBHOOK-HMAC-SECRET',
        ]);

        // Credentials stored encrypted in DB (raw column != plaintext)
        $raw = DB::table('whatsapp_integrations')->where('id', $integration->id)->first();
        $this->assertNotSame('TOP-SECRET-APP-ID', $raw->app_id);
        $this->assertNotSame('TOP-SECRET-API-KEY', $raw->app_key);
        $this->assertNotSame('WEBHOOK-HMAC-SECRET', $raw->webhook_secret);

        // Hidden from JSON serialization
        $this->assertStringNotContainsString('TOP-SECRET', json_encode($integration->toArray()));

        // Correct mode URL selection (fixes legacy bug)
        $this->assertSame('https://sandbox.example.test', $integration->resolveBaseUrl());
        $integration->update(['mode' => 'production']);
        $this->assertSame('https://prod.example.test', $integration->fresh()->resolveBaseUrl());

        // Capture logs and verify secrets NEVER appear in log output
        Log::shouldReceive('info')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                $encoded = json_encode($context);

                return ! str_contains($encoded, 'TOP-SECRET-APP-ID')
                    && ! str_contains($encoded, 'TOP-SECRET-API-KEY');
            });

        Http::fake([
            'https://prod.example.test/v1/whatsapp/message/send' => Http::response(['session_id' => 'sess-123'], 200),
        ]);

        $service = app(WhatsAppService::class);
        $msg = $service->sendMessage($integration->fresh(), '628123456789', ['message' => 'Halo']);
        $this->assertSame('sent', $msg->status);
        $this->assertSame('sess-123', $msg->external_session_id);

        // Webhook with wrong secret rejected
        try {
            $service->handleWebhook(['session_id' => 'sess-123', 'status' => 'read'], 'WRONG-SECRET');
            $this->fail('Expected invalid webhook signature ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('signature', $e->errors());
        }

        // Webhook with matching secret updates status
        $updated = $service->handleWebhook(['session_id' => 'sess-123', 'status' => 'read'], 'WEBHOOK-HMAC-SECRET');
        $this->assertSame('read', $updated->status);
        $this->assertNotNull($updated->read_at);
    }
}
