{{-- Blotter report --}}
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
<title>Blotter report</title>
<style>
    @page {
        size: auto; margin: 12mm 12mm 14mm;
        @bottom-left  { content: "{!! $cssText('Blotter report · ' . $label) !!}"; font: 8pt Arial, sans-serif; color: #6b7280; }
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

    <h1>Blotter Report</h1>
    <div class="sub"><b>{{ $label }}</b></div>
    <div class="sub">{{ $filterText }}</div>
    <div class="sub small">Printed {{ now()->format('F d, Y g:i A') }}</div>

    <div class="totals">
        <div><b>{{ number_format($summary['Cases filed']) }}</b> cases filed</div>
        <div><b>{{ number_format($summary['Settled']) }}</b> settled</div>
        <div><b>{{ number_format($summary['Still open (filed / ongoing)']) }}</b> still open</div>
        <div><b>{{ $summary['Settlement rate'] }}</b> settlement rate</div>
    </div>

    <div class="grid">
        <div>
            <p class="sec">Summary</p>
            <table><tbody>@foreach($summary as $k => $v)<tr><td>{{ $k }}</td><td class="n">{{ $v }}</td></tr>@endforeach</tbody></table>
        </div>
        <div>
            <p class="sec">By status</p>
            <table><thead><tr><th>Status</th><th class="n">Cases</th></tr></thead>
                <tbody>@foreach($byStatus as $r)<tr><td>{{ $r['label'] }}</td><td class="n">{{ $r['cases'] }}</td></tr>@endforeach</tbody></table>
            <p class="sec">Open cases waiting ({{ $openTotal }} in all)</p>
            <table><thead><tr><th>Days since filing</th><th class="n">Cases</th></tr></thead>
                <tbody>@foreach($openAge as $k => $n)<tr><td>{{ $k }}</td><td class="n">{{ $n }}</td></tr>@endforeach</tbody></table>
        </div>
    </div>

    <p class="sec">Type of incident</p>
    <table>
        <thead><tr><th>Type</th><th class="n">Cases</th><th class="n">Settled</th><th class="n">Open</th><th class="n">Referred / dismissed / closed</th></tr></thead>
        <tbody>
            @forelse($byType as $r)<tr><td>{{ $r['label'] }}</td><td class="n">{{ $r['cases'] }}</td><td class="n">{{ $r['settled'] }}</td><td class="n">{{ $r['open'] }}</td><td class="n">{{ $r['other'] }}</td></tr>
            @empty<tr><td colspan="5" class="small">No cases filed in this period.</td></tr>@endforelse
        </tbody>
    </table>

    <div class="grid">
        <div>
            <p class="sec">Per zone (of a party)</p>
            <table>
                <thead><tr><th>Zone</th><th class="n">Cases</th><th class="n">Settled</th><th class="n">Open</th></tr></thead>
                <tbody>
                    @forelse($byZone as $r)<tr><td>{{ $r['zone'] }}</td><td class="n">{{ $r['cases'] }}</td><td class="n">{{ $r['settled'] }}</td><td class="n">{{ $r['open'] }}</td></tr>
                    @empty<tr><td colspan="4" class="small">None</td></tr>@endforelse
                </tbody>
            </table>
        </div>
        <div>
            <p class="sec">Hearings and other actions</p>
            <table>
                <thead><tr><th>Action</th><th class="n">Total</th><th class="n">Held</th><th class="n">Pending</th><th class="n">Canc.</th><th class="n">Resch.</th></tr></thead>
                <tbody>
                    @forelse($actions as $r)<tr><td>{{ $r['label'] }}</td><td class="n">{{ $r['total'] }}</td><td class="n">{{ $r['held'] }}</td><td class="n">{{ $r['pending'] }}</td><td class="n">{{ $r['cancelled'] }}</td><td class="n">{{ $r['rescheduled'] }}</td></tr>
                    @empty<tr><td colspan="6" class="small">None recorded.</td></tr>@endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($repeat->isNotEmpty())
    <p class="sec">Named in more than one case</p>
    <table>
        <thead><tr><th>Name</th><th class="n">As complainant</th><th class="n">As respondent</th><th>Cases</th></tr></thead>
        <tbody>@foreach($repeat as $r)<tr><td>{{ $r['name'] }}</td><td class="n">{{ $r['complainant'] }}</td><td class="n">{{ $r['respondent'] }}</td><td>{{ implode(', ', $r['cases']) }}</td></tr>@endforeach</tbody>
    </table>
    @endif

    @if($byMonth->count() > 1)
    <p class="sec">Per month</p>
    <table>
        <thead><tr><th>Month</th><th class="n">Cases filed</th><th class="n">Settled</th></tr></thead>
        <tbody>@foreach($byMonth as $r)<tr><td>{{ $r['month'] }}</td><td class="n">{{ $r['cases'] }}</td><td class="n">{{ $r['settled'] }}</td></tr>@endforeach</tbody>
    </table>
    @endif

    <div class="signs">
        <div>Prepared by:<div class="line">{{ auth()->user()->name }}</div><div class="small">Barangay Secretary</div></div>
        <div>Noted by:<div class="line">{{ $settings->captain_name ?: ' ' }}</div><div class="small">Punong Barangay / Lupon Chairman</div></div>
    </div>
</div>
</body>
</html>
