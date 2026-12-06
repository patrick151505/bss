{{-- Health report --}}
@php
    $brgy     = $settings->barangay_name ?: 'Barangay';
    $location = collect([$settings->municipality, $settings->province])->filter()->implode(', ');
    $logo     = $settings->logo           ? asset('storage/' . str_replace('public/', '', $settings->logo))           : null;
    $munLogo  = $settings->municipal_logo ? asset('storage/' . str_replace('public/', '', $settings->municipal_logo)) : null;
    $cssText  = fn($s) => str_replace(['"', '\\', "\n", "\r", '<', '>'], '', (string) $s);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Health report</title>
<style>
    @page {
        size: auto; margin: 12mm 12mm 14mm;
        @bottom-left  { content: "{!! $cssText('Health report · ' . $label) !!}"; font: 8pt Arial, sans-serif; color: #6b7280; }
        @bottom-right { content: "Page " counter(page) " of " counter(pages); font: 8pt Arial, sans-serif; color: #6b7280; }
    }
    * { box-sizing: border-box; }
    html, body { background: #e5e7eb; }
    body { margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 9.5pt; color: #111; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .toolbar { position: sticky; top: 0; z-index: 10; display: flex; justify-content: center; gap: 10px; padding: 10px; background: #1f2937; }
    .toolbar button { font: 600 13px system-ui, sans-serif; padding: 8px 16px; border-radius: 6px; border: 0; cursor: pointer; }
    .toolbar .primary { background: #727cf5 !important; color: #fff; }
    .toolbar .ghost   { background: #374151 !important; color: #e5e7eb; }
    .sheet { width: 8.5in; max-width: 100%; margin: 20px auto; padding: 0.5in; background: #fff; box-shadow: 0 2px 14px rgba(0,0,0,.15); }
    .head { display: flex; align-items: center; justify-content: center; gap: 18px; text-align: center; }
    .head img { width: 60px; height: 60px; object-fit: contain; }
    .head .rp { font-size: 9pt; }
    .head .brgy { font-size: 13pt; font-weight: bold; text-transform: uppercase; }
    h1 { text-align: center; font-size: 13pt; margin: 14px 0 2px; text-transform: uppercase; }
    .sub { text-align: center; color: #374151; }
    .small { font-size: 8.5pt; color: #4b5563; }
    .totals { display: flex; justify-content: center; gap: 24px; margin: 10px 0 12px; }
    .totals b { font-size: 12pt; }
    table.summary { width: auto; min-width: 70%; margin: 0 auto; }
    table.summary td, table.summary th { padding: 3px 8px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #9ca3af; padding: 4px 5px; vertical-align: top; text-align: left; }
    th { background: #f3f4f6; font-size: 8pt; text-transform: uppercase; }
    tr { page-break-inside: avoid; }
    tr.fam td { background: #f9fafb; font-weight: bold; font-size: 8.5pt; }
    td.n { text-align: center; white-space: nowrap; }
    .signs { display: flex; justify-content: space-between; gap: 40px; margin-top: 30px; page-break-inside: avoid; }
    .signs div { flex: 1; text-align: center; }
    .signs .line { border-top: 1px solid #111; margin-top: 34px; padding-top: 3px; font-weight: bold; }
    @media print { html, body { background: #fff; } .toolbar { display: none; } .sheet { width: auto; margin: 0; padding: 0; box-shadow: none; } }
</style>
<style>
    .sec { font-weight: bold; margin: 14px 0 4px; font-size: 10pt; }
    .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    .grid > div { min-width: 0; }
</style>
</head>
<body>
<div class="toolbar">
    <button class="primary" onclick="window.print()">Print</button>
    <button class="ghost" onclick="window.close()">Close</button>
</div>
<div class="sheet">
    <div class="head">
        @if($logo)<img src="{{ $logo }}" alt="">@endif
        <div>
            <div class="rp">Republic of the Philippines</div>
            @if($location)<div class="rp">{{ $location }}</div>@endif
            <div class="brgy">{{ $brgy }}</div>
        </div>
        @if($munLogo)<img src="{{ $munLogo }}" alt="">@endif
    </div>

    <h1>Health Report</h1>
    <div class="sub"><b>{{ $label }}</b></div>
    <div class="sub">{{ $filterText }}</div>
    <div class="sub small">Printed {{ now()->format('F d, Y g:i A') }}</div>

    <div class="totals">
        <div><b>{{ number_format($summary['Check-ups']) }}</b> check-ups</div>
        <div><b>{{ number_format($summary['Patients']) }}</b> patients</div>
        <div><b>{{ number_format($summary['Residents']) }}</b> residents</div>
        <div><b>{{ number_format($summary['Walk-ins (not in records)']) }}</b> walk-ins</div>
    </div>

    <div class="grid">
        <div>
            <p class="sec">Summary</p>
            <table><tbody>
                @foreach($summary as $k => $n)<tr><td>{{ $k }}</td><td class="n">{{ number_format($n) }}</td></tr>@endforeach
            </tbody></table>
        </div>
        <div>
            <p class="sec">Patients by sex and age</p>
            <table>
                <thead><tr><th>Age</th><th class="n">Male</th><th class="n">Female</th><th class="n">Total</th></tr></thead>
                <tbody>
                    @foreach($ageSex as $g => $r)<tr><td>{{ $g }}</td><td class="n">{{ $r['Male'] }}</td><td class="n">{{ $r['Female'] }}</td><td class="n">{{ $r['total'] }}</td></tr>@endforeach
                    <tr><td><b>Total</b></td><td class="n"><b>{{ $summary['Male patients'] }}</b></td><td class="n"><b>{{ $summary['Female patients'] }}</b></td><td class="n"><b>{{ $summary['Patients'] }}</b></td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid">
        <div>
            <p class="sec">Type of check-up</p>
            <table>
                <thead><tr><th>Type</th><th class="n">Check-ups</th><th class="n">Patients</th></tr></thead>
                <tbody>
                    @forelse($byType as $r)<tr><td>{{ $r['type'] }}</td><td class="n">{{ $r['checkups'] }}</td><td class="n">{{ $r['patients'] }}</td></tr>
                    @empty<tr><td colspan="3" class="small">None</td></tr>@endforelse
                </tbody>
            </table>
        </div>
        <div>
            <p class="sec">Readings that need attention</p>
            <table>
                <thead><tr><th>Reading</th><th class="n">Check-ups</th><th class="n">Patients</th></tr></thead>
                <tbody>@foreach($attention as $r)<tr><td>{{ $r['label'] }}</td><td class="n">{{ $r['checkups'] }}</td><td class="n">{{ $r['patients'] }}</td></tr>@endforeach</tbody>
            </table>
        </div>
    </div>

    <p class="sec">Per zone</p>
    <table>
        <thead><tr><th>Zone</th><th class="n">Check-ups</th><th class="n">Patients</th><th class="n">High BP</th><th class="n">Fever</th><th class="n">High sugar</th></tr></thead>
        <tbody>
            @forelse($byZone as $r)<tr><td>{{ $r['zone'] }}</td><td class="n">{{ $r['checkups'] }}</td><td class="n">{{ $r['patients'] }}</td><td class="n">{{ $r['high_bp'] }}</td><td class="n">{{ $r['fever'] }}</td><td class="n">{{ $r['high_sugar'] }}</td></tr>
            @empty<tr><td colspan="6" class="small">None</td></tr>@endforelse
        </tbody>
    </table>

    <div class="grid">
        <div>
            <p class="sec">Medicines given</p>
            <table>
                <thead><tr><th>Medicine</th><th class="n">Quantity</th><th class="n">Patients</th></tr></thead>
                <tbody>
                    @forelse($medicines as $r)<tr><td>{{ $r['name'] }}</td><td class="n">{{ rtrim(rtrim(number_format($r['quantity'], 2), '0'), '.') }} {{ $r['unit'] }}</td><td class="n">{{ $r['patients'] }}</td></tr>
                    @empty<tr><td colspan="3" class="small">No medicines given from stock.</td></tr>@endforelse
                </tbody>
            </table>
        </div>
        @if($byMonth->count() > 1)
        <div>
            <p class="sec">Per month</p>
            <table>
                <thead><tr><th>Month</th><th class="n">Check-ups</th><th class="n">Patients</th></tr></thead>
                <tbody>@foreach($byMonth as $r)<tr><td>{{ $r['month'] }}</td><td class="n">{{ $r['checkups'] }}</td><td class="n">{{ $r['patients'] }}</td></tr>@endforeach</tbody>
            </table>
        </div>
        @endif
    </div>
    <div class="small" style="margin-top:6px">Readings follow common adult screening guides and are not a diagnosis. Patients are counted once per person.</div>

    <div class="signs">
        <div>Prepared by:<div class="line">{{ auth()->user()->name }}</div></div>
        <div>Noted by:<div class="line">&nbsp;</div><div class="small">Punong Barangay / Barangay Health Worker</div></div>
    </div>
</div>
</body>
</html>
