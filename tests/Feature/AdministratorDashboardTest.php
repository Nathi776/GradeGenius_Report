<?php

namespace Tests\Feature;

use App\Models\LearnerSubject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdministratorDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_says_so_when_no_results_are_recorded(): void
    {
        $administrator = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($administrator)
            ->get('/administrator/reports')
            ->assertOk()
            ->assertSee('No results have been recorded')
            ->assertDontSee('2,341')
            ->assertDontSee('91.4%');
    }

    public function test_dashboard_shows_figures_calculated_from_recorded_marks(): void
    {
        $administrator = User::factory()->create(['role' => 'administrator']);
        LearnerSubject::factory()->create(['name' => 'Mathematics', 'term_averages' => [60, null, 70, null]]);
        LearnerSubject::factory()->create(['name' => 'English', 'term_averages' => [80, 82, null, null]]);

        $this->actingAs($administrator)
            ->get('/administrator/reports')
            ->assertOk()
            ->assertSee('Mathematics')
            ->assertSee('English')
            ->assertSee('76%')
            ->assertDontSee('Demo data');
    }

    public function test_dashboard_defaults_to_the_latest_year_with_marks_not_a_newer_empty_year(): void
    {
        $administrator = User::factory()->create(['role' => 'administrator']);
        LearnerSubject::factory()->create([
            'name' => 'Mathematics',
            'academic_year' => 2025,
            'term_averages' => [62, null, null, null],
        ]);
        LearnerSubject::factory()->create([
            'name' => 'Science',
            'academic_year' => 2026,
            'term_averages' => [null, null, null, null],
        ]);

        $this->actingAs($administrator)
            ->get('/administrator/reports')
            ->assertOk()
            ->assertSee('Academic Year 2025')
            ->assertSee('Mathematics')
            ->assertDontSee('No results have been recorded for 2026');
    }

    public function test_non_administrators_cannot_open_the_dashboard(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);

        $this->actingAs($teacher)->get('/administrator/reports')->assertForbidden();
    }
}
