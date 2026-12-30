<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('education_levels', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->nullable();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('job_classifications', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->nullable();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('institutions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->nullable()->index();
            $table->string('institution_short_code', 16)->nullable();
            $table->string('code_kbli', 64)->nullable();
            $table->string('name')->index();
            $table->string('alias')->nullable();
            $table->string('category')->nullable();
            $table->foreignId('institution_type_id')->nullable()->constrained('institution_types')->nullOnDelete();
            $table->foreignId('tax_scheme_id')->nullable()->constrained('tax_schemes')->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->foreignId('province_id')->nullable()->constrained('provinces')->nullOnDelete();
            $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->text('street')->nullable();
            $table->text('street2')->nullable();
            $table->string('zip', 32)->nullable();
            $table->string('phone', 64)->nullable();
            $table->string('fax', 64)->nullable();
            $table->string('va_bank_name')->nullable();
            $table->string('va_bank_branch')->nullable();
            $table->string('va_account_name')->nullable();
            $table->string('va_account_number')->nullable();
            $table->string('total_asset')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('institution_pics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->nullable()->constrained('institutions')->nullOnDelete();
            $table->foreignId('field_of_test_id')->nullable()->constrained('field_of_tests')->nullOnDelete();
            $table->string('name')->index();
            $table->string('email')->nullable()->index();
            $table->string('password')->nullable(); // ALWAYS NULL on migration (never copy legacy plaintext)
            $table->boolean('must_reset_password')->default(true);
            $table->string('nik', 32)->nullable();
            $table->string('passport', 64)->nullable();
            $table->string('phone', 64)->nullable();
            $table->string('mobile', 64)->nullable();
            $table->string('fax', 64)->nullable();
            $table->text('street_invoice')->nullable();
            $table->text('street2_invoice')->nullable();
            $table->foreignId('city_invoice_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->foreignId('state_invoice_id')->nullable()->constrained('provinces')->nullOnDelete();
            $table->foreignId('country_invoice_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->string('zip_invoice', 128)->nullable();
            $table->text('street_affirmation')->nullable();
            $table->text('street2_affirmation')->nullable();
            $table->foreignId('city_affirmation_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->foreignId('state_affirmation_id')->nullable()->constrained('provinces')->nullOnDelete();
            $table->foreignId('country_affirmation_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->string('zip_affirmation', 128)->nullable();
            $table->boolean('is_atp')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('institution_pic_field_of_test', function (Blueprint $table) {
            $table->foreignId('institution_pic_id')->constrained('institution_pics')->cascadeOnDelete();
            $table->foreignId('field_of_test_id')->constrained('field_of_tests')->cascadeOnDelete();
            $table->primary(['institution_pic_id', 'field_of_test_id']);
        });

        // NOTE: Do NOT put UNIQUE on nia/nik/email because legacy data (~197k rows) may contain duplicates/nulls.
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('category', 32)->nullable()->index(); // asesi | asesor | expert
            $table->string('nia', 64)->nullable()->index();
            $table->string('nik', 64)->nullable()->index();
            $table->string('name')->nullable()->index();
            $table->string('email')->nullable()->index();
            $table->string('password')->nullable(); // ALWAYS NULL on migration (Argon2id/bcrypt on reset)
            $table->boolean('must_reset_password')->default(true);
            $table->string('pob')->nullable();
            $table->date('dob')->nullable();
            $table->string('gender', 32)->nullable();
            $table->string('mother_name')->nullable();
            $table->string('npwp', 64)->nullable();
            $table->string('passport', 64)->nullable();
            $table->string('nationality', 64)->nullable();
            $table->string('no_met', 64)->nullable();
            $table->string('partner_code', 64)->nullable();
            $table->string('personal_phone', 64)->nullable();
            $table->string('personal_mobile', 64)->nullable();
            $table->string('work_phone', 64)->nullable();
            $table->string('work_mobile', 64)->nullable();
            $table->string('work_fax', 64)->nullable();
            $table->text('street')->nullable();
            $table->text('street2')->nullable();
            $table->string('zip', 128)->nullable();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->foreignId('province_id')->nullable()->constrained('provinces')->nullOnDelete();
            $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->foreignId('institution_id')->nullable()->constrained('institutions')->nullOnDelete();
            $table->foreignId('registered_by_institution_id')->nullable()->constrained('institutions')->nullOnDelete();
            $table->foreignId('registered_by_pic_id')->nullable()->constrained('institution_pics')->nullOnDelete();
            $table->foreignId('participant_type_id')->nullable()->constrained('participant_types')->nullOnDelete();
            $table->foreignId('last_education_id')->nullable()->constrained('education_levels')->nullOnDelete();
            $table->foreignId('current_job_classification_id')->nullable()->constrained('job_classifications')->nullOnDelete();
            $table->string('payment_type', 32)->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('partner_employments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->nullable()->constrained('partners')->cascadeOnDelete();
            $table->foreignId('institution_id')->nullable()->constrained('institutions')->nullOnDelete();
            $table->foreignId('job_classification_id')->nullable()->constrained('job_classifications')->nullOnDelete();
            $table->string('position_title')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_current')->default(false);
            $table->boolean('is_internship')->default(false);
            $table->string('internship_sk_number')->nullable();
            $table->boolean('is_one_level_below_director')->default(false);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('partner_educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->nullable()->constrained('partners')->cascadeOnDelete();
            $table->foreignId('institution_id')->nullable()->constrained('institutions')->nullOnDelete();
            $table->foreignId('education_level_id')->nullable()->constrained('education_levels')->nullOnDelete();
            $table->string('major')->nullable();
            $table->string('year_in', 16)->nullable();
            $table->string('year_out', 16)->nullable();
            $table->boolean('is_current')->default(false);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('partner_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->nullable()->constrained('partners')->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->text('url')->nullable();
            $table->text('description')->nullable();
            $table->boolean('missing_legacy_file')->default(true);
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('partner_classifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->nullable()->constrained('partners')->cascadeOnDelete();
            $table->foreignId('certification_scheme_id')->nullable()->constrained('certification_schemes')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_classifications');
        Schema::dropIfExists('partner_documents');
        Schema::dropIfExists('partner_educations');
        Schema::dropIfExists('partner_employments');
        Schema::dropIfExists('partners');
        Schema::dropIfExists('institution_pic_field_of_test');
        Schema::dropIfExists('institution_pics');
        Schema::dropIfExists('institutions');
        Schema::dropIfExists('job_classifications');
        Schema::dropIfExists('education_levels');
    }
};
