<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('code', 8)->nullable()->index();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('provinces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->string('code', 32)->nullable()->index();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('province_id')->nullable()->constrained('provinces')->nullOnDelete();
            $table->string('code', 128)->nullable()->index();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('tuk_locations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->nullable()->index();
            $table->string('name');
            $table->foreignId('province_id')->nullable()->constrained('provinces')->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->text('address')->nullable();
            $table->text('address2')->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->string('phone', 64)->nullable();
            $table->string('fax', 64)->nullable();
            $table->string('sk_number')->nullable();
            $table->date('tuk_date')->nullable();
            $table->integer('total_quota')->default(0);
            $table->string('timezone', 64)->nullable();
            $table->string('group_code', 64)->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('tuk_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tuk_location_id')->constrained('tuk_locations')->cascadeOnDelete();
            $table->string('name');
            $table->string('size_label')->nullable();
            $table->integer('capacity')->default(0);
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('field_of_tests', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->nullable()->index();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('kkni_levels', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->nullable()->index();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('test_methods', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->nullable()->index();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('participant_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('institution_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('assessment_purposes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->nullable();
            $table->string('name');
            $table->integer('sequence')->default(0);
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('tax_schemes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('tax_scheme_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tax_scheme_id')->constrained('tax_schemes')->cascadeOnDelete();
            $table->string('code', 16); // ppn | pph
            $table->string('name');
            $table->decimal('rate_percent', 5, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('certification_schemes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_of_test_id')->nullable()->constrained('field_of_tests')->nullOnDelete();
            $table->foreignId('kkni_level_id')->nullable()->constrained('kkni_levels')->nullOnDelete();
            $table->string('code', 64)->nullable()->index();
            $table->string('schema_number')->nullable();
            $table->string('code_field', 64)->nullable();
            $table->string('name');
            $table->string('level', 128)->nullable();
            $table->integer('priority')->default(0);
            $table->string('standard_type')->nullable();
            $table->boolean('is_conventional')->default(false);
            $table->boolean('is_syariah')->default(false);
            $table->boolean('is_fast_track')->default(false);
            $table->text('mapa1_url')->nullable();
            $table->text('mapa2_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('competency_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('certification_scheme_id')->nullable()->constrained('certification_schemes')->cascadeOnDelete();
            $table->string('code', 64)->nullable()->index();
            $table->text('name');
            $table->text('question')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('competency_elements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competency_unit_id')->nullable()->constrained('competency_units')->cascadeOnDelete();
            $table->text('name');
            $table->text('criteria')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('exam_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('certification_scheme_id')->nullable()->constrained('certification_schemes')->cascadeOnDelete();
            $table->foreignId('test_method_id')->nullable()->constrained('test_methods')->nullOnDelete();
            $table->foreignId('participant_type_id')->nullable()->constrained('participant_types')->nullOnDelete();
            $table->foreignId('assessment_purpose_id')->nullable()->constrained('assessment_purposes')->nullOnDelete();
            $table->string('fee_type')->nullable();
            $table->string('currency_code', 8)->default('IDR');
            $table->decimal('price', 15, 2)->default(0);
            $table->string('status', 32)->default('draft');
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('certificate_validities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('certification_scheme_id')->nullable()->constrained('certification_schemes')->cascadeOnDelete();
            $table->foreignId('participant_type_id')->nullable()->constrained('participant_types')->nullOnDelete();
            $table->string('name')->nullable();
            $table->integer('duration_years')->default(0);
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_validities');
        Schema::dropIfExists('exam_fees');
        Schema::dropIfExists('competency_elements');
        Schema::dropIfExists('competency_units');
        Schema::dropIfExists('certification_schemes');
        Schema::dropIfExists('tax_scheme_details');
        Schema::dropIfExists('tax_schemes');
        Schema::dropIfExists('assessment_purposes');
        Schema::dropIfExists('institution_types');
        Schema::dropIfExists('participant_types');
        Schema::dropIfExists('test_methods');
        Schema::dropIfExists('kkni_levels');
        Schema::dropIfExists('field_of_tests');
        Schema::dropIfExists('tuk_rooms');
        Schema::dropIfExists('tuk_locations');
        Schema::dropIfExists('cities');
        Schema::dropIfExists('provinces');
        Schema::dropIfExists('countries');
    }
};
