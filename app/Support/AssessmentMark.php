<?php

namespace App\Support;

/**
 * A mark as marked: "18 out of 25" becomes 72%. Assessments with different totals are only ever compared as
 * percentages, and a term average weights each assessment by the weight its teacher entered (default 1, so equal).
 */
final class AssessmentMark
{
    public static function percentage(int $raw, int $max): int
    {
        return (int) round($raw / $max * 100);
    }

    /**
     * The term average: each assessment's percentage counts in proportion to the weight its teacher gave it. With
     * every weight equal this is the plain average. No marks means no average (null), never 0.
     *
     * @param  iterable<array{score: int|float, weight: int|float}>  $marks
     */
    public static function weightedAverage(iterable $marks): ?int
    {
        $total = 0.0;
        $weights = 0.0;
        foreach ($marks as $mark) {
            $total += $mark['score'] * $mark['weight'];
            $weights += $mark['weight'];
        }

        return $weights > 0 ? (int) round($total / $weights) : null;
    }

    /**
     * Reads "18/25" (with optional spaces) from a spreadsheet cell.
     *
     * @return array{raw: int, max: int}|null
     */
    public static function parseFraction(string $cell): ?array
    {
        if (preg_match('/^(\d{1,4})\s*\/\s*(\d{1,4})$/', trim($cell), $matches) !== 1) {
            return null;
        }

        return ['raw' => (int) $matches[1], 'max' => (int) $matches[2]];
    }
}
