<?php

namespace App\Services;

use App\Models\AssessmentResult;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\AssessmentMark;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Imports a class's marks from a CSV file. All rows are checked first; nothing is saved unless every row is valid.
 */
final class ClassMarksImporter
{
    public const MAX_ROWS = 500;

    public const HEADERS = ['email', 'type', 'title', 'weight', 'mark', 'term', 'date', 'attempts', 'topic', 'topic_mastery'];

    public const REQUIRED_HEADERS = ['email', 'type', 'title', 'mark', 'term', 'date'];

    public function __construct(private readonly LearnerResultRecorder $recorder) {}

    /**
     * @param  resource  $handle
     * @return array{imported: int, updated: int, errors: list<string>}
     */
    public function import(User $teacher, SchoolClass $schoolClass, $handle): array
    {
        $header = fgetcsv($handle);
        $columns = array_map(fn ($name): string => strtolower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $name))), $header ?: []);

        $missing = array_diff(self::REQUIRED_HEADERS, $columns);
        if ($missing !== []) {
            return ['imported' => 0, 'updated' => 0, 'errors' => ['The first row must include these columns: '.implode(', ', self::REQUIRED_HEADERS).'. Missing: '.implode(', ', $missing).'.']];
        }

        $learners = $schoolClass->learners()->get()->keyBy(fn (User $learner): string => strtolower($learner->email));
        $rows = [];
        $errors = [];
        $seen = [];
        $line = 1;

        while (($cells = fgetcsv($handle)) !== false) {
            $line++;
            if ($cells === [null] || implode('', array_map('trim', $cells)) === '') {
                continue;
            }

            if (count($rows) >= self::MAX_ROWS) {
                $errors[] = 'Too many rows: a file can hold at most '.self::MAX_ROWS.' marks.';
                break;
            }

            $row = array_map(fn ($value): string => trim((string) $value), array_combine($columns, array_pad(array_slice($cells, 0, count($columns)), count($columns), '')));
            $learner = $learners->get(strtolower($row['email']));

            if ($learner === null) {
                $errors[] = "Line {$line}: {$row['email']} is not a learner in this class.";

                continue;
            }

            $fraction = AssessmentMark::parseFraction($row['mark']);
            if ($fraction !== null && ($fraction['max'] < 1 || $fraction['raw'] > $fraction['max'])) {
                $errors[] = "Line {$line}: the mark {$row['mark']} is not valid. The mark cannot be more than the total, and the total must be at least 1.";

                continue;
            }

            $validator = Validator::make([
                'kind' => match (strtolower($row['type'])) {
                    'quiz', 'test' => AssessmentResult::KIND_QUIZ,
                    'past paper', 'past_paper', 'paper' => AssessmentResult::KIND_PAST_PAPER,
                    default => $row['type'],
                },
                'title' => $row['title'],
                'score' => $fraction === null ? $row['mark'] : AssessmentMark::percentage($fraction['raw'], $fraction['max']),
                'term' => $row['term'],
                'taken_on' => $row['date'],
                'attempts' => ($row['attempts'] ?? '') === '' ? null : $row['attempts'],
                'weight' => ($row['weight'] ?? '') === '' ? null : $row['weight'],
                'topic' => ($row['topic'] ?? '') === '' ? null : $row['topic'],
                'mastery' => ($row['topic_mastery'] ?? '') === '' ? null : $row['topic_mastery'],
            ], [
                'kind' => ['required', 'in:'.AssessmentResult::KIND_QUIZ.','.AssessmentResult::KIND_PAST_PAPER],
                'title' => ['required', 'string', 'max:255'],
                'score' => ['required', 'integer', 'between:0,100'],
                'term' => ['required', 'integer', 'between:1,'.count(LearnerReportRepository::TERMS)],
                'taken_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
                'attempts' => ['nullable', 'integer', 'between:1,255'],
                'weight' => ['nullable', 'integer', 'between:1,100'],
                'topic' => ['nullable', 'string', 'max:120', 'required_with:mastery'],
                'mastery' => ['nullable', 'integer', 'between:0,100', 'required_with:topic'],
            ]);

            if ($validator->fails()) {
                $errors[] = "Line {$line}: ".$validator->errors()->first();

                continue;
            }

            $data = $validator->validated();
            if ($fraction !== null) {
                $data['raw_score'] = $fraction['raw'];
                $data['max_score'] = $fraction['max'];
            }
            $identity = $learner->id.'|'.$data['kind'].'|'.$data['term'].'|'.mb_strtolower($data['title']);
            if (isset($seen[$identity])) {
                $errors[] = "Line {$line}: repeats the mark on line {$seen[$identity]} (same learner, type, term and title).";

                continue;
            }
            $seen[$identity] = $line;

            $rows[] = [$learner, $data];
        }

        if ($errors === [] && $rows === []) {
            $errors[] = 'The file has no marks in it.';
        }

        if ($errors !== []) {
            return ['imported' => 0, 'updated' => 0, 'errors' => $errors];
        }

        $updated = 0;
        DB::transaction(function () use ($rows, $teacher, $schoolClass, &$updated): void {
            foreach ($rows as [$learner, $data]) {
                $result = $this->recorder->record($teacher, $learner, $schoolClass, $data);
                $updated += $result->wasRecentlyCreated ? 0 : 1;
            }
        });

        return ['imported' => count($rows), 'updated' => $updated, 'errors' => []];
    }
}
