<?php

namespace App\Services;

use App\Models\LearnerSubject;
use App\Models\User;

/**
 * Builds the raw report array StudentReportService expects from a learner's recorded marks.
 *
 * Returns null when the learner has no recorded subjects yet, so callers can show an honest empty
 * state instead of invented numbers.
 */
final class LearnerReportRepository
{
    public const TERMS = ['Term 1', 'Term 2', 'Term 3', 'Term 4'];

    public const DEFAULT_GRADE = 12;

    /**
     * @return array<string, mixed>|null
     */
    public function forStudent(User $student, ?int $year = null): ?array
    {
        $targetYear = $year ?? (int) date('Y');
        $subjects = $student->learnerSubjects()
            ->where('academic_year', $targetYear)
            ->with(['topicMasteries', 'assessmentResults'])
            ->orderBy('name')
            ->get()
            ->filter(fn (LearnerSubject $subject): bool => $this->hasAnyAverage($subject));

        if ($subjects->isEmpty()) {
            $subjects = $student->learnerSubjects()
                ->with(['topicMasteries', 'assessmentResults'])
                ->orderBy('name')
                ->get()
                ->filter(fn (LearnerSubject $subject): bool => $this->hasAnyAverage($subject));
        }

        if ($subjects->isEmpty()) {
            return null;
        }

        return [
            'student' => ['name' => $student->name, 'grade' => $this->gradeFor($student, $targetYear), 'academic_year' => $targetYear],
            'terms' => self::TERMS,
            'target' => 75,
            'subjects' => $subjects->map(fn (LearnerSubject $subject): array => $this->subjectArray($subject))->values()->all(),
        ];
    }

    /**
     * The marks actually recorded for one subject, in term order (terms without a mark are left out), or null when none.
     *
     * @return list<int>|null
     */
    public function termAveragesFor(User $student, string $subjectName, ?int $year = null): ?array
    {
        $query = $student->learnerSubjects()->whereRaw('lower(name) = ?', [mb_strtolower($subjectName)]);
        if ($year !== null) {
            $query->where('academic_year', $year);
        }

        $subject = $query->latest('academic_year')->first();

        return $subject !== null && $this->hasAnyAverage($subject) ? array_values(array_filter($this->recordedAverages($subject), fn (?int $mark): bool => $mark !== null)) : null;
    }

    private function gradeFor(User $student, ?int $year = null): int
    {
        $query = $student->enrolledClasses();
        if ($year !== null) {
            $query->where('school_classes.academic_year', $year);
        }

        return (int) ($query->max('grade') ?? self::DEFAULT_GRADE);
    }

    private function hasAnyAverage(LearnerSubject $subject): bool
    {
        return array_filter($subject->term_averages ?? [], fn ($mark): bool => $mark !== null) !== [];
    }

    /**
     * One entry per term, null where nothing was recorded. Marks are never copied into other terms.
     *
     * @return list<int|null>
     */
    private function recordedAverages(LearnerSubject $subject): array
    {
        $stored = array_values($subject->term_averages ?? []);

        return array_map(
            fn (int $index): ?int => isset($stored[$index]) ? (int) $stored[$index] : null,
            array_keys(self::TERMS),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function subjectArray(LearnerSubject $subject): array
    {
        $results = $subject->assessmentResults->sortByDesc('taken_on');
        $row = fn ($result): array => [
            'title' => $result->title,
            'score' => $result->score,
            'date' => $result->taken_on->toDateString(),
        ];

        $array = [
            'name' => $subject->name,
            'term_averages' => $this->recordedAverages($subject),
            'questions' => ['attempted' => $subject->questions_attempted, 'correct' => min($subject->questions_correct, $subject->questions_attempted)],
            'topics' => $subject->topicMasteries->sortBy('topic')->pluck('mastery', 'topic')->map(fn ($mastery): int => (int) $mastery)->all(),
            'past_papers' => $results->where('kind', 'past_paper')->map($row)->values()->all(),
            'quizzes' => $results->where('kind', 'quiz')->map(fn ($result): array => $row($result) + ['attempts' => $result->attempts ?? 1])->values()->all(),
        ];

        if ($subject->target !== null) {
            $array['target'] = $subject->target;
        }

        return $array;
    }
}
