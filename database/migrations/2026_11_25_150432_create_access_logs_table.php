<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('access_logs', function (Blueprint $table) {
            $table->id('access_log_id');
            $table->foreignId('account_id')->nullable()->constrained('accounts', 'account_id')->nullOnDelete();
            $table->string('email_attempted')->nullable();
            $table->string('event'); // login_success, login_failed, logout, 2fa_verified, 2fa_reset
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('access_logs');
    }
};