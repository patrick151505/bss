@extends('layouts.vertical', [
    'title'       => $incident->name,
    'tagline'     => collect([$incident->typeLabel(), $incident->alert_level, $incident->zoneNames()])->filter()->implode(' · '),
    'breadcrumbs' => [
        ['label' => 'BDRRM', 'url' => route('bdrrm.index')],
        ['label' => $incident->name, 'url' => ''],
    ],
    'mode'        => $mode ?? '',
    'demo'        => $demo ?? '',
])

@section('content')
@php
    $active = $incident->isActive();
    $hh = $households;
    $kpis = [
        ['Inside centers now', number_format($stats['inside']), number_format($stats['inside_households']) . ' households · ' . number_format($stats['inside_families']) . ' families', 'mgc_home_3_line', 'primary'],
        ['Served so far', number_format($stats['served']), number_format($stats['served_households']) . ' households · ' . number_format($stats['served_families']) . ' families', 'mgc_group_line', 'info'],
        ['Safe elsewhere', number_format($stats['outside']), number_format($stats['outside_households']) . ' households · ' . number_format($stats['outside_families']) . ' families', 'mgc_safe_shield_line', 'success'],
        ['Missing', number_format($stats['missing']), number_format($stats['injured']) . ' injured · ' . number_format($stats['deceased']) . ' deceased', 'mgc_alert_line', 'danger'],
        ['Households accounted for', number_format($hh['complete']) . ' / ' . number_format($hh['total']), number_format($hh['partial']) . ' partly · ' . number_format($hh['none']) . ' not yet', 'mgc_check_circle_line', 'warning'],
    ];
@endphp

@foreach(['success' => ['success', 'mgc_check_circle_line'], 'error' => ['danger', 'mgc_alert_line']] as $key => [$tone, $icon])
@if(session($key))
<div class="mb-4 p-4 rounded-lg bg-{{ $tone }}/10 border border-{{ $tone }}/30 flex gap-3">
    <i class="{{ $icon }} text-{{ $tone }} text-xl mt-0.5 shrink-0"></i>
    <p class="text-sm text-{{ $tone }} font-medium">{{ session($key) }}</p>
</div>
@endif
@endforeach

<div class="card p-5 mb-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-full {{ $active ? 'bg-danger/10' : 'bg-gray-100 dark:bg-gray-700' }} flex items-center justify-center shrink-0">
                <i class="{{ $incident->typeIcon() }} {{ $active ? 'text-danger' : 'text-gray-500' }} text-2xl"></i>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    @include('partials.dot-pill', ['label' => $incident->statusLabel(), 'tone' => $incident->statusTone()])
                    <span class="text-sm text-gray-500 dark:text-gray-400">
                        {{ $incident->started_at->format('M d, Y g:i A') }}{{ $incident->ended_at ? ' to ' . $incident->ended_at->format('M d, Y g:i A') : ' · ongoing' }}
                    </span>
                </div>
                @if($incident->description)<p class="text-sm text-gray-700 dark:text-gray-200 mt-1">{{ $incident->description }}</p>@endif
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            @if($active)
            @can('bdrrm.checkin')
            <a href="{{ route('bdrrm.checkin', $incident) }}" class="btn bg-success text-white"><i class="mgc_qrcode_line me-1"></i>Check-in</a>
            @endcan
            @endif
            <a href="{{ route('bdrrm.evacuees', $incident) }}" class="btn bg-primary/25 text-primary hover:bg-primary hover:text-white"><i class="mgc_list_check_line me-1"></i>Evacuee list</a>
            <a href="{{ route('bdrrm.evacuees.print', $incident) }}" target="_blank" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white"><i class="mgc_print_line me-1"></i>Print masterlist</a>
            @can('bdrrm.manage')
            <a href="{{ route('bdrrm.edit', $incident) }}" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white"><i class="mgc_edit_line me-1"></i>Edit</a>
            <form id="status-form" method="POST" action="{{ route('bdrrm.status', $incident) }}" class="inline">@csrf
                <input type="hidden" name="status" value="{{ $active ? 'closed' : 'active' }}">
                <button type="button" onclick="setStatus()" class="btn {{ $active ? 'bg-danger/25 text-danger hover:bg-danger' : 'bg-success/25 text-success hover:bg-success' }} hover:text-white">
                    <i class="{{ $active ? 'mgc_lock_line' : 'mgc_refresh_2_line' }} me-1"></i>{{ $active ? 'Close incident' : 'Reopen' }}
                </button>
            </form>
            @if(! $active)
            <form id="delete-form" method="POST" action="{{ route('bdrrm.destroy', $incident) }}" class="inline">@csrf @method('DELETE')
                <button type="button" onclick="deleteIncident()" class="btn bg-danger/25 text-danger hover:bg-danger hover:text-white" title="Delete"><i class="mgc_delete_line"></i></button>
            </form>
            @endif
            @endcan
        </div>
    </div>
</div>

<div class="grid sm:grid-cols-2 xl:grid-cols-5 gap-4 mb-6">
    @foreach($kpis as [$label, $value, $sub, $icon, $tone])
    <div class="card p-5">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-{{ $tone }}/10 flex items-center justify-center shrink-0">
                <i class="{{ $icon }} text-{{ $tone }} text-2xl"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">{{ $label }}</p>
                <p class="text-2xl font-bold text-gray-800 dark:text-gray-100">{{ $value }}</p>
                <p class="text-xs text-gray-400 truncate">{{ $sub }}</p>
            </div>
        </div>
    </div>
    @endforeach
</div>

<div class="grid lg:grid-cols-3 gap-6 mb-6">
    <div class="card lg:col-span-2">
        <div class="card-header"><h4 class="card-title">Evacuation centers</h4></div>
        <div class="overflow-x-auto">
            <table class="table min-w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Center</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Inside now</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Seniors</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">PWD</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Children</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400 w-44">Capacity</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Served</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($perCenter as $p)
                    @php $bar = $p['pct'] === null ? null : ($p['pct'] >= 100 ? 'bg-danger' : ($p['pct'] >= 80 ? 'bg-warning' : 'bg-success')); @endphp
                    <tr class="border-b dark:border-gray-700">
                        <td class="px-5 py-3">
                            <p class="font-medium text-gray-800 dark:text-gray-100">{{ $p['center']->name }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ collect([$p['center']->zone?->description, $p['center']->contact_person, $p['center']->contact_number])->filter()->implode(' · ') }}</p>
                        </td>
                        <td class="px-5 py-3 text-gray-800 dark:text-gray-100 whitespace-nowrap"><b>{{ number_format($p['inside']) }}</b> persons
                            <span class="block text-xs text-gray-500 dark:text-gray-400">{{ number_format($p['counts']['households']) }} households · {{ number_format($p['counts']['families']) }} families</span></td>
                        @foreach([$p['counts']['groups']['senior'], $p['counts']['groups']['pwd'], $p['counts']['children']] as $g)
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-gray-100 whitespace-nowrap">{{ number_format($g['persons']) }}<span class="block text-xs text-gray-400">{{ number_format($g['households']) }} HH</span></td>
                        @endforeach
                        <td class="px-5 py-3">
                            @if($p['pct'] === null)
                            <span class="text-gray-400">Not set</span>
                            @else
                            <div class="flex items-center gap-2">
                                <div class="flex-1 h-2 bg-gray-100 dark:bg-gray-700 rounded-full"><div class="h-2 rounded-full {{ $bar }}" style="width: {{ min(100, $p['pct']) }}%"></div></div>
                                <span class="text-xs whitespace-nowrap {{ $p['pct'] >= 100 ? 'text-danger font-semibold' : 'text-gray-500 dark:text-gray-400' }}">{{ $p['pct'] }}% of {{ number_format($p['center']->capacity) }}</span>
                            </div>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-gray-700 dark:text-gray-200">{{ number_format($p['served']) }}</td>
                        <td class="px-5 py-3 text-end whitespace-nowrap">
                            @if($active)
                            @can('bdrrm.checkin')
                            <a href="{{ route('bdrrm.checkin', [$incident, 'center' => $p['center']->id]) }}" class="btn btn-sm bg-success/25 text-success hover:bg-success hover:text-white" title="Check-in here"><i class="mgc_qrcode_line"></i></a>
                            @endcan
                            @endif
                            <a href="{{ route('bdrrm.evacuees', [$incident, 'center' => $p['center']->id]) }}" class="btn btn-sm bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white" title="Who is inside"><i class="mgc_list_check_line"></i></a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center py-10 text-gray-400">
                        <i class="mgc_building_4_line text-4xl mb-2 block opacity-30"></i>No centers opened.
                        @can('bdrrm.manage')<a href="{{ route('bdrrm.edit', $incident) }}" class="text-primary hover:underline">Open centers</a>@endcan
                    </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h4 class="card-title">Inside now by group</h4>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Households = households with at least one such member inside.</p>
        </div>
        <table class="table min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-5 py-2 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Group</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Persons</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Households</th>
                </tr>
            </thead>
            <tbody>
                @php $ic = $insideCounts; @endphp
                @foreach(\App\Support\Evacuation::GROUPS as $k => $label)
                @continue($k === 'unknown' && ! $ic['groups'][$k]['persons'])
                @if($k === 'pwd')
                <tr class="border-b dark:border-gray-700 bg-gray-50/60 dark:bg-gray-700/30">
                    <td class="px-5 py-1.5 font-medium text-gray-700 dark:text-gray-200">Children 0 to 17 (total)</td>
                    <td class="px-4 py-1.5 text-right font-semibold text-gray-800 dark:text-gray-100">{{ number_format($ic['children']['persons']) }}</td>
                    <td class="px-4 py-1.5 text-right text-gray-700 dark:text-gray-200">{{ number_format($ic['children']['households']) }}</td>
                </tr>
                @endif
                <tr class="border-b dark:border-gray-700">
                    <td class="px-5 py-1.5 text-gray-600 dark:text-gray-300">{{ $label }}</td>
                    <td class="px-4 py-1.5 text-right font-semibold text-gray-800 dark:text-gray-100">{{ number_format($ic['groups'][$k]['persons']) }}</td>
                    <td class="px-4 py-1.5 text-right text-gray-700 dark:text-gray-200">{{ number_format($ic['groups'][$k]['households']) }}</td>
                </tr>
                @endforeach
                <tr class="border-b dark:border-gray-700">
                    <td class="px-5 py-1.5 text-gray-600 dark:text-gray-300">Male / Female</td>
                    <td class="px-4 py-1.5 text-right font-semibold text-gray-800 dark:text-gray-100" colspan="2">{{ number_format($stats['male']) }} / {{ number_format($stats['female']) }}</td>
                </tr>
                <tr>
                    <td class="px-5 py-1.5 text-gray-600 dark:text-gray-300">Non-residents</td>
                    <td class="px-4 py-1.5 text-right font-semibold text-gray-800 dark:text-gray-100" colspan="2">{{ number_format($stats['non_residents']) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-6 mb-6">
    <div class="card">
        <div class="card-header">
            <h4 class="card-title">Households per zone</h4>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Accounted for = every member is in a center, safe elsewhere, home, injured or deceased (not missing).</p>
        </div>
        <div class="overflow-x-auto">
            <table class="table min-w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Zone</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Households</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">All accounted</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Partly</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Not yet</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Households in a center</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Persons inside</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($hh['perZone'] as $z)
                    <tr class="border-b dark:border-gray-700">
                        <td class="px-5 py-2.5 text-gray-800 dark:text-gray-100">{{ $z['name'] }}</td>
                        <td class="px-4 py-2.5 text-right text-gray-700 dark:text-gray-200">{{ number_format($z['total']) }}</td>
                        <td class="px-4 py-2.5 text-right text-success font-medium">{{ number_format($z['complete']) }}</td>
                        <td class="px-4 py-2.5 text-right {{ $z['partial'] ? 'text-warning font-medium' : 'text-gray-400' }}">{{ number_format($z['partial']) }}</td>
                        <td class="px-4 py-2.5 text-right text-gray-500 dark:text-gray-400">{{ number_format($z['none']) }}</td>
                        <td class="px-4 py-2.5 text-right text-gray-700 dark:text-gray-200">{{ number_format($z['hh_inside']) }}</td>
                        <td class="px-4 py-2.5 text-right text-gray-700 dark:text-gray-200">{{ number_format($z['inside']) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center py-10 text-gray-400">No households in the affected zones.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h4 class="card-title">Households with members not yet accounted for</h4>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Some members are recorded, others are not yet or are missing. Check on them.</p>
        </div>
        <div class="max-h-[28rem] overflow-y-auto">
            @forelse($hh['partialList'] as $h)
            <div class="px-5 py-3 border-b dark:border-gray-700 flex justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-medium text-gray-800 dark:text-gray-100">{{ $h['head'] }} <span class="text-xs text-gray-400">{{ $h['code'] }} · {{ $h['zone_name'] }}</span></p>
                    <p class="text-sm text-warning">Not accounted for: {{ implode(', ', $h['missing']) }}</p>
                </div>
                @if($active)
                @can('bdrrm.checkin')
                <a href="{{ route('bdrrm.checkin', [$incident, 'citizen' => $h['head_id']]) }}" class="btn btn-sm bg-primary/25 text-primary hover:bg-primary hover:text-white self-start whitespace-nowrap">Update</a>
                @endcan
                @endif
            </div>
            @empty
            <p class="text-center py-10 text-gray-400"><i class="mgc_check_circle_line text-4xl mb-2 block opacity-30"></i>None. Households are either fully accounted for or not recorded yet.</p>
            @endforelse
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="flex justify-between items-center">
            <h4 class="card-title">Missing, injured and deceased</h4>
            <a href="{{ route('bdrrm.evacuees', [$incident, 'status' => 'missing']) }}" class="text-sm text-primary hover:underline">Open list</a>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="table min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Zone</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Since</th>
                </tr>
            </thead>
            <tbody>
                @forelse($attention as $e)
                <tr class="border-b dark:border-gray-700">
                    <td class="px-5 py-2.5 text-gray-800 dark:text-gray-100">{{ $e->displayName() }}@if($e->displayAge() !== null)<span class="text-xs text-gray-400"> · {{ $e->displayAge() }} yrs</span>@endif</td>
                    <td class="px-5 py-2.5 text-gray-700 dark:text-gray-200">{{ $e->zone?->description ?? '—' }}</td>
                    <td class="px-5 py-2.5">@include('partials.dot-pill', ['label' => $e->statusLabel(), 'tone' => $e->statusTone()])</td>
                    <td class="px-5 py-2.5 text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ $e->updated_at->format('M d, Y g:i A') }}</td>
                </tr>
                @empty
                <tr><td colspan="4" class="text-center py-10 text-gray-400"><i class="mgc_safe_shield_line text-4xl mb-2 block opacity-30"></i>Nobody reported missing, injured or deceased.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('inline-scripts')
<script>
function setStatus() {
    const closing = {{ $active ? 'true' : 'false' }};
    Swal.fire({
        title: closing ? 'Close this incident?' : 'Reopen this incident?',
        text: closing ? 'Everyone still inside a center ({{ $stats['inside'] }}) will be checked out as back home. Check-in stops. You can reopen it later.' : 'Staff can check people in again.',
        icon: 'question', showCancelButton: true, confirmButtonText: closing ? 'Close incident' : 'Reopen', reverseButtons: true,
        didOpen: () => document.querySelector('.swal2-confirm').style.setProperty('background-color', closing ? '#fa5c7c' : '#727cf5', 'important'),
    }).then(r => { if (r.isConfirmed) document.getElementById('status-form').submit(); });
}
function deleteIncident() {
    Swal.fire({
        title: 'Delete this incident?', text: 'Its evacuee records will no longer be shown.', icon: 'warning',
        showCancelButton: true, confirmButtonText: 'Delete', reverseButtons: true,
        didOpen: () => document.querySelector('.swal2-confirm').style.setProperty('background-color', '#fa5c7c', 'important'),
    }).then(r => { if (r.isConfirmed) document.getElementById('delete-form').submit(); });
}
</script>
<style>.swal2-cancel.swal2-styled { background-color: #6c757d !important; }</style>
@endpush
