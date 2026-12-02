<?php

namespace Database\Seeders;

use App\Models\AssessmentResult;
use App\Models\ClassAnnouncement;
use App\Models\Exam;
use App\Models\ParentEncouragement;
use App\Models\SchoolClass;
use App\Models\StudySession;
use App\Models\TeacherMessage;
use App\Models\User;
use App\Services\LearnerResultRecorder;
use App\Support\AssessmentMark;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * A small, realistic school for trying every role: 1 administrator, 3 teachers, 18 learners in Grades 11 and 12,
 * their parents, and a year of marks, quizzes, topic mastery, exams, study sessions, messages and announcements.
 *
 * Marks go through LearnerResultRecorder, the same code a teacher uses, so term averages are calculated the real way.
 * Every account uses an address ending in @sample.gradegenius.test, so sample data is easy to tell apart and to remove.
 * Running it again updates the same records instead of adding duplicates.
 *
 * Run with: php artisan app:seed-sample-data
 */
class SampleSchoolSeeder extends Seeder
{
    public const EMAIL_DOMAIN = 'sample.gradegenius.test';

    private const YEAR = 2026;

    /** Term number => [quiz dates, test date] inside the term, as month-day strings. Term 4 is relative to today. */
    private const TERM_DATES = [
        1 => ['02-11', '02-25', '03-18'],
        2 => ['05-06', '05-20', '06-10'],
        3 => ['07-29', '08-12', '09-09'],
    ];

    /** @var array<string, array{name: string, subject: string, target: int, topics: list<string>, quizMax: int}> */
    private const SUBJECTS = [
        'mathematics' => [
            'name' => 'Mathematics', 'subject' => 'Mathematics', 'target' => 65, 'quizMax' => 20,
            'topics' => ['Algebra', 'Functions', 'Sequences and Series', 'Trigonometry', 'Calculus', 'Geometry', 'Probability', 'Statistics'],
        ],
        'physical-sciences' => [
            'name' => 'Physical Sciences', 'subject' => 'Physical Sciences', 'target' => 60, 'quizMax' => 25,
            'topics' => ['Mechanics', 'Momentum', 'Work and Energy', 'Electricity', 'Waves', 'Chemical Change', 'Acids and Bases', 'Organic Chemistry'],
        ],
        'english-home-language' => [
            'name' => 'English Home Language', 'subject' => 'English Home Language', 'target' => 70, 'quizMax' => 25,
            'topics' => ['Comprehension', 'Language Structures', 'Poetry', 'Essay Writing', 'Literature', 'Visual Literacy', 'Transactional Writing', 'Oral Skills'],
        ],
        'life-sciences' => [
            'name' => 'Life Sciences', 'subject' => 'Life Sciences', 'target' => 65, 'quizMax' => 30,
            'topics' => ['Cells', 'DNA and Genetics', 'Meiosis', 'Human Reproduction', 'Evolution', 'Ecology', 'Nervous System', 'Homeostasis'],
        ],
    ];

    /** @var list<array{name: string, surname: string, subjects: list<string>}> */
    private const TEACHERS = [
        ['name' => 'Ms Nomvula Nkosi', 'surname' => 'nkosi', 'subjects' => ['mathematics']],
        ['name' => 'Mr Andile Dlamini', 'surname' => 'dlamini', 'subjects' => ['physical-sciences', 'life-sciences']],
        ['name' => 'Mrs Priya Naidoo', 'surname' => 'naidoo', 'subjects' => ['english-home-language']],
    ];

    /**
     * profile: strong, steady, improving, declining, struggling or mixed. parent: key into PARENTS (or null).
     *
     * @var list<array{name: string, grade: int, profile: string, parent: ?string, shares: bool}>
     */
    private const LEARNERS = [
        ['name' => 'Thabo Mokoena', 'grade' => 12, 'profile' => 'strong', 'parent' => 'mokoena', 'shares' => true],
        ['name' => 'Lerato Khumalo', 'grade' => 12, 'profile' => 'steady', 'parent' => 'khumalo', 'shares' => true],
        ['name' => 'Sipho Dlamini', 'grade' => 12, 'profile' => 'improving', 'parent' => 'dlamini', 'shares' => true],
        ['name' => 'Naledi Mahlangu', 'grade' => 12, 'profile' => 'declining', 'parent' => 'mahlangu', 'shares' => true],
        ['name' => 'Kagiso Molefe', 'grade' => 12, 'profile' => 'struggling', 'parent' => 'molefe', 'shares' => false],
        ['name' => 'Ayesha Patel', 'grade' => 12, 'profile' => 'strong', 'parent' => 'patel', 'shares' => true],
        ['name' => 'Bongani Zulu', 'grade' => 12, 'profile' => 'mixed', 'parent' => 'zulu', 'shares' => false],
        ['name' => 'Zanele Ndlovu', 'grade' => 12, 'profile' => 'steady', 'parent' => 'ndlovu', 'shares' => true],
        ['name' => 'Pieter van Wyk', 'grade' => 12, 'profile' => 'improving', 'parent' => 'vanwyk', 'shares' => true],
        ['name' => 'Nomsa Sithole', 'grade' => 12, 'profile' => 'struggling', 'parent' => 'sithole', 'shares' => true],
        ['name' => 'Tshepo Maseko', 'grade' => 12, 'profile' => 'steady', 'parent' => 'maseko', 'shares' => true],
        ['name' => 'Amahle Cele', 'grade' => 12, 'profile' => 'strong', 'parent' => null, 'shares' => true],
        ['name' => 'Mpho Radebe', 'grade' => 11, 'profile' => 'steady', 'parent' => 'radebe', 'shares' => true],
        ['name' => 'Karabo Tau', 'grade' => 11, 'profile' => 'improving', 'parent' => 'tau', 'shares' => true],
        ['name' => 'Lindiwe Mthembu', 'grade' => 11, 'profile' => 'declining', 'parent' => 'mthembu', 'shares' => true],
        ['name' => 'Jabu Nkosi', 'grade' => 11, 'profile' => 'struggling', 'parent' => null, 'shares' => true],
        ['name' => 'Fatima Patel', 'grade' => 11, 'profile' => 'strong', 'parent' => 'patel', 'shares' => true],
        ['name' => 'Sizwe Buthelezi', 'grade' => 11, 'profile' => 'steady', 'parent' => null, 'shares' => true],
    ];

    /** @var array<string, string> */
    private const PARENTS = [
        'mokoena' => 'Mrs Grace Mokoena',
        'khumalo' => 'Mr Themba Khumalo',
        'dlamini' => 'Mrs Busisiwe Dlamini',
        'mahlangu' => 'Mrs Lydia Mahlangu',
        'molefe' => 'Mr Tebogo Molefe',
        'patel' => 'Mr Rajesh Patel',
        'zulu' => 'Ms Thandi Zulu',
        'ndlovu' => 'Mrs Nokuthula Ndlovu',
        'vanwyk' => 'Mr Johan van Wyk',
        'sithole' => 'Mrs Precious Sithole',
        'maseko' => 'Mr Elias Maseko',
        'radebe' => 'Mrs Dineo Radebe',
        'tau' => 'Mr Kabelo Tau',
        'mthembu' => 'Ms Zodwa Mthembu',
    ];

    /** Level, per-term change and how far single marks wander, for each profile. */
    private const PROFILES = [
        'strong' => ['base' => 79, 'drift' => 1, 'spread' => 5],
        'steady' => ['base' => 63, 'drift' => 2, 'spread' => 6],
        'improving' => ['base' => 46, 'drift' => 8, 'spread' => 6],
        'declining' => ['base' => 74, 'drift' => -8, 'spread' => 6],
        'struggling' => ['base' => 37, 'drift' => -1, 'spread' => 7],
        'mixed' => ['base' => 62, 'drift' => 1, 'spread' => 6],
    ];

    private LearnerResultRecorder $recorder;

    public function run(?string $password = null): void
    {
        $password = $password !== null && $password !== '' ? $password : Str::password(14, symbols: false);
        $hash = Hash::make($password);
        $this->recorder = new LearnerResultRecorder;

        DB::transaction(function () use ($hash): void {
            $this->account('Sample Administrator', 'administrator', 'admin', $hash);
            $teachers = $this->seedTeachers($hash);
            $classes = $this->seedClasses($teachers);
            $learners = $this->seedLearners($hash, $classes);
            $parents = $this->seedParents($hash, $learners);

            $this->seedMarks($teachers, $learners, $classes);
            $this->seedExams();
            $this->seedStudySessions($learners);
            $this->seedActivity($learners);
            $this->seedCommunication($teachers, $learners, $parents, $classes);
        });

        $this->report($password);
    }

    private function account(string $name, string $role, string $emailLocalPart, string $hash, bool $sharesActivity = false): User
    {
        $user = User::query()->firstOrNew(['email' => $emailLocalPart.'@'.self::EMAIL_DOMAIN]);
        $user->forceFill([
            'name' => $name,
            'role' => $role,
            'password' => $hash,
            'email_verified_at' => now(),
            'shares_activity' => $sharesActivity,
        ])->save();

        return $user;
    }

    /**
     * @return array<string, User> keyed by teacher surname
     */
    private function seedTeachers(string $hash): array
    {
        $teachers = [];
        foreach (self::TEACHERS as $teacher) {
            $teachers[$teacher['surname']] = $this->account($teacher['name'], 'teacher', 'teacher.'.$teacher['surname'], $hash);
        }

        return $teachers;
    }

    /**
     * @param  array<string, User>  $teachers
     * @return array<string, SchoolClass> keyed by "{grade}-{subject key}"
     */
    private function seedClasses(array $teachers): array
    {
        $classes = [];
        foreach (self::TEACHERS as $teacher) {
            foreach ($teacher['subjects'] as $subjectKey) {
                $subject = self::SUBJECTS[$subjectKey];
                $grades = $subjectKey === 'mathematics' || $subjectKey === 'english-home-language' ? [12, 11] : [12];
                foreach ($grades as $grade) {
                    $classes[$grade.'-'.$subjectKey] = SchoolClass::query()->updateOrCreate(
                        ['teacher_id' => $teachers[$teacher['surname']]->id, 'name' => "Grade {$grade} {$subject['name']}", 'academic_year' => self::YEAR],
                        ['subject' => $subject['subject'], 'grade' => $grade, 'target' => $subject['target']],
                    );
                }
            }
        }

        return $classes;
    }

    /**
     * @param  array<string, SchoolClass>  $classes
     * @return list<array{user: User, profile: string, grade: int, key: string, parent: ?string}>
     */
    private function seedLearners(string $hash, array $classes): array
    {
        $learners = [];
        foreach (self::LEARNERS as $learner) {
            $user = $this->account($learner['name'], 'student', Str::slug($learner['name'], '.'), $hash, $learner['shares']);

            foreach ($this->subjectKeysFor($learner['grade']) as $subjectKey) {
                $classes[$learner['grade'].'-'.$subjectKey]->learners()->syncWithoutDetaching([
                    $user->id => ['status' => 'enrolled', 'enrolled_at' => CarbonImmutable::create(self::YEAR, 1, 14)],
                ]);
            }

            $learners[] = ['user' => $user, 'profile' => $learner['profile'], 'grade' => $learner['grade'], 'key' => Str::slug($learner['name'], '.'), 'parent' => $learner['parent']];
        }

        return $learners;
    }

    /**
     * @return list<string>
     */
    private function subjectKeysFor(int $grade): array
    {
        return $grade === 12 ? array_keys(self::SUBJECTS) : ['mathematics', 'english-home-language'];
    }

    /**
     * @param  list<array{user: User, profile: string, grade: int, key: string, parent: ?string}>  $learners
     * @return array<string, User> keyed by parent key
     */
    private function seedParents(string $hash, array $learners): array
    {
        $parents = [];
        foreach (self::PARENTS as $key => $name) {
            $parents[$key] = $this->account($name, 'parent', 'parent.'.$key, $hash);
        }

        foreach ($learners as $learner) {
            if ($learner['parent'] === null) {
                continue;
            }
            // One link stays pending so the "waiting for confirmation" state can be seen.
            $status = $learner['parent'] === 'maseko' ? 'pending' : 'verified';
            $parents[$learner['parent']]->students()->syncWithoutDetaching([
                $learner['user']->id => ['linked_at' => now()->subMonths(3), 'status' => $status],
            ]);
            $parents[$learner['parent']]->students()->updateExistingPivot($learner['user']->id, ['status' => $status]);
        }

        return $parents;
    }

    /**
     * @param  array<string, User>  $teachers
     * @param  list<array{user: User, profile: string, grade: int, key: string, parent: ?string}>  $learners
     * @param  array<string, SchoolClass>  $classes
     */
    private function seedMarks(array $teachers, array $learners, array $classes): void
    {
        $termFour = $this->termFourDates();

        foreach ($learners as $learner) {
            foreach ($this->subjectKeysFor($learner['grade']) as $subjectKey) {
                $class = $classes[$learner['grade'].'-'.$subjectKey];
                $teacher = $class->teacher;
                $subject = self::SUBJECTS[$subjectKey];
                $profile = self::PROFILES[$learner['profile']];
                mt_srand(crc32($learner['key'].$subjectKey));
                $subjectOffset = $learner['profile'] === 'mixed'
                    ? ($subjectKey === 'mathematics' ? -16 : ($subjectKey === 'english-home-language' ? 12 : 0))
                    : mt_rand(-5, 5);

                foreach ([1, 2, 3, 4] as $term) {
                    $dates = $term === 4 ? $termFour : array_map(
                        fn (string $monthDay): string => self::YEAR.'-'.$monthDay,
                        self::TERM_DATES[$term],
                    );
                    $level = $profile['base'] + $profile['drift'] * ($term - 1) + $subjectOffset;
                    $topics = array_slice($subject['topics'], ($term - 1) * 2, 2);

                    foreach ($topics as $index => $topic) {
                        $this->recordQuiz($teacher, $learner['user'], $class, $subject, $topic, $term, $dates[$index], $level, $profile['spread']);
                    }

                    $this->recordTest($teacher, $learner['user'], $class, $term, $dates[2], $level, $profile['spread']);
                }
            }
        }

        mt_srand();
    }

    /**
     * Term 4 is in progress, so its marks sit in the last weeks before today.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    private function termFourDates(): array
    {
        $today = CarbonImmutable::today();
        if ($today->year !== self::YEAR || $today->month < 10) {
            $today = CarbonImmutable::create(self::YEAR, 11, 28);
        }

        return [$today->subDays(24)->toDateString(), $today->subDays(11)->toDateString(), $today->subDays(3)->toDateString()];
    }

    /**
     * @param  array{name: string, subject: string, target: int, topics: list<string>, quizMax: int}  $subject
     */
    private function recordQuiz(User $teacher, User $student, SchoolClass $class, array $subject, string $topic, int $term, string $date, int $level, int $spread): void
    {
        $max = $subject['quizMax'];
        $raw = (int) round($this->mark($level, $spread) / 100 * $max);
        $score = AssessmentMark::percentage($raw, $max);

        $this->recorder->record($teacher, $student, $class, [
            'kind' => AssessmentResult::KIND_QUIZ,
            'title' => $topic.' Quiz',
            'score' => $score,
            'weight' => 1,
            'raw_score' => $raw,
            'max_score' => $max,
            'attempts' => $score >= 70 ? 1 : ($score >= 50 ? 2 : 3),
            'term' => $term,
            'taken_on' => $date,
            'topic' => $topic,
            'mastery' => $score,
            'questions_attempted' => $max,
            'questions_correct' => $raw,
        ]);
    }

    private function recordTest(User $teacher, User $student, SchoolClass $class, int $term, string $date, int $level, int $spread): void
    {
        $max = 100;
        $raw = $this->mark($level, $spread);

        $this->recorder->record($teacher, $student, $class, [
            'kind' => AssessmentResult::KIND_PAST_PAPER,
            'title' => $term === 4 ? '2025 NSC Paper 1' : "Term {$term} Test",
            'score' => $raw,
            'weight' => $term === 4 ? 2 : 3,
            'raw_score' => $raw,
            'max_score' => $max,
            'term' => $term,
            'taken_on' => $date,
        ]);
    }

    private function mark(int $level, int $spread): int
    {
        return max(8, min(98, $level + mt_rand(-$spread, $spread)));
    }

    private function seedExams(): void
    {
        $exams = [
            ['mathematics', 'Mathematics Paper 1', 'Paper 1', 6],
            ['mathematics', 'Mathematics Paper 2', 'Paper 2', 9],
            ['physical-sciences', 'Physical Sciences Paper 1', 'Paper 1', 13],
            ['english-home-language', 'English Home Language Paper 1', 'Paper 1', 17],
            ['life-sciences', 'Life Sciences Paper 1', 'Paper 1', 21],
            ['life-sciences', 'Life Sciences Paper 2', 'Paper 2', 26],
        ];

        foreach ([12, 11] as $grade) {
            foreach ($exams as [$subjectKey, $title, $paper, $days]) {
                if ($grade === 11 && ! in_array($subjectKey, $this->subjectKeysFor(11), true)) {
                    continue;
                }
                Exam::query()->updateOrCreate(
                    ['subject_key' => $subjectKey, 'grade' => $grade, 'title' => $title],
                    ['paper' => $paper, 'exam_date' => now()->addDays($days + ($grade === 11 ? 2 : 0))->toDateString()],
                );
            }
        }
    }

    /**
     * @param  list<array{user: User, profile: string, grade: int, key: string, parent: ?string}>  $learners
     */
    private function seedStudySessions(array $learners): void
    {
        StudySession::query()->whereIn('user_id', array_map(fn (array $learner): int => $learner['user']->id, $learners))->delete();

        foreach ($learners as $learner) {
            mt_srand(crc32($learner['key'].'study'));
            $subjectKeys = $this->subjectKeysFor($learner['grade']);
            $diligence = in_array($learner['profile'], ['strong', 'steady', 'improving'], true) ? 5 : 2;

            for ($daysAgo = 9; $daysAgo >= 1; $daysAgo--) {
                $subjectKey = $subjectKeys[$daysAgo % count($subjectKeys)];
                $topic = self::SUBJECTS[$subjectKey]['topics'][mt_rand(0, 7)];
                $minutes = [30, 45, 60][mt_rand(0, 2)];
                $date = now()->subDays($daysAgo)->setTime(16, 0);
                $roll = mt_rand(0, 6);

                if ($roll < $diligence) {
                    StudySession::query()->create([
                        'user_id' => $learner['user']->id, 'subject_key' => $subjectKey, 'topic' => $topic,
                        'planned_date' => $date->toDateString(), 'minutes' => $minutes, 'status' => StudySession::STATUS_DONE,
                        'started_at' => $date, 'finished_at' => $date->copy()->addMinutes($minutes), 'completed_at' => $date->copy()->addMinutes($minutes),
                        'actual_minutes' => $minutes, 'is_counted' => true,
                    ]);
                } else {
                    StudySession::query()->create([
                        'user_id' => $learner['user']->id, 'subject_key' => $subjectKey, 'topic' => $topic,
                        'planned_date' => $date->toDateString(), 'minutes' => $minutes,
                        'status' => $roll === 5 ? StudySession::STATUS_TOO_SHORT : StudySession::STATUS_SKIPPED,
                        'actual_minutes' => $roll === 5 ? (int) floor($minutes / 3) : 0, 'is_counted' => false,
                    ]);
                }
            }

            foreach ([0, 1, 2, 4] as $daysAhead) {
                $subjectKey = $subjectKeys[$daysAhead % count($subjectKeys)];
                StudySession::query()->create([
                    'user_id' => $learner['user']->id, 'subject_key' => $subjectKey,
                    'topic' => self::SUBJECTS[$subjectKey]['topics'][mt_rand(0, 7)],
                    'planned_date' => now()->addDays($daysAhead)->toDateString(), 'minutes' => 45, 'status' => StudySession::STATUS_PLANNED,
                ]);
            }
        }

        mt_srand();
    }

    /**
     * Login history only for learners who chose to share their activity.
     *
     * @param  list<array{user: User, profile: string, grade: int, key: string, parent: ?string}>  $learners
     */
    private function seedActivity(array $learners): void
    {
        foreach ($learners as $learner) {
            if (! $learner['user']->shares_activity) {
                continue;
            }

            foreach ([1, 2, 4, 6, 9] as $daysAgo) {
                $loginAt = now()->subDays($daysAgo)->setTime(15, 20);
                $logoutAt = $loginAt->copy()->addMinutes(18 + $daysAgo * 3);
                $sessionKey = hash('sha256', "sample-session-{$learner['user']->id}-{$daysAgo}");

                DB::table('student_activity_sessions')->updateOrInsert(
                    ['session_key' => $sessionKey],
                    [
                        'student_id' => $learner['user']->id, 'login_at' => $loginAt, 'last_activity_at' => $logoutAt, 'logout_at' => $logoutAt,
                        'browser' => 'Chrome', 'platform' => 'Windows', 'created_at' => $loginAt, 'updated_at' => $logoutAt,
                    ],
                );

                $sessionId = DB::table('student_activity_sessions')->where('session_key', $sessionKey)->value('id');
                DB::table('student_activity_events')->where('student_activity_session_id', $sessionId)->delete();
                DB::table('student_activity_events')->insert([
                    ['student_activity_session_id' => $sessionId, 'event_type' => 'Student dashboard', 'occurred_at' => $loginAt, 'created_at' => $loginAt, 'updated_at' => $loginAt],
                    ['student_activity_session_id' => $sessionId, 'event_type' => 'Academic report', 'occurred_at' => $logoutAt, 'created_at' => $logoutAt, 'updated_at' => $logoutAt],
                ]);
            }
        }
    }

    /**
     * @param  array<string, User>  $teachers
     * @param  list<array{user: User, profile: string, grade: int, key: string, parent: ?string}>  $learners
     * @param  array<string, User>  $parents
     * @param  array<string, SchoolClass>  $classes
     */
    private function seedCommunication(array $teachers, array $learners, array $parents, array $classes): void
    {
        $teacherIds = array_map(fn (User $teacher): int => $teacher->id, array_values($teachers));
        TeacherMessage::query()->whereIn('teacher_id', $teacherIds)->delete();
        ClassAnnouncement::query()->whereIn('teacher_id', $teacherIds)->delete();
        ParentEncouragement::query()->whereIn('parent_id', array_map(fn (User $parent): int => $parent->id, array_values($parents)))->delete();

        $messageByProfile = [
            'struggling' => [TeacherMessage::TYPE_CONCERN, 'Concern about recent marks', 'Marks have been below the class target this term. Please encourage regular revision, and contact me to agree a support plan.'],
            'declining' => [TeacherMessage::TYPE_MEETING_REQUEST, 'Meeting request', 'Marks have dropped since Term 1. I would like to meet to understand what has changed and how we can help.'],
            'improving' => [TeacherMessage::TYPE_PROGRESS_UPDATE, 'Good progress this term', 'There is a clear upward trend across the term. Keep up the steady revision routine.'],
            'strong' => [TeacherMessage::TYPE_PRAISE, 'Outstanding work', 'Consistently strong results and a positive attitude in class. Well done.'],
        ];

        foreach ($learners as $index => $learner) {
            $parent = $learner['parent'] === null ? null : $parents[$learner['parent']];
            if ($parent === null || $learner['parent'] === 'maseko' || ! isset($messageByProfile[$learner['profile']])) {
                continue;
            }

            [$type, $subject, $body] = $messageByProfile[$learner['profile']];
            $teacher = $classes[$learner['grade'].'-mathematics']->teacher;
            $read = $index % 2 === 0;
            TeacherMessage::query()->create([
                'teacher_id' => $teacher->id, 'student_id' => $learner['user']->id, 'parent_id' => $parent->id,
                'type' => $type, 'subject' => $subject, 'body' => $body,
                'read_at' => $read ? now()->subDays(2) : null,
                'acknowledged_at' => $read && $type === TeacherMessage::TYPE_PRAISE ? now()->subDays(2) : null,
                'quick_reply' => $read && $type === TeacherMessage::TYPE_PRAISE ? 'Thank you' : null,
            ]);

            if (in_array($learner['profile'], ['strong', 'improving', 'steady'], true)) {
                ParentEncouragement::query()->create([
                    'parent_id' => $parent->id, 'student_id' => $learner['user']->id,
                    'message' => 'Proud of the effort you are putting in. Keep going!',
                ]);
            }
        }

        $announcements = [
            ['Paper 1 revision session', 'Revision session on Friday after school in the main classroom. Bring your past papers.', ClassAnnouncement::PRIORITY_IMPORTANT],
            ['Term 4 marks update', 'All Term 4 quiz marks are now captured. Check your report for your progress against the class target.', ClassAnnouncement::PRIORITY_NORMAL],
        ];
        foreach ($classes as $class) {
            foreach ($announcements as $position => [$title, $body, $priority]) {
                ClassAnnouncement::query()->create([
                    'school_class_id' => $class->id, 'teacher_id' => $class->teacher_id,
                    'title' => $title, 'body' => $body,
                    'priority' => $position === 0 && $class->grade === 12 ? ClassAnnouncement::PRIORITY_URGENT : $priority,
                    'recipients_count' => $class->learners()->count(),
                ]);
            }
        }
    }

    private function report(string $password): void
    {
        if ($this->command === null) {
            return;
        }

        $this->command->info('Sample school ready. Every account uses the same password and an address ending in @'.self::EMAIL_DOMAIN.'.');
        $this->command->table(['Role', 'Email'], [
            ['administrator', 'admin@'.self::EMAIL_DOMAIN],
            ['teacher', 'teacher.nkosi@'.self::EMAIL_DOMAIN.' (Mathematics)'],
            ['teacher', 'teacher.dlamini@'.self::EMAIL_DOMAIN.' (Physical Sciences, Life Sciences)'],
            ['teacher', 'teacher.naidoo@'.self::EMAIL_DOMAIN.' (English)'],
            ['student', 'thabo.mokoena@'.self::EMAIL_DOMAIN.' (strong)'],
            ['student', 'naledi.mahlangu@'.self::EMAIL_DOMAIN.' (declining)'],
            ['student', 'kagiso.molefe@'.self::EMAIL_DOMAIN.' (struggling, activity not shared)'],
            ['parent', 'parent.mokoena@'.self::EMAIL_DOMAIN],
            ['parent', 'parent.patel@'.self::EMAIL_DOMAIN.' (two children)'],
        ]);
        $this->command->line('Password: '.$password);
    }
}
