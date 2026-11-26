<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_student', function (Blueprint $table) {
            $table->id('enrollment_id');
            $table->foreignId('teacher_id')->constrained('accounts', 'account_id')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('accounts', 'account_id')->cascadeOnDelete();
            $table->string('batch_name')->nullable();
            $table->foreignId('enrolled_by')->nullable()->constrained('accounts', 'account_id')->nullOnDelete();
            $table->timestamps();

            $table->unique(['teacher_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_student');
    }
};