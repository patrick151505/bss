@extends('layouts.vertical', [
    'title'       => $program->name,
    'tagline'     => collect([$program->period(), '₱' . number_format((float) $program->amount, 2) . ' per release'])->filter()->implode(' · '),
    'breadcrumbs' => [
        ['label' => 'Education Assistance', 'url' => route('education.dashboard')],
        ['label' => 'Programs',             'url' => route('education.programs.index')],
        ['label' => $program->name,         'url' => ''],
    ],
    'mode'        => $mode ?? '',
    'demo'        => $demo ?? '',
])

@php
    $P = $program;
    $slotsUsed = (int) (($counts['approved'] ?? 0) + ($counts['released'] ?? 0));
    $locLabels = \App\Models\EduApplication::locationLabels();
    $canRelease = auth()->user()->can('education.release');
    $hasApproved = $applications->getCollection()->contains('status', 'approved');
    $filtersOn = request()->hasAny(['search', 'status', 'zone', 'level', 'location']);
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
@if($errors->any())
<div class="mb-4 p-4 rounded-lg bg-danger/10 border border-danger/30">
    <ul class="text-sm text-danger list-disc pl-4 space-y-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif

{{-- ── Header ── --}}
<div class="card p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
                <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-100">{{ $P->name }}</h2>
                @include('partials.dot-pill', ['label' => $P->statusLabel(), 'tone' => $P->statusTone()])
            </div>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Levels: {{ implode(', ', $P->levelLabels()) }}</p>
            @if($P->description)
            <p class="text-sm text-gray-600 dark:text-gray-300 mt-2 whitespace-pre-line">{{ $P->description }}</p>
            @endif
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('education.dashboard', ['program' => $P->id]) }}" class="btn bg-info/25 text-info hover:bg-info hover:text-white"><i class="mgc_chart_bar_line me-1"></i>Report</a>
            <a href="{{ route('education.programs.print', array_filter(['program' => $P->id, 'zone' => request('zone')])) }}" target="_blank" class="btn bg-primary/25 text-primary hover:bg-primary hover:text-white"><i class="mgc_print_line me-1"></i>Print list</a>
            @can('education.create')
            @if($P->isOpen())
            <a href="{{ route('education.applications.create', ['program' => $P->id]) }}" class="btn bg-primary text-white"><i class="mgc_add_line me-1"></i>Add beneficiary</a>
            @endif
            @endcan
            @can('education.edit')
            <a href="{{ route('education.programs.edit', $P) }}" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white"><i class="mgc_edit_line me-1"></i>Edit</a>
            @endcan
            @can('education.delete')
            <button type="button" onclick="confirmDeleteProgram()" class="btn bg-danger/25 text-danger hover:bg-danger hover:text-white" title="Delete"><i class="mgc_delete_line"></i></button>
            <form id="delete-program-form" method="POST" action="{{ route('education.programs.destroy', $P) }}" class="hidden">@csrf @method('DELETE')</form>
            @endcan
        </div>
    </div>
</div>

{{-- ── Numbers ── --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="card p-5">
        <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Slots</p>
        @if($P->slots !== null)
        <p class="text-2xl font-bold text-gray-800 dark:text-gray-100">{{ $slotsUsed }} <span class="text-base font-medium text-gray-400">/ {{ $P->slots }}</span></p>
        <div class="w-full h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full mt-2"><div class="h-1.5 rounded-full {{ $slotsUsed >= $P->slots ? 'bg-danger' : 'bg-primary' }}" style="width: {{ min(100, $P->slots ? round($slotsUsed / $P->slots * 100) : 0) }}%"></div></div>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ max(0, $P->slots - $slotsUsed) }} left</p>
        @else
        <p class="text-2xl font-bold text-gray-800 dark:text-gray-100">{{ $slotsUsed }}</p>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">approved or released · no limit</p>
        @endif
    </div>
    <div class="card p-5">
        <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">For review</p>
        <p class="text-2xl font-bold text-warning">{{ number_format($counts['pending'] ?? 0) }}</p>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ number_format($counts['waitlisted'] ?? 0) }} waitlisted</p>
    </div>
    <div class="card p-5">
        <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Approved · not yet released</p>
        <p class="text-2xl font-bold text-primary">{{ number_format($counts['approved'] ?? 0) }}</p>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ number_format($counts['released'] ?? 0) }} released</p>
    </div>
    <div class="card p-5">
        <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Amount released</p>
        <p class="text-2xl font-bold text-success">₱{{ number_format($released, 2) }}</p>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">₱{{ number_format((float) $P->amount, 2) }} each release</p>
    </div>
</div>

<div class="grid lg:grid-cols-4 gap-6">
    {{-- ── Requirements ── --}}
    <div class="card self-start">
        <div class="card-header"><h4 class="card-title">Requirements</h4></div>
        <div class="p-5">
            @forelse($P->requirements as $r)
            <div class="flex items-start gap-2 py-1.5 text-sm">
                <i class="mgc_list_check_line text-gray-400 mt-0.5"></i>
                <span class="text-gray-700 dark:text-gray-200">{{ $r->name }}
                    @unless($r->is_required)<span class="text-xs text-gray-400">(optional)</span>@endunless
                </span>
            </div>
            @empty
            <p class="text-sm text-gray-400">No requirements listed.</p>
            @endforelse
        </div>
    </div>

    {{-- ── Beneficiaries ── --}}
    <div class="card lg:col-span-3">
        <div class="card-header">
            <div class="flex justify-between items-center gap-3">
                <h4 class="card-title">Beneficiaries</h4>
                @if($canRelease && $hasApproved)
                <button type="button" id="bulk-release-btn" onclick="openBulkRelease()" disabled class="btn btn-sm bg-success text-white disabled:opacity-50">
                    <i class="mgc_wallet_3_line me-1"></i>Mark ticked as released (<span id="bulk-count">0</span>)
                </button>
                @endif
            </div>
        </div>

        <form method="GET" class="px-6 pt-4 pb-2 flex flex-wrap gap-3 items-end">
            <div class="flex-1 min-w-[12rem]">
                <div class="relative">
                    <i class="mgc_search_line absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm pointer-events-none"></i>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Student, school, course…" class="form-input ps-9 text-sm w-full">
                </div>
            </div>
            <select name="status" class="form-select text-sm w-40" onchange="this.form.submit()">
                <option value="">All statuses</option>
                @foreach(\App\Models\EduApplication::STATUSES as $k => [$label])
                <option value="{{ $k }}" @selected(request('status') === $k)>{{ $label }} ({{ $counts[$k] ?? 0 }})</option>
                @endforeach
            </select>
            <select name="zone" class="form-select text-sm w-40" onchange="this.form.submit()">
                <option value="">All zones</option>
                @foreach($zones as $z)
                <option value="{{ $z->id }}" @selected((int) request('zone') === $z->id)>{{ $z->description }}</option>
                @endforeach
            </select>
            <select name="level" class="form-select text-sm w-36" onchange="this.form.submit()">
                <option value="">All levels</option>
                @foreach(\App\Models\EduProgram::LEVELS as $k => $label)
                @if(in_array($k, $P->levels ?? [], true))
                <option value="{{ $k }}" @selected(request('level') === $k)>{{ $label }}</option>
                @endif
                @endforeach
            </select>
            <select name="location" class="form-select text-sm w-40" onchange="this.form.submit()">
                <option value="">Any school location</option>
                @foreach($locLabels as $k => $label)
                <option value="{{ $k }}" @selected(request('location') === $k)>{{ $label }}</option>
                @endforeach
            </select>
            @if($filtersOn)
            <a href="{{ route('education.programs.show', $P) }}" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white"><i class="mgc_close_line me-1"></i>Clear</a>
            @endif
        </form>

        <div class="overflow-x-auto mt-2">
            <table class="table min-w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        @if($canRelease && $hasApproved)
                        <th class="ps-6 py-3 w-8"><input type="checkbox" id="check-all" class="form-checkbox rounded text-primary" title="Tick all approved"></th>
                        @endif
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Student</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">School</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Requirements</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Status</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Released</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($applications as $a)
                    @php $chk = $a->checklist(); @endphp
                    <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40 cursor-pointer" onclick="if (!event.target.closest('a, input, label')) location.href='{{ route('education.applications.show', $a) }}'">
                        @if($canRelease && $hasApproved)
                        <td class="ps-6 py-3 align-top">
                            @if($a->status === 'approved')
                            <input type="checkbox" value="{{ $a->id }}" class="bulk-check form-checkbox rounded text-primary">
                            @endif
                        </td>
                        @endif
                        <td class="px-5 py-3 align-top">
                            <a href="{{ route('education.applications.show', $a) }}" class="font-medium text-gray-800 dark:text-gray-100 hover:text-primary">{{ $a->studentName() }}</a>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ collect([$a->citizen?->addressZone?->description, $a->levelLabel(true) . ($a->year_level ? ' · ' . $a->year_level : '')])->filter()->implode(' · ') }}</p>
                        </td>
                        <td class="px-5 py-3 align-top">
                            <p class="text-gray-800 dark:text-gray-100">{{ $a->school_name }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $a->locationLabel() }}{{ $a->course ? ' · ' . $a->course : '' }}</p>
                        </td>
                        <td class="px-5 py-3 align-top whitespace-nowrap">
                            @if($chk['total'])
                            @include('partials.dot-pill', ['label' => "{$chk['done']} / {$chk['total']}" . ($chk['missing'] ? ' · incomplete' : ' · complete'), 'tone' => $chk['missing'] ? 'yellow' : 'green'])
                            @else
                            <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 align-top">@include('partials.dot-pill', ['label' => $a->statusLabel(), 'tone' => $a->statusTone()])</td>
                        <td class="px-5 py-3 align-top text-right whitespace-nowrap text-gray-800 dark:text-gray-100">
                            {{ $a->releases->isNotEmpty() ? '₱' . number_format($a->releases->sum('amount'), 2) : '—' }}
                            @if($a->releases->count() > 1)<p class="text-xs text-gray-400">{{ $a->releases->count() }} releases</p>@endif
                        </td>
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
</div>

{{-- ── Bulk release modal ── --}}
@if($canRelease && $hasApproved)
<div id="bulk-release-modal" class="fc-modal hidden w-full h-full fixed top-0 start-0 z-50">
    <div class="fc-modal-open:opacity-100 fc-modal-open:duration-500 opacity-0 transition-all sm:max-w-lg sm:w-full m-3 sm:mx-auto">
        <form method="POST" action="{{ route('education.programs.release', $P) }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-lg">
            @csrf
            <div class="flex justify-between items-center py-3 px-4 border-b dark:border-gray-700">
                <h3 class="font-bold text-gray-800 dark:text-white">Mark as released</h3>
                <button type="button" data-fc-dismiss="modal"><i class="mgc_close_line text-xl text-gray-500 dark:text-gray-400"></i></button>
            </div>
            <div class="p-4 space-y-4">
                <p class="text-sm text-gray-600 dark:text-gray-300"><span id="bulk-count-2">0</span> approved student(s) will each get one release, received by the student.</p>
                <div id="bulk-ids"></div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Amount each</label>
                        <input type="number" name="amount" value="{{ (float) $P->amount }}" min="0" step="0.01" required class="form-input w-full">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Release date</label>
                        <input type="date" name="released_on" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required class="form-input w-full">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Voucher / reference no.</label>
                    <input type="text" name="reference" maxlength="100" class="form-input w-full" placeholder="Optional">
                </div>
            </div>
            <div class="flex justify-end gap-2 py-3 px-4 border-t dark:border-gray-700">
                <button type="button" data-fc-dismiss="modal" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white">Cancel</button>
                <button type="submit" class="btn bg-success text-white"><i class="mgc_check_line me-1"></i>Mark as released</button>
            </div>
        </form>
    </div>
</div>
<button type="button" id="bulk-release-open" data-fc-type="modal" data-fc-target="bulk-release-modal" class="hidden"></button>
@endif
@endsection

@push('inline-scripts')
<script>
function confirmDeleteProgram() {
    Swal.fire({
        title: 'Delete this program?',
        text: 'Only a program without beneficiaries can be deleted.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, delete',
        reverseButtons: true,
        didOpen: () => document.querySelector('.swal2-confirm').style.setProperty('background-color', '#fa5c7c', 'important'),
    }).then(r => { if (r.isConfirmed) document.getElementById('delete-program-form').submit(); });
}

(function () {
    const btn = document.getElementById('bulk-release-btn');
    if (!btn) return;
    const checks = () => [...document.querySelectorAll('.bulk-check')];
    const update = () => {
        const n = checks().filter(c => c.checked).length;
        document.getElementById('bulk-count').textContent = n;
        btn.disabled = n === 0;
    };
    document.querySelectorAll('.bulk-check').forEach(c => c.addEventListener('change', update));
    document.getElementById('check-all')?.addEventListener('change', e => { checks().forEach(c => c.checked = e.target.checked); update(); });

    window.openBulkRelease = function () {
        const ids = checks().filter(c => c.checked).map(c => c.value);
        if (!ids.length) return;
        document.getElementById('bulk-ids').innerHTML = ids.map(id => `<input type="hidden" name="ids[]" value="${id}">`).join('');
        document.getElementById('bulk-count-2').textContent = ids.length;
        document.getElementById('bulk-release-open').click();
    };
})();
</script>
@endpush
