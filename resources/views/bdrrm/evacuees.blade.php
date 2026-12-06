@extends('layouts.vertical', [
    'title'       => 'Evacuees',
    'tagline'     => $incident->name,
    'breadcrumbs' => [
        ['label' => 'BDRRM', 'url' => route('bdrrm.index')],
        ['label' => $incident->name, 'url' => route('bdrrm.show', $incident)],
        ['label' => 'Evacuees', 'url' => ''],
    ],
    'mode'        => $mode ?? '',
    'demo'        => $demo ?? '',
])

@section('content')
@php
    $status = request('status', 'inside');
    $canMove = auth()->user()->can('bdrrm.checkin');
    $statusOptions = ['inside' => 'Inside a center', 'away' => 'Not inside (all others)']
        + collect(\App\Models\BdrrmEvacuee::STATUSES)->except('inside')->map(fn ($s) => $s[0])->all()
        + ['all' => 'Everyone recorded'];
@endphp

@foreach(['success' => ['success', 'mgc_check_circle_line'], 'error' => ['danger', 'mgc_alert_line']] as $key => [$tone, $icon])
@if(session($key))
<div class="mb-4 p-4 rounded-lg bg-{{ $tone }}/10 border border-{{ $tone }}/30 flex gap-3">
    <i class="{{ $icon }} text-{{ $tone }} text-xl mt-0.5 shrink-0"></i>
    <p class="text-sm text-{{ $tone }} font-medium">{{ session($key) }}</p>
</div>
@endif
@endforeach
@if($errors->any())
<div class="mb-4 p-4 rounded-lg bg-danger/10 border border-danger/30 flex gap-3">
    <i class="mgc_alert_line text-danger text-xl mt-0.5 shrink-0"></i>
    <p class="text-sm text-danger font-medium">{{ $errors->first() }}</p>
</div>
@endif

<div class="card">
    <div class="card-header">
        <div class="flex justify-between items-center gap-2 flex-wrap">
            <h4 class="card-title">{{ number_format($evacuees->total()) }} {{ $evacuees->total() === 1 ? 'person' : 'people' }}</h4>
            <div class="flex gap-2">
                @if($incident->isActive() && $canMove)
                <a href="{{ route('bdrrm.checkin', array_filter([$incident, 'center' => request('center')])) }}" class="btn bg-success text-white"><i class="mgc_qrcode_line me-1"></i>Check-in</a>
                @endif
                <a href="{{ route('bdrrm.evacuees.print', [$incident] + request()->only(['status', 'center', 'zone', 'type', 'search'])) }}" target="_blank" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white"><i class="mgc_print_line me-1"></i>Print</a>
            </div>
        </div>
    </div>

    <form method="GET" class="px-6 pt-4 pb-2 flex flex-wrap gap-3 items-end">
        <div class="flex-1 min-w-[12rem]">
            <div class="relative">
                <i class="mgc_search_line absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm pointer-events-none"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Name…" class="form-input ps-9 text-sm w-full">
            </div>
        </div>
        <select name="status" class="form-select text-sm w-52" onchange="this.form.submit()">
            @foreach($statusOptions as $k => $label)<option value="{{ $k }}" @selected($status === $k)>{{ $label }}</option>@endforeach
        </select>
        <select name="center" class="form-select text-sm w-48" onchange="this.form.submit()">
            <option value="">All centers</option>
            @foreach($incident->centers as $c)<option value="{{ $c->id }}" @selected((int) request('center') === $c->id)>{{ $c->name }}</option>@endforeach
        </select>
        <select name="zone" class="form-select text-sm w-40" onchange="this.form.submit()">
            <option value="">All zones</option>
            @foreach($zones as $z)<option value="{{ $z->id }}" @selected((int) request('zone') === $z->id)>{{ $z->description }}</option>@endforeach
        </select>
        <select name="type" class="form-select text-sm w-40" onchange="this.form.submit()">
            <option value="">Residents and others</option>
            <option value="resident" @selected(request('type') === 'resident')>Residents only</option>
            <option value="non_resident" @selected(request('type') === 'non_resident')>Non-residents only</option>
        </select>
        <button type="submit" class="btn bg-primary text-white"><i class="mgc_search_line me-1"></i>Filter</button>
        @if(request()->hasAny(['search', 'status', 'center', 'zone', 'type']))
        <a href="{{ route('bdrrm.evacuees', $incident) }}" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white"><i class="mgc_close_line me-1"></i>Clear</a>
        @endif
    </form>

    <form id="move-form" method="POST" action="{{ route('bdrrm.evacuees.move', $incident) }}">
        @csrf
        @if($canMove)
        <div id="bulk-bar" class="hidden mx-6 my-2 p-3 rounded-lg bg-primary/10 flex flex-wrap items-center gap-2">
            <span class="text-sm font-medium text-primary"><span id="sel-count">0</span> ticked:</span>
            <select name="action" id="bulk-action" class="form-select text-sm w-56">
                <option value="went_home">Check out: back home</option>
                @if($incident->isActive() && $incident->centers->count())<option value="transfer">Transfer to another center</option>@endif
                @foreach(collect(\App\Models\BdrrmEvacuee::AWAY)->reject(fn ($k) => $k === 'went_home') as $k)
                <option value="{{ $k }}">Mark: {{ \App\Models\BdrrmEvacuee::STATUSES[$k][0] }}</option>
                @endforeach
                <option value="remove">Remove from the list (recorded by mistake)</option>
            </select>
            <select name="center_id" id="bulk-center" class="form-select text-sm w-48 hidden">
                @foreach($incident->centers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
            </select>
            <button type="button" onclick="applyBulk()" class="btn btn-sm bg-primary text-white">Apply</button>
        </div>
        @endif

        <div class="overflow-x-auto mt-2">
            <table class="table min-w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        @if($canMove)<th class="px-4 py-3 w-8"><input type="checkbox" id="check-all" class="form-checkbox rounded text-primary"></th>@endif
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Household</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Zone</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Checked in</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Last update</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($evacuees as $e)
                    @php
                        $c = $e->citizen;
                        $flags = \App\Support\Evacuation::flags($e->displayAge(), (int) $c?->is_pwd === 1, (int) $c?->is_soloparents === 1, $e->is_pregnant, $e->is_lactating);
                        $sex = $e->displaySex();
                    @endphp
                    <tr class="border-b dark:border-gray-700">
                        @if($canMove)<td class="px-4 py-3"><input type="checkbox" name="ids[]" value="{{ $e->id }}" class="form-checkbox rounded text-primary row-cb"></td>@endif
                        <td class="px-5 py-3">
                            @if($c)
                            <a href="{{ route('citizens.show', $c->id) }}" class="font-medium text-gray-800 dark:text-gray-100 hover:text-primary">{{ $e->displayName() }}</a>
                            @else
                            <span class="font-medium text-gray-800 dark:text-gray-100">{{ $e->displayName() }}</span> <span class="text-xs text-warning">Non-resident</span>
                            @endif
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                {{ collect([$e->displayAge() !== null ? $e->displayAge() . ' yrs' : null, $sex === 1 ? 'Male' : ($sex === 2 ? 'Female' : null), $e->origin ? 'From ' . $e->origin : null])->filter()->implode(' · ') }}
                                @foreach($flags as $f)<span class="inline-flex py-0.5 px-2 rounded-full text-xs font-medium bg-orange-100 text-orange-800 ms-1">{{ $f }}</span>@endforeach
                            </p>
                        </td>
                        <td class="px-5 py-3 text-gray-700 dark:text-gray-200">{{ $e->household?->formatted_id ?? ($e->family_label ?: '—') }}</td>
                        <td class="px-5 py-3 text-gray-700 dark:text-gray-200">{{ $e->zone?->description ?? '—' }}</td>
                        <td class="px-5 py-3">
                            @include('partials.dot-pill', ['label' => $e->statusLabel(), 'tone' => $e->statusTone()])
                            @if($e->status !== 'inside' && $e->center && $e->checked_in_at)<p class="text-xs text-gray-400 mt-0.5">Was at {{ $e->center->name }}</p>@endif
                        </td>
                        <td class="px-5 py-3 text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ $e->checked_in_at?->format('M d, Y g:i A') ?? '—' }}</td>
                        <td class="px-5 py-3 text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ $e->updated_at->format('M d, Y g:i A') }}@if($e->recorder)<span class="block text-xs">{{ $e->recorder->name }}</span>@endif</td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center py-12 text-gray-400"><i class="mgc_box_3_line text-4xl mb-2 block opacity-30"></i>No records found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>
    @if($evacuees->hasPages())<div class="p-4">{{ $evacuees->links() }}</div>@endif
</div>
@endsection

@if($canMove)
@push('inline-scripts')
<script>
(function () {
    const cbs = () => [...document.querySelectorAll('.row-cb')];
    const update = () => {
        const n = cbs().filter(c => c.checked).length;
        document.getElementById('sel-count').textContent = n;
        document.getElementById('bulk-bar').classList.toggle('hidden', n === 0);
    };
    document.getElementById('check-all')?.addEventListener('change', e => { cbs().forEach(c => c.checked = e.target.checked); update(); });
    document.addEventListener('change', e => { if (e.target.classList.contains('row-cb')) update(); });
    const act = document.getElementById('bulk-action');
    act.addEventListener('change', () => document.getElementById('bulk-center').classList.toggle('hidden', act.value !== 'transfer'));
    window.applyBulk = function () {
        const n = cbs().filter(c => c.checked).length, label = act.options[act.selectedIndex].text;
        Swal.fire({
            title: 'Apply to ' + n + (n === 1 ? ' person?' : ' people?'), text: label, icon: 'question',
            showCancelButton: true, confirmButtonText: 'Apply', reverseButtons: true,
            didOpen: () => document.querySelector('.swal2-confirm').style.setProperty('background-color', act.value === 'remove' ? '#fa5c7c' : '#727cf5', 'important'),
        }).then(r => { if (r.isConfirmed) document.getElementById('move-form').submit(); });
    };
})();
</script>
<style>.swal2-cancel.swal2-styled { background-color: #6c757d !important; }</style>
@endpush
@endif
