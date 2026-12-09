<?php

namespace App\Services;

/**
 * Teacher home dashboard: class-wide figures built from assigned classes and their learners' term
 * averages (plain arrays in, plain arrays out).
 *
 * "At risk" is never a prediction. A learner is flagged for review only when an explicit, visible
 * rule is met (see RISK_BELOW and DECLINE_POINTS), and the reason is returned with the flag so the
 * teacher can see the evidence. A flag means "look at this learner", not a judgement of ability.
 */
final class TeacherDashboardService
{
    public const RISK_BELOW = 50;

    public const DECLINE_POINTS = 5;

    public const TOP_AT_LEAST = 80;

    private const NEAR_TARGET = 5;

    /**
     * @param  array<string, mixed>  $data  Shape of DemoReportData::classesForTeacher()
     * @return array<string, mixed>
     */
    public function build(array $data): array
    {
        $terms = $data['terms'];
        $classes = [];
        $learners = [];
        $termTotals = array_fill(0, count($terms), 0);
        $termCounts = array_fill(0, count($terms), 0);

        foreach ($data['classes'] as $class) {
            $latest = [];
            $atRisk = 0;
            foreach ($class['learners'] as $learner) {
                $termAverages = $learner['term_averages'] ?? [];
                $recordedMarks = [];
                foreach ($termAverages as $i => $mark) {
                    if ($mark !== null && is_numeric($mark)) {
                        $recordedMarks[$i] = (int) $mark;
                        if (isset($termTotals[$i])) {
                            $termTotals[$i] += (int) $mark;
                            $termCounts[$i]++;
                        }
                    }
                }

                if ($recordedMarks === []) {
                    continue;
                }

                $current = end($recordedMarks);
                $first = reset($recordedMarks);
                $latest[] = $current;

                $reasons = $this->riskReasons(array_values($recordedMarks));
                $atRisk += $reasons === [] ? 0 : 1;
                $learners[$learner['id']] = [
                    'id' => $learner['id'],
                    'name' => $learner['name'],
                    'class' => $class['subject'].' · '.$class['name'],
                    'class_id' => $class['id'] ?? null,
                    'average' => $current,
                    'change' => $current - $first,
                    'reasons' => $reasons,
                ];
            }
            $average = $latest === [] ? null : $this->mean($latest);
            $classes[] = [
                'id' => $class['id'] ?? null,
                'key' => $class['key'],
                'name' => $class['name'],
                'subject' => $class['subject'],
                'grade' => $class['grade'],
                'learner_count' => count($class['learners']),
                'average' => $average,
                'target' => $class['target'],
                'tone' => $this->tone($average, $class['target']),
                'attention' => $atRisk,
            ];
        }

        $trend = [];
        foreach ($termTotals as $i => $total) {
            $trend[] = $termCounts[$i] === 0 ? null : (int) round($total / $termCounts[$i]);
        }

        $atRiskList = array_values(array_filter($learners, fn (array $l): bool => $l['reasons'] !== []));
        usort($atRiskList, fn (array $a, array $b): int => [$a['average'], $a['name']] <=> [$b['average'], $b['name']]);
        $top = array_values(array_filter($learners, fn (array $l): bool => $l['average'] >= self::TOP_AT_LEAST));
        usort($top, fn (array $a, array $b): int => [$b['average'], $a['name']] <=> [$a['average'], $b['name']]);

        $averages = array_column($learners, 'average');
        $currentAverage = $averages === [] ? null : $this->mean($averages);
        $firstAverage = $trend[0] ?? $currentAverage;
        $change = ($currentAverage !== null && $firstAverage !== null) ? $currentAverage - $firstAverage : 0;

        return [
            'teacher' => $data['teacher'],
            'terms' => $terms,
            'snapshot' => [
                'students' => count($learners),
                'class_count' => count($classes),
                'average' => $currentAverage,
                'change' => $change,
                'first_term' => $terms[0] ?? '',
                'at_risk' => count($atRiskList),
                'top_count' => count($top),
                'top_best' => $top[0] ?? null,
            ],
            'criteria' => [
                'risk_below' => self::RISK_BELOW,
                'decline_points' => self::DECLINE_POINTS,
                'top_at_least' => self::TOP_AT_LEAST,
            ],
            'trend' => ['labels' => $terms, 'points' => $trend],
            'classes' => $classes,
            'review' => array_slice($atRiskList, 0, 5),
            'insights' => $this->insights($classes, count($atRiskList), $change, $firstAverage === $currentAverage ? '' : $terms[0] ?? ''),
        ];
    }

    /**
     * One class as a marksheet: every learner with a slot per term (null where nothing is recorded), their latest
     * average, the change between their first and latest recorded term and any review reasons, plus the class summary.
     *
     * @param  array<string, mixed>  $class  Shape produced by TeacherClassDataBuilder::forClass()
     * @param  list<string>  $terms
     * @return array<string, mixed>
     */
    public function classReport(array $class, array $terms): array
    {
        $termTotals = array_fill(0, count($terms), 0);
        $termCounts = array_fill(0, count($terms), 0);
        $rows = [];
        $latest = [];
        $flagged = 0;

        foreach ($class['learners'] as $learner) {
            $slots = [];
            foreach (array_keys($terms) as $i) {
                $mark = $learner['term_averages'][$i] ?? null;
                $slots[$i] = $mark !== null && is_numeric($mark) ? (int) $mark : null;
            }
            $recorded = array_filter($slots, fn (?int $mark): bool => $mark !== null);

            $row = ['id' => $learner['id'], 'name' => $learner['name'], 'terms' => $slots, 'latest' => null, 'change' => null, 'reasons' => [], 'has_marks' => $recorded !== []];
            if ($recorded !== []) {
                foreach ($recorded as $i => $mark) {
                    $termTotals[$i] += $mark;
                    $termCounts[$i]++;
                }
                $row['latest'] = end($recorded);
                $row['change'] = count($recorded) > 1 ? end($recorded) - reset($recorded) : null;
                $row['reasons'] = $this->riskReasons(array_values($recorded));
                $latest[] = $row['latest'];
                $flagged += $row['reasons'] === [] ? 0 : 1;
            }
            $rows[] = $row;
        }

        usort($rows, fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));
        $average = $this->mean($latest);

        return [
            'class' => [
                'id' => $class['id'] ?? null,
                'name' => $class['name'],
                'subject' => $class['subject'],
                'grade' => $class['grade'],
                'academic_year' => $class['academic_year'] ?? null,
                'target' => $class['target'],
            ],
            'terms' => $terms,
            'rows' => $rows,
            'summary' => [
                'learners' => count($rows),
                'with_marks' => count($latest),
                'without_marks' => count($rows) - count($latest),
                'average' => $average,
                'tone' => $this->tone($average, $class['target']),
                'review' => $flagged,
                'below_pass' => count(array_filter($latest, fn (int $mark): bool => $mark < self::RISK_BELOW)),
            ],
            'trend' => ['labels' => $terms, 'points' => array_map(fn (int $i): ?int => $termCounts[$i] === 0 ? null : (int) round($termTotals[$i] / $termCounts[$i]), array_keys($terms))],
            'criteria' => ['risk_below' => self::RISK_BELOW, 'decline_points' => self::DECLINE_POINTS],
        ];
    }

    /**
     * @param  array<int, int>  $termAverages
     * @return array<int, string>
     */
    public function riskReasons(array $termAverages): array
    {
        $reasons = [];
        $current = (int) end($termAverages);
        if ($current < self::RISK_BELOW) {
            $reasons[] = 'Average '.$current.'% is below '.self::RISK_BELOW.'%';
        }
        if (count($termAverages) >= 2) {
            $drop = (int) $termAverages[count($termAverages) - 2] - $current;
            if ($drop >= self::DECLINE_POINTS) {
                $reasons[] = 'Down '.$drop.' points since the previous recorded term';
            }
        }

        return $reasons;
    }

    /**
     * @param  array<int, array<string, mixed>>  $classes
     * @return array<int, array{tone: string, text: string}>
     */
    private function insights(array $classes, int $atRisk, int $change, string $firstTerm): array
    {
        $insights = [];
        if ($firstTerm !== '') {
            $points = abs($change).' '.(abs($change) === 1 ? 'point' : 'points');
            $insights[] = ['tone' => $change >= 0 ? 'good' : 'low', 'text' => 'Overall average is '.($change >= 0 ? 'up ' : 'down ').$points.' since '.$firstTerm.'.'];
        }
        $insights[] = $atRisk === 0
            ? ['tone' => 'good', 'text' => 'No learner currently meets the review criteria.']
            : ['tone' => 'mid', 'text' => $atRisk.' '.($atRisk === 1 ? 'learner meets' : 'learners meet').' the review criteria.'];

        $classes = array_values(array_filter($classes, fn (array $class): bool => $class['average'] !== null));
        if ($classes !== []) {
            $byAverage = $classes;
            usort($byAverage, fn (array $a, array $b): int => $b['average'] <=> $a['average']);
            $best = $byAverage[0];
            $insights[] = ['tone' => 'good', 'text' => 'Highest class average: '.$best['subject'].' ('.$best['name'].') at '.$best['average'].'%.'];

            $byGap = $classes;
            usort($byGap, fn (array $a, array $b): int => ($b['target'] - $b['average']) <=> ($a['target'] - $a['average']));
            $furthest = $byGap[0];
            if ($furthest['average'] < $furthest['target']) {
                $insights[] = ['tone' => $furthest['tone'], 'text' => $furthest['subject'].' ('.$furthest['name'].') is '.($furthest['target'] - $furthest['average']).' points below its '.$furthest['target'].'% target.'];
            }
        }

        return $insights;
    }

    public function tone(?int $average, int $target): string
    {
        if ($average === null) {
            return 'none';
        }

        return $average >= $target ? 'good' : ($target - $average <= self::NEAR_TARGET ? 'mid' : 'low');
    }

    /**
     * The mean of the given marks, or null when there are none: no marks is "no average", never 0%.
     *
     * @param  array<int, int>  $values
     */
    private function mean(array $values): ?int
    {
        return $values === [] ? null : (int) round(array_sum($values) / count($values));
    }
}
