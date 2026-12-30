<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->uuid('verification_token')->unique();
            $table->string('legacy_hash', 64)->nullable()->index();
            // Nullable because sis_test_sertifikat.hasil_uji is NULL on all 254,437 legacy rows
            $table->integer('legacy_exam_result_id')->nullable()->index();
            $table->foreignId('partner_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->foreignId('institution_id')->nullable()->constrained('institutions')->nullOnDelete();
            $table->foreignId('certification_scheme_id')->nullable()->constrained('certification_schemes')->nullOnDelete();
            $table->foreignId('field_of_test_id')->nullable()->constrained('field_of_tests')->nullOnDelete();
            $table->string('certificate_type', 32)->nullable()->index();
            $table->string('code')->nullable()->index();
            $table->string('reg_number')->nullable()->index();
            $table->string('blanko_number', 64)->nullable();
            $table->string('skkni_number', 32)->nullable();
            $table->string('sequence_number', 32)->nullable();
            $table->string('business_field_code', 32)->nullable();
            $table->string('job_field_code', 32)->nullable();
            $table->string('kkni_code', 16)->nullable();
            $table->timestamp('exam_at')->nullable();
            $table->string('exam_year', 8)->nullable();
            $table->date('sk_date')->nullable();
            $table->date('expires_at')->nullable()->index();
            $table->boolean('has_date_anomaly')->default(false)->index();
            $table->string('title')->nullable();
            $table->string('status', 32)->default('draft')->index();
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};
