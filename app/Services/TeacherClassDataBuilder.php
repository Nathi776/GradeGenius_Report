<?php

namespace App\Services;

use App\Models\SchoolClass;

/**
 * Turns one of a teacher's classes into the plain-array shape the teacher dashboard and class report build on.
 *
 * Term marks come from one query per class, never one per learner, and are read for the class's own academic year.
 */
final class TeacherClassDataBuilder
{
    public function __construct(private readonly LearnerReportRepository $marks) {}

    /**
     * @return array{id: int, key: string, name: string, subject: string, grade: int, academic_year: int|null, target: int, learners: list<array<string, mixed>>}
     */
    public function forClass(SchoolClass $schoolClass): array
    {
        $termAverages = $this->marks->termAveragesForLearners(
            $schoolClass->learners->modelKeys(),
            $schoolClass->subject,
            $schoolClass->academic_year,
        );

        return [
            'id' => $schoolClass->id,
            'key' => 'class-'.$schoolClass->id,
            'name' => $schoolClass->name,
            'subject' => $schoolClass->subject,
            'grade' => $schoolClass->grade,
            'academic_year' => $schoolClass->academic_year,
            'target' => $schoolClass->target ?? 65,
            'learners' => $schoolClass->learners->map(fn ($learner): array => [
                'id' => (string) $learner->id,
                'user_id' => $learner->id,
                'name' => $learner->name,
                'term_averages' => $termAverages[$learner->id] ?? [],
            ])->values()->all(),
        ];
    }
}
