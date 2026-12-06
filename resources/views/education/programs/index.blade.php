@extends('layouts.vertical', [
    'title'         => 'Programs',
    'sub_title'     => 'Education Assistance',
    'sub_title_url' => route('education.dashboard'),
    'tagline'       => 'Scholarships and educational assistance the barangay gives',
    'mode'          => $mode ?? '',
    'demo'          => $demo ?? '',
])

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
        <div class="flex justify-between items-center">
            <h4 class="card-title">Programs</h4>
            @can('education.create')
            <a href="{{ route('education.programs.create') }}" class="btn bg-primary text-white"><i class="mgc_add_line me-1"></i>New program</a>
            @endcan
        </div>
    </div>

    <form method="GET" class="px-6 pt-4 pb-2 flex flex-wrap gap-3 items-end">
        <div class="flex-1 min-w-[13rem]">
            <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">Search</label>
            <div class="relative">
                <i class="mgc_search_line absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm pointer-events-none"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Program name…" class="form-input ps-9 text-sm w-full">
            </div>
        </div>
        <div class="min-w-[10rem]">
            <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">Status</label>
            <select name="status" class="form-select text-sm w-full" onchange="this.form.submit()">
                <option value="">All</option>
                @foreach(\App\Models\EduProgram::STATUSES as $k => [$label])
                <option value="{{ $k }}" @selected(request('status') === $k)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        @if($schoolYears->isNotEmpty())
        <div class="min-w-[10rem]">
            <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">School year</label>
            <select name="sy" class="form-select text-sm w-full" onchange="this.form.submit()">
                <option value="">All</option>
                @foreach($schoolYears as $y)
                <option value="{{ $y }}" @selected(request('sy') === $y)>SY {{ $y }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div class="flex gap-2 pb-0.5">
            <button type="submit" class="btn bg-primary text-white"><i class="mgc_search_line me-1"></i>Filter</button>
            @if(request()->hasAny(['search', 'status', 'sy']))
            <a href="{{ route('education.programs.index') }}" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white"><i class="mgc_close_line me-1"></i>Clear</a>
            @endif
        </div>
    </form>

    <div class="overflow-x-auto mt-2">
        <table class="table min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Program</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Levels</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Per release</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Slots</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Beneficiaries</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Released</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($programs as $p)
                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40 cursor-pointer" onclick="if (!event.target.closest('a')) location.href='{{ route('education.programs.show', $p) }}'">
                    <td class="px-5 py-3 align-top">
                        <a href="{{ route('education.programs.show', $p) }}" class="font-medium text-gray-800 dark:text-gray-100 hover:text-primary">{{ $p->name }}</a>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $p->period() ?: '—' }} · {{ $p->requirements_count }} requirement{{ $p->requirements_count === 1 ? '' : 's' }}</p>
                    </td>
                    <td class="px-5 py-3 align-top text-gray-700 dark:text-gray-300 text-xs">{{ implode(', ', $p->levelLabels(true)) }}</td>
                    <td class="px-5 py-3 align-top text-right text-gray-800 dark:text-gray-100 whitespace-nowrap">₱{{ number_format((float) $p->amount, 2) }}</td>
                    <td class="px-5 py-3 align-top whitespace-nowrap">
                        @if($p->slots !== null)
                        @php $pct = $p->slots ? min(100, round($p->slots_used / $p->slots * 100)) : 0; @endphp
                        <p class="text-gray-800 dark:text-gray-100">{{ $p->slots_used }} / {{ $p->slots }}</p>
                        <div class="w-24 h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full mt-1"><div class="h-1.5 rounded-full {{ $pct >= 100 ? 'bg-danger' : 'bg-primary' }}" style="width: {{ $pct }}%"></div></div>
                        @else
                        <span class="text-gray-400">No limit</span>
                        @endif
                    </td>
                    <td class="px-5 py-3 align-top text-right">
                        <p class="text-gray-800 dark:text-gray-100 font-medium">{{ number_format($p->beneficiaries_count) }}</p>
                        @if($p->pending_count)<p class="text-xs text-warning">{{ $p->pending_count }} for review</p>@endif
                    </td>
                    <td class="px-5 py-3 align-top text-right text-gray-800 dark:text-gray-100 whitespace-nowrap">₱{{ number_format((float) ($released[$p->id] ?? 0), 2) }}</td>
                    <td class="px-5 py-3 align-top">@include('partials.dot-pill', ['label' => $p->statusLabel(), 'tone' => $p->statusTone()])</td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-12 text-gray-400">
                    <i class="mgc_school_line text-4xl mb-2 block opacity-30"></i>
                    {{ request()->hasAny(['search', 'status', 'sy']) ? 'No programs match these filters.' : 'No programs yet. Create one to start adding students.' }}
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($programs->hasPages())
    <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">{{ $programs->links() }}</div>
    @endif
</div>
@endsection
