<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->rememberToken()->after('must_reset_password');
        });

        Schema::table('institution_pics', function (Blueprint $table) {
            $table->rememberToken()->after('must_reset_password');
        });

        Schema::create('portal_password_resets', function (Blueprint $table) {
            $table->id();
            $table->string('account_type', 16); // partner | pic
            $table->unsignedBigInteger('account_id');
            $table->string('email', 255);
            // Stores SHA-256 hash of raw 32-byte random token (never plaintext)
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['account_type', 'account_id']);
            $table->index(['email', 'account_type']);
        });

        Schema::create('partner_login_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->foreignId('pic_id')->nullable()->constrained('institution_pics')->nullOnDelete();
            $table->string('access_type', 32); // portal_peserta | portal_pic
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('logged_in_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_login_logs');
        Schema::dropIfExists('portal_password_resets');

        Schema::table('institution_pics', function (Blueprint $table) {
            $table->dropRememberToken();
        });

        Schema::table('partners', function (Blueprint $table) {
            $table->dropRememberToken();
        });
    }
};
