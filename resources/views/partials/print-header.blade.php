@props([
    'title' => 'Academic Performance Report',
    'student' => null,
    'term' => 'Term 4',
    'academicYear' => null,
    'isSample' => false,
])

<div class="print-only mb-6 border-b-2 border-slate-900 pb-4 text-slate-900">
    <div class="flex items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">GradeGenius Academic Report</h1>
            <p class="text-sm font-semibold uppercase tracking-wider text-slate-600">{{ $title }}@if ($academicYear) · {{ $academicYear }}@endif</p>
            <p class="text-xs text-slate-500">Learner progress and assessment summary</p>
        </div>
        <div class="text-right text-xs text-slate-600">
            <p><span class="font-semibold text-slate-900">Academic Term:</span> {{ $term }}</p>
            <p><span class="font-semibold text-slate-900">Issue Date:</span> {{ now()->format('d M Y') }}</p>
            <p><span class="font-semibold text-slate-900">Status:</span> {{ $isSample ? 'SAMPLE DATA — NOT OFFICIAL' : 'Progress summary — not an official school record' }}</p>
        </div>
    </div>

    @if ($student)
        <div class="mt-4 grid grid-cols-3 gap-2 rounded-lg border border-slate-300 bg-slate-50 p-3 text-xs">
            <div>
                <span class="text-slate-500">Learner Name:</span>
                <p class="font-semibold text-slate-900">{{ \Illuminate\Support\Str::before($student['name'] ?? $student, ' ') }}</p>
            </div>
            <div>
                <span class="text-slate-500">Grade / Class:</span>
                <p class="font-semibold text-slate-900">{{ isset($student['grade']) ? 'Grade '.$student['grade'] : 'Grade not recorded' }}</p>
            </div>
        </div>
    @endif
</div>
