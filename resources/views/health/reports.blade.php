@extends('layouts.vertical', [
    'title'       => 'Health Reports',
    'tagline'     => 'Check-ups, patients, readings, medicines and referrals for a period',
    'breadcrumbs' => [
        ['label' => 'Health', 'url' => route('health.index')],
        ['label' => 'Reports', 'url' => ''],
    ],
    'mode' => $mode ?? '',
    'demo' => $demo ?? '',
])

@php
    $q = array_filter(['period' => $period, 'from' => $period === 'custom' ? $from : null, 'to' => $period === 'custom' ? $to : null, 'zone' => $zone, 'type' => $type]);
    $th = 'px-5 py-2.5 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400';
    $thr = 'px-4 py-2.5 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400';
    $td = 'px-5 py-2 text-gray-700 dark:text-gray-200';
    $tdr = 'px-4 py-2 text-right font-semibold text-gray-800 dark:text-gray-100';
    $empty = fn ($cols, $text) => '<tr><td colspan="' . $cols . '" class="text-center py-8 text-gray-400">' . e($text) . '</td></tr>';
@endphp

@section('content')

{{-- Filters --}}
<div class="card p-5 mb-6">
    <form method="GET" id="report-form" class="flex flex-wrap items-end gap-3">
        <input type="hidden" name="period" id="period-input" value="{{ $period }}">
        <div>
            <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">Period</label>
            <div class="inline-flex flex-wrap rounded-lg border border-gray-200 dark:border-gray-700 p-1 gap-1">
                @foreach(\App\Http\Controllers\HealthReportController::PERIODS as $key => $label)
                <button type="button" data-period="{{ $key }}"
                        class="period-btn px-3 py-1.5 rounded-md text-sm font-medium transition {{ $period === $key ? 'bg-primary text-white' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">{{ $label }}</button>
                @endforeach
            </div>
        </div>
        <div id="custom-range" class="flex items-end gap-2 {{ $period === 'custom' ? '' : 'hidden' }}">
            <div>
                <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">From</label>
                <input type="date" name="from" value="{{ $from }}" class="form-input text-sm py-1.5">
            </div>
            <div>
                <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">To</label>
                <input type="date" name="to" value="{{ $to }}" class="form-input text-sm py-1.5">
            </div>
        </div>
        <div class="min-w-[10rem]">
            <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">Zone</label>
            <select name="zone" class="form-select text-sm w-full" onchange="this.form.submit()">
                <option value="">All zones</option>
                @foreach($zones as $z)<option value="{{ $z->id }}" @selected($zone === $z->id)>{{ $z->description }}</option>@endforeach
            </select>
        </div>
        <div class="min-w-[11rem]">
            <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">Type of check-up</label>
            <select name="type" class="form-select text-sm w-full" onchange="this.form.submit()">
                <option value="">All types</option>
                @foreach($types as $t)<option value="{{ $t }}" @selected($type === $t)>{{ $t }}</option>@endforeach
            </select>
        </div>
        <button type="submit" class="btn bg-primary text-white"><i class="mgc_search_line me-1"></i>Show</button>
        <div class="flex flex-wrap gap-2 ms-auto">
            <a href="{{ route('health.reports.print', $q) }}" target="_blank" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white" title="Print the report, or choose Save as PDF in the print window"><i class="mgc_print_line me-1"></i>Print / PDF</a>
            <a href="{{ route('health.reports.csv', $q) }}" class="btn bg-success/25 text-success hover:bg-success hover:text-white"><i class="mgc_file_download_line me-1"></i>Export CSV</a>
            <a href="{{ route('health.index', ['period' => 'custom', 'from' => $from, 'to' => $to, 'type' => $type]) }}" class="btn bg-primary/25 text-primary hover:bg-primary hover:text-white"><i class="mgc_list_check_line me-1"></i>Open the list</a>
        </div>
    </form>
    <p class="text-sm text-gray-500 dark:text-gray-400 mt-3">{{ $label }} · {{ $filterText }}</p>
</div>

{{-- Summary --}}
<div class="grid grid-cols-2 md:grid-cols-4 xl:grid-cols-6 gap-4 mb-6">
    @foreach([
        ['Check-ups', 'mgc_heartbeat_line', 'primary'], ['Patients', 'mgc_user_3_line', 'info'],
        ['Residents', 'mgc_home_3_line', 'success'], ['Walk-ins (not in records)', 'mgc_walk_line', 'warning'],
        ['Given medicines', 'mgc_box_3_line', 'primary'], ['Referred elsewhere', 'mgc_send_line', 'danger'],
    ] as [$k, $icon, $tone])
    <div class="card p-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-{{ $tone }}/10 flex items-center justify-center shrink-0"><i class="{{ $icon }} text-{{ $tone }} text-xl"></i></div>
            <div class="min-w-0">
                <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide truncate">{{ $k }}</p>
                <p class="text-xl font-bold text-gray-800 dark:text-gray-100">{{ number_format($summary[$k]) }}</p>
            </div>
        </div>
    </div>
    @endforeach
</div>

@if(! $total)
<div class="card p-10 text-center text-gray-400 mb-6">
    <i class="mgc_heartbeat_line text-5xl mb-2 block opacity-30"></i>No check-ups in this period.
</div>
@else

<div class="grid lg:grid-cols-2 gap-6 mb-6">
    {{-- Sex and age --}}
    <div class="card">
        <div class="card-header">
            <h4 class="card-title">Patients by sex and age</h4>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Each patient counted once, by their age at their latest check-up in the period.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="table min-w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700"><tr><th class="{{ $th }}">Age</th><th class="{{ $thr }}">Male</th><th class="{{ $thr }}">Female</th><th class="{{ $thr }}">Total</th></tr></thead>
                <tbody>
                    @foreach($ageSex as $g => $r)
                    <tr class="border-b dark:border-gray-700"><td class="{{ $td }}">{{ $g }}</td><td class="{{ $tdr }}">{{ $r['Male'] }}</td><td class="{{ $tdr }}">{{ $r['Female'] }}</td><td class="{{ $tdr }}">{{ $r['total'] }}</td></tr>
                    @endforeach
                    <tr class="bg-gray-50/60 dark:bg-gray-700/30"><td class="{{ $td }} font-semibold">Total</td><td class="{{ $tdr }}">{{ $summary['Male patients'] }}</td><td class="{{ $tdr }}">{{ $summary['Female patients'] }}</td><td class="{{ $tdr }}">{{ $summary['Patients'] }}</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Readings --}}
    <div class="card">
        <div class="card-header">
            <h4 class="card-title">Readings that need attention</h4>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Screening guides for adults, not a diagnosis.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="table min-w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700"><tr><th class="{{ $th }}">Reading</th><th class="{{ $thr }}">Check-ups</th><th class="{{ $thr }}">Patients</th></tr></thead>
                <tbody>
                    @foreach($attention as $r)
                    <tr class="border-b dark:border-gray-700 {{ $r['checkups'] ? '' : 'opacity-50' }}"><td class="{{ $td }}">{{ $r['label'] }}</td><td class="{{ $tdr }}">{{ $r['checkups'] }}</td><td class="{{ $tdr }}">{{ $r['patients'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-6 mb-6">
    {{-- Types --}}
    <div class="card">
        <div class="card-header"><h4 class="card-title">Type of check-up</h4></div>
        <div class="overflow-x-auto">
            <table class="table min-w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700"><tr><th class="{{ $th }}">Type</th><th class="{{ $thr }}">Check-ups</th><th class="{{ $thr }}">Patients</th></tr></thead>
                <tbody>
                    @foreach($byType as $r)
                    <tr class="border-b dark:border-gray-700">
                        <td class="{{ $td }}">
                            {{ $r['type'] }}
                            <div class="h-1.5 mt-1 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden"><div class="h-full bg-primary" style="width: {{ round($r['checkups'] / max(1, $total) * 100) }}%"></div></div>
                        </td>
                        <td class="{{ $tdr }}">{{ $r['checkups'] }}</td><td class="{{ $tdr }}">{{ $r['patients'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Zones --}}
    <div class="card">
        <div class="card-header"><h4 class="card-title">Per zone</h4></div>
        <div class="overflow-x-auto">
            <table class="table min-w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700"><tr><th class="{{ $th }}">Zone</th><th class="{{ $thr }}">Check-ups</th><th class="{{ $thr }}">Patients</th><th class="{{ $thr }}">High BP</th><th class="{{ $thr }}">Fever</th><th class="{{ $thr }}">High sugar</th></tr></thead>
                <tbody>
                    @foreach($byZone as $r)
                    <tr class="border-b dark:border-gray-700">
                        <td class="{{ $td }}">{{ $r['zone'] }}</td><td class="{{ $tdr }}">{{ $r['checkups'] }}</td><td class="{{ $tdr }}">{{ $r['patients'] }}</td>
                        <td class="{{ $tdr }} {{ $r['high_bp'] ? 'text-danger' : '' }}">{{ $r['high_bp'] }}</td>
                        <td class="{{ $tdr }} {{ $r['fever'] ? 'text-danger' : '' }}">{{ $r['fever'] }}</td>
                        <td class="{{ $tdr }} {{ $r['high_sugar'] ? 'text-danger' : '' }}">{{ $r['high_sugar'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-6 mb-6">
    {{-- Medicines --}}
    <div class="card">
        <div class="card-header"><h4 class="card-title">Medicines given</h4></div>
        <div class="overflow-x-auto">
            <table class="table min-w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700"><tr><th class="{{ $th }}">Medicine</th><th class="{{ $thr }}">Quantity</th><th class="{{ $thr }}">Patients</th></tr></thead>
                <tbody>
                    @forelse($medicines as $r)
                    <tr class="border-b dark:border-gray-700"><td class="{{ $td }}">{{ $r['name'] }}</td><td class="{{ $tdr }}">{{ rtrim(rtrim(number_format($r['quantity'], 2), '0'), '.') }} <span class="font-normal text-gray-500 dark:text-gray-400">{{ $r['unit'] }}</span></td><td class="{{ $tdr }}">{{ $r['patients'] }}</td></tr>
                    @empty
                    {!! $empty(3, 'No medicines given from stock in this period.') !!}
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Other counts + months --}}
    <div class="card">
        <div class="card-header"><h4 class="card-title">{{ $byMonth->count() > 1 ? 'Per month' : 'Other counts' }}</h4></div>
        <div class="overflow-x-auto">
            <table class="table min-w-full text-sm">
                @if($byMonth->count() > 1)
                <thead class="bg-gray-50 dark:bg-gray-700"><tr><th class="{{ $th }}">Month</th><th class="{{ $thr }}">Check-ups</th><th class="{{ $thr }}">Patients</th></tr></thead>
                <tbody>
                    @foreach($byMonth as $r)
                    <tr class="border-b dark:border-gray-700"><td class="{{ $td }}">{{ $r['month'] }}</td><td class="{{ $tdr }}">{{ $r['checkups'] }}</td><td class="{{ $tdr }}">{{ $r['patients'] }}</td></tr>
                    @endforeach
                </tbody>
                @endif
                <tbody>
                    @foreach(['Seniors (60+)', 'Children (0 to 17)', 'With a follow-up date'] as $k)
                    <tr class="border-b dark:border-gray-700"><td class="{{ $td }}">{{ $k }}</td><td class="{{ $tdr }}" colspan="2">{{ number_format($summary[$k]) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

@endsection

@push('inline-scripts')
<script>
document.querySelectorAll('.period-btn').forEach(b => b.addEventListener('click', () => {
    document.getElementById('period-input').value = b.dataset.period;
    if (b.dataset.period === 'custom') {
        document.querySelectorAll('.period-btn').forEach(x => {
            const on = x === b;
            x.classList.toggle('bg-primary', on); x.classList.toggle('text-white', on); x.classList.toggle('text-gray-600', !on);
        });
        document.getElementById('custom-range').classList.remove('hidden');
        return;
    }
    document.getElementById('report-form').submit();
}));
</script>
@endpush
