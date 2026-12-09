@extends('layouts.administrator', ['title' => 'Executive Academic Dashboard', 'active' => 'overview', 'academicYear' => $dashboard['snapshot']['academic_year'] ?? null])

@php
    $snap = $dashboard['snapshot'];
    $text = ['good' => 'text-good', 'mid' => 'text-warn', 'low' => 'text-bad', 'sky' => 'text-sky'];
    $bg = ['good' => 'bg-good', 'mid' => 'bg-warn', 'low' => 'bg-bad', 'sky' => 'bg-sky'];
    $card = 'rounded-2xl border border-line bg-card p-5 sm:p-6';
    $link = 'inline-flex items-center gap-2 rounded-lg border border-line bg-card-2 px-3 py-1.5 text-sm font-medium text-ink hover:border-brand/40 transition focus-visible:outline-2 focus-visible:outline-blue';
    $pts = fn ($n) => ($n > 0 ? '+' : ($n < 0 ? '−' : '')).abs($n).' pts';
    $pct = fn ($n) => $n === null ? '—' : $n.'%';
    $since = $snap['change'] === null ? 'No earlier term to compare with' : $pts($snap['change']).' since '.$snap['comparison_term'];
    $trendSeries = [['key' => 'overall', 'name' => 'School average', 'color' => '#f23d99', 'points' => $dashboard['trend']['points'], 'area' => true, 'labels' => true]];
@endphp

@section('admin-content')
    @include('partials.print-header', [
        'title' => 'School-wide Academic Intelligence & Leadership Report',
        'term' => $selectedTerm === 'all' ? 'All Terms' : $terms[(int) $selectedTerm],
        'academicYear' => $snap['academic_year'] ?? null,
    ])

    <div class="gg-portal-dashboard space-y-5">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-3xl font-normal tracking-tight text-ink sm:text-4xl">Executive Academic Dashboard</h1>
                <p class="mt-2 text-muted">
                    @if ($snap['academic_year'] !== null)
                        School-wide results recorded for {{ $snap['academic_year'] }}, by term, grade and subject.
                    @else
                        No academic year with recorded marks is available yet.
                    @endif
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-2 rounded-full border border-line bg-card-2 px-3 py-1 text-sm text-ink">
                    <span class="text-muted">Total Learners</span>
                    <strong class="font-semibold text-ink">{{ number_format($snap['total_learners']) }}</strong>
                    <span class="text-muted">· {{ number_format($snap['learners_with_marks']) }} with marks</span>
                </span>
            </div>
        </header>
        <p class="rounded-xl border border-line bg-card-2 p-3 text-sm text-muted">
            @if ($dashboard['has_data'])
                Figures are averages of recorded subject marks for {{ $snap['selected_term'] === 'All Terms' ? 'each learner’s latest recorded term' : $snap['selected_term'] }}. A term with no marks shows “—”, never 0%. “At or above {{ $snap['pass_line'] }}%” is a measuring line, not a confirmed pass rule.
            @else
                No results have been recorded
                @if ($snap['academic_year'] !== null)
                    for {{ $snap['academic_year'] }}
                @endif
                {{ $snap['all_terms_selected'] ? 'yet' : 'in '.$snap['selected_term'] }}. Figures appear here once teachers record marks.
            @endif
        </p>

        {{-- 1. High-Level School KPIs --}}
        <section aria-label="Executive snapshot" class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <x-stat-tile label="School Average" :value="$pct($snap['school_average'])" :sub="$since" :tone="$snap['change'] === null ? 'default' : ($snap['change'] >= 0 ? 'good' : 'low')" />
            <x-stat-tile :label="'Marks at or above '.$snap['pass_line'].'%'" :value="$pct($snap['at_or_above_line'])" sub="Share of recorded subject marks" tone="sky" />
            <x-stat-tile label="Learners with marks" :value="number_format($snap['learners_with_marks'])" :sub="'of '.number_format($snap['total_learners']).' registered learners'" />
            <x-stat-tile label="Review Focus" :value="$snap['at_risk_count']" sub="Learners meeting the review criteria" tone="peach" />
        </section>

        <div class="grid gap-5 lg:grid-cols-12">
            {{-- 2. Performance Trend Across Terms --}}
            <section aria-labelledby="trend-heading" class="{{ $card }} lg:col-span-7">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 id="trend-heading" class="flex items-center gap-2 text-lg font-normal text-ink">
                            @include('partials.icon', ['name' => 'trending-up', 'size' => 20])
                            School-wide Academic Trajectory
                        </h2>
                        <p class="mt-1 text-sm text-muted">Average of recorded subject marks in each term. Terms with no marks are left blank.</p>
                    </div>
                    <span class="rounded-full border border-line bg-card-2 px-2.5 py-1 text-xs font-semibold text-muted">{{ $since }}</span>
                </div>
                <div class="mt-4">
                    <x-line-chart :series="$trendSeries" :labels="$dashboard['trend']['labels']" id="admin-school-trend" :height="220" />
                </div>
            </section>

            {{-- 3. CAPS Achievement Level Distribution --}}
            <section id="levels-heading" aria-labelledby="levels-title" class="{{ $card }} lg:col-span-5">
                <h2 id="levels-title" class="flex items-center gap-2 text-lg font-normal text-ink">
                    @include('partials.icon', ['name' => 'bar-chart', 'size' => 20])
                    CAPS Achievement Distribution
                </h2>
                <p class="mt-1 text-sm text-muted">Recorded subject marks grouped on the 7-point achievement scale (marks, not learners).</p>
                <ul class="mt-4 space-y-2.5">
                    @foreach ($dashboard['levels'] as $lvl)
                        <li>
                            <div class="flex items-center justify-between text-xs font-medium text-ink">
                                <span>{{ $lvl['label'] }}</span>
                                <span class="tabular-nums font-semibold">{{ $lvl['count'] }} <span class="text-muted">({{ $lvl['percentage'] }}%)</span></span>
                            </div>
                            <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-line" role="presentation">
                                <div class="h-full rounded-full {{ $bg[$lvl['tone']] }}" style="width: {{ $lvl['percentage'] }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- 4. Grade Cohort Breakdown --}}
            <section id="cohorts-heading" aria-labelledby="cohorts-title" class="{{ $card }} lg:col-span-12">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 id="cohorts-title" class="flex items-center gap-2 text-lg font-normal text-ink">
                            @include('partials.icon', ['name' => 'users', 'size' => 20])
                            Cohort Performance by Grade
                        </h2>
                        <p class="mt-1 text-sm text-muted">Average, share of marks at or above {{ $snap['pass_line'] }}% and learners meeting the review criteria, by grade.</p>
                    </div>
                </div>

                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-left text-sm text-ink">
                        <thead>
                            <tr class="border-b border-line text-xs uppercase tracking-wider text-muted">
                                <th class="pb-3 font-semibold">Cohort</th>
                                <th class="pb-3 font-semibold">Learners</th>
                                <th class="pb-3 font-semibold">With marks</th>
                                <th class="pb-3 font-semibold">Average</th>
                                <th class="pb-3 font-semibold">Class target</th>
                                <th class="pb-3 font-semibold">≥ {{ $snap['pass_line'] }}%</th>
                                <th class="pb-3 font-semibold text-right">Review Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line/70">
                            @forelse ($dashboard['cohorts'] as $c)
                                <tr class="hover:bg-card-2/50 transition">
                                    <td class="py-3 font-medium text-ink">{{ $c['grade'] }}</td>
                                    <td class="py-3 tabular-nums text-muted">{{ $c['learners'] }}</td>
                                    <td class="py-3 tabular-nums text-muted">{{ $c['with_marks'] }}</td>
                                    <td class="py-3 font-semibold tabular-nums text-ink">{{ $pct($c['average']) }}</td>
                                    <td class="py-3 tabular-nums text-muted">{{ $pct($c['target']) }}</td>
                                    <td class="py-3 tabular-nums font-medium text-ink">{{ $pct($c['at_or_above_line']) }}</td>
                                    <td class="py-3 text-right">
                                        @if ($c['average'] === null)
                                            <span class="text-xs text-muted">No marks yet</span>
                                        @elseif ($c['attention'] > 0)
                                            <span class="inline-flex items-center gap-1.5 rounded-full border border-line bg-card-2 px-2.5 py-0.5 text-xs font-semibold text-warn">
                                                {{ $c['attention'] }} to review
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 rounded-full border border-good/30 bg-good/10 px-2.5 py-0.5 text-xs font-semibold text-good">
                                                On track
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="py-6 text-center text-muted">No grades to show yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- 5. Subject benchmarks --}}
            <section id="subjects-heading" aria-labelledby="subjects-title" class="{{ $card }} lg:col-span-12">
                <h2 id="subjects-title" class="flex items-center gap-2 text-lg font-normal text-ink">
                    @include('partials.icon', ['name' => 'book-open', 'size' => 20])
                    Subject Benchmarks
                </h2>
                <p class="mt-1 text-sm text-muted">Average of recorded marks per subject, compared with the class targets teachers have set.</p>

                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    @forelse ($dashboard['subjects'] as $subject)
                        <div class="rounded-xl border border-line bg-card-2 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="font-medium text-ink">{{ $subject['name'] }}</p>
                                    <p class="text-xs text-muted">{{ $subject['learners'] }} {{ $subject['learners'] === 1 ? 'learner' : 'learners' }} · {{ $pct($subject['at_or_above_line']) }} of marks at or above {{ $snap['pass_line'] }}%</p>
                                </div>
                                <div class="text-right">
                                    <span class="text-lg font-semibold tabular-nums text-ink">{{ $pct($subject['average']) }}</span>
                                    <span class="block text-xs text-muted">
                                        {{ $subject['target'] === null ? 'No class target set' : 'Target '.$subject['target'].'%' }}{{ $subject['change'] === null ? '' : ' ('.$pts($subject['change']).')' }}
                                    </span>
                                </div>
                            </div>
                            <div class="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-line" role="presentation">
                                <div class="h-full rounded-full {{ $bg[$subject['tone']] }}" style="width: {{ $subject['average'] ?? 0 }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-muted md:col-span-2">No subject marks recorded yet.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
@endsection
