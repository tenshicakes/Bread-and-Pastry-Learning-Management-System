<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_attempt_answers', function (Blueprint $table) {
            $table->id('attempt_answer_id');
            $table->foreignId('attempt_id')->constrained('quiz_attempts', 'attempt_id')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions', 'question_id')->cascadeOnDelete();
            $table->foreignId('selected_option_id')->nullable()->constrained('question_options', 'option_id')->nullOnDelete();
            $table->boolean('is_correct')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_attempt_answers');
    }
};