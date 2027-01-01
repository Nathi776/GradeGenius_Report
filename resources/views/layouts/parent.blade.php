@extends('layouts.app')

@section('content')
    @php
        $active = $active ?? 'home';
        $sidebarChildren = [];
        if (! empty($dashboard['children'])) {
            $sidebarChildren = $dashboard['children'];
            $activeChild = $dashboard['active_child'] ?? array_key_first($sidebarChildren);
        } elseif (isset($children) && $children instanceof \Illuminate\Support\Collection && $children->isNotEmpty()) {
            foreach ($children as $child) {
                $sidebarChildren[(string) $child->id] = $child->name;
            }
            $activeChild = isset($selectedChild) && $selectedChild
                ? (string) $selectedChild->id
                : (string) array_key_first($sidebarChildren);
        } else {
            $databaseChildren = auth()->user()?->linkedChildren()->wherePivot('status', 'verified')->get();
            if ($databaseChildren && $databaseChildren->isNotEmpty()) {
                foreach ($databaseChildren as $child) {
                    $sidebarChildren[(string) $child->id] = $child->name;
                }
                $activeChild = (string) (request('child_id') ?? request('child') ?? array_key_first($sidebarChildren));
            }
        }
        $activeChild = (string) ($activeChild ?? array_key_first($sidebarChildren));

        $childRoute = fn ($key) => match ($active) {
            'planner' => route('parent.planner', ['child_id' => $key]),
            'recap' => route('parent.planner.recap', ['child_id' => $key]),
            'progress' => route('parent.report', ['child' => $key]),
            'activity' => route('parent.activity', ['child' => $key]),
            default => route('parent.home', ['child' => $key]),
        };

        $groups = [
            'Overview' => [
                ['key' => 'home', 'label' => 'Dashboard', 'icon' => 'home', 'href' => $activeChild ? route('parent.home', ['child' => $activeChild]) : route('parent.home')],
                ['key' => 'progress', 'label' => 'Academic Progress', 'icon' => 'bar-chart', 'href' => $activeChild ? route('parent.report', ['child' => $activeChild]) : route('parent.reports')],
                ['key' => 'activity', 'label' => 'Learner Activity', 'icon' => 'zap', 'href' => $activeChild ? route('parent.activity', ['child' => $activeChild]) : route('parent.activity')],
                ['key' => 'support', 'label' => 'Learning Support', 'icon' => 'sparkles', 'href' => ($activeChild ? route('parent.home', ['child' => $activeChild]) : route('parent.home')).'#support-heading'],
            ],
            'Plan ahead' => [
                ['key' => 'assessments', 'label' => 'Upcoming Assessments', 'icon' => 'calendar', 'href' => null],
                ['key' => 'planner', 'label' => 'Study Planner', 'icon' => 'check-circle', 'href' => $activeChild ? route('parent.planner', ['child_id' => $activeChild]) : route('parent.planner')],
            ],
            'Account' => [
                ['key' => 'notifications', 'label' => 'Notifications', 'icon' => 'bell', 'href' => route('notifications.index')],
                ['key' => 'settings', 'label' => 'Settings', 'icon' => 'sliders', 'href' => route('parent.notification-settings.edit')],
            ],
        ];
    @endphp

    <x-layouts.ledger
        role="parent"
        :home-url="route('parent.home')"
        :active="$active"
        :navigation="$groups"
        nav-id="parent-nav"
        planned-label="Roadmap"
        :hide-workspace-term-selector="$hideWorkspaceTermSelector ?? false"
        :terms="$terms ?? null"
        :selected-term="$selectedTerm ?? null"
        :academic-year="$academicYear ?? null"
        :is-sample="$isSample ?? false"
    >
        <x-slot:sidebar-top>
            @if (count($sidebarChildren) > 0)
                <div>
                    <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-muted" id="children-label">Your children</p>
                    <ul class="mt-2 space-y-1" aria-labelledby="children-label">
                        @foreach ($sidebarChildren as $key => $name)
                            <li>
                                <a href="{{ $childRoute($key) }}" @if ((string) $key === (string) $activeChild) aria-current="true" @endif
                                    class="flex items-center gap-3 rounded-xl border px-3 py-2 text-sm font-medium focus-visible:outline-2 focus-visible:outline-blue {{ (string) $key === (string) $activeChild ? 'border-brand/40 bg-brand/15 text-ink' : 'border-transparent text-muted hover:bg-card-2 hover:text-ink' }}">
                                    @include('partials.icon', ['name' => 'users', 'size' => 18])
                                    <span class="min-w-0 flex-1 leading-snug">{{ $name }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </x-slot:sidebar-top>

        @yield('parent-content')
    </x-layouts.ledger>
@endsection
