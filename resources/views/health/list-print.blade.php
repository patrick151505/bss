{{-- Health check-ups --}}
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
<title>Health check-ups</title>
<style>
    @page {
        size: landscape; margin: 12mm 12mm 14mm;
        @bottom-left  { content: "{!! $cssText('Health check-ups · ' . now()->format('M d, Y')) !!}"; font: 8pt Arial, sans-serif; color: #6b7280; }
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

    <h1>Health Check-ups</h1>
    <div class="sub">{{ $filterText }}</div>
    <div class="sub small">{{ number_format($checkups->count()) }} check-ups · printed {{ now()->format('F d, Y g:i A') }}</div>

    <table style="margin-top:12px">
        <thead><tr>
            <th style="width:24px">#</th><th>Date</th><th>Patient</th><th class="n">Age / sex</th><th>Zone</th><th>Type</th>
            <th class="n">BP</th><th class="n">Temp</th><th class="n">Sugar</th><th class="n">BMI</th><th>Complaint / findings</th><th>Medicines</th><th>Follow-up / referral</th>
        </tr></thead>
        <tbody>
            @forelse($checkups as $i => $c)
            @php $sex = $c->patientSex(); @endphp
            <tr>
                <td class="n">{{ $i + 1 }}</td>
                <td style="white-space:nowrap">{{ $c->checked_at->format('M d, Y') }}<div class="small">{{ $c->checked_at->format('g:i A') }}</div></td>
                <td>{{ $c->patientName() }}@if($c->isWalkIn())<div class="small">Walk-in</div>@endif</td>
                <td class="n">{{ $c->patientAge() ?? '' }}{{ $sex ? ' / ' . substr($sex, 0, 1) : '' }}</td>
                <td>{{ $c->citizen?->addressZone?->description ?? '' }}</td>
                <td>{{ $c->checkup_type }}</td>
                <td class="n">{{ $c->bloodPressure() }}@if($f = $c->bpFlag())<div class="small">{{ $f[0] }}</div>@endif</td>
                <td class="n">{{ $c->temperature }}@if(($f = $c->tempFlag()) && $f[1] !== 'success')<div class="small">{{ $f[0] }}</div>@endif</td>
                <td class="n">{{ $c->blood_sugar }}@if($f = $c->sugarFlag())<div class="small">{{ $c->sugar_fasting ? 'FBS' : 'RBS' }} · {{ $f[0] }}</div>@endif</td>
                <td class="n">{{ $c->bmi() }}@if($f = $c->bmiFlag())<div class="small">{{ $f[0] }}</div>@endif</td>
                <td>{{ $c->complaint }}@if($c->findings)<div class="small">{{ $c->findings }}</div>@endif</td>
                <td>{{ $c->medicines->map(fn ($m) => trim($m->name . ' ' . rtrim(rtrim((string) $m->quantity, '0'), '.') . ' ' . $m->unit))->implode(', ') }}</td>
                <td>{{ $c->follow_up_on?->format('M d, Y') }}@if($c->referred_to)<div class="small">Referred: {{ $c->referred_to }}</div>@endif</td>
            </tr>
            @empty
            <tr><td colspan="13" class="small" style="text-align:center;padding:20px">No check-ups match these filters.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="signs">
        <div>Prepared by:<div class="line">{{ auth()->user()->name }}</div></div>
        <div>Noted by:<div class="line">&nbsp;</div><div class="small">Punong Barangay / Barangay Health Worker</div></div>
    </div>
</div>
</body>
</html>
