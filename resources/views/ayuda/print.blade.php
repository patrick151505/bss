{{-- Ayuda list with a signature column (all or one zone; all, claimed or not yet claimed). --}}
@php
    $A        = $ayuda;
    $brgy     = $settings->barangay_name ?: 'Barangay';
    $location = collect([$settings->municipality, $settings->province])->filter()->implode(', ');
    $logo     = $settings->logo           ? asset('storage/' . str_replace('public/', '', $settings->logo))           : null;
    $munLogo  = $settings->municipal_logo ? asset('storage/' . str_replace('public/', '', $settings->municipal_logo)) : null;
    $cssText  = fn($s) => str_replace(['"', '\\', "\n", "\r", '<', '>'], '', (string) $s);
    $which    = ['yes' => 'Claimed', 'no' => 'Not yet claimed'][request('claimed')] ?? null;
    $byZone   = $recipients->groupBy(fn($r) => $r->zone?->description ?? 'No zone');
    $n        = 0;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ $A->name }} — {{ $brgy }}</title>
<style>
    @page {
        size: auto; margin: 12mm 12mm 14mm;
        @bottom-left  { content: "{!! $cssText($A->name . ' · ' . $brgy) !!}"; font: 8pt Arial, sans-serif; color: #6b7280; }
        @bottom-right { content: "Page " counter(page) " of " counter(pages); font: 8pt Arial, sans-serif; color: #6b7280; }
    }
    * { box-sizing: border-box; }
    html, body { background: #e5e7eb; }
    body { margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 10pt; color: #111; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .toolbar { position: sticky; top: 0; z-index: 10; display: flex; justify-content: center; gap: 10px; padding: 10px; background: #1f2937; }
    .toolbar button { font: 600 13px system-ui, sans-serif; padding: 8px 16px; border-radius: 6px; border: 0; cursor: pointer; }
    .toolbar .primary { background: #727cf5 !important; color: #fff; }
    .toolbar .ghost   { background: #374151 !important; color: #e5e7eb; }
    .sheet { width: 8.5in; max-width: 100%; margin: 20px auto; padding: 0.5in; background: #fff; box-shadow: 0 2px 14px rgba(0,0,0,.15); }
    .head { display: flex; align-items: center; justify-content: center; gap: 18px; text-align: center; }
    .head img { width: 64px; height: 64px; object-fit: contain; }
    .head .rp { font-size: 9pt; }
    .head .brgy { font-size: 13pt; font-weight: bold; text-transform: uppercase; }
    h1 { text-align: center; font-size: 13pt; margin: 16px 0 2px; text-transform: uppercase; }
    .sub { text-align: center; color: #374151; margin-bottom: 4px; }
    h2 { font-size: 11pt; margin: 16px 0 6px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #9ca3af; padding: 5px 6px; vertical-align: top; text-align: left; }
    th { background: #f3f4f6; font-size: 8.5pt; text-transform: uppercase; }
    td.sig { width: 1.7in; }
    tr { page-break-inside: avoid; }
    .small { font-size: 8.5pt; color: #4b5563; }
    .signs { display: flex; justify-content: space-between; gap: 40px; margin-top: 36px; }
    .signs div { flex: 1; text-align: center; }
    .signs .line { border-top: 1px solid #111; margin-top: 36px; padding-top: 3px; font-weight: bold; }
    @media print { html, body { background: #fff; } .toolbar { display: none; } .sheet { width: auto; margin: 0; padding: 0; box-shadow: none; } }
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

    <h1>{{ $A->name }}</h1>
    <div class="sub">{{ collect([$A->distribution_date?->format('F d, Y'), 'Each ' . \App\Models\Ayuda::UNIT_NOUNS[$A->unit][0] . ': ' . $A->givenLabel()])->filter()->implode(' · ') }}</div>
    <div class="sub small">{{ collect([$zone, $which, $A->unitCount($recipients->count())])->filter()->implode(' · ') }}</div>

    @forelse($byZone as $zoneName => $rows)
    <h2>{{ $zoneName }} <span class="small">({{ $rows->count() }})</span></h2>
    <table>
        <thead>
            <tr>
                <th style="width: 28px">#</th>
                <th>{{ $A->isGroup() ? 'Head / receiver' : 'Name' }}</th>
                @if($A->isGroup())<th style="width: 80px">{{ $A->unit === 'household' ? 'Household' : 'Family' }}</th>@endif
                <th>Qualifies because</th>
                <th>Signature</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $r)
            <tr>
                <td>{{ ++$n }}</td>
                <td><b>{{ $r->citizen ? strtoupper(trim($r->citizen->lname . ', ' . $r->citizen->fname . ' ' . $r->citizen->mname . ' ' . $r->citizen->suffix)) : $r->receiverName() }}</b>
                    @if($r->claimed_at)<div class="small">Claimed {{ $r->claimed_at->format('M d, Y g:i A') }}{{ $r->claimed_by_citizen_id && $r->claimed_by_citizen_id !== $r->citizen_id ? ' by ' . $r->claimedBy?->full_name : '' }}</div>@endif</td>
                @if($A->isGroup())<td>{{ $r->unitCode() }}</td>@endif
                <td class="small">{{ $r->qualified_by }}</td>
                <td class="sig"></td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @empty
    <p style="text-align:center; color:#6b7280; padding: 20px">Nobody on this list.</p>
    @endforelse

    <div class="signs">
        <div><div class="line">Prepared by</div></div>
        <div><div class="line">Released by</div></div>
        <div><div class="line">{{ $settings->captain_name ? strtoupper($settings->captain_name) : 'Punong Barangay' }}</div><div class="small">{{ $settings->captain_position ?: 'Punong Barangay' }}</div></div>
    </div>
    <p class="small" style="margin-top: 18px">Printed {{ now()->format('M d, Y g:i A') }}</p>
</div>
</body>
</html>
