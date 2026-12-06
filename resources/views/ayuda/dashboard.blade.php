@extends('layouts.vertical', [
    'title'         => 'Ayuda Dashboard',
    'sub_title'     => 'Ayuda',
    'sub_title_url' => route('ayuda.index'),
    'tagline'       => 'Aid given across all distributions: per zone, per ayuda, goods from Inventory',
    'mode'          => $mode ?? '',
    'demo'          => $demo ?? '',
])

@php
    $peso = fn($v) => '₱' . number_format((float) $v, 2);
    $zoneName = $zoneId ? $zones->firstWhere('id', $zoneId)?->description : null;
    $th = 'px-4 py-3 text-xs font-medium text-gray-500 uppercase dark:text-gray-400';
    $bar = fn($pct) => '<div class="w-24 h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full mt-1 ms-auto"><div class="h-1.5 rounded-full bg-success" style="width: ' . (int) $pct . '%"></div></div>';
@endphp

@section('content')

{{-- ── Filters ── --}}
<div class="card p-4 mb-6">
    <form method="GET" class="flex flex-wrap gap-3 items-end">
        <div class="min-w-[9rem]">
            <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">Year</label>
            <select name="year" class="form-select text-sm w-full" onchange="this.form.submit()" @disabled($ayudaId)>
                <option value="">All years</option>
                @foreach($years as $y)
                <option value="{{ $y }}" @selected($year === $y)>{{ $y }}</option>
                @endforeach
            </select>
        </div>
        <div class="min-w-[16rem] flex-1">
            <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">Ayuda</label>
            <select name="ayuda" class="form-select text-sm w-full" onchange="this.form.submit()">
                <option value="">All ayuda</option>
                @foreach($allAyudas as $a)
                <option value="{{ $a->id }}" @selected($ayudaId === $a->id)>{{ $a->name }}{{ $a->distribution_date ? ' — ' . $a->distribution_date->format('M d, Y') : '' }}</option>
                @endforeach
            </select>
        </div>
        <div class="min-w-[12rem]">
            <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">Zone</label>
            <select name="zone" class="form-select text-sm w-full" onchange="this.form.submit()">
                <option value="">All zones</option>
                @foreach($zones as $z)
                <option value="{{ $z->id }}" @selected($zoneId === $z->id)>{{ $z->description }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex flex-wrap gap-2 pb-0.5">
            @if($filters)
            <a href="{{ route('ayuda.dashboard') }}" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white"><i class="mgc_close_line me-1"></i>Clear</a>
            @endif
            <a href="{{ route('ayuda.report.print', $filters) }}" target="_blank" class="btn bg-primary/25 text-primary hover:bg-primary hover:text-white"><i class="mgc_print_line me-1"></i>Print report</a>
            <div class="relative">
                <button type="button" data-fc-type="dropdown" data-fc-placement="bottom-end" class="btn bg-success/25 text-success hover:bg-success hover:text-white"><i class="mgc_download_2_line me-1"></i>Download CSV<i class="mgc_down_line ms-1"></i></button>
                <div class="fc-dropdown hidden fc-dropdown-open:opacity-100 opacity-0 w-56 z-50 mt-2 transition-[margin,opacity] duration-300 bg-white dark:bg-gray-800 shadow-lg border dark:border-gray-700 rounded-lg p-2">
                    @foreach(['' => 'Everyone on the lists', 'yes' => 'Claimed only', 'no' => 'Not yet claimed'] as $k => $label)
                    <a href="{{ route('ayuda.report.csv', array_merge($filters, array_filter(['claimed' => $k]))) }}" class="flex items-center py-2 px-3 rounded-md text-sm text-gray-800 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">{{ $label }}</a>
                    @endforeach
                </div>
            </div>
        </div>
    </form>
</div>

@if($allAyudas->isEmpty())
<div class="card p-10 text-center">
    <i class="mgc_gift_line text-5xl text-gray-300 dark:text-gray-600 block mb-3"></i>
    <p class="text-gray-600 dark:text-gray-300 font-medium">No ayuda yet.</p>
    <p class="text-sm text-gray-400 mb-4">Create an ayuda, set who qualifies, and the reports will fill in as people claim.</p>
    @can('ayuda.create')
    <a href="{{ route('ayuda.create') }}" class="btn bg-primary text-white"><i class="mgc_add_line me-1"></i>New ayuda</a>
    @endcan
</div>
@else

{{-- ── Stat cards ── --}}
<div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
    @foreach([
        ['Ayuda',          number_format($stats['ayudas']),  $stats['open'] ? $stats['open'] . ' distributing now' : null, 'mgc_gift_line',         'bg-primary/10', 'text-primary'],
        ['On the lists',   number_format($stats['total']),   null,                                       'mgc_user_3_line',       'bg-info/10',    'text-info'],
        ['Claimed',        number_format($stats['claimed']), $stats['pct'] . '% of the lists',            'mgc_check_circle_line', 'bg-success/10', 'text-success'],
        ['Not yet',        number_format($stats['left']),    null,                                       'mgc_time_line',         'bg-warning/10', 'text-warning'],
        ['Cash released',  $peso($stats['cash']),            null,                                       'mgc_coin_line',         'bg-success/10', 'text-success'],
    ] as [$label, $value, $hint, $icon, $bg, $fg])
    <div class="card p-5">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-full {{ $bg }} flex items-center justify-center shrink-0"><i class="{{ $icon }} {{ $fg }} text-2xl"></i></div>
            <div class="min-w-0">
                <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">{{ $label }}</p>
                <p class="text-xl font-bold text-gray-800 dark:text-gray-100 truncate">{{ $value }}</p>
                @if($hint)<p class="text-xs text-gray-400">{{ $hint }}</p>@endif
            </div>
        </div>
    </div>
    @endforeach
</div>

{{-- ── Per ayuda ── --}}
<div class="card mb-6">
    <div class="card-header">
        <div class="flex justify-between items-center gap-3">
            <h4 class="card-title">Per ayuda{{ $zoneName ? ' — ' . $zoneName : '' }}</h4>
            <span class="text-xs text-gray-400">Click an ayuda to open its list</span>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="table min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="{{ $th }} text-left px-6">Ayuda</th>
                    <th class="{{ $th }} text-left">Each gets</th>
                    <th class="{{ $th }} text-left">Status</th>
                    <th class="{{ $th }} text-right">On the list</th>
                    <th class="{{ $th }} text-right">Claimed</th>
                    <th class="{{ $th }} text-right">Not yet</th>
                    <th class="{{ $th }} text-right px-6">Cash released</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($perAyuda as $p)
                @php $a = $p['ayuda']; $url = fn(array $x = []) => route('ayuda.show', array_merge(['ayuda' => $a->id], array_filter(['zone' => $zoneId]), $x)); @endphp
                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40">
                    <td class="px-6 py-3">
                        <a href="{{ $url() }}" class="font-medium text-gray-800 dark:text-gray-100 hover:text-primary">{{ $a->name }}</a>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $a->distribution_date?->format('M d, Y') ?? 'No date set' }} · {{ $a->unitLabel() }}</p>
                    </td>
                    <td class="px-4 py-3 text-gray-700 dark:text-gray-300 max-w-xs">{{ $a->givenLabel() }}</td>
                    <td class="px-4 py-3">@include('partials.dot-pill', ['label' => $a->statusLabel(), 'tone' => $a->statusTone()])</td>
                    <td class="px-4 py-3 text-right font-semibold text-gray-800 dark:text-gray-100">{{ number_format($p['total']) }}</td>
                    <td class="px-4 py-3 text-right text-gray-700 dark:text-gray-300">
                        @if($p['claimed'])<a href="{{ $url(['claimed' => 'yes']) }}" class="hover:text-primary">{{ number_format($p['claimed']) }}</a>@else — @endif
                        <span class="text-xs text-gray-400">{{ $p['pct'] }}%</span>
                        {!! $bar($p['pct']) !!}
                    </td>
                    <td class="px-4 py-3 text-right text-gray-700 dark:text-gray-300">
                        @if($p['left'])<a href="{{ $url(['claimed' => 'no']) }}" class="hover:text-primary">{{ number_format($p['left']) }}</a>@else — @endif
                    </td>
                    <td class="px-6 py-3 text-right text-gray-800 dark:text-gray-100">{{ $p['cash'] ? $peso($p['cash']) : '—' }}</td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-12 text-gray-400">
                    <i class="mgc_gift_line text-4xl mb-2 block opacity-30"></i>No ayuda for these filters.
                </td></tr>
                @endforelse
            </tbody>
            @if($perAyuda->count() > 1)
            <tfoot class="bg-gray-50 dark:bg-gray-700/50 font-semibold text-gray-800 dark:text-gray-100">
                <tr>
                    <td class="px-6 py-3" colspan="3">Total</td>
                    <td class="px-4 py-3 text-right">{{ number_format($stats['total']) }}</td>
                    <td class="px-4 py-3 text-right">{{ number_format($stats['claimed']) }} <span class="text-xs text-gray-400">{{ $stats['pct'] }}%</span></td>
                    <td class="px-4 py-3 text-right">{{ number_format($stats['left']) }}</td>
                    <td class="px-6 py-3 text-right">{{ $peso($stats['cash']) }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>

{{-- ── Per zone ── --}}
<div class="grid lg:grid-cols-5 gap-6 mb-6">
    <div class="card lg:col-span-3 self-start">
        <div class="card-header">
            <div class="flex justify-between items-center gap-3">
                <h4 class="card-title">Per zone</h4>
                <a href="{{ route('ayuda.dashboard', array_diff_key($filters, ['zone' => 1])) }}" class="text-xs text-primary hover:underline {{ $zoneId ? '' : 'hidden' }}">Show every zone</a>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="table min-w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="{{ $th }} text-left px-6">Zone</th>
                        <th class="{{ $th }} text-right">On the list</th>
                        <th class="{{ $th }} text-right">Claimed</th>
                        <th class="{{ $th }} text-right">Not yet</th>
                        <th class="{{ $th }} text-right px-6">Cash released</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($perZone as $z)
                    <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40">
                        <td class="px-6 py-3 font-medium text-gray-800 dark:text-gray-100">
                            @if($z['id'] && !$zoneId)
                            <a href="{{ route('ayuda.dashboard', array_merge($filters, ['zone' => $z['id']])) }}" class="hover:text-primary">{{ $z['name'] }}</a>
                            @else{{ $z['name'] }}@endif
                        </td>
                        <td class="px-4 py-3 text-right font-semibold text-gray-800 dark:text-gray-100">{{ number_format($z['total']) }}</td>
                        <td class="px-4 py-3 text-right text-gray-700 dark:text-gray-300">{{ number_format($z['claimed']) }} <span class="text-xs text-gray-400">{{ $z['pct'] }}%</span>{!! $bar($z['pct']) !!}</td>
                        <td class="px-4 py-3 text-right text-gray-700 dark:text-gray-300">{{ $z['left'] ? number_format($z['left']) : '—' }}</td>
                        <td class="px-6 py-3 text-right text-gray-800 dark:text-gray-100">{{ $z['cash'] ? $peso($z['cash']) : '—' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="text-center py-12 text-gray-400">
                        <i class="mgc_map_pin_line text-4xl mb-2 block opacity-30"></i>Nobody on the lists yet.
                    </td></tr>
                    @endforelse
                </tbody>
                @if($perZone->count() > 1)
                <tfoot class="bg-gray-50 dark:bg-gray-700/50 font-semibold text-gray-800 dark:text-gray-100">
                    <tr>
                        <td class="px-6 py-3">Total</td>
                        <td class="px-4 py-3 text-right">{{ number_format($stats['total']) }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format($stats['claimed']) }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format($stats['left']) }}</td>
                        <td class="px-6 py-3 text-right">{{ $peso($stats['cash']) }}</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
    <div class="card lg:col-span-2">
        <div class="card-header"><h4 class="card-title">Claimed vs not yet, per zone</h4></div>
        <div class="p-4">
            @if($perZone->isNotEmpty())<div id="chart-zone"></div>
            @else<p class="text-center py-12 text-gray-400 text-sm">No data yet.</p>@endif
        </div>
    </div>
</div>

{{-- ── Goods ── --}}
@if($goods->isNotEmpty())
<div class="card mb-6">
    <div class="card-header">
        <h4 class="card-title">Goods from Inventory</h4>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Given = taken out of stock by claims. Still needed = for those not yet claimed on ayuda that are not closed.</p>
    </div>
    <div class="overflow-x-auto">
        <table class="table min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="{{ $th }} text-left px-6">Item</th>
                    <th class="{{ $th }} text-right">Used in</th>
                    <th class="{{ $th }} text-right">Given</th>
                    <th class="{{ $th }} text-right">Still needed</th>
                    <th class="{{ $th }} text-right px-6">In stock now</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @foreach($goods as $g)
                @php $short = $g['in_stock'] !== null && $g['needed'] > $g['in_stock']; @endphp
                <tr>
                    <td class="px-6 py-3 text-gray-800 dark:text-gray-100">
                        @can('inventory_items.view')<a href="{{ route('inventory.items.edit', $g['item_id']) }}" class="hover:text-primary">{{ $g['name'] }}</a>@else{{ $g['name'] }}@endcan
                    </td>
                    <td class="px-4 py-3 text-right text-gray-600 dark:text-gray-300">{{ $g['ayudas'] }} ayuda</td>
                    <td class="px-4 py-3 text-right font-semibold text-gray-800 dark:text-gray-100">{{ number_format($g['given']) }} {{ $g['unit'] }}</td>
                    <td class="px-4 py-3 text-right text-gray-700 dark:text-gray-300">{{ $g['needed'] ? number_format($g['needed']) . ' ' . $g['unit'] : '—' }}</td>
                    <td class="px-6 py-3 text-right font-medium {{ $short ? 'text-danger' : 'text-gray-800 dark:text-gray-100' }}">
                        @if($g['in_stock'] === null)<span class="text-gray-400">Item removed</span>
                        @else{{ number_format($g['in_stock']) }} {{ $g['unit'] }}@if($short)<span class="block text-xs font-normal">short {{ number_format($g['needed'] - $g['in_stock']) }}</span>@endif
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

{{-- ── Charts and most assisted ── --}}
<div class="grid lg:grid-cols-2 gap-6 mb-6">
    <div class="card">
        <div class="card-header"><h4 class="card-title">{{ $overTimeTitle }}</h4></div>
        <div class="p-4">
            @if($overTime->sum('value'))<div id="chart-time"></div>
            @else<p class="text-center py-12 text-gray-400 text-sm">No claims yet.</p>@endif
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            <h4 class="card-title">Why they qualified</h4>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">People on the lists; one person can count under more than one.</p>
        </div>
        <div class="p-4">
            @if($why->isNotEmpty())<div id="chart-why"></div>
            @else<p class="text-center py-12 text-gray-400 text-sm">No data yet.</p>@endif
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h4 class="card-title">Received the most</h4>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Receivers with the most claims for these filters (for a family or household, the head).</p>
    </div>
    <div class="overflow-x-auto">
        <table class="table min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="{{ $th }} text-left px-6">#</th>
                    <th class="{{ $th }} text-left">Name</th>
                    <th class="{{ $th }} text-left">Zone</th>
                    <th class="{{ $th }} text-right px-6">Ayuda claimed</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($top as $i => $t)
                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40">
                    <td class="px-6 py-3 text-gray-500 dark:text-gray-400">{{ $i + 1 }}</td>
                    <td class="px-4 py-3">
                        @can('citizens.view')
                        <a href="{{ route('citizens.show', $t['citizen']->id) }}" class="font-medium text-gray-800 dark:text-gray-100 hover:text-primary">{{ $t['citizen']->full_name }}</a>
                        @else<span class="font-medium text-gray-800 dark:text-gray-100">{{ $t['citizen']->full_name }}</span>@endcan
                    </td>
                    <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $t['citizen']->addressZone?->description ?? '—' }}</td>
                    <td class="px-6 py-3 text-right font-semibold text-gray-800 dark:text-gray-100">{{ number_format($t['n']) }}</td>
                </tr>
                @empty
                <tr><td colspan="4" class="text-center py-12 text-gray-400">
                    <i class="mgc_user_3_line text-4xl mb-2 block opacity-30"></i>No claims yet.
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

@endsection

@push('inline-scripts')
<script src="{{ asset('js/apexcharts.min.js') }}"></script>
<script>
(function () {
    if (typeof ApexCharts === 'undefined') return;
    const dark = document.documentElement.getAttribute('data-mode') === 'dark';
    const labelColor = dark ? '#9ca3af' : '#6b7280';
    const gridColor  = dark ? '#374151' : '#e5e7eb';

    const zones = @json($perZone->values());
    const zEl = document.getElementById('chart-zone');
    if (zEl && zones.length) {
        new ApexCharts(zEl, {
            chart: { type: 'bar', height: Math.max(260, zones.length * 34), stacked: true, toolbar: { show: false } },
            series: [
                { name: 'Claimed', data: zones.map(z => z.claimed) },
                { name: 'Not yet', data: zones.map(z => z.left) },
            ],
            colors: ['#0acf97', '#ffbc00'],
            xaxis: { categories: zones.map(z => z.name), labels: { style: { colors: labelColor } } },
            yaxis: { labels: { style: { colors: labelColor }, maxWidth: 140 } },
            plotOptions: { bar: { horizontal: true, borderRadius: 3, barHeight: '60%' } },
            legend: { position: 'bottom', labels: { colors: labelColor } },
            grid: { borderColor: gridColor },
            dataLabels: { enabled: false },
        }).render();
    }

    const time = @json($overTime);
    const tEl = document.getElementById('chart-time');
    if (tEl) {
        new ApexCharts(tEl, {
            chart: { type: 'bar', height: 280, toolbar: { show: false } },
            series: [{ name: 'Claims', data: time.map(m => m.value) }],
            xaxis: { categories: time.map(m => m.label), labels: { style: { colors: labelColor } } },
            yaxis: { labels: { style: { colors: labelColor }, formatter: v => Math.round(v).toLocaleString() } },
            colors: ['#727cf5'],
            plotOptions: { bar: { borderRadius: 4, columnWidth: '55%' } },
            grid: { borderColor: gridColor },
            dataLabels: { enabled: false },
        }).render();
    }

    const why = @json($why);
    const wEl = document.getElementById('chart-why');
    if (wEl && why.length) {
        new ApexCharts(wEl, {
            chart: { type: 'bar', height: Math.max(220, why.length * 36), toolbar: { show: false } },
            series: [{ name: 'On the lists', data: why.map(w => w.value) }],
            xaxis: { categories: why.map(w => w.label), labels: { style: { colors: labelColor } } },
            yaxis: { labels: { style: { colors: labelColor }, maxWidth: 180 } },
            colors: ['#39afd1'],
            plotOptions: { bar: { horizontal: true, borderRadius: 3, barHeight: '60%' } },
            grid: { borderColor: gridColor },
            dataLabels: { enabled: true, style: { colors: ['#fff'] } },
        }).render();
    }
})();
</script>
@endpush
