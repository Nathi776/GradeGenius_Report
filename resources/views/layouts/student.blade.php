@extends('layouts.app')

@section('content')
    @php
        $active = $active ?? 'home';
        $reportUrl = route('student.report');
        $groups = [
            'Learning' => [
                ['key' => 'home', 'label' => 'Dashboard', 'icon' => 'home', 'href' => route('student.home')],
                ['key' => 'subjects', 'label' => 'My Subjects', 'icon' => 'book-open', 'href' => $reportUrl.'#subjects-heading'],
                ['key' => 'performance', 'label' => 'Academic Performance', 'icon' => 'bar-chart', 'href' => $reportUrl],
                ['key' => 'recommendations', 'label' => 'Learning Recommendations', 'icon' => 'sparkles', 'href' => route('student.recommendations')],
                ['key' => 'planner', 'label' => 'Study Planner', 'icon' => 'check-circle', 'href' => route('student.planner')],
            ],
            'Assessments' => [
                ['key' => 'assessments', 'label' => 'Assessments & Quizzes', 'icon' => 'file', 'href' => null],
                ['key' => 'past-papers', 'label' => 'Past Papers', 'icon' => 'book-open', 'href' => null],
                ['key' => 'exams', 'label' => 'Exam Schedule', 'icon' => 'calendar', 'href' => null],
            ],
            'Progress' => [
                ['key' => 'activity', 'label' => 'Learning Activity', 'icon' => 'zap', 'href' => null],
                ['key' => 'achievements', 'label' => 'Achievements', 'icon' => 'star', 'href' => null],
                ['key' => 'settings', 'label' => 'Settings', 'icon' => 'sliders', 'href' => route('student.settings')],
            ],
        ];
    @endphp

    <x-layouts.ledger
        role="student"
        :home-url="route('student.home')"
        :active="$active"
        :navigation="$groups"
        nav-id="student-nav"
        planned-label="Soon"
        :show-print-button="$active === 'performance'"
        :hide-workspace-term-selector="$hideWorkspaceTermSelector ?? false"
        :terms="$terms ?? null"
        :selected-term="$selectedTerm ?? null"
        :academic-year="$academicYear ?? null"
        :is-sample="$isSample ?? false"
    >
        @yield('student-content')
    </x-layouts.ledger>
@endsection
