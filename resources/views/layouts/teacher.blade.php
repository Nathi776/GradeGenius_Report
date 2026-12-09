@extends('layouts.app')

@section('content')
    @php
        $active = $active ?? 'home';
        $groups = [
            'Teaching' => [
                ['key' => 'home', 'label' => 'Dashboard', 'icon' => 'home', 'href' => route('teacher.home')],
                ['key' => 'classes', 'label' => 'My Classes', 'icon' => 'users', 'href' => route('teacher.classes.index')],
                ['key' => 'performance', 'label' => 'Student Performance', 'icon' => 'bar-chart', 'href' => null],
                ['key' => 'resources', 'label' => 'Learning Resources', 'icon' => 'book-open', 'href' => null],
                ['key' => 'lessons', 'label' => 'Lesson Plans', 'icon' => 'file', 'href' => null],
            ],
            'Assessments' => [
                ['key' => 'assessments', 'label' => 'Assessments & Quizzes', 'icon' => 'check-circle', 'href' => null],
                ['key' => 'past-papers', 'label' => 'Past Papers', 'icon' => 'book-open', 'href' => null],
                ['key' => 'schedule', 'label' => 'Assessment Schedule', 'icon' => 'calendar', 'href' => null],
                ['key' => 'reports', 'label' => 'Class Report', 'icon' => 'trending-up', 'href' => route('teacher.reports')],
            ],
            'Communication' => [
                ['key' => 'messages', 'label' => 'Sent Notes', 'icon' => 'mail', 'href' => route('teacher.messages.index')],
                ['key' => 'announcements', 'label' => 'Announcements', 'icon' => 'zap', 'href' => route('teacher.announcements.index')],
                ['key' => 'notifications', 'label' => 'Notifications', 'icon' => 'bell', 'href' => route('notifications.index')],
                ['key' => 'settings', 'label' => 'Settings', 'icon' => 'sliders', 'href' => null],
            ],
        ];
    @endphp

    <x-layouts.ledger
        role="teacher"
        :home-url="route('teacher.home')"
        :active="$active"
        :navigation="$groups"
        nav-id="teacher-nav"
        planned-label="Roadmap"
        :hide-workspace-term-selector="$hideWorkspaceTermSelector ?? false"
        :terms="$terms ?? null"
        :selected-term="$selectedTerm ?? null"
        :academic-year="$academicYear ?? null"
        :is-sample="$isSample ?? false"
    >
        @yield('teacher-content')
    </x-layouts.ledger>
@endsection
