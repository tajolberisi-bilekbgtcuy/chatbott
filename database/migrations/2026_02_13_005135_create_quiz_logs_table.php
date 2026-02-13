<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
    Schema::create('quiz_logs', function (Blueprint $table) {
        $table->id();
        $table->foreignId('employee_id')->constrained();
        $table->foreignId('question_id')->constrained();
        $table->char('submitted_answer', 1);
        $table->boolean('is_correct');
        $table->timestamps();
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quiz_logs');
    }
};
