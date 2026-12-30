<?php

namespace Tests\Feature;

use App\Models\FieldOfTest;
use App\Models\Invoice;
use App\Models\User;
use App\Models\WhatsAppIntegration;
use App\Models\WhatsAppMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InvoiceApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_and_whatsapp_api_endpoints_and_print_auth(): void
    {
        $fot = FieldOfTest::create(['code' => 'MR', 'name' => 'Manajemen Risiko']);
        $invoice = Invoice::create([
            'invoice_number' => '0001INV/LSP-LSPP/MR1226',
            'field_of_test_id' => $fot->id,
            'payment_type' => 'perusahaan',
            'subtotal' => 18_000_000,
            'admin_fee' => 4_000_000,
            'discount_amount' => 1_500_000,
            'tax_base_amount' => 20_500_000,
            'ppn_rate' => 11,
            'ppn_amount' => 2_255_000,
            'total_amount' => 22_755_000,
            'issued_at' => now(),
            'due_at' => now()->addDays(14),
            'status' => 'open',
        ]);

        // Unauthenticated blocked
        $this->getJson('/api/v1/invoices')->assertUnauthorized();
        $this->get("/admin/invoices/{$invoice->id}/print")->assertRedirect();

        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/invoices')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson("/api/v1/invoices/{$invoice->id}")
            ->assertOk()
            ->assertJsonPath('data.invoice_number', '0001INV/LSP-LSPP/MR1226')
            ->assertJsonPath('data.terbilang', 'Dua Puluh Dua Juta Tujuh Ratus Lima Puluh Lima Ribu Rupiah');

        $this->postJson("/api/v1/invoices/{$invoice->id}/confirmations", [
            'amount' => 22_755_000,
            'sender_bank_name' => 'BCA',
            'reference_no' => 'REF-001',
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'uploaded');

        $wa = WhatsAppIntegration::create([
            'name' => 'API WA',
            'provider' => 'verihubs',
            'mode' => 'sandbox',
            'sandbox_url' => 'https://wa-sandbox.test',
            'app_id' => 'id',
            'app_key' => 'key',
            'webhook_secret' => 'sig-ok',
        ]);

        Http::fake([
            'https://wa-sandbox.test/v1/whatsapp/message/send' => Http::response(['session_id' => 'api-sess-1'], 200),
        ]);

        $this->postJson('/api/v1/notifications/whatsapp', [
            'integration_id' => $wa->id,
            'recipient' => '628111222333',
            'payload' => ['message' => 'Test API'],
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'sent');

        $this->postJson('/api/v1/webhooks/whatsapp', [
            'session_id' => 'api-sess-1',
            'status' => 'delivered',
        ], ['X-Webhook-Signature' => 'sig-ok'])
            ->assertOk()
            ->assertJsonPath('status', 'delivered');

        $this->assertSame('delivered', WhatsAppMessage::where('external_session_id', 'api-sess-1')->value('status'));
    }
}
