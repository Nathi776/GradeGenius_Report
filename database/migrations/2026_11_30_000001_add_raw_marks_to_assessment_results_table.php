<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keep the mark as the teacher marked it (for example 18 out of 25). `score` stays the percentage every report
     * reads, so older rows (percentage only, both new columns null) keep working unchanged.
     */
    public function up(): void
    {
        Schema::table('assessment_results', function (Blueprint $table): void {
            $table->unsignedSmallInteger('raw_score')->nullable()->after('score');
            $table->unsignedSmallInteger('max_score')->nullable()->after('raw_score');
        });
    }

    public function down(): void
    {
        Schema::table('assessment_results', function (Blueprint $table): void {
            $table->dropColumn(['raw_score', 'max_score']);
        });
    }
};
