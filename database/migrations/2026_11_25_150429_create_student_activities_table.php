<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_activities', function (Blueprint $table) {
            $table->id('activity_id');
            $table->foreignId('student_id')->constrained('accounts', 'account_id')->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('accounts', 'account_id')->cascadeOnDelete();
            $table->string('activity_type'); // e.g., viewed_pdf, submitted_quiz, submitted_assessment
            $table->string('reference_title');
            $table->string('score_summary')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_activities');
    }
};