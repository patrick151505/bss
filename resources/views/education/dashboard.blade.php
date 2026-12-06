@extends('layouts.vertical', [
    'title'         => 'Education Assistance',
    'sub_title'     => 'Services',
    'sub_title_url' => route('education.dashboard'),
    'tagline'       => 'Students receiving educational assistance, per zone, level and school location',
    'mode'          => $mode ?? '',
    'demo'          => $demo ?? '',
])

@php
    $peso = fn($v) => '₱' . number_format((float) $v, 2);
    $filters = array_filter(['program' => $programId, 'sy' => $schoolYear, 'zone' => $zoneId]);
    $listUrl = fn(array $extra = []) => route('education.applications.index', array_merge($filters, $extra));
    $zoneName = $zoneId ? $zones->firstWhere('id', $zoneId)?->description : null;
@endphp

@section('content')

{{-- ── Filters ── --}}
<div class="card p-4 mb-6">
    <form method="GET" class="flex flex-wrap gap-3 items-end">
        <div class="min-w-[16rem] flex-1">
            <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">Program</label>
            <select name="program" class="form-select text-sm w-full" onchange="this.form.submit()">
                <option value="">All programs</option>
                @foreach($programs as $p)
                <option value="{{ $p->id }}" @selected($programId === $p->id)>{{ $p->name }}{{ $p->period() ? ' — ' . $p->period() : '' }}</option>
                @endforeach
            </select>
        </div>
        @if($schoolYears->isNotEmpty())
        <div class="min-w-[10rem]">
            <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">School year</label>
            <select name="sy" class="form-select text-sm w-full" onchange="this.form.submit()" @disabled($programId)>
                <option value="">All school years</option>
                @foreach($schoolYears as $y)
                <option value="{{ $y }}" @selected($schoolYear === $y)>SY {{ $y }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div class="min-w-[12rem]">
            <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">Zone</label>
            <select name="zone" class="form-select text-sm w-full" onchange="this.form.submit()">
                <option value="">All zones</option>
                @foreach($zones as $z)
                <option value="{{ $z->id }}" @selected($zoneId === $z->id)>{{ $z->description }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2 pb-0.5">
            @if($filters)
            <a href="{{ route('education.dashboard') }}" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white"><i class="mgc_close_line me-1"></i>Clear</a>
            @endif
            <a href="{{ route('education.applications.print', $filters) }}" target="_blank" class="btn bg-primary/25 text-primary hover:bg-primary hover:text-white"><i class="mgc_print_line me-1"></i>Print list</a>
            @can('education.create')
            <a href="{{ route('education.applications.create', $programId ? ['program' => $programId] : []) }}" class="btn bg-primary text-white"><i class="mgc_add_line me-1"></i>Add beneficiary</a>
            @endcan
        </div>
    </form>
</div>

@if($programs->isEmpty())
<div class="card p-10 text-center">
    <i class="mgc_school_line text-5xl text-gray-300 dark:text-gray-600 block mb-3"></i>
    <p class="text-gray-600 dark:text-gray-300 font-medium">No Education Assistance program yet.</p>
    <p class="text-sm text-gray-400 mb-4">Create a program first (amount per release, slots, levels and requirements), then add the students.</p>
    @can('education.create')
    <a href="{{ route('education.programs.create') }}" class="btn bg-primary text-white"><i class="mgc_add_line me-1"></i>New program</a>
    @endcan
</div>
@else

{{-- ── Stat cards (click to open the list) ── --}}
<div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
    @foreach([
        ['Beneficiaries',   number_format($stats['total']),    'mgc_school_line',        'bg-primary/10', 'text-primary', $listUrl()],
        ['For review',      number_format($stats['pending']),  'mgc_time_line',          'bg-warning/10', 'text-warning', $listUrl(['status' => 'pending'])],
        ['Approved',        number_format($stats['approved']), 'mgc_check_circle_line',  'bg-info/10',    'text-info',    $listUrl(['status' => 'approved'])],
        ['Released',        number_format($stats['released']), 'mgc_wallet_3_line',      'bg-success/10', 'text-success', $listUrl(['status' => 'released'])],
        ['Amount released', $peso($stats['amount']),           'mgc_coin_line',          'bg-success/10', 'text-success', null],
    ] as [$label, $value, $icon, $bg, $fg, $url])
    <a @if($url) href="{{ $url }}" @endif class="card p-5 block {{ $url ? 'hover:shadow-md transition' : '' }}">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-full {{ $bg }} flex items-center justify-center shrink-0">
                <i class="{{ $icon }} {{ $fg }} text-2xl"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">{{ $label }}</p>
                <p class="text-xl font-bold text-gray-800 dark:text-gray-100 truncate">{{ $value }}</p>
            </div>
        </div>
    </a>
    @endforeach
</div>

@if($program)
<div class="card p-4 mb-6 flex flex-wrap items-center gap-x-6 gap-y-2 text-sm">
    <a href="{{ route('education.programs.show', $program) }}" class="font-semibold text-gray-800 dark:text-gray-100 hover:text-primary">{{ $program->name }}</a>
    <span class="text-gray-500 dark:text-gray-400">{{ $program->period() }}</span>
    <span class="text-gray-500 dark:text-gray-400">{{ $peso($program->amount) }} per release</span>
    @if($program->slots !== null)
    <span class="text-gray-500 dark:text-gray-400">Slots: <span class="font-semibold text-gray-800 dark:text-gray-100">{{ $program->slots - $stats['slotsLeft'] }} / {{ $program->slots }}</span> used · {{ $stats['slotsLeft'] }} left</span>
    @else
    <span class="text-gray-500 dark:text-gray-400">No slot limit</span>
    @endif
    @include('partials.dot-pill', ['label' => $program->statusLabel(), 'tone' => $program->statusTone()])
</div>
@endif

{{-- ── Per zone ── --}}
<div class="card mb-6">
    <div class="card-header">
        <div class="flex justify-between items-center gap-3">
            <h4 class="card-title">Per zone{{ $zoneName ? ' — ' . $zoneName : '' }}</h4>
            <span class="text-xs text-gray-400">Click a zone to see its students</span>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="table min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Zone</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Students</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">For review</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Approved</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Waitlisted</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Released</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">{{ $locLabels['province'] }}</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">{{ $locLabels['manila'] }}</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">{{ $locLabels['other'] }}</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Amount released</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @php $zoneRows = $perZone->filter(fn($z) => $z['total'] > 0 || $zoneId); @endphp
                @forelse($zoneRows as $z)
                @php $zUrl = fn(array $x = []) => $z['id'] ? $listUrl(array_merge(['zone' => $z['id']], $x)) : null; @endphp
                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40">
                    <td class="px-6 py-3 font-medium text-gray-800 dark:text-gray-100">
                        @if($z['id'])
                        <a href="{{ $zUrl() }}" class="hover:text-primary">{{ $z['name'] }}</a>
                        @else
                        <span class="text-gray-500 dark:text-gray-400">{{ $z['name'] }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right font-semibold text-gray-800 dark:text-gray-100">{{ number_format($z['total']) }}</td>
                    @foreach(['pending', 'approved', 'waitlisted', 'released'] as $st)
                    <td class="px-4 py-3 text-right text-gray-700 dark:text-gray-300">
                        @if($z[$st] && $z['id'])<a href="{{ $zUrl(['status' => $st]) }}" class="hover:text-primary">{{ number_format($z[$st]) }}</a>@else{{ $z[$st] ? number_format($z[$st]) : '—' }}@endif
                    </td>
                    @endforeach
                    @foreach(['province', 'manila', 'other'] as $loc)
                    <td class="px-4 py-3 text-right text-gray-700 dark:text-gray-300">
                        @if($z[$loc] && $z['id'])<a href="{{ $zUrl(['location' => $loc]) }}" class="hover:text-primary">{{ number_format($z[$loc]) }}</a>@else{{ $z[$loc] ? number_format($z[$loc]) : '—' }}@endif
                    </td>
                    @endforeach
                    <td class="px-6 py-3 text-right text-gray-800 dark:text-gray-100">{{ $z['amount'] ? $peso($z['amount']) : '—' }}</td>
                </tr>
                @empty
                <tr><td colspan="10" class="text-center py-12 text-gray-400">
                    <i class="mgc_school_line text-4xl mb-2 block opacity-30"></i>No beneficiaries yet for these filters.
                </td></tr>
                @endforelse
            </tbody>
            @if($zoneRows->count() > 1)
            <tfoot class="bg-gray-50 dark:bg-gray-700/50 font-semibold text-gray-800 dark:text-gray-100">
                <tr>
                    <td class="px-6 py-3">Total</td>
                    @foreach(['total', 'pending', 'approved', 'waitlisted', 'released', 'province', 'manila', 'other'] as $k)
                    <td class="px-4 py-3 text-right">{{ number_format($zoneRows->sum($k)) }}</td>
                    @endforeach
                    <td class="px-6 py-3 text-right">{{ $peso($zoneRows->sum('amount')) }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>

{{-- ── Charts ── --}}
<div class="grid lg:grid-cols-2 gap-6 mb-6">
    <div class="card">
        <div class="card-header"><h4 class="card-title">Students per zone</h4></div>
        <div class="p-4">
            @if($perZone->where('total', '>', 0)->isNotEmpty())
            <div id="chart-zone"></div>
            @else
            <p class="text-center py-12 text-gray-400 text-sm">No data yet.</p>
            @endif
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h4 class="card-title">Where they study</h4></div>
        <div class="p-4">
            @if($byLocation->isNotEmpty())
            <div id="chart-location"></div>
            @else
            <p class="text-center py-12 text-gray-400 text-sm">No data yet.</p>
            @endif
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h4 class="card-title">By school level</h4></div>
        <div class="p-4">
            @if($byLevel->isNotEmpty())
            <div id="chart-level"></div>
            @else
            <p class="text-center py-12 text-gray-400 text-sm">No data yet.</p>
            @endif
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h4 class="card-title">By status</h4></div>
        <div class="p-4">
            @if($statusChart->isNotEmpty())
            <div id="chart-status"></div>
            @else
            <p class="text-center py-12 text-gray-400 text-sm">No data yet.</p>
            @endif
        </div>
    </div>
</div>

<div class="grid lg:grid-cols-3 gap-6">
    <div class="card lg:col-span-2">
        <div class="card-header"><h4 class="card-title">Amount released per month</h4></div>
        <div class="p-4"><div id="chart-month"></div></div>
    </div>
    <div class="card">
        <div class="card-header"><h4 class="card-title">Top schools</h4></div>
        <div class="p-4">
            @forelse($topSchools as $s)
            <a href="{{ $listUrl(['search' => $s->school_name]) }}" class="flex justify-between items-center gap-3 py-2 border-b last:border-0 border-gray-100 dark:border-gray-700 hover:text-primary">
                <span class="min-w-0">
                    <span class="block text-sm font-medium text-gray-800 dark:text-gray-100 truncate">{{ $s->school_name }}</span>
                    <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $locLabels[$s->school_location] ?? $s->school_location }}</span>
                </span>
                <span class="text-sm font-semibold text-gray-700 dark:text-gray-200 shrink-0">{{ number_format($s->n) }}</span>
            </a>
            @empty
            <p class="text-center py-8 text-gray-400 text-sm">No schools yet.</p>
            @endforelse
        </div>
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
    const donut = (id, data, colors) => {
        const el = document.getElementById(id);
        if (!el || !data.length) return;
        new ApexCharts(el, {
            chart: { type: 'donut', height: 280 },
            series: data.map(d => d.value),
            labels: data.map(d => d.label),
            colors: colors,
            legend: { position: 'bottom', labels: { colors: labelColor } },
            dataLabels: { style: { colors: ['#fff'] } },
            tooltip: { y: { formatter: v => v + ' student' + (v === 1 ? '' : 's') } },
        }).render();
    };

    // Students per zone: stacked by status
    const zones = @json($perZone->where('total', '>', 0)->values());
    const zEl = document.getElementById('chart-zone');
    if (zEl && zones.length) {
        new ApexCharts(zEl, {
            chart: { type: 'bar', height: Math.max(260, zones.length * 34), stacked: true, toolbar: { show: false } },
            series: [
                { name: 'For review', data: zones.map(z => z.pending) },
                { name: 'Approved',   data: zones.map(z => z.approved) },
                { name: 'Waitlisted', data: zones.map(z => z.waitlisted) },
                { name: 'Released',   data: zones.map(z => z.released) },
            ],
            colors: ['#eab308', '#727cf5', '#fb923c', '#0acf97'],
            xaxis: { categories: zones.map(z => z.name), labels: { style: { colors: labelColor } } },
            yaxis: { labels: { style: { colors: labelColor }, maxWidth: 160 } },
            plotOptions: { bar: { horizontal: true, borderRadius: 3, barHeight: '60%' } },
            legend: { position: 'bottom', labels: { colors: labelColor } },
            grid: { borderColor: gridColor },
            dataLabels: { enabled: false },
        }).render();
    }

    const locColors = { province: '#0acf97', manila: '#727cf5', other: '#98a6ad' };
    const loc = @json($byLocation);
    donut('chart-location', loc, loc.map(l => locColors[l.key]));
    donut('chart-level', @json($byLevel), ['#727cf5', '#39afd1', '#0acf97', '#ffbc00', '#fa5c7c']);
    const statusColors = { pending: '#eab308', approved: '#727cf5', waitlisted: '#fb923c', released: '#0acf97', rejected: '#fa5c7c', cancelled: '#98a6ad' };
    const st = @json($statusChart);
    donut('chart-status', st, st.map(s => statusColors[s.key]));

    const month = @json($byMonth);
    const mEl = document.getElementById('chart-month');
    if (mEl) {
        new ApexCharts(mEl, {
            chart: { type: 'bar', height: 280, toolbar: { show: false } },
            series: [{ name: 'Released', data: month.map(m => m.value) }],
            xaxis: { categories: month.map(m => m.label), labels: { style: { colors: labelColor } } },
            yaxis: { labels: { style: { colors: labelColor }, formatter: v => '₱' + Number(v).toLocaleString() } },
            colors: ['#0acf97'],
            plotOptions: { bar: { borderRadius: 4, columnWidth: '55%' } },
            grid: { borderColor: gridColor },
            dataLabels: { enabled: false },
            tooltip: { y: { formatter: v => '₱ ' + Number(v).toLocaleString(undefined, { minimumFractionDigits: 2 }) } },
        }).render();
    }
})();
</script>
@endpush
