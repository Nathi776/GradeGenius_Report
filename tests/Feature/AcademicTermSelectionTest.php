<?php

namespace Tests\Feature;

use App\Models\LearnerSubject;
use App\Models\User;
use App\Services\StudentReportService;
use App\Support\DemoReportData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicTermSelectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_student_dashboard_and_report_use_the_selected_term_average(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)
            ->get('/student?term=1')
            ->assertOk()
            ->assertSee('Term 2')
            ->assertSee('67%')
            ->assertSee('Quizzes taken')
            ->assertSee('Past papers')
            ->assertSee(route('student.report', ['term' => '1']), false);

        $this->get('/student/report?term=1')
            ->assertOk()
            ->assertSee('Term 2')
            ->assertSee('67%');
    }

    public function test_parent_dashboard_uses_the_selected_child_term_average(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'parent']))
            ->get('/parent?child=nathi&term=0')
            ->assertOk()
            ->assertSee('Term 1')
            ->assertSee('63%')
            ->assertSee('Recorded learning activity')
            ->assertSee('Subjects at goal');
    }

    public function test_parent_report_uses_the_selected_term(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'parent']))
            ->get('/parent/report/nathi?term=1')
            ->assertOk()
            ->assertSee('Term 2')
            ->assertSee('67%');
    }

    public function test_teacher_class_report_displays_all_terms_in_marksheet(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'teacher']))
            ->get('/teacher/reports')
            ->assertOk()
            ->assertSee('Class Performance Report')
            ->assertSee('Term 1')
            ->assertSee('Term 2')
            ->assertSee('Term 3')
            ->assertSee('Term 4');
    }

    public function test_administrator_school_average_uses_the_selected_term(): void
    {
        $administrator = User::factory()->create(['role' => 'administrator']);
        LearnerSubject::factory()->create(['name' => 'Mathematics', 'term_averages' => [60, 70, null, null]]);
        LearnerSubject::factory()->create(['name' => 'English', 'term_averages' => [80, 82, null, null]]);

        $this->actingAs($administrator)
            ->get('/administrator?term=1')
            ->assertOk()
            ->assertSee('Term 2')
            ->assertSee('76%');
    }

    public function test_unknown_term_selection_is_rejected(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'student']))
            ->get('/student?term=9')
            ->assertNotFound();
    }

    public function test_student_report_service_preserves_all_terms_and_selects_a_term(): void
    {
        $reports = app(StudentReportService::class);
        $raw = DemoReportData::forStudent();
        $allTerms = $reports->build($raw);
        $termTwo = $reports->build($raw, 1);

        $this->assertSame(74, $allTerms['overall']['current']);
        $this->assertSame(11, $allTerms['overall']['change']);
        $this->assertTrue($allTerms['all_terms_selected']);
        $this->assertSame('Term 2', $termTwo['overall']['current_term']);
        $this->assertSame(67, $termTwo['overall']['current']);
        $this->assertSame(68, $termTwo['subjects'][0]['current']);
        $this->assertFalse($termTwo['all_terms_selected']);
    }
}
