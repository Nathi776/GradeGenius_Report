<?php

namespace App\Http\Controllers;

use App\Services\TeacherClassDataBuilder;
use App\Services\TeacherDashboardService;
use App\Services\TeacherLearnerPresenceService;
use App\Support\DemoReportData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class TeacherDashboardController extends Controller
{
    private const TERMS = ['Term 1', 'Term 2', 'Term 3', 'Term 4'];

    public function __invoke(
        Request $request,
        TeacherDashboardService $dashboard,
        TeacherLearnerPresenceService $presence,
        TeacherClassDataBuilder $classes,
    ): View {
        $teacher = $request->user();
        $teachingClasses = $teacher->teachingClasses()->with('learners')->get();
        $isSample = false;

        if ($teachingClasses->isNotEmpty()) {
            $data = [
                'teacher' => ['name' => $teacher->name],
                'terms' => self::TERMS,
                'classes' => $teachingClasses->map(fn ($schoolClass): array => $classes->forClass($schoolClass))->all(),
            ];
        } elseif (config('reports.demo_fallback')) {
            $data = DemoReportData::classesForTeacher();
            $isSample = true;
        } else {
            $data = ['teacher' => ['name' => $teacher->name], 'terms' => self::TERMS, 'classes' => []];
        }

        $data['teacher']['name'] = $teacher->name;

        $learnerUserIds = [];
        foreach ($data['classes'] as $class) {
            foreach ($class['learners'] as $learner) {
                if (isset($learner['user_id'])) {
                    $learnerUserIds[] = $learner['user_id'];
                }
            }
        }

        return view('reports.teacher-home', [
            'dashboard' => $dashboard->build($data),
            'learnerPresence' => $presence->forUserIds($learnerUserIds),
            'isSample' => $isSample,
            'terms' => $data['terms'],
            'selectedTerm' => 'all',
            'selectedTermIndex' => count($data['terms']) - 1,
            'hideWorkspaceTermSelector' => true,
        ]);
    }
}
