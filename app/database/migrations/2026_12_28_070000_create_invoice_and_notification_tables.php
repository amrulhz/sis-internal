<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 64)->unique();
            $table->string('sequence_number', 16)->nullable();
            $table->string('category', 32)->default('pendaftaran');
            $table->string('billing_basis', 32)->default('bidang');
            $table->string('payment_type', 32)->default('perusahaan')->index();
            $table->foreignId('activity_id')->nullable()->constrained('activities')->nullOnDelete();
            $table->foreignId('activity_session_id')->nullable()->constrained('activity_sessions')->nullOnDelete();
            $table->foreignId('field_of_test_id')->nullable()->constrained('field_of_tests')->nullOnDelete();
            $table->foreignId('certification_scheme_id')->nullable()->constrained('certification_schemes')->nullOnDelete();
            $table->foreignId('tuk_location_id')->nullable()->constrained('tuk_locations')->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->foreignId('customer_partner_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->foreignId('institution_id')->nullable()->constrained('institutions')->nullOnDelete();
            $table->foreignId('pic_id')->nullable()->constrained('institution_pics')->nullOnDelete();
            $table->foreignId('tax_scheme_id')->nullable()->constrained('tax_schemes')->nullOnDelete();
            $table->string('currency_code', 8)->default('IDR');
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('admin_fee', 15, 2)->default(0);
            $table->decimal('tax_base_amount', 15, 2)->default(0);
            $table->decimal('ppn_rate', 5, 2)->default(11);
            $table->decimal('ppn_amount', 15, 2)->default(0);
            $table->decimal('pph_rate', 5, 2)->default(0);
            $table->decimal('pph_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->decimal('net_received_amount', 15, 2)->default(0);
            $table->boolean('is_batch_fee')->default(false);
            $table->timestamp('exam_at')->nullable();
            $table->timestamp('issued_at')->index();
            $table->timestamp('due_at')->index();
            $table->string('transaction_type', 8)->default('IV');
            $table->string('ast_issued_date', 16)->nullable();
            $table->string('ast_due_date', 16)->nullable();
            $table->string('bank_name', 128)->nullable();
            $table->text('reason')->nullable();
            $table->integer('sent_count')->default(0);
            $table->string('sent_to', 255)->nullable();
            $table->timestamp('last_sent_at')->nullable();
            $table->string('sent_date_label', 64)->nullable();
            $table->string('signatory_1_name', 128)->nullable();
            $table->string('signatory_1_role', 128)->nullable();
            $table->string('signatory_2_name', 128)->nullable();
            $table->string('signatory_2_role', 128)->nullable();
            $table->decimal('approval_limit', 15, 2)->nullable();
            $table->string('status', 32)->default('draft')->index();
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'issued_at']);
            $table->index(['institution_id', 'status']);
            $table->index(['activity_id', 'institution_id']);
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->foreignId('certification_scheme_id')->nullable()->constrained('certification_schemes')->nullOnDelete();
            $table->integer('quantity')->default(1);
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->boolean('is_batch_fee')->default(false);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->text('description')->nullable();
            $table->string('currency_code', 8)->default('IDR');
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('invoice_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->foreignId('partner_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->foreignId('activity_participant_id')->nullable()->constrained('activity_participants')->nullOnDelete();
            $table->foreignId('certification_scheme_id')->nullable()->constrained('certification_schemes')->nullOnDelete();
            $table->decimal('fee', 15, 2)->nullable();
            $table->string('snapshot_name', 255)->nullable();
            $table->string('snapshot_nik', 64)->nullable();
            $table->string('snapshot_nia', 64)->nullable();
            $table->string('snapshot_position', 255)->nullable();
            $table->string('exam_location', 128)->nullable();
            $table->date('exam_date')->nullable();
            $table->string('currency_code', 8)->default('IDR');
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();

            $table->index(['invoice_id', 'partner_id']);
            $table->index(['activity_participant_id']);
        });

        Schema::create('payment_confirmations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->foreignId('partner_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->foreignId('pic_id')->nullable()->constrained('institution_pics')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->string('sender_bank_name', 128)->nullable();
            $table->string('sender_bank_branch', 255)->nullable();
            $table->string('sender_account_name', 255)->nullable();
            $table->string('sender_account_number', 64)->nullable();
            $table->string('receiver_bank_name', 128)->nullable();
            $table->string('receiver_bank_branch', 255)->nullable();
            $table->string('receiver_account_name', 255)->nullable();
            $table->string('receiver_account_number', 64)->nullable();
            $table->string('reference_no', 128)->nullable();
            $table->decimal('amount', 15, 2)->default(0);
            $table->boolean('withhold_pph')->default(false);
            $table->decimal('pph_amount', 15, 2)->default(0);
            $table->string('proof_path', 255)->nullable();
            $table->string('tax_receipt_path', 255)->nullable();
            $table->string('transaction_type', 8)->default('PY');
            $table->string('ast_paid_date', 16)->nullable();
            $table->string('currency_code', 8)->default('IDR');
            $table->string('status', 32)->default('uploaded')->index();
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->decimal('amount', 15, 2)->default(0);
            $table->timestamp('paid_at')->nullable();
            $table->string('method', 64)->nullable();
            $table->string('gateway_transaction_id', 128)->nullable()->index();
            $table->string('gateway_status', 64)->nullable();
            $table->string('masked_card', 64)->nullable();
            $table->string('acquiring_bank', 128)->nullable();
            $table->text('bank_response')->nullable();
            $table->string('approval_code', 64)->nullable();
            $table->text('payment_link')->nullable();
            $table->string('currency_code', 8)->default('IDR');
            $table->string('status', 32)->default('pending')->index();
            $table->text('notes')->nullable();
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->foreignId('pic_id')->nullable()->constrained('institution_pics')->nullOnDelete();
            $table->string('title', 128);
            $table->text('body');
            $table->string('type', 32)->index();
            $table->boolean('is_read')->default(false)->index();
            $table->timestamp('sent_at')->index();
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();

            $table->index(['partner_id', 'is_read']);
            $table->index(['pic_id', 'is_read']);
        });

        Schema::create('whatsapp_integrations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 128)->unique();
            $table->integer('priority')->default(1);
            $table->string('provider', 32)->default('verihubs');
            $table->string('mode', 16)->default('sandbox');
            $table->string('sandbox_url', 255)->nullable();
            $table->string('production_url', 255)->nullable();
            $table->string('callback_url', 255)->nullable();
            $table->jsonb('endpoints')->nullable();
            // Stored encrypted via Laravel Eloquent 'encrypted' cast; legacy plaintext credentials are NEVER migrated.
            $table->text('app_id')->nullable();
            $table->text('app_key')->nullable();
            $table->text('webhook_secret')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('whatsapp_integration_id')->nullable()->constrained('whatsapp_integrations')->nullOnDelete();
            $table->string('recipient', 32)->index();
            $table->string('sender', 32)->nullable();
            $table->string('template_name', 128)->nullable();
            $table->string('purpose', 64)->nullable();
            $table->text('message')->nullable();
            $table->jsonb('payload')->nullable();
            $table->jsonb('response')->nullable();
            $table->string('external_session_id', 128)->nullable()->index();
            $table->string('status', 32)->default('queued')->index();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_messages');
        Schema::dropIfExists('whatsapp_integrations');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('payment_confirmations');
        Schema::dropIfExists('invoice_participants');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
    }
};
