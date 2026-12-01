<?php

namespace App\Services;

/**
 * Builds the student report view model from raw per-subject data.
 *
 * One source of truth: every figure on the page (tiles, chart, subject cards, assessment table) is
 * derived here from the same subject list, so the numbers always agree and every subject appears
 * everywhere. Plain arrays in, plain arrays out; no framework dependency, easy to unit test.
 *
 * Raw input, per subject:
 *   name, term_averages[] (one per term; null = no mark recorded that term), target?, questions{attempted,correct},
 *   topics{name => mastery}, past_papers[{title,score,date}], quizzes[{title,score,attempts,date}]
 */
final class StudentReportService
{
    /** Distinct on a dark background; wraps if a learner has more subjects than colours. */
    private const PALETTE = ['#8ee8f4', '#f23d99', '#4ade80', '#c084fc', '#20a9bb', '#ff69bd', '#38bdf8'];

    public function build(array $raw, ?int $termIndex = null): array
    {
        $terms = $raw['terms'];
        $allTermsSelected = $termIndex === null;
        $termIndex ??= count($terms) - 1;
        if (! array_key_exists($termIndex, $terms)) {
            throw new \InvalidArgumentException('The selected academic term does not exist.');
        }
        $defaultTarget = (int) ($raw['target'] ?? 75);

        $subjects = [];
        foreach (array_values($raw['subjects']) as $i => $subject) {
            $subjects[] = $this->subject($subject, $i, $defaultTarget, $termIndex, $allTermsSelected);
        }

        $overall = $this->overall($subjects, $terms, $defaultTarget, $termIndex, $allTermsSelected);

        return [
            'student' => $raw['student'],
            'is_sample' => (bool) ($raw['is_sample'] ?? false),
            'terms' => $terms,
            'selected_term_index' => $termIndex,
            'selected_term' => $terms[$termIndex],
            'all_terms_selected' => $allTermsSelected,
            'overall' => $overall,
            'subjects' => $subjects,
            'focus_key' => $this->focusKey($subjects),
            'chart' => $this->chart($subjects, $overall),
            'assessments' => $this->assessments($subjects),
            'assessment_stats' => $this->assessmentStats($subjects),
        ];
    }

    /** South African CAPS achievement level: 7 = 80-100%, 6 = 70-79%, ... 1 = 0-29%. */
    public static function level(float $score): int
    {
        foreach ([80 => 7, 70 => 6, 60 => 5, 50 => 4, 40 => 3, 30 => 2] as $floor => $level) {
            if ($score >= $floor) {
                return $level;
            }
        }

        return 1;
    }

    public static function tone(float $score): string
    {
        return $score >= 70 ? 'good' : ($score >= 55 ? 'mid' : 'low');
    }

    // ------------------------------------------------------------------ subject
    private function subject(array $s, int $index, int $defaultTarget, int $termIndex, bool $allTermsSelected): array
    {
        $series = array_map(fn ($mark) => $mark === null ? null : (float) $mark, array_values($s['term_averages']));
        $currentIndex = $this->latestRecordedIndex($series, $termIndex);
        $current = (int) round($series[$currentIndex]);
        $comparisonIndex = $this->comparisonIndex($series, $currentIndex, $allTermsSelected);
        $previous = $comparisonIndex === null ? $current : (int) round($series[$comparisonIndex]);
        $target = (int) ($s['target'] ?? $defaultTarget);

        $topics = [];
        foreach ($s['topics'] as $name => $mastery) {
            $topics[] = ['name' => $name, 'mastery' => (int) $mastery, 'tone' => self::tone($mastery)];
        }
        usort($topics, fn ($a, $b) => $b['mastery'] <=> $a['mastery']);

        $strongest = array_slice(array_values(array_filter($topics, fn ($t) => $t['mastery'] >= 70)), 0, 3);
        $attention = array_values(array_filter(array_reverse($topics), fn ($t) => $t['mastery'] < 65));
        $attention = array_slice($attention, 0, 3);

        $papers = array_map(fn ($p) => $p + ['tone' => self::tone($p['score'])], $s['past_papers']);
        $quizScores = array_column($s['quizzes'], 'score');
        $attempted = (int) $s['questions']['attempted'];
        $correct = (int) $s['questions']['correct'];

        return [
            'key' => strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $s['name']), '-')),
            'name' => $s['name'],
            'color' => self::PALETTE[$index % count(self::PALETTE)],
            'series' => array_map(fn ($v) => $v === null ? null : (int) round($v), $series),
            'mark_term_index' => $currentIndex,
            'current' => $current,
            'level' => self::level($current),
            'change' => $current - $previous,
            'has_comparison' => $comparisonIndex !== null,
            'target' => $target,
            'target_status' => $this->targetStatus($current, $target),
            'topics' => $topics,
            'strongest' => $strongest,
            'attention' => $attention,
            'past_papers' => $papers,
            'past_paper_average' => $papers ? (int) round($this->mean(array_column($papers, 'score'))) : null,
            'quizzes' => $s['quizzes'],
            'quiz_stats' => [
                'completed' => count($quizScores),
                'average' => $quizScores ? (int) round($this->mean($quizScores)) : null,
                'highest' => $quizScores ? max($quizScores) : null,
                'lowest' => $quizScores ? min($quizScores) : null,
                'avg_attempts' => $s['quizzes'] ? round($this->mean(array_column($s['quizzes'], 'attempts')), 1) : null,
            ],
            'questions' => [
                'attempted' => $attempted,
                'correct' => $correct,
                'incorrect' => $attempted - $correct,
                'accuracy' => $attempted ? (int) round($correct / $attempted * 100) : null,
                'complete' => $s['question_totals_complete'] ?? true,
            ],
        ];
    }

    private function targetStatus(float $current, int $target): array
    {
        $gap = $target - $current;
        if ($gap <= 0) {
            return ['state' => 'met', 'tone' => 'good', 'label' => 'Goal met', 'detail' => 'Goal met'];
        }
        $pts = (int) ceil($gap);
        $detail = $pts.($pts === 1 ? ' pt' : ' pts').' to go';

        return $gap <= 5
            ? ['state' => 'close', 'tone' => 'mid', 'label' => 'Almost there', 'detail' => $detail]
            : ['state' => 'behind', 'tone' => 'low', 'label' => 'Below goal', 'detail' => $detail];
    }

    // ------------------------------------------------------------------ overall
    private function overall(array $subjects, array $terms, int $target, int $termIndex, bool $allTermsSelected): array
    {
        $current = $this->mean(array_column($subjects, 'current'));
        $termAverages = [];
        foreach (array_keys($terms) as $t) {
            $recorded = array_values(array_filter(array_map(fn ($s) => $s['series'][$t] ?? null, $subjects), fn ($v) => $v !== null));
            $termAverages[] = $recorded === [] ? null : (int) round($this->mean($recorded));
        }
        // Use the rounded figure the learner sees, so "74%" never comes with the wrong "pts to go".
        $status = $this->targetStatus(round($current), $target);

        $currentIndex = $this->latestRecordedIndex($termAverages, $termIndex);
        $overallComparison = $this->comparisonIndex($termAverages, $currentIndex, $allTermsSelected);
        $comparisonIndex = $overallComparison ?? $currentIndex;

        return [
            'current' => (int) round($current),
            'level' => self::level(round($current)),
            'change' => $termAverages[$currentIndex] - $termAverages[$comparisonIndex],
            'has_comparison' => $overallComparison !== null,
            'term_averages' => $termAverages,
            'recorded_term_count' => count(array_filter($termAverages, fn ($v) => $v !== null)),
            'current_term' => $terms[$termIndex],
            'first_term' => $terms[$comparisonIndex],
            'subject_count' => count($subjects),
            'at_target' => count(array_filter($subjects, fn ($s) => $s['target_status']['state'] === 'met')),
            'target' => $target,
            'target_status' => $status,
        ];
    }

    /** The subject furthest below its own target is opened by default. */
    private function focusKey(array $subjects): ?string
    {
        $best = null;
        $bestGap = -INF;
        foreach ($subjects as $s) {
            $gap = $s['target'] - $s['current'];
            if ($gap > $bestGap) {
                $bestGap = $gap;
                $best = $s['key'];
            }
        }

        return $best;
    }

    // ------------------------------------------------------------------- chart
    private function chart(array $subjects, array $overall): array
    {
        $series = [[
            'key' => 'overall', 'name' => 'Overall', 'color' => 'currentColor',
            'points' => $overall['term_averages'], 'area' => true, 'labels' => true,
        ]];
        foreach ($subjects as $s) {
            $series[] = ['key' => $s['key'], 'name' => $s['name'], 'color' => $s['color'], 'points' => $s['series'], 'area' => false, 'labels' => false];
        }

        return ['series' => $series];
    }

    // ------------------------------------------------------------- assessments
    private function assessments(array $subjects): array
    {
        $rows = [];
        foreach ($subjects as $s) {
            foreach ($s['quizzes'] as $q) {
                $rows[] = $this->assessmentRow($s, $q['title'], 'quiz', $q['score'], $q['date']);
            }
            foreach ($s['past_papers'] as $p) {
                $rows[] = $this->assessmentRow($s, $p['title'], 'past_paper', $p['score'], $p['date']);
            }
        }
        usort($rows, fn ($a, $b) => [$b['date'], $a['title']] <=> [$a['date'], $b['title']]);

        return $rows;
    }

    private function assessmentRow(array $subject, string $title, string $type, int $score, string $date): array
    {
        return [
            'title' => $title,
            'type' => $type,
            'type_label' => $type === 'quiz' ? 'Quiz' : 'Past Paper',
            'subject' => $subject['name'],
            'subject_key' => $subject['key'],
            'score' => $score,
            'tone' => self::tone($score),
            'date' => $date,
            'date_label' => date('j M', strtotime($date.' UTC')),
        ];
    }

    /** One definition per metric, computed across all subjects. */
    private function assessmentStats(array $subjects): array
    {
        $scores = [];
        $quizzes = $papers = $attempted = $correct = 0;
        foreach ($subjects as $s) {
            $quizzes += count($s['quizzes']);
            $papers += count($s['past_papers']);
            array_push($scores, ...array_column($s['quizzes'], 'score'), ...array_column($s['past_papers'], 'score'));
            $attempted += $s['questions']['attempted'];
            $correct += $s['questions']['correct'];
        }

        return [
            'quizzes_completed' => $quizzes,
            'past_papers' => $papers,
            'average_score' => $scores ? (int) round($this->mean($scores)) : null,
            'quiz_accuracy' => $attempted ? (int) round($correct / $attempted * 100) : null,
            'questions_answered' => $attempted,
        ];
    }

    /**
     * Index of the latest recorded mark at or before the selected term; if nothing was recorded by then,
     * the earliest later one. Never invents a mark.
     *
     * @param  array<int, int|float|null>  $series
     */
    private function latestRecordedIndex(array $series, int $termIndex): int
    {
        for ($i = min($termIndex, count($series) - 1); $i >= 0; $i--) {
            if ($series[$i] !== null) {
                return $i;
            }
        }
        foreach ($series as $i => $mark) {
            if ($mark !== null) {
                return $i;
            }
        }

        throw new \InvalidArgumentException('A subject needs at least one recorded mark.');
    }

    /**
     * All terms selected: compare with the first recorded term. One term selected: compare with the
     * recorded term before it. Null when there is nothing earlier to compare with.
     *
     * @param  array<int, int|float|null>  $series
     */
    private function comparisonIndex(array $series, int $currentIndex, bool $allTermsSelected): ?int
    {
        $earlier = array_keys(array_filter(array_slice($series, 0, $currentIndex, true), fn ($v) => $v !== null));
        if ($earlier === []) {
            return null;
        }

        return $allTermsSelected ? $earlier[0] : end($earlier);
    }

    private function mean(array $values): float
    {
        return $values ? array_sum($values) / count($values) : 0.0;
    }
}
