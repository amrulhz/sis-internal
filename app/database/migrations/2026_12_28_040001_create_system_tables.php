<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->jsonb('value')->nullable();
            $table->boolean('is_secret')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('scope', 32); // invoice | certificate | assignment
            $table->string('code', 64);
            $table->string('year', 8);
            $table->integer('month')->default(0);
            $table->integer('last_number')->default(0);
            $table->integer('legacy_id')->nullable();
            $table->timestamps();

            $table->unique(['scope', 'code', 'year']);
        });

        Schema::create('participant_notes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->integer('legacy_id')->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participant_notes');
        Schema::dropIfExists('document_sequences');
        Schema::dropIfExists('system_settings');
    }
};
