<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32);
            $table->string('name', 128);
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('exam_blueprints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('certification_scheme_id')->nullable()->constrained('certification_schemes')->restrictOnDelete();
            $table->string('code', 32);
            $table->string('language_code', 16)->default('id_ID');
            $table->decimal('duration_hours', 8, 2)->default(0);
            $table->decimal('standard_score', 6, 2)->default(66);
            $table->integer('min_questions')->nullable();
            $table->integer('questions_per_session')->default(0);
            $table->text('terms_html')->nullable();
            $table->boolean('randomize_questions')->default(true);
            $table->boolean('randomize_answers')->default(true);
            $table->boolean('has_active_composition')->default(false);
            $table->tinyInteger('sector')->default(2);
            $table->string('status', 32)->default('draft')->index();
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_blueprint_id')->nullable()->constrained('exam_blueprints')->restrictOnDelete();
            $table->foreignId('question_type_id')->nullable()->constrained('question_types')->nullOnDelete();
            $table->foreignId('competency_unit_id')->nullable()->constrained('competency_units')->nullOnDelete();
            $table->string('code', 32);
            $table->text('question_text');
            $table->string('question_format', 32)->default('pilihan_ganda');
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['exam_blueprint_id', 'is_active']);
            $table->index(['exam_blueprint_id', 'competency_unit_id', 'question_type_id'], 'questions_bp_unit_type_idx');
        });

        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            // Nullable because 4,242 legacy sis_bs_opsi_jawaban rows have pertanyaan IS NULL
            $table->foreignId('question_id')->nullable()->constrained('questions')->cascadeOnDelete();
            $table->text('answer_text');
            $table->boolean('is_correct')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();

            $table->index(['question_id', 'is_active']);
        });

        Schema::create('exam_compositions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_blueprint_id')->constrained('exam_blueprints')->cascadeOnDelete();
            $table->string('language_code', 16)->default('id_ID');
            $table->string('status', 32)->default('draft')->index();
            $table->boolean('is_active')->default(false)->index();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('exam_composition_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_composition_id')->constrained('exam_compositions')->cascadeOnDelete();
            $table->foreignId('competency_unit_id')->nullable()->constrained('competency_units')->nullOnDelete();
            $table->foreignId('question_type_id')->nullable()->constrained('question_types')->nullOnDelete();
            $table->integer('question_count')->default(0);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('passing_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->nullable()->constrained('institutions')->nullOnDelete();
            $table->foreignId('exam_blueprint_id')->constrained('exam_blueprints')->cascadeOnDelete();
            $table->decimal('standard_score', 6, 2);
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('show_result')->default(true);
            $table->string('status', 32)->default('draft')->index();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();

            $table->index(['exam_blueprint_id', 'institution_id', 'status'], 'passing_scores_bp_inst_status_idx');
        });

        Schema::create('exam_results', function (Blueprint $table) {
            $table->id();
            $table->uuid('verification_token')->unique();
            $table->string('legacy_hash', 64)->nullable()->index();
            $table->foreignId('activity_id')->nullable()->constrained('activities')->nullOnDelete();
            $table->foreignId('activity_participant_id')->nullable()->constrained('activity_participants')->nullOnDelete();
            $table->foreignId('partner_id')->nullable()->constrained('partners')->restrictOnDelete();
            $table->foreignId('institution_id')->nullable()->constrained('institutions')->nullOnDelete();
            $table->foreignId('certification_scheme_id')->nullable()->constrained('certification_schemes')->nullOnDelete();
            $table->foreignId('exam_blueprint_id')->nullable()->constrained('exam_blueprints')->nullOnDelete();
            $table->foreignId('passing_score_id')->nullable()->constrained('passing_scores')->nullOnDelete();
            $table->foreignId('assessor_1_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->foreignId('assessor_2_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('partners')->nullOnDelete();
            // decimal(10,2) accommodates legacy dirty outliers up to 9400.00
            $table->decimal('score', 10, 2)->default(0);
            $table->decimal('standard_score', 8, 2)->default(66);
            $table->integer('total_correct')->default(0);
            $table->integer('total_wrong')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->string('status', 32)->default('not_competent')->index();
            $table->boolean('is_approved')->default(true)->index();
            $table->boolean('is_visible')->default(false);
            $table->boolean('is_fast_track')->default(false);
            $table->boolean('is_dpt')->nullable()->index();
            $table->boolean('has_score_anomaly')->default(false)->index();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();

            // Non-unique because legacy DB has 1 duplicate (kegiatan, peserta_uji) row
            $table->index(['activity_id', 'partner_id']);
            $table->index(['partner_id', 'status']);
            $table->index(['certification_scheme_id', 'status']);
        });

        Schema::create('exam_result_answers', function (Blueprint $table) {
            $table->id();
            // Nullable because 100 legacy sis_test_hasil_uji_jawaban rows have hasil_uji IS NULL
            $table->foreignId('exam_result_id')->nullable()->constrained('exam_results')->cascadeOnDelete();
            $table->foreignId('question_id')->nullable()->constrained('questions')->nullOnDelete();
            $table->foreignId('question_option_id')->nullable()->constrained('question_options')->nullOnDelete();
            $table->boolean('is_correct')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();

            $table->index(['exam_result_id']);
        });

        Schema::create('grade_matrices', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('status', 32)->default('draft')->index();
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('grade_matrix_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grade_matrix_id')->constrained('grade_matrices')->cascadeOnDelete();
            $table->decimal('min_score', 6, 2);
            $table->decimal('max_score', 6, 2);
            $table->string('grade', 32);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('grade_matrix_predicates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grade_matrix_id')->constrained('grade_matrices')->cascadeOnDelete();
            $table->decimal('min_score', 6, 2);
            $table->decimal('max_score', 6, 2);
            $table->string('predicate', 64);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('grade_transcripts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_result_id')->unique()->constrained('exam_results')->cascadeOnDelete();
            $table->foreignId('exam_blueprint_id')->nullable()->constrained('exam_blueprints')->nullOnDelete();
            $table->decimal('overall_score', 6, 2)->default(0);
            $table->string('predicate', 64)->nullable();
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('grade_transcript_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grade_transcript_id')->constrained('grade_transcripts')->cascadeOnDelete();
            $table->foreignId('competency_unit_id')->nullable()->constrained('competency_units')->nullOnDelete();
            $table->string('unit_code', 64)->nullable();
            $table->decimal('score', 6, 2)->default(0);
            $table->string('grade', 32)->nullable();
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('grade_transcript_question_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grade_transcript_id')->constrained('grade_transcripts')->cascadeOnDelete();
            $table->foreignId('question_type_id')->nullable()->constrained('question_types')->nullOnDelete();
            $table->decimal('score', 6, 2)->default(0);
            $table->string('grade', 32)->nullable();
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('exam_result_feedbacks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_result_id')->constrained('exam_results')->cascadeOnDelete();
            $table->text('question')->nullable();
            $table->boolean('is_valid')->default(false);
            $table->text('note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::table('certificates', function (Blueprint $table) {
            $table->foreignId('exam_result_id')->nullable()->after('legacy_exam_result_id')->constrained('exam_results')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropConstrainedForeignId('exam_result_id');
        });

        Schema::dropIfExists('exam_result_feedbacks');
        Schema::dropIfExists('grade_transcript_question_types');
        Schema::dropIfExists('grade_transcript_units');
        Schema::dropIfExists('grade_transcripts');
        Schema::dropIfExists('grade_matrix_predicates');
        Schema::dropIfExists('grade_matrix_grades');
        Schema::dropIfExists('grade_matrices');
        Schema::dropIfExists('exam_result_answers');
        Schema::dropIfExists('exam_results');
        Schema::dropIfExists('passing_scores');
        Schema::dropIfExists('exam_composition_lines');
        Schema::dropIfExists('exam_compositions');
        Schema::dropIfExists('question_options');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('exam_blueprints');
        Schema::dropIfExists('question_types');
    }
};
