<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\LearnerReportRepository;
use App\Services\TeacherClassDataBuilder;
use App\Services\TeacherDashboardService;
use App\Support\DemoReportData;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherReportController extends Controller
{
    /**
     * One class at a time, chosen from the teacher's own classes only (?class=ID is matched against that list, so
     * another teacher's class can never be opened by changing the number).
     */
    public function index(Request $request, TeacherClassDataBuilder $classes, TeacherDashboardService $dashboard): View
    {
        $teachingClasses = $request->user()->teachingClasses()->with('learners')->orderBy('name')->get();
        $isSample = false;
        $report = null;

        if ($teachingClasses->isNotEmpty()) {
            $selected = $teachingClasses->firstWhere('id', $request->integer('class')) ?? $teachingClasses->first();
            $report = $dashboard->classReport($classes->forClass($selected), LearnerReportRepository::TERMS);
        } elseif (config('reports.demo_fallback')) {
            $report = $dashboard->classReport(DemoReportData::classesForTeacher()['classes'][0], LearnerReportRepository::TERMS);
            $isSample = true;
        }

        return view('teacher.reports', [
            'report' => $report,
            'classOptions' => $teachingClasses->map(fn ($schoolClass): array => ['id' => $schoolClass->id, 'label' => $schoolClass->subject.' · '.$schoolClass->name])->all(),
            'isSample' => $isSample,
            'academicYear' => $report['class']['academic_year'] ?? null,
        ]);
    }
}
