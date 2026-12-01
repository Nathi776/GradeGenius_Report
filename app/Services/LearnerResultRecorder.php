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

            if ($result === null) {
                $result = $subject->assessmentResults()->create($attributes + [
                    'kind' => $data['kind'],
                    'title' => $title,
                    'term' => $data['term'],
                    'academic_year' => $academicYear,
                ]);
            } else {
                $result->update($attributes);
            }

            if (! empty($data['topic']) && isset($data['mastery'])) {
                $subject->topicMasteries()->updateOrCreate(['topic' => $data['topic']], ['mastery' => $data['mastery']]);
            }

            $attempted = (int) ($data['questions_attempted'] ?? 0);
            if ($attempted > 0) {
                $subject->questions_attempted += $attempted;
                $subject->questions_correct += min((int) ($data['questions_correct'] ?? 0), $attempted);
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
            $scores = $subject->assessmentResults()
                ->where('term', $term)
                ->where('academic_year', $subject->academic_year)
                ->get(['score', 'weight']);
            $averages[] = AssessmentMark::weightedAverage($scores->map(fn ($result): array => ['score' => $result->score, 'weight' => $result->weight ?? 1]));
        }

        return $averages;
    }
}
