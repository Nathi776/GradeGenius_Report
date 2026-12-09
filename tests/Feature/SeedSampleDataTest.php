<?php

namespace Tests\Feature;

use App\Models\AssessmentResult;
use App\Models\LearnerSubject;
use App\Models\User;
use Database\Seeders\SampleSchoolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedSampleDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_every_role_with_marks_for_each_learner(): void
    {
        $this->artisan('app:seed-sample-data', ['--password' => 'SamplePass123'])->assertSuccessful();

        $this->assertSame(1, User::where('role', 'administrator')->count());
        $this->assertSame(3, User::where('role', 'teacher')->count());
        $this->assertSame(18, User::where('role', 'student')->count());
        $this->assertSame(14, User::where('role', 'parent')->count());

        $learner = User::where('email', 'thabo.mokoena@'.SampleSchoolSeeder::EMAIL_DOMAIN)->firstOrFail();
        $this->assertNotNull($learner->email_verified_at);
        $this->assertSame(4, $learner->learnerSubjects()->count());
        $this->assertNotContains(null, LearnerSubject::where('student_id', $learner->id)->first()->term_averages);
    }

    public function test_sample_accounts_can_log_in_with_the_chosen_password(): void
    {
        $this->artisan('app:seed-sample-data', ['--password' => 'SamplePass123'])->assertSuccessful();

        $this->post('/login', [
            'email' => 'teacher.nkosi@'.SampleSchoolSeeder::EMAIL_DOMAIN,
            'password' => 'SamplePass123',
        ])->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_running_it_again_does_not_duplicate_anything(): void
    {
        $this->artisan('app:seed-sample-data', ['--password' => 'SamplePass123'])->assertSuccessful();
        $users = User::count();
        $marks = AssessmentResult::count();

        $this->artisan('app:seed-sample-data', ['--password' => 'SamplePass123'])->assertSuccessful();

        $this->assertSame($users, User::count());
        $this->assertSame($marks, AssessmentResult::count());
    }

    public function test_a_short_password_is_rejected(): void
    {
        $this->artisan('app:seed-sample-data', ['--password' => 'short'])->assertFailed();

        $this->assertSame(0, User::count());
    }
}
