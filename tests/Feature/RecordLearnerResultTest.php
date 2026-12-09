<?php

namespace Tests\Feature;

use App\Models\AssessmentResult;
use App\Models\LearnerSubject;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\LearnerReportRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecordLearnerResultTest extends TestCase
{
    use RefreshDatabase;

    private function classWithLearner(): array
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $schoolClass = SchoolClass::factory()->create(['teacher_id' => $teacher->id, 'subject' => 'Mathematics', 'target' => 70]);
        $schoolClass->learners()->attach($student->id);

        return [$teacher, $student, $schoolClass];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'kind' => 'quiz',
            'title' => 'Algebra Quiz',
            'score' => 80,
            'term' => 3,
            'taken_on' => now()->toDateString(),
            'attempts' => 2,
        ], $overrides);
    }

    public function test_teacher_records_a_mark_and_term_averages_update(): void
    {
        [$teacher, $student, $schoolClass] = $this->classWithLearner();
        $url = "/teacher/classes/{$schoolClass->id}/learners/{$student->id}/results";

        $this->actingAs($teacher)->post($url, $this->payload(['score' => 80]))->assertSessionHasNoErrors();
        $this->actingAs($teacher)->post($url, $this->payload(['score' => 60, 'title' => 'Second Quiz']))->assertSessionHasNoErrors();

        $subject = LearnerSubject::firstOrFail();
        $this->assertSame('Mathematics', $subject->name);
        $this->assertSame(70, $subject->target);
        $this->assertSame([null, null, 70, null], $subject->term_averages);
        $this->assertSame(2, AssessmentResult::count());
        $this->assertSame($teacher->id, AssessmentResult::first()->recorded_by);
        $this->assertSame(1, AssessmentResult::first()->weight);
    }

    public function test_assessments_without_question_counts_keep_their_per_assessment_totals_unknown(): void
    {
        [$teacher, $student, $schoolClass] = $this->classWithLearner();

        $this->actingAs($teacher)->post(
            "/teacher/classes/{$schoolClass->id}/learners/{$student->id}/results",
            $this->payload(),
        )->assertSessionHasNoErrors();

        $this->assertDatabaseHas('assessment_results', [
            'questions_attempted' => null,
            'questions_correct' => null,
        ]);
        $this->assertSame(0, LearnerSubject::firstOrFail()->questions_attempted);
        $this->assertSame(0, LearnerSubject::firstOrFail()->questions_correct);
    }

    public function test_topic_and_question_totals_are_recorded(): void
    {
        [$teacher, $student, $schoolClass] = $this->classWithLearner();

        $this->actingAs($teacher)->post("/teacher/classes/{$schoolClass->id}/learners/{$student->id}/results", $this->payload([
            'topic' => 'Probability',
            'mastery' => 45,
            'questions_attempted' => 20,
            'questions_correct' => 12,
        ]))->assertSessionHasNoErrors();

        $subject = LearnerSubject::firstOrFail();
        $this->assertSame(45, $subject->topicMasteries()->where('topic', 'Probability')->value('mastery'));
        $this->assertSame(20, $subject->questions_attempted);
        $this->assertSame(12, $subject->questions_correct);
    }

    public function test_correcting_an_assessment_replaces_its_question_count_contribution(): void
    {
        [$teacher, $student, $schoolClass] = $this->classWithLearner();
        $url = "/teacher/classes/{$schoolClass->id}/learners/{$student->id}/results";

        $this->actingAs($teacher)->post($url, $this->payload([
            'questions_attempted' => 20,
            'questions_correct' => 12,
        ]))->assertSessionHasNoErrors();
        $this->actingAs($teacher)->post($url, $this->payload([
            'questions_attempted' => 5,
            'questions_correct' => 3,
        ]))->assertSessionHasNoErrors();

        $this->assertSame(5, LearnerSubject::firstOrFail()->questions_attempted);
        $this->assertSame(3, LearnerSubject::firstOrFail()->questions_correct);
        $this->assertDatabaseHas('assessment_results', [
            'questions_attempted' => 5,
            'questions_correct' => 3,
        ]);
    }

    public function test_reducing_attempted_questions_clamps_the_retained_correct_count(): void
    {
        [$teacher, $student, $schoolClass] = $this->classWithLearner();
        $url = "/teacher/classes/{$schoolClass->id}/learners/{$student->id}/results";

        $this->actingAs($teacher)->post($url, $this->payload([
            'questions_attempted' => 20,
            'questions_correct' => 12,
        ]))->assertSessionHasNoErrors();
        $this->actingAs($teacher)->post($url, $this->payload([
            'questions_attempted' => 5,
        ]))->assertSessionHasNoErrors();

        $this->assertSame(5, LearnerSubject::firstOrFail()->questions_attempted);
        $this->assertSame(5, LearnerSubject::firstOrFail()->questions_correct);
        $this->assertDatabaseHas('assessment_results', [
            'questions_attempted' => 5,
            'questions_correct' => 5,
        ]);
    }

    public function test_correcting_a_legacy_assessment_without_a_question_snapshot_does_not_double_count(): void
    {
        [$teacher, $student, $schoolClass] = $this->classWithLearner();
        $url = "/teacher/classes/{$schoolClass->id}/learners/{$student->id}/results";

        $this->actingAs($teacher)->post($url, $this->payload([
            'questions_attempted' => 20,
            'questions_correct' => 12,
        ]))->assertSessionHasNoErrors();

        $result = AssessmentResult::firstOrFail();
        $result->update(['questions_attempted' => null, 'questions_correct' => null]);

        $this->actingAs($teacher)->post($url, $this->payload([
            'score' => 70,
            'questions_attempted' => 5,
            'questions_correct' => 3,
        ]))->assertSessionHasNoErrors();

        $this->assertSame(20, LearnerSubject::firstOrFail()->questions_attempted);
        $this->assertSame(12, LearnerSubject::firstOrFail()->questions_correct);
        $this->assertNull($result->fresh()->questions_attempted);
        $this->assertNull($result->fresh()->questions_correct);
    }

    public function test_invalid_marks_are_rejected(): void
    {
        [$teacher, $student, $schoolClass] = $this->classWithLearner();
        $url = "/teacher/classes/{$schoolClass->id}/learners/{$student->id}/results";

        $this->actingAs($teacher)->post($url, $this->payload(['score' => 140, 'term' => 9, 'taken_on' => now()->addDay()->toDateString()]))
            ->assertSessionHasErrors(['score', 'term', 'taken_on']);
        $this->actingAs($teacher)->post($url, $this->payload(['topic' => 'Probability']))->assertSessionHasErrors('mastery');
        $this->actingAs($teacher)->post($url, $this->payload(['questions_attempted' => 5, 'questions_correct' => 9]))->assertSessionHasErrors('questions_correct');
        $this->assertSame(0, AssessmentResult::count());
    }

    public function test_teacher_cannot_record_marks_for_another_teachers_class_or_a_learner_outside_the_class(): void
    {
        [, $student, $schoolClass] = $this->classWithLearner();
        $other = User::factory()->create(['role' => 'teacher']);
        [$owner] = [$schoolClass->teacher];
        $outsider = User::factory()->create(['role' => 'student']);

        $this->actingAs($other)->post("/teacher/classes/{$schoolClass->id}/learners/{$student->id}/results", $this->payload())->assertNotFound();
        $this->actingAs($owner)->post("/teacher/classes/{$schoolClass->id}/learners/{$outsider->id}/results", $this->payload())->assertNotFound();
        $this->assertSame(0, AssessmentResult::count());
    }

    public function test_the_record_form_renders_for_the_class_owner(): void
    {
        [$teacher, $student, $schoolClass] = $this->classWithLearner();

        $this->actingAs($teacher)->get("/teacher/classes/{$schoolClass->id}/learners/{$student->id}/results/create")
            ->assertOk()
            ->assertSee('Record a mark for '.$student->name);
    }

    public function test_assessments_across_multiple_academic_years_are_isolated(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);

        $class2025 = SchoolClass::factory()->create([
            'teacher_id' => $teacher->id,
            'subject' => 'Mathematics',
            'academic_year' => 2025,
            'target' => 70,
        ]);
        $class2025->learners()->attach($student->id);

        $class2026 = SchoolClass::factory()->create([
            'teacher_id' => $teacher->id,
            'subject' => 'Mathematics',
            'academic_year' => 2026,
            'target' => 75,
        ]);
        $class2026->learners()->attach($student->id);

        // Record Term 1 mark for 2025
        $this->actingAs($teacher)->post("/teacher/classes/{$class2025->id}/learners/{$student->id}/results", $this->payload([
            'score' => 50,
            'term' => 1,
            'title' => '2025 Term 1 Test',
            'taken_on' => '2025-03-15',
        ]))->assertSessionHasNoErrors();

        // Record Term 1 mark for 2026
        $this->actingAs($teacher)->post("/teacher/classes/{$class2026->id}/learners/{$student->id}/results", $this->payload([
            'score' => 90,
            'term' => 1,
            'title' => '2026 Term 1 Test',
            'taken_on' => '2026-03-15',
        ]))->assertSessionHasNoErrors();

        // Verify two distinct subjects exist for the student
        $subjects = LearnerSubject::where('student_id', $student->id)->where('name', 'Mathematics')->get();
        $this->assertCount(2, $subjects);

        $subject2025 = $subjects->firstWhere('academic_year', 2025);
        $subject2026 = $subjects->firstWhere('academic_year', 2026);

        $this->assertNotNull($subject2025);
        $this->assertNotNull($subject2026);

        // Crucial: 2025 Term 1 is 50%, NOT merged with 2026
        $this->assertSame([50, null, null, null], $subject2025->term_averages);
        // Crucial: 2026 Term 1 is 90%, NOT merged with 2025
        $this->assertSame([90, null, null, null], $subject2026->term_averages);

        $repo = app(LearnerReportRepository::class);
        $report2025 = $repo->forStudent($student, 2025);
        $report2026 = $repo->forStudent($student, 2026);

        $this->assertSame(2025, $report2025['student']['academic_year']);
        $this->assertSame(2026, $report2026['student']['academic_year']);

        $math2025 = collect($report2025['subjects'])->firstWhere('name', 'Mathematics');
        $math2026 = collect($report2026['subjects'])->firstWhere('name', 'Mathematics');

        $this->assertSame([50, null, null, null], $math2025['term_averages']);
        $this->assertSame([90, null, null, null], $math2026['term_averages']);
    }

    public function test_recording_the_same_assessment_again_corrects_the_mark_instead_of_adding_a_second(): void
    {
        [$teacher, $student, $schoolClass] = $this->classWithLearner();

        $this->actingAs($teacher)->post("/teacher/classes/{$schoolClass->id}/learners/{$student->id}/results", $this->payload(['score' => 40]))
            ->assertSessionHasNoErrors();
        $this->actingAs($teacher)->post("/teacher/classes/{$schoolClass->id}/learners/{$student->id}/results", $this->payload(['score' => 70, 'title' => '  algebra quiz ', 'weight' => 2]))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', fn (string $status): bool => str_starts_with($status, 'Updated the existing mark'));

        $this->assertSame(1, AssessmentResult::count());
        $this->assertSame(70, AssessmentResult::first()->score);
        $this->assertSame(2, AssessmentResult::first()->weight);
        $this->assertSame([null, null, 70, null], LearnerSubject::first()->term_averages);
    }

    public function test_the_same_title_in_a_different_term_is_a_different_assessment(): void
    {
        [$teacher, $student, $schoolClass] = $this->classWithLearner();

        $this->actingAs($teacher)->post("/teacher/classes/{$schoolClass->id}/learners/{$student->id}/results", $this->payload(['term' => 2]));
        $this->actingAs($teacher)->post("/teacher/classes/{$schoolClass->id}/learners/{$student->id}/results", $this->payload(['term' => 3]));

        $this->assertSame(2, AssessmentResult::count());
    }

    public function test_term_averages_keep_each_mark_in_its_own_term_slot_when_a_term_has_no_marks(): void
    {
        [$teacher, $student, $schoolClass] = $this->classWithLearner();

        $this->actingAs($teacher)->post("/teacher/classes/{$schoolClass->id}/learners/{$student->id}/results", $this->payload(['term' => 1, 'score' => 60, 'title' => 'T1 Quiz']));
        $this->actingAs($teacher)->post("/teacher/classes/{$schoolClass->id}/learners/{$student->id}/results", $this->payload(['term' => 3, 'score' => 80, 'title' => 'T3 Quiz']));

        $this->assertSame([60, null, 80, null], app(LearnerReportRepository::class)->termAveragesFor($student, 'Mathematics'));
    }

    public function test_a_mark_out_of_a_total_is_stored_as_marked_and_reported_as_a_percentage(): void
    {
        [$teacher, $student, $schoolClass] = $this->classWithLearner();
        $url = "/teacher/classes/{$schoolClass->id}/learners/{$student->id}/results";
        $payload = $this->payload(['raw_score' => 18, 'max_score' => 25]);
        unset($payload['score']);

        $this->actingAs($teacher)->post($url, $payload)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('assessment_results', ['score' => 72, 'raw_score' => 18, 'max_score' => 25]);
    }

    public function test_a_mark_cannot_be_more_than_the_total(): void
    {
        [$teacher, $student, $schoolClass] = $this->classWithLearner();
        $url = "/teacher/classes/{$schoolClass->id}/learners/{$student->id}/results";
        $payload = $this->payload(['raw_score' => 30, 'max_score' => 25]);
        unset($payload['score']);

        $this->actingAs($teacher)->post($url, $payload)->assertSessionHasErrors('raw_score');

        $this->assertDatabaseCount('assessment_results', 0);
    }

    public function test_a_total_is_required_with_a_mark(): void
    {
        [$teacher, $student, $schoolClass] = $this->classWithLearner();
        $url = "/teacher/classes/{$schoolClass->id}/learners/{$student->id}/results";
        $payload = $this->payload(['raw_score' => 18]);
        unset($payload['score']);

        $this->actingAs($teacher)->post($url, $payload)->assertSessionHasErrors('max_score');
    }

    public function test_term_average_follows_the_weights_the_teacher_entered(): void
    {
        [$teacher, $student, $schoolClass] = $this->classWithLearner();
        $url = "/teacher/classes/{$schoolClass->id}/learners/{$student->id}/results";

        $this->actingAs($teacher)->post($url, $this->payload(['title' => 'Class Test', 'score' => 80, 'weight' => 1]))->assertSessionHasNoErrors();
        $this->actingAs($teacher)->post($url, $this->payload(['title' => 'Exam', 'score' => 60, 'weight' => 3]))->assertSessionHasNoErrors();

        $this->assertSame([null, null, 65, null], LearnerSubject::first()->term_averages);
        $this->assertDatabaseHas('assessment_results', ['title' => 'Exam', 'weight' => 3]);
    }

    public function test_assessments_without_a_weight_count_equally(): void
    {
        [$teacher, $student, $schoolClass] = $this->classWithLearner();
        $url = "/teacher/classes/{$schoolClass->id}/learners/{$student->id}/results";

        $this->actingAs($teacher)->post($url, $this->payload(['title' => 'First', 'score' => 80]))->assertSessionHasNoErrors();
        $this->actingAs($teacher)->post($url, $this->payload(['title' => 'Second', 'score' => 60]))->assertSessionHasNoErrors();

        $this->assertSame(70, LearnerSubject::first()->term_averages[2]);
        $this->assertDatabaseMissing('assessment_results', ['weight' => 0]);
    }

    public function test_changing_a_weight_recalculates_the_term_average(): void
    {
        [$teacher, $student, $schoolClass] = $this->classWithLearner();
        $url = "/teacher/classes/{$schoolClass->id}/learners/{$student->id}/results";

        $this->actingAs($teacher)->post($url, $this->payload(['title' => 'Class Test', 'score' => 80]));
        $this->actingAs($teacher)->post($url, $this->payload(['title' => 'Exam', 'score' => 60]));
        $this->actingAs($teacher)->post($url, $this->payload(['title' => 'Exam', 'score' => 60, 'weight' => 3]));

        $this->assertDatabaseCount('assessment_results', 2);
        $this->assertSame(65, LearnerSubject::first()->term_averages[2]);
    }

    public function test_a_weight_must_be_a_whole_number_from_1_to_100(): void
    {
        [$teacher, $student, $schoolClass] = $this->classWithLearner();
        $url = "/teacher/classes/{$schoolClass->id}/learners/{$student->id}/results";

        $this->actingAs($teacher)->post($url, $this->payload(['weight' => 0]))->assertSessionHasErrors('weight');
        $this->actingAs($teacher)->post($url, $this->payload(['weight' => 101]))->assertSessionHasErrors('weight');
        $this->assertDatabaseCount('assessment_results', 0);
    }
}
