<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_logs', function (Blueprint $table) {
            $table->id('transaction_log_id');
            $table->foreignId('account_id')->nullable()->constrained('accounts', 'account_id')->nullOnDelete();
            $table->string('role')->nullable();
            $table->string('action'); // created, updated, deleted, enrolled, exported
            $table->string('target_model');
            $table->text('description');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_logs');
    }
};