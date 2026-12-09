@extends('layouts.teacher', ['title' => 'Teacher dashboard', 'active' => 'home', 'academicYear' => $academicYear ?? null, 'isSample' => $isSample ?? false])

@php
    $snap = $dashboard['snapshot'];
    $criteria = $dashboard['criteria'];
    $hasClasses = $snap['class_count'] > 0;
    $hasMarks = $snap['average'] !== null;
    $card = 'rounded-2xl border border-line bg-card p-5 sm:p-6';
    $button = 'inline-flex items-center gap-2 rounded-lg border border-line bg-card-2 px-3 py-1.5 text-sm font-medium text-ink hover:border-brand/40 transition focus-visible:outline-2 focus-visible:outline-blue';
    $toneText = ['good' => 'text-good', 'mid' => 'text-warn', 'low' => 'text-bad', 'none' => 'text-muted'];
    $toneLabel = ['good' => 'On target', 'mid' => 'Near target', 'low' => 'Below target', 'none' => 'No marks yet'];
    $points = fn (int $n): string => ($n > 0 ? '+' : ($n < 0 ? '−' : '')).abs($n).' pts';
    $trendSeries = [['key' => 'overall', 'name' => 'Class average', 'color' => '#f23d99', 'points' => $dashboard['trend']['points'], 'area' => true, 'labels' => true]];
@endphp

@section('teacher-content')
    @include('partials.print-header', ['title' => 'Teacher Academic Report', 'term' => 'All Terms', 'academicYear' => $academicYear ?? null, 'isSample' => $isSample ?? false])

    <div class="gg-portal-dashboard space-y-5">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-3xl font-normal tracking-tight text-ink sm:text-4xl">Welcome back, {{ $dashboard['teacher']['name'] }}</h1>
                <p class="mt-2 text-muted">Teacher workspace: your classes, the marks recorded so far, and the learners who need a closer look.</p>
            </div>
            <div class="no-print flex flex-wrap items-center gap-2">
                @if ($isSample)
                    <span class="shrink-0 whitespace-nowrap rounded-full border border-line px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-muted">Sample data</span>
                @endif
                <a href="{{ route('teacher.classes.index') }}" class="{{ $button }}">
                    @include('partials.icon', ['name' => 'users', 'size' => 16])
                    My classes
                </a>
                <a href="{{ route('teacher.classes.create') }}" class="{{ $button }}">
                    @include('partials.icon', ['name' => 'check-circle', 'size' => 16])
                    New class
                </a>
            </div>
        </header>

        @if ($isSample)
            <p class="rounded-xl border border-line bg-card-2 p-3 text-sm text-muted">These are sample learners and marks for demonstration. They are not real classroom data. Create a class and record marks to see your own figures here.</p>
        @endif

        @if (! $hasClasses)
            <section class="{{ $card }} text-center" aria-labelledby="empty-heading">
                <h2 id="empty-heading" class="text-lg font-normal text-ink">You have no classes yet</h2>
                <p class="mx-auto mt-2 max-w-xl text-sm text-muted">Create a class, add its learners, then record or import marks. Averages, trends and learners to review appear here once marks exist.</p>
                <a href="{{ route('teacher.classes.create') }}" class="{{ $button }} mt-4">Create your first class</a>
            </section>
        @else
            <section aria-label="Snapshot" class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <x-stat-tile label="Classes" :value="$snap['class_count']" sub="You teach" />
                <x-stat-tile label="Learners" :value="$snap['students']" sub="With marks recorded" />
                @if ($hasMarks)
                    <x-stat-tile label="Average" :value="$snap['average'].'%'" :sub="$points($snap['change']).' since '.$snap['first_term']" :tone="$snap['change'] >= 0 ? 'good' : 'low'" />
                @else
                    <x-stat-tile label="Average" value="—" sub="No marks recorded yet" />
                @endif
                <x-stat-tile label="Need review" :value="$snap['at_risk']" :sub="$snap['at_risk'] === 0 ? 'No learner meets the criteria' : 'Meet the review criteria below'" :tone="$snap['at_risk'] === 0 ? 'good' : 'mid'" />
            </section>

            <div class="grid gap-5 lg:grid-cols-12">
                <section aria-labelledby="trend-heading" class="{{ $card }} lg:col-span-7">
                    <h2 id="trend-heading" class="flex items-center gap-2 text-lg font-normal text-ink">
                        @include('partials.icon', ['name' => 'trending-up', 'size' => 20])
                        Average by term
                    </h2>
                    <p class="mt-1 text-sm text-muted">Mean of each learner's average in the terms where marks exist. A term with no marks is left blank, not shown as 0%.</p>
                    <div class="mt-4">
                        <x-line-chart :series="$trendSeries" :labels="$dashboard['trend']['labels']" id="teacher-trend" :height="220" />
                    </div>
                </section>

                <section aria-labelledby="insights-heading" class="{{ $card }} lg:col-span-5">
                    <h2 id="insights-heading" class="flex items-center gap-2 text-lg font-normal text-ink">
                        @include('partials.icon', ['name' => 'zap', 'size' => 20])
                        What the marks show
                    </h2>
                    @if ($hasMarks)
                        <ul class="mt-4 space-y-2 text-sm text-ink">
                            @foreach ($dashboard['insights'] as $insight)
                                <li class="rounded-xl border border-line bg-card-2 p-3">{{ $insight['text'] }}</li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-4 rounded-xl border border-dashed border-line p-4 text-sm text-muted">Nothing to report yet. Record or import marks for a class and the summary will appear here.</p>
                    @endif
                    <p class="mt-4 text-xs text-muted">A learner is flagged for review when their latest average is below {{ $criteria['risk_below'] }}% or has dropped by {{ $criteria['decline_points'] }} points or more since the previous recorded term. A flag means "take a look", not a judgement of ability.</p>
                </section>

                <section aria-labelledby="classes-heading" class="{{ $card }} lg:col-span-12">
                    <h2 id="classes-heading" class="flex items-center gap-2 text-lg font-normal text-ink">
                        @include('partials.icon', ['name' => 'book-open', 'size' => 20])
                        Your classes
                    </h2>
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-left text-sm text-ink">
                            <thead>
                                <tr class="border-b border-line text-xs uppercase tracking-wider text-muted">
                                    <th scope="col" class="pb-3 pr-4 font-semibold">Class</th>
                                    <th scope="col" class="pb-3 pr-4 font-semibold">Grade</th>
                                    <th scope="col" class="pb-3 pr-4 font-semibold">Learners</th>
                                    <th scope="col" class="pb-3 pr-4 font-semibold">Average</th>
                                    <th scope="col" class="pb-3 pr-4 font-semibold">Target</th>
                                    <th scope="col" class="pb-3 pr-4 font-semibold">Status</th>
                                    <th scope="col" class="pb-3 pr-4 font-semibold">To review</th>
                                    <th scope="col" class="pb-3 text-right font-semibold"><span class="sr-only">Open</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line/70">
                                @foreach ($dashboard['classes'] as $class)
                                    <tr>
                                        <th scope="row" class="py-3 pr-4 font-medium text-ink">{{ $class['subject'] }} <span class="text-muted">· {{ $class['name'] }}</span></th>
                                        <td class="py-3 pr-4 tabular-nums text-muted">{{ $class['grade'] }}</td>
                                        <td class="py-3 pr-4 tabular-nums text-muted">{{ $class['learner_count'] }}</td>
                                        <td class="py-3 pr-4 font-semibold tabular-nums text-ink">{{ $class['average'] === null ? '—' : $class['average'].'%' }}</td>
                                        <td class="py-3 pr-4 tabular-nums text-muted">{{ $class['target'] }}%</td>
                                        <td class="py-3 pr-4 font-medium {{ $toneText[$class['tone']] ?? 'text-muted' }}">{{ $toneLabel[$class['tone']] ?? '' }}</td>
                                        <td class="py-3 pr-4 tabular-nums text-muted">{{ $class['attention'] }}</td>
                                        <td class="no-print py-3 text-right">
                                            @if ($class['id'])
                                                <a href="{{ route('teacher.classes.show', $class['id']) }}" class="text-sm font-medium text-brand hover:underline focus-visible:outline-2 focus-visible:outline-blue">Open<span class="sr-only"> {{ $class['subject'] }} {{ $class['name'] }}</span></a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                <section aria-labelledby="review-heading" class="{{ $card }} lg:col-span-12">
                    <h2 id="review-heading" class="flex items-center gap-2 text-lg font-normal text-ink">
                        @include('partials.icon', ['name' => 'target', 'size' => 20])
                        Learners to review
                    </h2>
                    @if ($dashboard['review'] === [])
                        <p class="mt-3 text-sm text-muted">{{ $hasMarks ? 'No learner currently meets the review criteria.' : 'Learners appear here once marks are recorded.' }}</p>
                    @else
                        <ul class="mt-4 divide-y divide-line/70">
                            @foreach ($dashboard['review'] as $learner)
                                @php($status = $learnerPresence[(int) $learner['id']] ?? null)
                                <li class="flex flex-wrap items-start justify-between gap-3 py-3">
                                    <div class="min-w-0">
                                        <p class="font-medium text-ink">{{ $learner['name'] }} <span class="text-sm font-normal text-muted">· {{ $learner['class'] }}</span></p>
                                        <ul class="mt-1 text-sm text-muted">
                                            @foreach ($learner['reasons'] as $reason)
                                                <li>{{ $reason }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                    <div class="flex items-center gap-4 text-sm">
                                        @if ($status)
                                            <span class="text-muted" data-learner-presence="{{ $status['state'] }}">Presence: {{ $status['label'] }}</span>
                                        @endif
                                        <span class="font-semibold tabular-nums text-ink">{{ $learner['average'] }}%</span>
                                        @if ($learner['class_id'])
                                            <a href="{{ route('teacher.classes.show', $learner['class_id']) }}" class="no-print font-medium text-brand hover:underline focus-visible:outline-2 focus-visible:outline-blue">Open class<span class="sr-only"> for {{ $learner['name'] }}</span></a>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        @if ($snap['at_risk'] > count($dashboard['review']))
                            <p class="mt-3 text-xs text-muted">Showing the {{ count($dashboard['review']) }} lowest of {{ $snap['at_risk'] }} learners who meet the criteria.</p>
                        @endif
                        <p class="mt-3 text-xs text-muted">Presence: Online means an authenticated student session was active within the last 5 minutes. It is only shown for learners who chose to share their activity.</p>
                    @endif
                </section>
            </div>
        @endif
    </div>
@endsection
