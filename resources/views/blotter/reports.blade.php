@extends('layouts.vertical', [
    'title'       => 'Blotter Reports',
    'tagline'     => 'Cases filed, settled and still open, by type, zone and month',
    'breadcrumbs' => [
        ['label' => 'Blotter', 'url' => route('blotters.index')],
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
    $listUrl = fn (array $extra = []) => route('blotters.index', array_filter(['date_from' => $from, 'date_to' => $to, 'type' => $type] + $extra));
@endphp

@section('content')

{{-- Filters --}}
<div class="card p-5 mb-6">
    <form method="GET" id="report-form" class="flex flex-wrap items-end gap-3">
        <input type="hidden" name="period" id="period-input" value="{{ $period }}">
        <div>
            <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">Period (date filed)</label>
            <div class="inline-flex flex-wrap rounded-lg border border-gray-200 dark:border-gray-700 p-1 gap-1">
                @foreach(\App\Http\Controllers\BlotterReportController::PERIODS as $key => $label)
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
            <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">Zone (of a party)</label>
            <select name="zone" class="form-select text-sm w-full" onchange="this.form.submit()">
                <option value="">All zones</option>
                @foreach($zones as $z)<option value="{{ $z->id }}" @selected($zone === $z->id)>{{ $z->description }}</option>@endforeach
            </select>
        </div>
        <div class="min-w-[11rem]">
            <label class="text-xs text-gray-500 dark:text-gray-400 font-medium block mb-1.5">Type of incident</label>
            <select name="type" class="form-select text-sm w-full" onchange="this.form.submit()">
                <option value="">All types</option>
                @foreach($types as $k => $t)<option value="{{ $k }}" @selected($type === (string) $k)>{{ $t }}</option>@endforeach
            </select>
        </div>
        <button type="submit" class="btn bg-primary text-white"><i class="mgc_search_line me-1"></i>Show</button>
        <div class="flex flex-wrap gap-2 ms-auto">
            <a href="{{ route('blotters.reports.print', $q) }}" target="_blank" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white" title="Print the report, or choose Save as PDF in the print window"><i class="mgc_print_line me-1"></i>Print / PDF</a>
            <a href="{{ route('blotters.reports.csv', $q) }}" class="btn bg-success/25 text-success hover:bg-success hover:text-white"><i class="mgc_file_download_line me-1"></i>Export CSV</a>
            <a href="{{ $listUrl() }}" class="btn bg-primary/25 text-primary hover:bg-primary hover:text-white"><i class="mgc_list_check_line me-1"></i>Open the list</a>
        </div>
    </form>
    <p class="text-sm text-gray-500 dark:text-gray-400 mt-3">{{ $label }} · {{ $filterText }}</p>
</div>

{{-- Summary --}}
<div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
    @foreach([
        ['Cases filed', 'mgc_file_line', 'primary', null], ['Still open (filed / ongoing)', 'mgc_time_line', 'warning', null],
        ['Settled', 'mgc_check_circle_line', 'success', 'settled'], ['Referred', 'mgc_send_line', 'info', 'referred'],
        ['Settlement rate', 'mgc_chart_bar_line', 'success', null], ['Average days to settle', 'mgc_calendar_line', 'primary', null],
    ] as [$k, $icon, $tone, $status])
    @php $tag = $status ? 'a' : 'div'; @endphp
    <{{ $tag }} @if($status) href="{{ $listUrl(['status' => $status]) }}" @endif class="card p-4 {{ $status ? 'hover:shadow-md transition' : '' }}">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-{{ $tone }}/10 flex items-center justify-center shrink-0"><i class="{{ $icon }} text-{{ $tone }} text-xl"></i></div>
            <div class="min-w-0">
                <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide truncate" title="{{ $k }}">{{ $k }}</p>
                <p class="text-xl font-bold text-gray-800 dark:text-gray-100">{{ is_numeric($summary[$k]) ? number_format($summary[$k], is_float($summary[$k]) ? 1 : 0) : $summary[$k] }}</p>
            </div>
        </div>
    </{{ $tag }}>
    @endforeach
</div>

<div class="grid lg:grid-cols-2 gap-6 mb-6">
    {{-- Open cases waiting --}}
    <div class="card">
        <div class="card-header">
            <h4 class="card-title">Open cases waiting</h4>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">All {{ number_format($openTotal) }} cases still Filed or Ongoing (any date filed), by days since filing. Under the Katarungang Pambarangay, the Punong Barangay mediates within 15 days, then the Pangkat takes over.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="table min-w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700"><tr><th class="{{ $th }}">Waiting</th><th class="{{ $thr }}">Cases</th></tr></thead>
                <tbody>
                    @foreach($openAge as $k => $n)
                    <tr class="border-b dark:border-gray-700">
                        <td class="{{ $td }}">{{ $k }}</td>
                        <td class="{{ $tdr }} {{ $n && $k !== '15 days or less' ? ($k === 'More than 60 days' ? 'text-danger' : 'text-warning') : '' }}">{{ $n }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Status --}}
    <div class="card">
        <div class="card-header"><h4 class="card-title">By status</h4><p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Cases filed in the period, by their status now.</p></div>
        <div class="overflow-x-auto">
            <table class="table min-w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700"><tr><th class="{{ $th }}">Status</th><th class="{{ $thr }}">Cases</th></tr></thead>
                <tbody>
                    @foreach($byStatus as $r)
                    <tr class="border-b dark:border-gray-700 {{ $r['cases'] ? '' : 'opacity-50' }}">
                        <td class="{{ $td }}"><a href="{{ $listUrl(['status' => $r['status']]) }}" class="hover:text-primary">{{ $r['label'] }}</a></td>
                        <td class="{{ $tdr }}">{{ $r['cases'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@if(! $total)
<div class="card p-10 text-center text-gray-400 mb-6">
    <i class="mgc_document_2_line text-5xl mb-2 block opacity-30"></i>No cases filed in this period.
</div>
@else

<div class="grid lg:grid-cols-2 gap-6 mb-6">
    {{-- Type --}}
    <div class="card">
        <div class="card-header"><h4 class="card-title">Type of incident</h4></div>
        <div class="overflow-x-auto">
            <table class="table min-w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700"><tr><th class="{{ $th }}">Type</th><th class="{{ $thr }}">Cases</th><th class="{{ $thr }}">Settled</th><th class="{{ $thr }}">Open</th><th class="{{ $thr }}">Referred / dismissed / closed</th></tr></thead>
                <tbody>
                    @foreach($byType as $r)
                    <tr class="border-b dark:border-gray-700">
                        <td class="{{ $td }}">
                            {{ $r['label'] }}
                            <div class="h-1.5 mt-1 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden"><div class="h-full bg-primary" style="width: {{ round($r['cases'] / max(1, $total) * 100) }}%"></div></div>
                        </td>
                        <td class="{{ $tdr }}">{{ $r['cases'] }}</td><td class="{{ $tdr }}">{{ $r['settled'] }}</td><td class="{{ $tdr }}">{{ $r['open'] }}</td><td class="{{ $tdr }}">{{ $r['other'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Zone --}}
    <div class="card">
        <div class="card-header"><h4 class="card-title">Per zone</h4><p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Zone where a complainant or respondent lives. A case with parties from two zones counts in both.</p></div>
        <div class="overflow-x-auto">
            <table class="table min-w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700"><tr><th class="{{ $th }}">Zone</th><th class="{{ $thr }}">Cases</th><th class="{{ $thr }}">Settled</th><th class="{{ $thr }}">Open</th></tr></thead>
                <tbody>
                    @foreach($byZone as $r)
                    <tr class="border-b dark:border-gray-700"><td class="{{ $td }}">{{ $r['zone'] }}</td><td class="{{ $tdr }}">{{ $r['cases'] }}</td><td class="{{ $tdr }}">{{ $r['settled'] }}</td><td class="{{ $tdr }}">{{ $r['open'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-6 mb-6">
    {{-- Actions --}}
    <div class="card">
        <div class="card-header"><h4 class="card-title">Hearings and other actions</h4><p class="text-xs text-gray-500 dark:text-gray-400 mt-1">On the cases filed in the period.</p></div>
        <div class="overflow-x-auto">
            <table class="table min-w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700"><tr><th class="{{ $th }}">Action</th><th class="{{ $thr }}">Total</th><th class="{{ $thr }}">Held</th><th class="{{ $thr }}">Pending</th><th class="{{ $thr }}">Cancelled</th><th class="{{ $thr }}">Resched.</th></tr></thead>
                <tbody>
                    @forelse($actions as $r)
                    <tr class="border-b dark:border-gray-700"><td class="{{ $td }}">{{ $r['label'] }}</td><td class="{{ $tdr }}">{{ $r['total'] }}</td><td class="{{ $tdr }}">{{ $r['held'] }}</td><td class="{{ $tdr }}">{{ $r['pending'] }}</td><td class="{{ $tdr }}">{{ $r['cancelled'] }}</td><td class="{{ $tdr }}">{{ $r['rescheduled'] }}</td></tr>
                    @empty
                    <tr><td colspan="6" class="text-center py-8 text-gray-400">No hearings or actions recorded on these cases.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Repeat --}}
    <div class="card">
        <div class="card-header"><h4 class="card-title">Named in more than one case</h4><p class="text-xs text-gray-500 dark:text-gray-400 mt-1">In cases filed in the period, as complainant or respondent.</p></div>
        <div class="overflow-x-auto">
            <table class="table min-w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700"><tr><th class="{{ $th }}">Name</th><th class="{{ $thr }}">Complainant</th><th class="{{ $thr }}">Respondent</th><th class="{{ $th }}">Cases</th></tr></thead>
                <tbody>
                    @forelse($repeat as $r)
                    <tr class="border-b dark:border-gray-700">
                        <td class="{{ $td }} font-medium">{{ $r['name'] }}</td><td class="{{ $tdr }}">{{ $r['complainant'] }}</td>
                        <td class="{{ $tdr }} {{ $r['respondent'] > 1 ? 'text-danger' : '' }}">{{ $r['respondent'] }}</td>
                        <td class="{{ $td }} text-xs">{{ implode(', ', $r['cases']) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="text-center py-8 text-gray-400">Nobody is named in more than one case.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if($byMonth->count() > 1)
<div class="card mb-6">
    <div class="card-header"><h4 class="card-title">Per month</h4></div>
    <div class="overflow-x-auto">
        <table class="table min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700"><tr><th class="{{ $th }}">Month</th><th class="{{ $thr }}">Cases filed</th><th class="{{ $thr }}">Settled</th></tr></thead>
            <tbody>
                @foreach($byMonth as $r)
                <tr class="border-b dark:border-gray-700"><td class="{{ $td }}">{{ $r['month'] }}</td><td class="{{ $tdr }}">{{ $r['cases'] }}</td><td class="{{ $tdr }}">{{ $r['settled'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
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
