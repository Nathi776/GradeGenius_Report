<?php

namespace Tests\Unit;

use App\Support\AssessmentMark;
use PHPUnit\Framework\TestCase;

class AssessmentMarkTest extends TestCase
{
    public function test_a_mark_out_of_a_total_becomes_a_percentage(): void
    {
        $this->assertSame(72, AssessmentMark::percentage(18, 25));
        $this->assertSame(100, AssessmentMark::percentage(5, 5));
        $this->assertSame(0, AssessmentMark::percentage(0, 40));
        $this->assertSame(67, AssessmentMark::percentage(2, 3));
    }

    public function test_assessments_with_different_totals_are_compared_as_percentages(): void
    {
        $this->assertSame(
            AssessmentMark::percentage(45, 60),
            AssessmentMark::percentage(15, 20),
        );
    }

    public function test_a_fraction_is_read_from_a_spreadsheet_cell(): void
    {
        $this->assertSame(['raw' => 18, 'max' => 25], AssessmentMark::parseFraction('18/25'));
        $this->assertSame(['raw' => 18, 'max' => 25], AssessmentMark::parseFraction(' 18 / 25 '));
    }

    public function test_anything_that_is_not_a_fraction_is_left_alone(): void
    {
        $this->assertNull(AssessmentMark::parseFraction('72'));
        $this->assertNull(AssessmentMark::parseFraction('18/'));
        $this->assertNull(AssessmentMark::parseFraction('a/b'));
        $this->assertNull(AssessmentMark::parseFraction('-3/10'));
    }

    public function test_the_weighted_average_counts_each_mark_in_proportion_to_its_weight(): void
    {
        $marks = [
            ['score' => 80, 'weight' => 1],
            ['score' => 60, 'weight' => 3],
        ];

        $this->assertSame(65, AssessmentMark::weightedAverage($marks));
    }

    public function test_equal_weights_give_the_plain_average(): void
    {
        $marks = [
            ['score' => 50, 'weight' => 1],
            ['score' => 71, 'weight' => 1],
        ];

        $this->assertSame(61, AssessmentMark::weightedAverage($marks));
    }

    public function test_no_marks_give_no_average(): void
    {
        $this->assertNull(AssessmentMark::weightedAverage([]));
    }
}
