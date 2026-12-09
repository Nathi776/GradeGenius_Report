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
        Schema::table('school_classes', function (Blueprint $table): void {
            $table->unsignedSmallInteger('academic_year')->default(2026)->after('grade');
            $table->string('code', 16)->nullable()->unique()->after('name');
        });

        Schema::table('class_learner', function (Blueprint $table): void {
            $table->string('status', 32)->default('enrolled')->after('learner_id');
            $table->timestamp('enrolled_at')->nullable()->after('status');
        });

        Schema::table('learner_subjects', function (Blueprint $table): void {
            $table->unsignedSmallInteger('academic_year')->default(2026)->after('name');
            $table->dropUnique(['student_id', 'name']);
            $table->unique(['student_id', 'name', 'academic_year']);
        });

        Schema::table('assessment_results', function (Blueprint $table): void {
            $table->unsignedSmallInteger('academic_year')->default(2026)->after('term');
            $table->index(['learner_subject_id', 'academic_year', 'term']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assessment_results', function (Blueprint $table): void {
            $table->dropIndex(['learner_subject_id', 'academic_year', 'term']);
            $table->dropColumn('academic_year');
        });

        Schema::table('learner_subjects', function (Blueprint $table): void {
            $table->dropUnique(['student_id', 'name', 'academic_year']);
            $table->unique(['student_id', 'name']);
            $table->dropColumn('academic_year');
        });

        Schema::table('class_learner', function (Blueprint $table): void {
            $table->dropColumn(['status', 'enrolled_at']);
        });

        Schema::table('school_classes', function (Blueprint $table): void {
            $table->dropUnique(['code']);
            $table->dropColumn(['academic_year', 'code']);
        });
    }
};
