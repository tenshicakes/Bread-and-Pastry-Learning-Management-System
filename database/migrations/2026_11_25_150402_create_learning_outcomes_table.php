<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_outcomes', function (Blueprint $table) {
            $table->id('lo_id');
            $table->foreignId('module_id')->constrained('modules', 'module_id')->cascadeOnDelete();
            $table->string('code'); // e.g., 1.1, 1.2, 1.3
            $table->string('title');
            $table->string('pdf_path')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_outcomes');
    }
};