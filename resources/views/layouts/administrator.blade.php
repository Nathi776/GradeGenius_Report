@extends('layouts.app')

@section('content')
    @php
        $active = $active ?? 'overview';
        $groups = [
            'Leadership' => [
                ['key' => 'overview', 'label' => 'Strategic Overview', 'icon' => 'home', 'href' => route('administrator.reports')],
                ['key' => 'cohorts', 'label' => 'Grade Cohorts', 'icon' => 'users', 'href' => route('administrator.reports').'#cohorts-heading'],
                ['key' => 'departments', 'label' => 'Academic Departments', 'icon' => 'book-open', 'href' => route('administrator.reports').'#departments-heading'],
            ],
            'Analysis & Interventions' => [
                ['key' => 'levels', 'label' => 'CAPS Level Distribution', 'icon' => 'bar-chart', 'href' => route('administrator.reports').'#levels-heading'],
                ['key' => 'interventions', 'label' => 'Intervention Programmes', 'icon' => 'target', 'href' => route('administrator.reports').'#interventions-heading'],
                ['key' => 'matrics', 'label' => 'NSC Matric Readiness', 'icon' => 'graduation-cap', 'href' => null],
            ],
            'Governance & Compliance' => [
                ['key' => 'ledger', 'label' => 'EMIS / Compliance Reports', 'icon' => 'file', 'href' => null],
                ['key' => 'staff', 'label' => 'Educator Allocations', 'icon' => 'sliders', 'href' => null],
            ],
        ];
    @endphp

    <x-layouts.ledger
        role="administrator"
        :home-url="route('administrator.reports')"
        :active="$active"
        :navigation="$groups"
        nav-id="administrator-nav"
        planned-label="Roadmap"
        :hide-workspace-term-selector="$hideWorkspaceTermSelector ?? false"
        :terms="$terms ?? null"
        :selected-term="$selectedTerm ?? null"
        :academic-year="$academicYear ?? null"
    >
        @yield('admin-content')
    </x-layouts.ledger>
@endsection
