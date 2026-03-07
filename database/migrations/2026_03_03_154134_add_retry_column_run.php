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
        Schema::table('training_progress', function (Blueprint $table) {
            if (!Schema::hasColumn('training_progress', 'attempt_count')) {
                $table->integer('attempt_count')->default(1)->after('score');
            }
            if (!Schema::hasColumn('training_progress', 'best_score')) {
                $table->integer('best_score')->default(0)->after('score');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('training_progress', function (Blueprint $table) {
            if (Schema::hasColumn('training_progress', 'attempt_count')) {
                $table->dropColumn('attempt_count');
            }
            if (Schema::hasColumn('training_progress', 'best_score')) {
                $table->dropColumn('best_score');
            }
        });
    }
};
