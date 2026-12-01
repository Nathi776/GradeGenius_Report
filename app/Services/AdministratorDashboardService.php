<?php

namespace App\Services;

use App\Models\LearnerSubject;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * School-wide figures for school leadership, built only from recorded results.
 *
 * Every figure comes from learner_subjects.term_averages for one academic year (the latest year that has results).
 * A term with no marks is "no figure" (null), never 0%. The share of marks at or above PASS_LINE is reported as
 * exactly that: the school has not confirmed a pass rule (it differs by grade and subject), so no "pass rate" is
 * invented. The same line and review rules are used as on the teacher dashboard.
 */
final class AdministratorDashboardService
{
    /** The line the teacher dashboard uses to flag a learner for review; reused here, not a stated pass policy. */
    public const PASS_LINE = TeacherDashboardService::RISK_BELOW;

    private const TERMS = ['Term 1', 'Term 2', 'Term 3', 'Term 4'];

    /** @var list<array{level: int, min: int, max: int, name: string, tone: string}> */
    private const LEVELS = [
        ['level' => 7, 'min' => 80, 'max' => 100, 'name' => 'Outstanding', 'tone' => 'good'],
        ['level' => 6, 'min' => 70, 'max' => 79, 'name' => 'Meritorious', 'tone' => 'good'],
        ['level' => 5, 'min' => 60, 'max' => 69, 'name' => 'Substantial', 'tone' => 'sky'],
        ['level' => 4, 'min' => 50, 'max' => 59, 'name' => 'Adequate', 'tone' => 'mid'],
        ['level' => 3, 'min' => 40, 'max' => 49, 'name' => 'Moderate', 'tone' => 'mid'],
        ['level' => 2, 'min' => 30, 'max' => 39, 'name' => 'Elementary', 'tone' => 'low'],
        ['level' => 1, 'min' => 0, 'max' => 29, 'name' => 'Not Achieved', 'tone' => 'low'],
    ];

    public function __construct(private readonly TeacherDashboardService $rules) {}

    /**
     * @return array<string, mixed>
     */
    public function build(?int $selectedTermIndex = null): array
    {
        $subjects = LearnerSubject::query()
            ->orderByDesc('academic_year')
            ->get(['student_id', 'name', 'academic_year', 'term_averages']);
        $latestRecordedSubject = $subjects->first(fn (LearnerSubject $subject): bool => $this->hasRecordedMarks($subject));
        $year = $latestRecordedSubject?->academic_year;

        $rows = $year === null ? [] : $subjects
            ->where('academic_year', $year)
            ->filter(fn (LearnerSubject $subject): bool => $this->hasRecordedMarks($subject))
            ->map(fn (LearnerSubject $subject): array => [
                'learner' => $subject->student_id,
                'subject' => $subject->name,
                'terms' => $this->slots($subject->term_averages),
            ])
            ->all();

        $gradeByLearner = $year === null ? [] : DB::table('class_learner')
            ->join('school_classes', 'school_classes.id', '=', 'class_learner.school_class_id')
            ->where('school_classes.academic_year', $year)
            ->groupBy('class_learner.learner_id')
            ->selectRaw('class_learner.learner_id as learner_id, max(school_classes.grade) as grade')
            ->pluck('grade', 'learner_id')
            ->map(fn ($grade): int => (int) $grade)
            ->all();

        $classTargets = $year === null ? [] : SchoolClass::query()
            ->where('academic_year', $year)
            ->get(['grade', 'subject', 'target'])
            ->map(fn (SchoolClass $schoolClass): array => [
                'grade' => $schoolClass->grade,
                'subject' => $schoolClass->subject,
                'target' => $schoolClass->target,
            ])
            ->all();

        $totalLearners = User::query()->where('role', 'student')->count();

        return $this->summarise($year, $totalLearners, $rows, $gradeByLearner, $classTargets, $selectedTermIndex);
    }

    /**
     * @param  list<array{learner: int, subject: string, terms: list<int|null>}>  $rows  One row per learner and subject
     * @param  array<int, int>  $gradeByLearner  Learner id => grade
     * @param  list<array{grade: int, subject: string, target: int|null}>  $classTargets
     * @return array<string, mixed>
     */
    public function summarise(?int $year, int $totalLearners, array $rows, array $gradeByLearner, array $classTargets, ?int $selectedTermIndex): array
    {
        $terms = self::TERMS;
        if ($selectedTermIndex !== null && ! array_key_exists($selectedTermIndex, $terms)) {
            throw new \InvalidArgumentException('The selected academic term does not exist.');
        }

        $trend = [];
        foreach (array_keys($terms) as $i) {
            $trend[] = $this->meanAt($rows, $i);
        }
        $withData = array_keys(array_filter($trend, fn (?int $mean): bool => $mean !== null));

        $allTerms = $selectedTermIndex === null;
        $comparison = $allTerms ? ($withData[0] ?? null) : max(0, $selectedTermIndex - 1);
        $current = $allTerms ? ($withData === [] ? null : end($withData)) : $selectedTermIndex;
        if ($comparison === $current) {
            $comparison = null;
        }

        $selected = [];
        foreach ($rows as $row) {
            $mark = $this->markFor($row['terms'], $selectedTermIndex);
            if ($mark !== null) {
                $selected[] = $row + ['mark' => $mark, 'recorded' => $this->recordedUpTo($row['terms'], $selectedTermIndex)];
            }
        }

        $marks = array_column($selected, 'mark');
        $average = $this->mean($marks);

        $flagged = [];
        foreach ($selected as $row) {
            if ($this->rules->riskReasons($row['recorded']) !== []) {
                $flagged[$row['learner']] = true;
            }
        }

        $comparisonAverage = $comparison === null ? null : $trend[$comparison];

        return [
            'terms' => $terms,
            'has_data' => $marks !== [],
            'snapshot' => [
                'academic_year' => $year,
                'total_learners' => $totalLearners,
                'learners_with_marks' => count(array_unique(array_column($selected, 'learner'))),
                'school_average' => $average,
                'change' => ($average !== null && $comparisonAverage !== null) ? $average - $comparisonAverage : null,
                'comparison_term' => $comparison === null ? null : $terms[$comparison],
                'selected_term' => $allTerms ? 'All Terms' : $terms[$selectedTermIndex],
                'all_terms_selected' => $allTerms,
                'at_or_above_line' => $this->shareAtOrAbove($marks),
                'pass_line' => self::PASS_LINE,
                'at_risk_count' => count($flagged),
            ],
            'cohorts' => $this->cohorts($selected, $gradeByLearner, $classTargets, $selectedTermIndex),
            'subjects' => $this->subjects($rows, $selected, $classTargets, $comparison, $current),
            'levels' => $this->levels($marks),
            'trend' => ['labels' => $terms, 'points' => $trend],
            'selected_term_index' => $selectedTermIndex,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $selected
     * @param  array<int, int>  $gradeByLearner
     * @param  list<array{grade: int, subject: string, target: int|null}>  $classTargets
     * @return list<array<string, mixed>>
     */
    private function cohorts(array $selected, array $gradeByLearner, array $classTargets, ?int $selectedTermIndex): array
    {
        $enrolled = array_count_values($gradeByLearner);
        $byGrade = [];
        foreach ($selected as $row) {
            $byGrade[$gradeByLearner[$row['learner']] ?? 0][] = $row;
        }
        $grades = array_unique([...array_keys($enrolled), ...array_keys($byGrade)]);
        rsort($grades);
        $grades = [...array_filter($grades, fn (int $grade): bool => $grade !== 0), ...(in_array(0, $grades, true) ? [0] : [])];

        $cohorts = [];
        foreach ($grades as $grade) {
            $rows = $byGrade[$grade] ?? [];
            $marks = array_column($rows, 'mark');
            $average = $this->mean($marks);
            $target = $this->meanTarget(array_filter($classTargets, fn (array $class): bool => $class['grade'] === $grade));
            $flagged = [];
            foreach ($rows as $row) {
                if ($this->rules->riskReasons($row['recorded']) !== []) {
                    $flagged[$row['learner']] = true;
                }
            }

            $cohorts[] = [
                'grade' => $grade === 0 ? 'Grade not recorded' : 'Grade '.$grade,
                'learners' => $grade === 0 ? count(array_unique(array_column($rows, 'learner'))) : ($enrolled[$grade] ?? 0),
                'with_marks' => count(array_unique(array_column($rows, 'learner'))),
                'average' => $average,
                'target' => $target,
                'at_or_above_line' => $this->shareAtOrAbove($marks),
                'attention' => count($flagged),
                'tone' => $this->toneFor($average, $target),
            ];
        }

        return $cohorts;
    }

    /**
     * @param  list<array{learner: int, subject: string, terms: list<int|null>}>  $rows
     * @param  list<array<string, mixed>>  $selected
     * @param  list<array{grade: int, subject: string, target: int|null}>  $classTargets
     * @return list<array<string, mixed>>
     */
    private function subjects(array $rows, array $selected, array $classTargets, ?int $comparison, ?int $current): array
    {
        $names = [];
        foreach ($selected as $row) {
            $names[mb_strtolower($row['subject'])] ??= $row['subject'];
        }
        ksort($names);

        $subjects = [];
        foreach ($names as $key => $name) {
            $chosen = array_filter($selected, fn (array $row): bool => mb_strtolower($row['subject']) === $key);
            $marks = array_column($chosen, 'mark');
            $average = $this->mean($marks);
            $target = $this->meanTarget(array_filter($classTargets, fn (array $class): bool => mb_strtolower($class['subject']) === $key));

            $change = null;
            if ($comparison !== null && $current !== null && $average !== null) {
                $earlier = $this->meanAt(array_filter($rows, fn (array $row): bool => mb_strtolower($row['subject']) === $key), $comparison);
                $change = $earlier === null ? null : $average - $earlier;
            }

            $subjects[] = [
                'name' => $name,
                'learners' => count(array_unique(array_column($chosen, 'learner'))),
                'average' => $average,
                'target' => $target,
                'change' => $change,
                'at_or_above_line' => $this->shareAtOrAbove($marks),
                'tone' => $this->toneFor($average, $target),
            ];
        }

        return $subjects;
    }

    /**
     * Recorded subject marks (not learners) counted into the 7-point achievement scale.
     *
     * @param  list<int>  $marks
     * @return list<array<string, mixed>>
     */
    private function levels(array $marks): array
    {
        $levels = [];
        foreach (self::LEVELS as $band) {
            $count = count(array_filter($marks, fn (int $mark): bool => $mark >= $band['min'] && $mark <= $band['max']));
            $levels[] = [
                'level' => $band['level'],
                'label' => "Level {$band['level']} ({$band['min']}–{$band['max']}% · {$band['name']})",
                'count' => $count,
                'percentage' => $marks === [] ? 0.0 : round($count / count($marks) * 100, 1),
                'tone' => $band['tone'],
            ];
        }

        return $levels;
    }

    /**
     * @param  array<int, mixed>|null  $stored
     * @return list<int|null>
     */
    private function slots(?array $stored): array
    {
        $stored = array_values($stored ?? []);

        return array_map(fn (int $i): ?int => isset($stored[$i]) ? (int) $stored[$i] : null, array_keys(self::TERMS));
    }

    private function hasRecordedMarks(LearnerSubject $subject): bool
    {
        return array_filter($subject->term_averages ?? [], fn ($mark): bool => $mark !== null) !== [];
    }

    /**
     * The mark that counts for the selection: that term's mark, or the latest recorded mark for "all terms".
     *
     * @param  list<int|null>  $terms
     */
    private function markFor(array $terms, ?int $termIndex): ?int
    {
        if ($termIndex !== null) {
            return $terms[$termIndex] ?? null;
        }
        $recorded = array_filter($terms, fn (?int $mark): bool => $mark !== null);

        return $recorded === [] ? null : end($recorded);
    }

    /**
     * Recorded marks in term order up to and including the selected term, used for the review rules.
     *
     * @param  list<int|null>  $terms
     * @return list<int>
     */
    private function recordedUpTo(array $terms, ?int $termIndex): array
    {
        $upTo = $termIndex === null ? $terms : array_slice($terms, 0, $termIndex + 1);

        return array_values(array_filter($upTo, fn (?int $mark): bool => $mark !== null));
    }

    /**
     * @param  iterable<array{terms: list<int|null>}>  $rows
     */
    private function meanAt(iterable $rows, int $termIndex): ?int
    {
        $marks = [];
        foreach ($rows as $row) {
            if (($row['terms'][$termIndex] ?? null) !== null) {
                $marks[] = $row['terms'][$termIndex];
            }
        }

        return $this->mean($marks);
    }

    /**
     * @param  list<int>  $marks
     */
    private function mean(array $marks): ?int
    {
        return $marks === [] ? null : (int) round(array_sum($marks) / count($marks));
    }

    /**
     * @param  list<int>  $marks
     */
    private function shareAtOrAbove(array $marks): ?int
    {
        if ($marks === []) {
            return null;
        }

        return (int) round(count(array_filter($marks, fn (int $mark): bool => $mark >= self::PASS_LINE)) / count($marks) * 100);
    }

    /**
     * @param  iterable<array{target: int|null}>  $classes
     */
    private function meanTarget(iterable $classes): ?int
    {
        $targets = [];
        foreach ($classes as $class) {
            if ($class['target'] !== null) {
                $targets[] = (int) $class['target'];
            }
        }

        return $this->mean($targets);
    }

    private function toneFor(?int $average, ?int $target): string
    {
        return ($average === null || $target === null) ? 'sky' : $this->rules->tone($average, $target);
    }
}
