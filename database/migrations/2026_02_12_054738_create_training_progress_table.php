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
    Schema::create('training_progress', function (Blueprint $table) {
        $table->id();
        $table->foreignId('employee_id')->constrained()->onDelete('cascade');
        $table->foreignId('current_module_id')->constrained('modules');
        $table->integer('current_step')->default(1); // Sampai mana mereka baca materi
        $table->integer('score')->default(0); 
        $table->enum('status', ['ongoing', 'completed', 'failed'])->default('ongoing');
        $table->timestamp('started_at')->useCurrent();
        $table->timestamp('completed_at')->nullable();
        $table->timestamps();
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_progress');
    }
};
