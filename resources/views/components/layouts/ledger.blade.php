@props([
    'role' => 'student',
    'homeUrl' => '/',
    'active' => 'home',
    'navigation' => [],
    'navId' => 'portal-navigation',
    'plannedLabel' => 'Soon',
    'showPrintButton' => true,
    'hideWorkspaceTermSelector' => false,
    'terms' => null,
    'selectedTerm' => null,
    'academicYear' => null,
    'isSample' => false,
])

@php
    $roleLabels = [
        'student' => 'Student',
        'parent' => 'Parent',
        'teacher' => 'Teacher',
        'administrator' => 'Administrator',
    ];
    $roleLabel = $roleLabels[$role] ?? ucfirst($role);
    $itemBase = 'flex items-center gap-3 rounded-xl border px-3 py-2 text-sm font-medium';
    $visibleNavigation = config('reports.show_planned_menu_items')
        ? $navigation
        : array_filter(array_map(
            fn (array $items): array => array_values(array_filter($items, fn (array $item): bool => ! empty($item['href']))),
            $navigation,
        ));
@endphp

<div
    {{ $attributes->merge(['class' => 'portal-workspace ledger-workspace mx-auto flex w-full max-w-360 flex-col gap-4 p-4 lg:flex-row lg:items-start lg:gap-6 lg:p-6']) }}
    data-portal="{{ $role }}"
>
    <aside class="no-print lg:sticky lg:top-6 lg:w-72 lg:shrink-0" aria-label="{{ $roleLabel }} workspace">
        <div class="flex flex-col rounded-2xl border border-line bg-card p-4 lg:max-h-[calc(100vh-3rem)]">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <a href="{{ $homeUrl }}" class="gg-brand brand-wrapper" aria-label="GradeGenius {{ $roleLabel }} home">
                        <div class="app-icon-badge">
                            <img src="{{ asset('images/gradegenius_logo.png') }}" alt="GradeGenius Logo" class="logo-icon">
                        </div>
                        <div class="logo-text">Grade<span>Genius</span></div>
                    </a>
                    <p class="mt-1 text-xs text-muted">{{ $roleLabel }} workspace</p>
                </div>
                <button type="button" data-nav-toggle aria-expanded="false" aria-controls="{{ $navId }}" aria-label="Toggle navigation menu"
                    class="inline-flex size-10 items-center justify-center rounded-xl border border-line bg-card-2 lg:hidden focus-visible:outline-2 focus-visible:outline-blue">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>
            </div>

            <div id="{{ $navId }}" data-nav class="mt-4 flex min-h-0 flex-1 flex-col max-lg:hidden">
                <nav aria-label="{{ $roleLabel }} navigation" class="min-h-0 flex-1 space-y-5 overflow-y-auto pr-1">
                    {{ $sidebarTop ?? '' }}

                    @foreach ($visibleNavigation as $heading => $items)
                        <div>
                            <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-muted">{{ $heading }}</p>
                            <ul class="mt-2 space-y-1">
                                @foreach ($items as $item)
                                    <li>
                                        @if ($item['href'] ?? null)
                                            <a href="{{ $item['href'] }}" @if ($item['key'] === $active) aria-current="page" @endif
                                                class="{{ $itemBase }} focus-visible:outline-2 focus-visible:outline-blue {{ $item['key'] === $active ? 'border-brand/40 bg-brand/15 text-ink' : 'border-transparent text-muted hover:bg-card-2 hover:text-ink' }}">
                                                @include('partials.icon', ['name' => $item['icon'], 'size' => 18])
                                                <span class="min-w-0 flex-1 leading-snug">{{ $item['label'] }}</span>
                                            </a>
                                        @else
                                            <span aria-disabled="true" class="{{ $itemBase }} cursor-not-allowed border-transparent text-muted/60 opacity-60">
                                                @include('partials.icon', ['name' => $item['icon'], 'size' => 18])
                                                <span class="min-w-0 flex-1 leading-snug">{{ $item['label'] }}</span>
                                                <span class="shrink-0 rounded-full border border-line px-2 py-0.5 text-[10px] uppercase tracking-wider">{{ $plannedLabel }}</span>
                                            </span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </nav>

                <div class="mt-4 flex items-center justify-between gap-2 border-t border-line pt-4">
                    @include('partials.theme-toggle')
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="gg-button gg-button-surface" type="submit">Sign out</button>
                    </form>
                </div>
            </div>
        </div>
    </aside>

    <main class="min-w-0 flex-1">
        @include('partials.workspace-header', [
            'showPrintButton' => $showPrintButton,
            'hideWorkspaceTermSelector' => $hideWorkspaceTermSelector,
            'terms' => $terms,
            'selectedTerm' => $selectedTerm,
            'academicYear' => $academicYear,
            'isSample' => $isSample,
        ])
        @if ($isSample)
            <p class="no-print mb-6 rounded-xl border border-warn/50 bg-warn/10 px-4 py-3 text-sm font-semibold text-ink" role="status">
                Demonstration sample data — not a learner's recorded results and not an official school report.
            </p>
        @endif
        {{ $slot }}
    </main>
</div>
