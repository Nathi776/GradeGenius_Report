<?php

namespace Tests\Feature;

use App\Models\AssessmentResult;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\LearnerResultRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function teacher(array $attributes = []): User
    {
        return User::factory()->create($attributes + ['role' => 'teacher']);
    }

    private function classWithLearner(User $teacher, array $classAttributes = []): array
    {
        $learner = User::factory()->create(['role' => 'student', 'name' => 'Lerato Khumalo']);
        $schoolClass = SchoolClass::factory()->create($classAttributes + ['teacher_id' => $teacher->id, 'subject' => 'Mathematics', 'name' => '10A', 'target' => 70]);
        $schoolClass->learners()->attach($learner->id);

        return [$learner, $schoolClass];
    }

    private function recordMark(User $teacher, User $learner, SchoolClass $schoolClass, int $term, int $score): void
    {
        app(LearnerResultRecorder::class)->record($teacher, $learner, $schoolClass, [
            'kind' => AssessmentResult::KIND_QUIZ,
            'title' => "Term {$term} quiz",
            'score' => $score,
            'term' => $term,
            'taken_on' => now()->toDateString(),
        ]);
    }

    public function test_a_teacher_with_no_classes_sees_sample_data_only_when_the_demo_flag_is_on_and_it_is_labelled(): void
    {
        $this->withoutVite();
        config(['reports.demo_fallback' => true]);

        $this->actingAs($this->teacher(['name' => 'Mrs Naidoo']))->get('/teacher')
            ->assertOk()
            ->assertSee('Welcome back, Mrs Naidoo')
            ->assertSee('Sample data')
            ->assertSee('Your classes');
    }

    public function test_a_teacher_with_no_classes_gets_an_empty_state_not_sample_learners_when_the_flag_is_off(): void
    {
        $this->withoutVite();
        config(['reports.demo_fallback' => false]);

        $this->actingAs($this->teacher())->get('/teacher')
            ->assertOk()
            ->assertSee('You have no classes yet')
            ->assertSee('Create your first class')
            ->assertDontSee('Sample data')
            ->assertDontSee('Your classes');
    }

    public function test_a_class_with_learners_but_no_marks_shows_no_average_instead_of_failing_or_showing_zero(): void
    {
        $this->withoutVite();
        config(['reports.demo_fallback' => false]);
        $teacher = $this->teacher();
        $this->classWithLearner($teacher);

        $this->actingAs($teacher)->get('/teacher')
            ->assertOk()
            ->assertSee('No marks yet')
            ->assertSee('No marks recorded yet')
            ->assertSee('—')
            ->assertDontSee('Below target');
    }

    public function test_the_dashboard_keeps_each_mark_in_its_own_term_and_flags_learners_with_the_reason(): void
    {
        $this->withoutVite();
        config(['reports.demo_fallback' => false]);
        $teacher = $this->teacher();
        [$learner, $schoolClass] = $this->classWithLearner($teacher);
        $this->recordMark($teacher, $learner, $schoolClass, 1, 60);
        $this->recordMark($teacher, $learner, $schoolClass, 3, 40);

        $this->actingAs($teacher)->get('/teacher')
            ->assertOk()
            ->assertSee('Term 1 60 percent')
            ->assertSee('Term 3 40 percent')
            ->assertDontSee('Term 2 40 percent')
            ->assertSee('Lerato Khumalo')
            ->assertSee('Average 40% is below 50%')
            ->assertSee('Down 20 points since the previous recorded term')
            ->assertSee('data-learner-presence=', false)
            ->assertSee('Open class');
    }

    public function test_the_dashboard_no_longer_ships_the_mock_javascript_or_placeholder_actions(): void
    {
        $this->withoutVite();

        $this->actingAs($this->teacher())->get('/teacher')
            ->assertDontSee('educatorData', false)
            ->assertDontSee('Sync Reports')
            ->assertDontSee('Term 4 sample engagement')
            ->assertDontSee('Log Intervention');

        $this->assertFileDoesNotExist(resource_path('js/teacher-dashboard.js'));
    }

    public function test_sidebar_links_only_to_built_pages(): void
    {
        $this->withoutVite();

        $response = $this->actingAs($this->teacher())->get('/teacher');

        $response->assertSee('aria-current="page"', false);
        $response->assertSee('aria-disabled="true"', false);
        $response->assertSee(route('teacher.reports'), false);
        $response->assertDontSee('href="#"', false);
    }

    public function test_the_class_report_shows_the_real_marksheet_and_links_back(): void
    {
        $this->withoutVite();
        config(['reports.demo_fallback' => false]);
        $teacher = $this->teacher();
        [$learner, $schoolClass] = $this->classWithLearner($teacher, ['subject' => 'Physical Sciences', 'name' => '11B', 'grade' => 11]);
        $this->recordMark($teacher, $learner, $schoolClass, 1, 60);
        $this->recordMark($teacher, $learner, $schoolClass, 3, 80);

        $this->actingAs($teacher)->get('/teacher/reports')
            ->assertOk()
            ->assertSee('Teacher workspace')
            ->assertSee('Class Performance Report')
            ->assertSee('Back to teacher dashboard')
            ->assertSee('Physical Sciences · 11B · Grade 11')
            ->assertSee('Lerato Khumalo')
            ->assertSee('60%')
            ->assertSee('80%')
            ->assertSee('+20 pts')
            ->assertDontSee('Thabo M.')
            ->assertDontSee('28 of 32');
    }

    public function test_the_class_report_has_an_empty_state_when_there_is_no_class_and_no_demo_flag(): void
    {
        $this->withoutVite();
        config(['reports.demo_fallback' => false]);

        $this->actingAs($this->teacher())->get('/teacher/reports')
            ->assertOk()
            ->assertSee('There is no class to report on yet')
            ->assertSee('Create your first class');
    }

    public function test_a_teacher_cannot_open_another_teachers_class_by_changing_the_class_number(): void
    {
        $this->withoutVite();
        config(['reports.demo_fallback' => false]);
        $teacher = $this->teacher();
        $this->classWithLearner($teacher, ['name' => '10A']);

        $otherTeacher = $this->teacher();
        $otherLearner = User::factory()->create(['role' => 'student', 'name' => 'Secret Learner']);
        $otherClass = SchoolClass::factory()->create(['teacher_id' => $otherTeacher->id, 'name' => 'Private 9Z']);
        $otherClass->learners()->attach($otherLearner->id);

        $this->actingAs($teacher)->get('/teacher/reports?class='.$otherClass->id)
            ->assertOk()
            ->assertDontSee('Secret Learner')
            ->assertDontSee('Private 9Z')
            ->assertSee('10A');
    }

    public function test_only_verified_teachers_can_open_the_teacher_home(): void
    {
        $this->get('/teacher')->assertRedirectToRoute('login');

        $this->actingAs(User::factory()->unverified()->create(['role' => 'teacher']))
            ->get('/teacher')
            ->assertRedirectToRoute('verification.notice');

        foreach (['student', 'parent', 'administrator'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get('/teacher')
                ->assertForbidden();
        }
    }

    public function test_the_dashboard_route_sends_teachers_to_the_new_home(): void
    {
        $this->actingAs($this->teacher())->get('/dashboard')->assertRedirectToRoute('teacher.home');
    }
}
