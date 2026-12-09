<?php

namespace Tests\Unit;

use App\Services\AdministratorDashboardService;
use App\Services\TeacherDashboardService;
use PHPUnit\Framework\TestCase;

class AdministratorDashboardServiceTest extends TestCase
{
    private function service(): AdministratorDashboardService
    {
        return new AdministratorDashboardService(new TeacherDashboardService);
    }

    /**
     * @return list<array{learner: int, subject: string, terms: list<int|null>}>
     */
    private function rows(): array
    {
        return [
            ['learner' => 1, 'subject' => 'Mathematics', 'terms' => [60, null, 70, null]],
            ['learner' => 1, 'subject' => 'English', 'terms' => [80, 82, null, null]],
            ['learner' => 2, 'subject' => 'Mathematics', 'terms' => [null, 40, null, null]],
        ];
    }

    public function test_nothing_recorded_gives_no_figures_instead_of_zero(): void
    {
        $result = $this->service()->summarise(2026, 5, [], [], [], null);

        $this->assertFalse($result['has_data']);
        $this->assertNull($result['snapshot']['school_average']);
        $this->assertNull($result['snapshot']['at_or_above_line']);
        $this->assertNull($result['snapshot']['change']);
        $this->assertSame(0, $result['snapshot']['at_risk_count']);
        $this->assertSame(5, $result['snapshot']['total_learners']);
        $this->assertSame([null, null, null, null], $result['trend']['points']);
        $this->assertSame(0.0, $result['levels'][0]['percentage']);
    }

    public function test_trend_keeps_each_mark_in_its_own_term(): void
    {
        $result = $this->service()->summarise(2026, 2, $this->rows(), [], [], null);

        $this->assertSame([70, 61, 70, null], $result['trend']['points']);
    }

    public function test_all_terms_uses_each_subjects_latest_recorded_mark(): void
    {
        $result = $this->service()->summarise(2026, 2, $this->rows(), [], [], null);

        // Latest marks: 70, 82, 40
        $this->assertSame(64, $result['snapshot']['school_average']);
        $this->assertSame(67, $result['snapshot']['at_or_above_line']);
        $this->assertSame('Term 1', $result['snapshot']['comparison_term']);
        $this->assertSame(-6, $result['snapshot']['change']);
    }

    public function test_a_single_term_only_counts_marks_recorded_in_that_term(): void
    {
        $result = $this->service()->summarise(2026, 2, $this->rows(), [], [], 1);

        $this->assertSame(61, $result['snapshot']['school_average']);
        $this->assertSame(2, $result['snapshot']['learners_with_marks']);
        $this->assertSame('Term 2', $result['snapshot']['selected_term']);
        $this->assertSame(-9, $result['snapshot']['change']);
    }

    public function test_the_first_term_has_nothing_to_compare_with(): void
    {
        $result = $this->service()->summarise(2026, 2, $this->rows(), [], [], 0);

        $this->assertNull($result['snapshot']['change']);
        $this->assertNull($result['snapshot']['comparison_term']);
    }

    public function test_review_count_counts_each_learner_once(): void
    {
        $rows = [
            ['learner' => 1, 'subject' => 'Mathematics', 'terms' => [45, null, null, null]],
            ['learner' => 1, 'subject' => 'English', 'terms' => [40, null, null, null]],
            ['learner' => 2, 'subject' => 'Mathematics', 'terms' => [75, null, null, null]],
        ];

        $result = $this->service()->summarise(2026, 2, $rows, [], [], null);

        $this->assertSame(1, $result['snapshot']['at_risk_count']);
    }

    public function test_levels_count_every_recorded_mark_once(): void
    {
        $result = $this->service()->summarise(2026, 2, $this->rows(), [], [], null);

        $counts = array_column($result['levels'], 'count', 'level');
        $this->assertSame(3, array_sum($counts));
        $this->assertSame(1, $counts[7]);
        $this->assertSame(1, $counts[6]);
        $this->assertSame(1, $counts[3]);
    }

    public function test_cohorts_group_by_grade_and_report_enrolled_learners_without_marks(): void
    {
        $classes = [
            ['grade' => 10, 'subject' => 'Mathematics', 'target' => 70],
            ['grade' => 10, 'subject' => 'English', 'target' => 60],
            ['grade' => 11, 'subject' => 'Mathematics', 'target' => null],
        ];

        $result = $this->service()->summarise(2026, 3, $this->rows(), [1 => 10, 2 => 11, 3 => 11], $classes, null);

        $this->assertSame(['Grade 11', 'Grade 10'], array_column($result['cohorts'], 'grade'));
        $grade11 = $result['cohorts'][0];
        $this->assertSame(2, $grade11['learners']);
        $this->assertSame(1, $grade11['with_marks']);
        $this->assertSame(40, $grade11['average']);
        $this->assertNull($grade11['target']);
        $this->assertSame(65, $result['cohorts'][1]['target']);
    }

    public function test_subjects_are_grouped_ignoring_case(): void
    {
        $rows = [
            ['learner' => 1, 'subject' => 'Mathematics', 'terms' => [60, null, null, null]],
            ['learner' => 2, 'subject' => 'mathematics', 'terms' => [80, null, null, null]],
        ];

        $result = $this->service()->summarise(2026, 2, $rows, [], [], null);

        $this->assertCount(1, $result['subjects']);
        $this->assertSame(70, $result['subjects'][0]['average']);
        $this->assertSame(2, $result['subjects'][0]['learners']);
    }

    public function test_an_unknown_term_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->service()->summarise(2026, 0, [], [], [], 7);
    }
}
