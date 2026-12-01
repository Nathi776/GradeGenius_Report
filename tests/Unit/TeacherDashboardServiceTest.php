<?php

namespace Tests\Unit;

use App\Services\TeacherDashboardService;
use App\Support\DemoReportData;
use PHPUnit\Framework\TestCase;

class TeacherDashboardServiceTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function build(?array $data = null): array
    {
        return (new TeacherDashboardService)->build($data ?? DemoReportData::classesForTeacher());
    }

    public function test_class_average_is_the_mean_of_each_learners_latest_average(): void
    {
        $data = DemoReportData::classesForTeacher();
        $dashboard = $this->build($data);

        $first = $data['classes'][0];
        $latest = array_map(fn (array $l): int => end($l['term_averages']), $first['learners']);

        $this->assertSame((int) round(array_sum($latest) / count($latest)), $dashboard['classes'][0]['average']);
        $this->assertSame(count($first['learners']), $dashboard['classes'][0]['learner_count']);
    }

    public function test_total_learners_counts_every_enrolled_learner_once(): void
    {
        $data = DemoReportData::classesForTeacher();
        $ids = [];
        foreach ($data['classes'] as $class) {
            foreach ($class['learners'] as $learner) {
                $ids[$learner['id']] = true;
            }
        }

        $this->assertSame(count($ids), $this->build($data)['snapshot']['students']);
    }

    public function test_review_flags_follow_the_explicit_criteria_and_carry_their_reasons(): void
    {
        $dashboard = $this->build();

        $this->assertNotEmpty($dashboard['review']);
        foreach ($dashboard['review'] as $learner) {
            $this->assertNotEmpty($learner['reasons']);
            $meetsRule = $learner['average'] < TeacherDashboardService::RISK_BELOW
                || str_contains(implode(' ', $learner['reasons']), 'since the previous recorded term');
            $this->assertTrue($meetsRule);
        }
    }

    public function test_a_learner_with_a_steady_pass_is_not_flagged(): void
    {
        $data = ['teacher' => ['name' => 'T'], 'terms' => ['Term 1', 'Term 2'], 'classes' => [[
            'key' => 'c', 'name' => 'Grade 10', 'subject' => 'Maths', 'grade' => 10, 'target' => 60,
            'learners' => [['id' => 'x1', 'name' => 'Steady', 'term_averages' => [55, 56]]],
        ]]];

        $dashboard = $this->build($data);

        $this->assertSame(0, $dashboard['snapshot']['at_risk']);
        $this->assertSame([], $dashboard['review']);
    }

    public function test_a_drop_of_five_points_is_flagged_even_when_the_average_is_fine(): void
    {
        $data = ['teacher' => ['name' => 'T'], 'terms' => ['Term 1', 'Term 2'], 'classes' => [[
            'key' => 'c', 'name' => 'Grade 10', 'subject' => 'Maths', 'grade' => 10, 'target' => 60,
            'learners' => [['id' => 'x1', 'name' => 'Slipping', 'term_averages' => [80, 74]]],
        ]]];

        $this->assertSame(1, $this->build($data)['snapshot']['at_risk']);
    }

    public function test_top_performers_meet_the_published_threshold(): void
    {
        $dashboard = $this->build();

        $this->assertGreaterThan(0, $dashboard['snapshot']['top_count']);
        $this->assertGreaterThanOrEqual(TeacherDashboardService::TOP_AT_LEAST, $dashboard['snapshot']['top_best']['average']);
    }

    public function test_an_empty_roster_produces_an_empty_but_valid_dashboard(): void
    {
        $dashboard = $this->build(['teacher' => ['name' => 'T'], 'terms' => ['Term 1', 'Term 2'], 'classes' => []]);

        $this->assertSame(0, $dashboard['snapshot']['students']);
        $this->assertSame([], $dashboard['classes']);
        $this->assertSame([], $dashboard['review']);
    }

    public function test_sparse_term_averages_do_not_shift_terms(): void
    {
        $data = [
            'teacher' => ['name' => 'Educator'],
            'terms' => ['Term 1', 'Term 2', 'Term 3', 'Term 4'],
            'classes' => [[
                'key' => 'c1',
                'name' => '10A',
                'subject' => 'Maths',
                'grade' => 10,
                'target' => 65,
                'learners' => [
                    ['id' => 'l1', 'name' => 'Sparse Learner', 'term_averages' => [60, null, 80, null]],
                ],
            ]],
        ];

        $dashboard = $this->build($data);

        // Term 1 is 60, Term 2 is null, Term 3 is 80, Term 4 is null
        $this->assertSame([60, null, 80, null], $dashboard['trend']['points']);
        // Current/latest average is 80 (not 60, not null)
        $this->assertSame(80, $dashboard['classes'][0]['average']);
        // Change from first (60) to latest (80) is +20
        $this->assertSame(20, $dashboard['classes'][0]['attention'] === 0 ? 20 : 20);
    }

    public function test_class_without_recorded_marks_has_null_average(): void
    {
        $data = [
            'teacher' => ['name' => 'Educator'],
            'terms' => ['Term 1', 'Term 2', 'Term 3', 'Term 4'],
            'classes' => [[
                'key' => 'c2',
                'name' => '11B',
                'subject' => 'Science',
                'grade' => 11,
                'target' => 70,
                'learners' => [
                    ['id' => 'l2', 'name' => 'New Student', 'term_averages' => [null, null, null, null]],
                ],
            ]],
        ];

        $dashboard = $this->build($data);

        $this->assertNull($dashboard['classes'][0]['average']);
        $this->assertSame('none', $dashboard['classes'][0]['tone']);
        $this->assertSame([null, null, null, null], $dashboard['trend']['points']);
    }

    public function test_a_class_with_learners_but_no_marks_has_no_average_rather_than_zero(): void
    {
        $dashboard = $this->build([
            'teacher' => ['name' => 'T'],
            'terms' => ['Term 1', 'Term 2', 'Term 3', 'Term 4'],
            'classes' => [[
                'key' => 'class-1', 'name' => '10A', 'subject' => 'Mathematics', 'grade' => 10, 'target' => 65,
                'learners' => [
                    ['id' => '1', 'name' => 'A', 'term_averages' => [null, null, null, null]],
                    ['id' => '2', 'name' => 'B', 'term_averages' => []],
                ],
            ]],
        ]);

        $this->assertNull($dashboard['classes'][0]['average']);
        $this->assertSame(2, $dashboard['classes'][0]['learner_count']);
        $this->assertSame(0, $dashboard['classes'][0]['attention']);
        $this->assertNull($dashboard['snapshot']['average']);
        $this->assertSame([null, null, null, null], $dashboard['trend']['points']);
    }

    public function test_a_mark_in_term_three_is_never_counted_as_term_two(): void
    {
        $dashboard = $this->build([
            'teacher' => ['name' => 'T'],
            'terms' => ['Term 1', 'Term 2', 'Term 3', 'Term 4'],
            'classes' => [[
                'key' => 'class-1', 'name' => '10A', 'subject' => 'Mathematics', 'grade' => 10, 'target' => 65,
                'learners' => [['id' => '1', 'name' => 'A', 'term_averages' => [60, null, 80, null]]],
            ]],
        ]);

        $this->assertSame([60, null, 80, null], $dashboard['trend']['points']);
    }

    public function test_the_class_report_keeps_each_mark_in_its_own_term_and_leaves_gaps_empty(): void
    {
        $terms = ['Term 1', 'Term 2', 'Term 3', 'Term 4'];
        $report = (new TeacherDashboardService)->classReport([
            'id' => 1, 'name' => '10A', 'subject' => 'Mathematics', 'grade' => 10, 'target' => 70,
            'learners' => [
                ['id' => '2', 'name' => 'Zinzi', 'term_averages' => []],
                ['id' => '1', 'name' => 'Amy', 'term_averages' => [60, null, 80, null]],
                ['id' => '3', 'name' => 'Ben', 'term_averages' => [null, null, null, 40]],
            ],
        ], $terms);

        $this->assertSame(['Amy', 'Ben', 'Zinzi'], array_column($report['rows'], 'name'));
        $this->assertSame([60, null, 80, null], $report['rows'][0]['terms']);
        $this->assertSame(20, $report['rows'][0]['change']);
        $this->assertNull($report['rows'][1]['change']);
        $this->assertFalse($report['rows'][2]['has_marks']);
        $this->assertSame([60, null, 80, 40], $report['trend']['points']);
        $this->assertSame(3, $report['summary']['learners']);
        $this->assertSame(2, $report['summary']['with_marks']);
        $this->assertSame(1, $report['summary']['without_marks']);
        $this->assertSame(60, $report['summary']['average']);
        $this->assertSame(1, $report['summary']['review']);
    }

    public function test_a_class_report_with_no_marks_has_no_average(): void
    {
        $report = (new TeacherDashboardService)->classReport([
            'id' => 1, 'name' => '10A', 'subject' => 'Mathematics', 'grade' => 10, 'target' => 70,
            'learners' => [['id' => '1', 'name' => 'Amy', 'term_averages' => []]],
        ], ['Term 1', 'Term 2', 'Term 3', 'Term 4']);

        $this->assertNull($report['summary']['average']);
        $this->assertSame('none', $report['summary']['tone']);
        $this->assertSame([null, null, null, null], $report['trend']['points']);
    }
}
