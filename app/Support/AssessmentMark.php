<?php

namespace App\Support;

/**
 * A mark as marked: "18 out of 25" becomes 72%. Assessments with different totals are only ever compared as
 * percentages, and every assessment still counts equally (no weighting rule has been agreed).
 */
final class AssessmentMark
{
    public static function percentage(int $raw, int $max): int
    {
        return (int) round($raw / $max * 100);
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
