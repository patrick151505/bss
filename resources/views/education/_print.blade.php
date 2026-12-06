{{--
    Printable Education Assistance list (masterlist or acknowledgment sheet).
    Expects: $settings, $docTitle, $subtitle, $applications, $showProgram (bool),
             $signature (bool: add Amount + Signature columns), $amountEach (float|null).
--}}
@php
    $brgy     = $settings->barangay_name ?: 'Barangay';
    $location = collect([$settings->municipality, $settings->province])->filter()->implode(', ');
    $logo     = $settings->logo           ? asset('storage/' . str_replace('public/', '', $settings->logo))           : null;
    $munLogo  = $settings->municipal_logo ? asset('storage/' . str_replace('public/', '', $settings->municipal_logo)) : null;
    $cssText  = fn($s) => str_replace(['"', '\\', "\n", "\r", '<', '>'], '', (string) $s);
    $total    = $signature ? ($amountEach ?? 0) * $applications->count() : $applications->sum(fn($a) => $a->releases->sum('amount'));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ $docTitle }} — {{ $brgy }}</title>
<style>
    @page {
        size: auto;
        margin: 12mm 12mm 14mm;
        @bottom-left  { content: "{!! $cssText($docTitle . ' · ' . $brgy) !!}"; font: 8pt Arial, sans-serif; color: #6b7280; }
        @bottom-right { content: "Page " counter(page) " of " counter(pages); font: 8pt Arial, sans-serif; color: #6b7280; }
    }
    * { box-sizing: border-box; }
    html, body { background: #e5e7eb; }
    body { margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 10pt; color: #111; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .toolbar { position: sticky; top: 0; z-index: 10; display: flex; justify-content: center; gap: 10px; padding: 10px; background: #1f2937; }
    .toolbar button { font: 600 13px system-ui, sans-serif; padding: 8px 16px; border-radius: 6px; border: 0; cursor: pointer; }
    .toolbar .primary { background: #727cf5 !important; color: #fff; }
    .toolbar .ghost   { background: #374151 !important; color: #e5e7eb; }
    .sheet { width: 11in; max-width: 100%; margin: 20px auto; padding: 0.5in; background: #fff; box-shadow: 0 2px 14px rgba(0,0,0,.15); }
    .head { display: flex; align-items: center; justify-content: center; gap: 18px; text-align: center; }
    .head img { width: 64px; height: 64px; object-fit: contain; }
    .head .rp { font-size: 9pt; }
    .head .brgy { font-size: 13pt; font-weight: bold; text-transform: uppercase; }
    h1 { text-align: center; font-size: 13pt; margin: 16px 0 2px; text-transform: uppercase; letter-spacing: .5px; }
    .sub { text-align: center; color: #374151; margin-bottom: 14px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #9ca3af; padding: 5px 6px; vertical-align: top; text-align: left; }
    th { background: #f3f4f6; font-size: 8.5pt; text-transform: uppercase; }
    td.num, th.num { text-align: right; white-space: nowrap; }
    td.sig { width: 1.6in; }
    tr { page-break-inside: avoid; }
    .small { font-size: 8.5pt; color: #4b5563; }
    tfoot td { font-weight: bold; background: #f9fafb; }
    .signs { display: flex; justify-content: space-between; gap: 40px; margin-top: 36px; }
    .signs div { flex: 1; text-align: center; }
    .signs .line { border-top: 1px solid #111; margin-top: 36px; padding-top: 3px; font-weight: bold; }
    @media print {
        html, body { background: #fff; }
        .toolbar { display: none; }
        .sheet { width: auto; margin: 0; padding: 0; box-shadow: none; }
    }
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

    <h1>{{ $docTitle }}</h1>
    <div class="sub">{{ $subtitle }}</div>

    <table>
        <thead>
            <tr>
                <th style="width: 28px">#</th>
                <th>Name of student</th>
                <th>Zone</th>
                <th>Level / year</th>
                <th>School</th>
                @if($showProgram)<th>Program</th>@endif
                @if($signature)
                <th class="num">Amount</th>
                <th>Signature</th>
                @else
                <th>Status</th>
                <th class="num">Released</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse($applications as $i => $a)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td><b>{{ $a->citizen ? strtoupper(trim($a->citizen->lname . ', ' . $a->citizen->fname . ' ' . $a->citizen->mname . ' ' . $a->citizen->suffix)) : $a->studentName() }}</b>
                    @if($a->guardian_name)<div class="small">Guardian: {{ $a->guardian_name }}</div>@endif</td>
                <td>{{ $a->citizen?->addressZone?->description ?? '—' }}</td>
                <td>{{ $a->levelLabel(true) }}{{ $a->year_level ? ' · ' . $a->year_level : '' }}@if($a->course)<div class="small">{{ $a->course }}</div>@endif</td>
                <td>{{ $a->school_name }}<div class="small">{{ $a->locationLabel() }}</div></td>
                @if($showProgram)<td>{{ $a->program?->name }}</td>@endif
                @if($signature)
                <td class="num">₱{{ number_format((float) $amountEach, 2) }}</td>
                <td class="sig"></td>
                @else
                <td>{{ $a->statusLabel() }}</td>
                <td class="num">{{ $a->releases->isNotEmpty() ? '₱' . number_format($a->releases->sum('amount'), 2) : '—' }}</td>
                @endif
            </tr>
            @empty
            <tr><td colspan="9" style="text-align:center; padding: 20px; color: #6b7280">No students on this list.</td></tr>
            @endforelse
        </tbody>
        @if($applications->isNotEmpty())
        <tfoot>
            <tr>
                <td colspan="{{ $showProgram ? 6 : 5 }}">Total: {{ $applications->count() }} student{{ $applications->count() === 1 ? '' : 's' }}</td>
                <td class="num" colspan="{{ $signature ? 1 : 2 }}">₱{{ number_format($total, 2) }}</td>
                @if($signature)<td></td>@endif
            </tr>
        </tfoot>
        @endif
    </table>

    <div class="signs">
        <div><div class="line">Prepared by</div></div>
        <div><div class="line">Barangay Treasurer</div></div>
        <div><div class="line">{{ $settings->captain_name ? strtoupper($settings->captain_name) : 'Punong Barangay' }}</div><div class="small">{{ $settings->captain_position ?: 'Punong Barangay' }}</div></div>
    </div>
    <p class="small" style="margin-top: 18px">Printed {{ now()->format('M d, Y g:i A') }}</p>
</div>
</body>
</html>
