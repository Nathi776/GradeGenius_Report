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

    /**
     * @return array<string, mixed>|null
     */
    public function forStudent(User $student, ?int $year = null): ?array
    {
        $subjects = $student->learnerSubjects()
            ->with(['topicMasteries', 'assessmentResults'])
            ->orderByDesc('academic_year')
            ->orderBy('name')
            ->get()
            ->filter(fn (LearnerSubject $subject): bool => $this->hasAnyAverage($subject));

        if ($year !== null) {
            $subjects = $subjects->where('academic_year', $year);
            $targetYear = $year;
        } else {
            $targetYear = $subjects->max('academic_year');
            $subjects = $targetYear === null
                ? $subjects->take(0)
                : $subjects->where('academic_year', $targetYear);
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
     * The marks recorded for one subject as one slot per term (Term 1 first). A term with no marks is null and stays in
     * its own slot, so a mark is never read as belonging to a different term. Null when nothing is recorded at all.
     *
     * @return list<int|null>|null
     */
    public function termAveragesFor(User $student, string $subjectName, ?int $year = null): ?array
    {
        $query = $student->learnerSubjects()->whereRaw('lower(name) = ?', [mb_strtolower($subjectName)]);
        if ($year !== null) {
            $query->where('academic_year', $year);
        }

        $subject = $query->latest('academic_year')->first();

        return $subject !== null && $this->hasAnyAverage($subject) ? $this->recordedAverages($subject) : null;
    }

    /**
     * Term marks for several learners in one subject and year, in a single query. Each learner with recorded marks maps
     * to one slot per term (null where a term has no marks); learners with nothing recorded are left out.
     *
     * @param  list<int>  $studentIds
     * @return array<int, list<int|null>>
     */
    public function termAveragesForLearners(array $studentIds, string $subjectName, int $year): array
    {
        if ($studentIds === []) {
            return [];
        }

        $averages = [];
        $subjects = LearnerSubject::query()
            ->whereIn('student_id', $studentIds)
            ->where('academic_year', $year)
            ->whereRaw('lower(name) = ?', [mb_strtolower($subjectName)])
            ->get();

        foreach ($subjects as $subject) {
            if ($this->hasAnyAverage($subject)) {
                $averages[$subject->student_id] = $this->recordedAverages($subject);
            }
        }

        return $averages;
    }

    private function gradeFor(User $student, ?int $year = null): ?int
    {
        $query = $student->enrolledClasses();
        if ($year !== null) {
            $query->where('school_classes.academic_year', $year);
        }

        $grade = $query->max('grade');

        return $grade === null ? null : (int) $grade;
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
            'question_totals_complete' => ! $subject->assessmentResults->contains(
                fn ($result): bool => $result->questions_attempted === null || $result->questions_correct === null,
            ),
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
