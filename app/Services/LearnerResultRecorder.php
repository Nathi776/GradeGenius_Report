<?php

namespace App\Services;

use App\Models\AssessmentResult;
use App\Models\LearnerSubject;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\AssessmentMark;
use Illuminate\Support\Facades\DB;

/**
 * Records one quiz or past-paper mark for a learner and keeps the subject's term averages in step.
 *
 * A mark is identified by learner, subject, academic year, term, kind and title (ignoring case). Recording the same
 * assessment again corrects that mark instead of adding a second one, so a re-uploaded file or a re-entered mark
 * cannot count twice in an average. The returned result says which happened (wasRecentlyCreated).
 */
final class LearnerResultRecorder
{
    /**
     * @param  array{kind: string, title: string, score: int, weight?: int|null, raw_score?: int|null, max_score?: int|null, term: int, taken_on: string, attempts?: int|null, topic?: string|null, mastery?: int|null, questions_attempted?: int|null, questions_correct?: int|null}  $data
     */
    public function record(User $teacher, User $student, SchoolClass $schoolClass, array $data): AssessmentResult
    {
        return DB::transaction(function () use ($teacher, $student, $schoolClass, $data): AssessmentResult {
            $academicYear = $schoolClass->academic_year ?? (int) date('Y');

            $subject = LearnerSubject::query()->firstOrCreate(
                [
                    'student_id' => $student->id,
                    'name' => $schoolClass->subject,
                    'academic_year' => $academicYear,
                ],
                ['target' => $schoolClass->target],
            );

            $title = trim($data['title']);
            $attributes = [
                'recorded_by' => $teacher->id,
                'score' => $data['score'],
                'weight' => $data['weight'] ?? 1,
                'raw_score' => $data['raw_score'] ?? null,
                'max_score' => $data['max_score'] ?? null,
                'attempts' => $data['kind'] === AssessmentResult::KIND_QUIZ ? ($data['attempts'] ?? 1) : null,
                'taken_on' => $data['taken_on'],
            ];
            if (isset($data['weight'])) {
                $attributes['weight'] = (int) $data['weight'];
            }

            $result = $subject->assessmentResults()
                ->where('academic_year', $academicYear)
                ->where('term', $data['term'])
                ->where('kind', $data['kind'])
                ->whereRaw('lower(title) = ?', [mb_strtolower($title)])
                ->first();

            $hasQuestionCounts = isset($data['questions_attempted']) || isset($data['questions_correct']);
            $attempted = isset($data['questions_attempted']) ? (int) $data['questions_attempted'] : null;
            $correct = isset($data['questions_correct'])
                ? min((int) $data['questions_correct'], (int) ($attempted ?? 0))
                : null;
            if ($result === null) {
                $result = $subject->assessmentResults()->create($attributes + [
                    'kind' => $data['kind'],
                    'title' => $title,
                    'term' => $data['term'],
                    'academic_year' => $academicYear,
                    'questions_attempted' => $hasQuestionCounts ? ($attempted ?? 0) : null,
                    'questions_correct' => $hasQuestionCounts ? ($correct ?? 0) : null,
                ]);
                $subject->questions_attempted += $attempted ?? 0;
                $subject->questions_correct += $correct ?? 0;
            } else {
                $hasQuestionSnapshot = $result->questions_attempted !== null && $result->questions_correct !== null;

                if ($hasQuestionSnapshot) {
                    $previousAttempted = $result->questions_attempted;
                    $previousCorrect = $result->questions_correct;
                    $attempted = $attempted ?? $previousAttempted;
                    $correct = $correct ?? min($previousCorrect, $attempted);
                    $attributes['questions_attempted'] = $attempted;
                    $attributes['questions_correct'] = $correct;
                    $subject->questions_attempted += $attempted - $previousAttempted;
                    $subject->questions_correct += $correct - $previousCorrect;
                }

                $result->update($attributes);
            }

            if (! empty($data['topic']) && isset($data['mastery'])) {
                $subject->topicMasteries()->updateOrCreate(['topic' => $data['topic']], ['mastery' => $data['mastery']]);
            }

            $subject->term_averages = $this->recalculatedAverages($subject);
            $subject->save();

            return $result;
        });
    }

    /**
     * @return list<int|null>
     */
    private function recalculatedAverages(LearnerSubject $subject): array
    {
        $averages = [];
        foreach (range(1, count(LearnerReportRepository::TERMS)) as $term) {
            $results = $subject->assessmentResults()
                ->where('term', $term)
                ->where('academic_year', $subject->academic_year)
                ->get(['score', 'weight']);
            $averages[] = AssessmentMark::weightedAverage(
                $results->map(fn (AssessmentResult $result): array => ['score' => $result->score, 'weight' => $result->weight ?? 1]),
            );
        }

        return $averages;
    }
}
