@extends('layouts.vertical', [
    'title'         => 'BDRRM Incidents',
    'sub_title'     => 'BDRRM',
    'sub_title_url' => route('bdrrm.index'),
    'tagline'       => 'Disasters, evacuation centers and who is accounted for',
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
        <div class="flex justify-between items-center gap-3 flex-wrap">
            <h4 class="card-title">Incidents</h4>
            <div class="flex gap-2">
                <a href="{{ route('bdrrm.centers.index') }}" class="btn bg-primary/25 text-primary hover:bg-primary hover:text-white"><i class="mgc_building_4_line me-1"></i>Evacuation centers</a>
                @can('bdrrm.manage')
                <a href="{{ route('bdrrm.create') }}" class="btn bg-primary text-white"><i class="mgc_add_line me-1"></i>New incident</a>
                @endcan
            </div>
        </div>
    </div>

    <form method="GET" class="px-6 pt-4 pb-2 flex flex-wrap gap-3 items-end">
        <div class="flex-1 min-w-[13rem]">
            <div class="relative">
                <i class="mgc_search_line absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm pointer-events-none"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Incident name…" class="form-input ps-9 text-sm w-full">
            </div>
        </div>
        <select name="status" class="form-select text-sm w-40" onchange="this.form.submit()">
            <option value="">All statuses</option>
            @foreach(\App\Models\BdrrmIncident::STATUSES as $k => [$label])
            <option value="{{ $k }}" @selected(request('status') === $k)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn bg-primary text-white"><i class="mgc_search_line me-1"></i>Filter</button>
        @if(request()->hasAny(['search', 'status']))
        <a href="{{ route('bdrrm.index') }}" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white"><i class="mgc_close_line me-1"></i>Clear</a>
        @endif
    </form>

    <div class="overflow-x-auto mt-2">
        <table class="table min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Incident</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">When</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Centers</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Inside now</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Missing</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Status</th>
                    <th class="px-6 py-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($incidents as $i)
                <tr class="border-b dark:border-gray-700">
                    <td class="px-5 py-3">
                        <a href="{{ route('bdrrm.show', $i) }}" class="font-medium text-gray-800 dark:text-gray-100 hover:text-primary"><i class="{{ $i->typeIcon() }} me-1 text-gray-400"></i>{{ $i->name }}</a>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ collect([$i->typeLabel(), $i->alert_level, $i->zoneNames()])->filter()->implode(' · ') }}</p>
                    </td>
                    <td class="px-5 py-3 text-gray-700 dark:text-gray-200 whitespace-nowrap">
                        {{ $i->started_at->format('M d, Y') }}
                        @if($i->ended_at)<span class="text-gray-400"> to {{ $i->ended_at->format('M d, Y') }}</span>@endif
                    </td>
                    <td class="px-5 py-3 text-gray-700 dark:text-gray-200">{{ $i->centers_count }}</td>
                    <td class="px-5 py-3 font-semibold text-gray-800 dark:text-gray-100">{{ number_format($i->inside_count) }}</td>
                    <td class="px-5 py-3 {{ $i->missing_count ? 'text-danger font-semibold' : 'text-gray-400' }}">{{ number_format($i->missing_count) }}</td>
                    <td class="px-5 py-3">@include('partials.dot-pill', ['label' => $i->statusLabel(), 'tone' => $i->statusTone()])</td>
                    <td class="px-5 py-3 text-end whitespace-nowrap">
                        @if($i->isActive())
                        @can('bdrrm.checkin')
                        <a href="{{ route('bdrrm.checkin', $i) }}" class="btn btn-sm bg-success text-white"><i class="mgc_qrcode_line me-1"></i>Check-in</a>
                        @endcan
                        @endif
                        <a href="{{ route('bdrrm.show', $i) }}" class="btn btn-sm bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white">Open</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-12 text-gray-400">
                    <i class="mgc_umbrella_line text-4xl mb-2 block opacity-30"></i>No incidents yet.
                    @can('bdrrm.manage')<br><a href="{{ route('bdrrm.centers.index') }}" class="text-primary hover:underline">Add your evacuation centers first</a>, then open an incident when a disaster comes.@endcan
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($incidents->hasPages())<div class="p-4">{{ $incidents->links() }}</div>@endif
</div>
@endsection
