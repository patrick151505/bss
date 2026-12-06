@extends('layouts.vertical', [
    'title'         => 'Beneficiaries',
    'sub_title'     => 'Education Assistance',
    'sub_title_url' => route('education.dashboard'),
    'tagline'       => 'Students in every Education Assistance program',
    'mode'          => $mode ?? '',
    'demo'          => $demo ?? '',
])

@php
    $locLabels = \App\Models\EduApplication::locationLabels();
    $filtersOn = request()->hasAny(['search', 'program', 'sy', 'zone', 'status', 'level', 'location', 'all']);
@endphp

@section('content')

@foreach(['success' => ['success', 'mgc_check_circle_line'], 'error' => ['danger', 'mgc_alert_line']] as $key => [$tone, $icon])
@if(session($key))
<div class="mb-4 p-4 rounded-lg bg-{{ $tone }}/10 border border-{{ $tone }}/30 flex gap-3">
    <i class="{{ $icon }} text-{{ $tone }} text-xl mt-0.5 shrink-0"></i>
    <p class="text-sm text-{{ $tone }} font-medium">{{ session($key) }}</p>
</div>
@endif
@endforeach

<div class="card">
    <div class="card-header">
        <div class="flex justify-between items-center gap-3">
            <h4 class="card-title">Beneficiaries <span class="text-sm font-normal text-gray-400">({{ number_format($applications->total()) }})</span></h4>
            <div class="flex gap-2">
                <a href="{{ route('education.applications.print', request()->except('page')) }}" target="_blank" class="btn bg-primary/25 text-primary hover:bg-primary hover:text-white"><i class="mgc_print_line me-1"></i>Print list</a>
                @can('education.create')
                <a href="{{ route('education.applications.create', request('program') ? ['program' => request('program')] : []) }}" class="btn bg-primary text-white"><i class="mgc_add_line me-1"></i>Add beneficiary</a>
                @endcan
            </div>
        </div>
    </div>

    <form method="GET" class="px-6 pt-4 pb-2">
        @if(request('sy'))<input type="hidden" name="sy" value="{{ request('sy') }}">@endif
        <div class="flex flex-wrap gap-3 items-end">
            <div class="flex-1 min-w-[13rem]">
                <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">Search</label>
                <div class="relative">
                    <i class="mgc_search_line absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm pointer-events-none"></i>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Student, school, course…" class="form-input ps-9 text-sm w-full">
                </div>
            </div>
            <div class="min-w-[14rem]">
                <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">Program</label>
                <select name="program" class="form-select text-sm w-full" onchange="this.form.submit()">
                    <option value="">All programs</option>
                    @foreach($programs as $p)
                    <option value="{{ $p->id }}" @selected((int) request('program') === $p->id)>{{ $p->name }}{{ $p->school_year ? ' (' . $p->school_year . ')' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[10rem]">
                <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">Zone</label>
                <select name="zone" class="form-select text-sm w-full" onchange="this.form.submit()">
                    <option value="">All zones</option>
                    @foreach($zones as $z)
                    <option value="{{ $z->id }}" @selected((int) request('zone') === $z->id)>{{ $z->description }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[10rem]">
                <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">Status</label>
                <select name="status" class="form-select text-sm w-full" onchange="this.form.submit()">
                    <option value="">Active (not declined)</option>
                    @foreach(\App\Models\EduApplication::STATUSES as $k => [$label])
                    <option value="{{ $k }}" @selected(request('status') === $k)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[9rem]">
                <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">Level</label>
                <select name="level" class="form-select text-sm w-full" onchange="this.form.submit()">
                    <option value="">All levels</option>
                    @foreach(\App\Models\EduProgram::LEVELS as $k => $label)
                    <option value="{{ $k }}" @selected(request('level') === $k)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[10rem]">
                <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">School location</label>
                <select name="location" class="form-select text-sm w-full" onchange="this.form.submit()">
                    <option value="">Anywhere</option>
                    @foreach($locLabels as $k => $label)
                    <option value="{{ $k }}" @selected(request('location') === $k)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2 pb-0.5">
                <button type="submit" class="btn bg-primary text-white"><i class="mgc_search_line me-1"></i>Filter</button>
                @if($filtersOn)
                <a href="{{ route('education.applications.index') }}" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white"><i class="mgc_close_line me-1"></i>Clear</a>
                @endif
            </div>
        </div>
    </form>

    <div class="overflow-x-auto mt-2">
        <table class="table min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Student</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Program</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">School</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Requirements</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Status</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Released</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($applications as $a)
                @php $chk = $a->checklist(); @endphp
                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40 cursor-pointer" onclick="if (!event.target.closest('a')) location.href='{{ route('education.applications.show', $a) }}'">
                    <td class="px-5 py-3 align-top">
                        <a href="{{ route('education.applications.show', $a) }}" class="font-medium text-gray-800 dark:text-gray-100 hover:text-primary">{{ $a->studentName() }}</a>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ collect([$a->citizen?->addressZone?->description, $a->citizen?->age !== null ? $a->citizen->age . ' yrs' : null])->filter()->implode(' · ') }}</p>
                    </td>
                    <td class="px-5 py-3 align-top">
                        <a href="{{ route('education.programs.show', $a->program_id) }}" class="text-gray-800 dark:text-gray-100 hover:text-primary">{{ $a->program?->name }}</a>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $a->program?->period() }}</p>
                    </td>
                    <td class="px-5 py-3 align-top">
                        <p class="text-gray-800 dark:text-gray-100">{{ $a->school_name }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $a->levelLabel(true) }}{{ $a->year_level ? ' · ' . $a->year_level : '' }} · {{ $a->locationLabel() }}</p>
                    </td>
                    <td class="px-5 py-3 align-top whitespace-nowrap">
                        @if($chk['total'])
                        @include('partials.dot-pill', ['label' => "{$chk['done']} / {$chk['total']}" . ($chk['missing'] ? ' · incomplete' : ' · complete'), 'tone' => $chk['missing'] ? 'yellow' : 'green'])
                        @else
                        <span class="text-gray-400">—</span>
                        @endif
                    </td>
                    <td class="px-5 py-3 align-top">@include('partials.dot-pill', ['label' => $a->statusLabel(), 'tone' => $a->statusTone()])</td>
                    <td class="px-5 py-3 align-top text-right whitespace-nowrap text-gray-800 dark:text-gray-100">{{ $a->releases->isNotEmpty() ? '₱' . number_format($a->releases->sum('amount'), 2) : '—' }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-12 text-gray-400">
                    <i class="mgc_school_line text-4xl mb-2 block opacity-30"></i>
                    {{ $filtersOn ? 'No beneficiaries match these filters.' : 'No beneficiaries yet.' }}
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($applications->hasPages())
    <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">{{ $applications->links() }}</div>
    @endif
</div>
@endsection
