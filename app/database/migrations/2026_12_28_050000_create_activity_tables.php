<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamp('exam_at')->index();
            $table->timestamp('registration_open_at')->nullable();
            $table->string('activity_type', 32)->default('register')->index();
            $table->string('visibility', 16)->default('public');
            $table->string('refreshment_category', 32)->nullable();
            $table->foreignId('organizer_institution_id')->nullable()->constrained('institutions')->nullOnDelete();
            $table->string('coordinator_name', 128)->nullable();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->foreignId('tuk_location_id')->nullable()->constrained('tuk_locations')->nullOnDelete();
            $table->foreignId('host_tuk_location_id')->nullable()->constrained('tuk_locations')->nullOnDelete();
            $table->string('currency_code', 8)->default('IDR');
            $table->string('budget_source_code', 8)->default('4');
            $table->string('ministry_code', 8)->default('100');
            $table->string('status', 32)->default('draft')->index();
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'exam_at']);
            $table->index(['activity_type', 'exam_at']);
        });

        Schema::create('activity_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained('activities')->cascadeOnDelete();
            $table->string('code', 64);
            $table->string('name', 128)->nullable();
            $table->string('onsite_reg_window', 32)->nullable();
            // decimal(8,2) accommodates legacy dirty outliers (e.g. 730.00 / 1630.00)
            $table->decimal('start_time', 8, 2)->default(0);
            $table->decimal('end_time', 8, 2)->default(0);
            $table->integer('quota')->default(0);
            $table->foreignId('assessor_1_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->foreignId('assessor_2_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->foreignId('expert_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->text('meeting_url')->nullable();
            $table->text('meeting_description')->nullable();
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();

            $table->index(['activity_id', 'code']);
        });

        Schema::create('activity_schemes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained('activities')->cascadeOnDelete();
            $table->foreignId('activity_session_id')->constrained('activity_sessions')->cascadeOnDelete();
            $table->foreignId('certification_scheme_id')->constrained('certification_schemes')->restrictOnDelete();
            $table->foreignId('field_of_test_id')->nullable()->constrained('field_of_tests')->nullOnDelete();
            $table->foreignId('test_method_id')->constrained('test_methods')->restrictOnDelete();
            $table->string('code', 255)->nullable();
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();

            // Non-unique because legacy DB has 3 duplicate (sesi, skema_sertifikasi, metode_uji) tuples
            $table->index(['activity_session_id', 'certification_scheme_id', 'test_method_id'], 'act_schemes_sess_scheme_method_idx');
        });

        Schema::create('activity_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained('activities')->cascadeOnDelete();
            $table->foreignId('activity_session_id')->nullable()->constrained('activity_sessions')->nullOnDelete();
            $table->foreignId('activity_scheme_id')->constrained('activity_schemes')->cascadeOnDelete();
            $table->foreignId('tuk_room_id')->constrained('tuk_rooms')->restrictOnDelete();
            $table->string('code', 64)->nullable();
            $table->integer('quota')->default(0);
            $table->integer('scheme_priority')->default(0);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();

            $table->index(['activity_id', 'activity_session_id', 'activity_scheme_id'], 'act_rooms_act_sess_scheme_idx');
        });

        Schema::create('activity_supervisors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained('activities')->cascadeOnDelete();
            $table->foreignId('activity_room_id')->constrained('activity_rooms')->cascadeOnDelete();
            $table->string('name', 128);
            $table->integer('max_participants')->default(0);
            // Indexed, not unique, due to legacy duplicates (auth1=1, auth2=1, auth3=2)
            $table->string('auth_code_1', 16)->nullable()->index();
            $table->string('auth_code_2', 16)->nullable()->index();
            $table->string('auth_code_3', 16)->nullable()->index();
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();

            $table->index(['activity_id', 'activity_room_id']);
        });

        Schema::create('activity_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained('activities')->cascadeOnDelete();
            $table->foreignId('activity_session_id')->constrained('activity_sessions')->cascadeOnDelete();
            $table->foreignId('activity_scheme_id')->constrained('activity_schemes')->restrictOnDelete();
            $table->foreignId('certification_scheme_id')->constrained('certification_schemes')->restrictOnDelete();
            $table->foreignId('field_of_test_id')->nullable()->constrained('field_of_tests')->nullOnDelete();
            $table->foreignId('test_method_id')->nullable()->constrained('test_methods')->nullOnDelete();
            $table->foreignId('activity_room_id')->nullable()->constrained('activity_rooms')->nullOnDelete();
            $table->string('room_name_snapshot', 128)->nullable();
            $table->foreignId('supervisor_id')->nullable()->constrained('activity_supervisors')->nullOnDelete();
            $table->foreignId('verified_by_supervisor_id')->nullable()->constrained('activity_supervisors')->nullOnDelete();
            $table->foreignId('validated_by_supervisor_id')->nullable()->constrained('activity_supervisors')->nullOnDelete();
            $table->foreignId('partner_id')->constrained('partners')->restrictOnDelete();
            $table->foreignId('institution_id')->nullable()->constrained('institutions')->nullOnDelete();
            $table->foreignId('registered_by_institution_id')->nullable()->constrained('institutions')->nullOnDelete();
            $table->foreignId('pic_id')->nullable()->constrained('institution_pics')->nullOnDelete();
            $table->foreignId('assessor_1_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->foreignId('assessor_2_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->foreignId('expert_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->string('seat_number', 16)->nullable();
            $table->integer('scheme_priority')->default(0);
            $table->string('payment_type', 16)->nullable();
            $table->string('approved_by', 16)->nullable();
            $table->boolean('is_fast_track')->default(false);
            $table->boolean('is_e_test')->default(false);
            $table->boolean('is_dpt')->default(false)->index();
            $table->string('dpt_method', 64)->nullable()->index();
            $table->boolean('is_being_taken')->default(false);
            $table->boolean('is_taken')->default(false);
            $table->boolean('is_valid')->default(false);
            $table->boolean('is_invoiced')->nullable();
            $table->foreignId('participant_note_id')->nullable()->constrained('participant_notes')->nullOnDelete();
            $table->boolean('assessor_1_notified')->default(false);
            $table->boolean('assessor_2_notified')->default(false);
            $table->boolean('expert_notified')->default(false);
            $table->text('meeting_url')->nullable();
            $table->text('meeting_description')->nullable();
            $table->tinyInteger('sector')->nullable();
            $table->string('status', 32)->default('registered')->index();
            $table->date('exam_date')->nullable();
            $table->boolean('has_date_anomaly')->default(false)->index();
            $table->decimal('session_start_time', 8, 2)->nullable();
            $table->string('tuk_timezone', 16)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('mac_address', 64)->nullable();
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();

            // Non-unique because legacy DB has 1 duplicate (sesi, peserta) row
            $table->index(['activity_id', 'partner_id']);
            $table->index(['activity_session_id', 'partner_id']);
            $table->index(['status', 'exam_date']);
            $table->index(['activity_id', 'status']);
            $table->index(['partner_id', 'status']);
            $table->index(['activity_room_id', 'seat_number']);
        });

        Schema::create('activity_change_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->foreignId('old_activity_id')->nullable()->constrained('activities')->nullOnDelete();
            $table->foreignId('new_activity_id')->nullable()->constrained('activities')->nullOnDelete();
            $table->foreignId('old_session_id')->nullable()->constrained('activity_sessions')->nullOnDelete();
            $table->foreignId('new_session_id')->nullable()->constrained('activity_sessions')->nullOnDelete();
            $table->foreignId('certification_scheme_id')->nullable()->constrained('certification_schemes')->nullOnDelete();
            $table->string('change_type', 32)->index();
            $table->integer('legacy_exam_result_id')->nullable()->index();
            $table->text('reason')->nullable();
            $table->foreignId('performed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_change_logs');
        Schema::dropIfExists('activity_participants');
        Schema::dropIfExists('activity_supervisors');
        Schema::dropIfExists('activity_rooms');
        Schema::dropIfExists('activity_schemes');
        Schema::dropIfExists('activity_sessions');
        Schema::dropIfExists('activities');
    }
};
