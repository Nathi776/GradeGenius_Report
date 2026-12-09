<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A relative weight chosen by the teacher for each assessment. Every existing row gets 1, so until a teacher
     * chooses otherwise all assessments count equally and term averages do not change.
     */
    public function up(): void
    {
        Schema::table('assessment_results', function (Blueprint $table): void {
            $table->unsignedSmallInteger('weight')->default(1)->after('max_score');
        });
    }

    public function down(): void
    {
        Schema::table('assessment_results', function (Blueprint $table): void {
            $table->dropColumn('weight');
        });
    }
};
