{{-- Blotter cases --}}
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
<title>Blotter cases</title>
<style>
    @page {
        size: landscape; margin: 12mm 12mm 14mm;
        @bottom-left  { content: "{!! $cssText('Blotter cases · ' . now()->format('M d, Y')) !!}"; font: 8pt Arial, sans-serif; color: #6b7280; }
        @bottom-right { content: "Page " counter(page) " of " counter(pages); font: 8pt Arial, sans-serif; color: #6b7280; }
    }
    * { box-sizing: border-box; }
    html, body { background: #e5e7eb; }
    body { margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 9.5pt; color: #111; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .toolbar { position: sticky; top: 0; z-index: 10; display: flex; justify-content: center; gap: 10px; padding: 10px; background: #1f2937; }
    .toolbar button { font: 600 13px system-ui, sans-serif; padding: 8px 16px; border-radius: 6px; border: 0; cursor: pointer; }
    .toolbar .primary { background: #727cf5 !important; color: #fff; }
    .toolbar .ghost   { background: #374151 !important; color: #e5e7eb; }
    .sheet { width: 11in; max-width: 100%; margin: 20px auto; padding: 0.5in; background: #fff; box-shadow: 0 2px 14px rgba(0,0,0,.15); }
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
<style>body { font-size: 8.5pt; } th { font-size: 7pt; }</style>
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

    <h1>Blotter Cases</h1>
    <div class="sub">{{ $filterText }}</div>
    <div class="sub small">{{ number_format($blotters->count()) }} cases · printed {{ now()->format('F d, Y g:i A') }}</div>

    <table style="margin-top:12px">
        <thead><tr>
            <th style="width:24px">#</th><th>Case no.</th><th>Filed</th><th>Incident</th><th>Type</th><th>Location</th>
            <th>Complainant(s)</th><th>Respondent(s)</th><th>Status</th><th class="n">Days</th><th>Last action</th>
        </tr></thead>
        <tbody>
            @forelse($blotters as $i => $b)
            @php $last = $b->actions->first(); @endphp
            <tr>
                <td class="n">{{ $i + 1 }}</td>
                <td style="white-space:nowrap">{{ $b->blotter_no }}</td>
                <td style="white-space:nowrap">{{ $b->filed_date?->format('M d, Y') }}</td>
                <td style="white-space:nowrap">{{ $b->incident_date?->format('M d, Y') }}@if($b->incident_time)<div class="small">{{ \Carbon\Carbon::parse($b->incident_time)->format('g:i A') }}</div>@endif</td>
                <td>{{ $b->typeLabel() }}</td>
                <td>{{ $b->incident_location }}</td>
                <td>{{ $b->partyNames('complainant') }}</td>
                <td>{{ $b->partyNames('respondent') }}</td>
                <td>{{ $b->statusLabel() }}@if($b->settled_date)<div class="small">{{ $b->settled_date->format('M d, Y') }}</div>@endif @if($b->referred_to)<div class="small">To: {{ $b->referred_to }}</div>@endif</td>
                <td class="n">{{ $b->ageInDays() }}</td>
                <td>@if($last){{ \App\Models\BlotterAction::ACTION_TYPES[$last->action_type] ?? $last->action_type }}<div class="small">{{ $last->scheduled_date?->format('M d, Y') }} · {{ \App\Models\BlotterAction::OUTCOMES[$last->outcome] ?? $last->outcome }}</div>@endif</td>
            </tr>
            @empty
            <tr><td colspan="11" class="small" style="text-align:center;padding:20px">No cases match these filters.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="small" style="margin-top:4px">Days = days from filing until settled, or until today for cases not yet settled.</div>

    <div class="signs">
        <div>Prepared by:<div class="line">{{ auth()->user()->name }}</div><div class="small">Barangay Secretary</div></div>
        <div>Noted by:<div class="line">{{ $settings->captain_name ?: ' ' }}</div><div class="small">Punong Barangay / Lupon Chairman</div></div>
    </div>
</div>
</body>
</html>
