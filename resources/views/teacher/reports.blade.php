@extends('layouts.teacher', ['title' => 'Class Report', 'active' => 'reports', 'academicYear' => $academicYear ?? null, 'isSample' => $isSample])
@section('title', 'Class Report | GradeGenius')
@section('teacher-content')
@php
    $card = 'rounded-2xl border border-line bg-card p-5 sm:p-6';
    $summary = $report['summary'] ?? null;
    $terms = $report['terms'] ?? [];
    $toneText = ['good' => 'text-good', 'mid' => 'text-warn', 'low' => 'text-bad', 'none' => 'text-muted'];
    $toneLabel = ['good' => 'On target', 'mid' => 'Near target', 'low' => 'Below target', 'none' => 'No marks yet'];
    $signed = fn (?int $n): string => $n === null ? '—' : ($n > 0 ? '+' : ($n < 0 ? '−' : '')).abs($n).' pts';
    $trendSeries = $report === null ? [] : [['key' => 'overall', 'name' => 'Class average', 'color' => '#f23d99', 'points' => $report['trend']['points'], 'area' => true, 'labels' => true]];
@endphp
<div class="gg-report">
    @include('partials.print-header', [
        'title' => 'Class Marksheet',
        'term' => 'All Terms',
        'academicYear' => $academicYear ?? null,
        'isSample' => $isSample,
    ])
    <div class="no-print flex flex-wrap items-center justify-between gap-3 mb-4">
        <a href="{{ route('teacher.home') }}" class="gg-nav-link">← Back to teacher dashboard</a>
        @if ($report !== null)
            <button type="button" onclick="window.print()" class="gg-button gg-button-surface">
                @include('partials.icon', ['name' => 'printer', 'size' => 15])
                <span>Print Class Marksheet</span>
            </button>
        @endif
    </div>

    <h1>Class Performance Report</h1>

    @if ($report === null)
        <section class="{{ $card }} mt-4 text-center">
            <h2 class="text-lg font-normal text-ink">There is no class to report on yet</h2>
            <p class="mx-auto mt-2 max-w-xl text-sm text-muted">Create a class, add its learners and record marks. The marksheet shows each learner's average for every term.</p>
            <a href="{{ route('teacher.classes.create') }}" class="gg-button gg-button-surface mt-4 inline-flex">Create your first class</a>
        </section>
    @else
        <p class="gg-report-intro">{{ $report['class']['subject'] }} · {{ $report['class']['name'] }} · Grade {{ $report['class']['grade'] }}@if ($isSample) · <strong>Sample data</strong>@endif</p>

        @if ($isSample)
            <p class="gg-note">These are sample learners and marks for demonstration. They are not real classroom data.</p>
        @endif

        @if (count($classOptions) > 1)
            <nav class="no-print mb-4 flex flex-wrap gap-2" aria-label="Choose a class">
                @foreach ($classOptions as $option)
                    <a href="{{ route('teacher.reports', ['class' => $option['id']]) }}"
                        @if ($option['id'] === $report['class']['id']) aria-current="page" @endif
                        class="rounded-lg border px-3 py-1.5 text-sm font-medium focus-visible:outline-2 focus-visible:outline-blue {{ $option['id'] === $report['class']['id'] ? 'border-brand/50 bg-brand/10 text-ink' : 'border-line bg-card-2 text-muted hover:text-ink' }}">{{ $option['label'] }}</a>
                @endforeach
            </nav>
        @endif

        <div class="gg-metric-grid">
            <div class="gg-card"><div class="gg-card-label">Class average</div><div class="gg-card-value">{{ $summary['average'] === null ? '—' : $summary['average'].'%' }}</div><div class="gg-card-sub">{{ $summary['average'] === null ? 'No marks recorded yet' : 'Latest average of each learner · target '.$report['class']['target'].'%' }}</div></div>
            <div class="gg-card"><div class="gg-card-label">Status</div><div class="gg-card-value {{ $toneText[$summary['tone']] ?? '' }}">{{ $toneLabel[$summary['tone']] ?? '' }}</div><div class="gg-card-sub">Against the class target</div></div>
            <div class="gg-card"><div class="gg-card-label">Learners</div><div class="gg-card-value">{{ $summary['learners'] }}</div><div class="gg-card-sub">{{ $summary['with_marks'] }} with marks · {{ $summary['without_marks'] }} without</div></div>
            <div class="gg-card"><div class="gg-card-label">To review</div><div class="gg-card-value">{{ $summary['review'] }}</div><div class="gg-card-sub">{{ $summary['below_pass'] }} below {{ $report['criteria']['risk_below'] }}%</div></div>
        </div>

        <div class="gg-panel">
            <div class="gg-panel-heading">@include('partials.icon', ['name' => 'trending-up', 'size' => 20])<h2>Class average over time</h2></div>
            <p class="mb-3 text-sm text-muted">A term with no marks is left blank, not counted as 0%.</p>
            <x-line-chart :series="$trendSeries" :labels="$report['trend']['labels']" id="class-report-trend" :height="200" />
        </div>

        <div class="gg-panel">
            <div class="gg-panel-heading">@include('partials.icon', ['name' => 'users', 'size' => 20])<h2>Marksheet</h2></div>
            @if ($report['rows'] === [])
                <p class="text-sm text-muted">No learners are enrolled in this class yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-ink">
                        <thead>
                            <tr class="border-b border-line text-xs uppercase tracking-wider text-muted">
                                <th scope="col" class="pb-3 pr-4 font-semibold">Learner</th>
                                @foreach ($terms as $term)
                                    <th scope="col" class="pb-3 pr-4 font-semibold">{{ $term }}</th>
                                @endforeach
                                <th scope="col" class="pb-3 pr-4 font-semibold">Change</th>
                                <th scope="col" class="pb-3 font-semibold">Review</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line/70">
                            @foreach ($report['rows'] as $row)
                                <tr>
                                    <th scope="row" class="py-2.5 pr-4 font-medium text-ink">{{ $row['name'] }}</th>
                                    @foreach ($row['terms'] as $mark)
                                        <td class="py-2.5 pr-4 tabular-nums {{ $mark === null ? 'text-muted' : 'text-ink' }}">{{ $mark === null ? '—' : $mark.'%' }}</td>
                                    @endforeach
                                    <td class="py-2.5 pr-4 tabular-nums text-muted">{{ $signed($row['change']) }}</td>
                                    <td class="py-2.5 text-muted">
                                        @if (! $row['has_marks'])
                                            No marks yet
                                        @elseif ($row['reasons'] === [])
                                            —
                                        @else
                                            {{ implode('; ', $row['reasons']) }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="mt-3 text-xs text-muted">— means no marks were recorded for that term. Change is the difference between a learner's first and latest recorded term. A learner is flagged when their latest average is below {{ $report['criteria']['risk_below'] }}% or has dropped by {{ $report['criteria']['decline_points'] }} points or more since the previous recorded term.</p>
            @endif
        </div>
    @endif
</div>
@endsection
