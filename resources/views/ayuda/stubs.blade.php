{{-- Claim stubs: 8 per page (2 × 4), each with the entry's QR code, to cut out and hand to recipients. --}}
@php
    $A        = $ayuda;
    $brgy     = $settings->barangay_name ?: 'Barangay';
    $logo     = $settings->logo ? asset('storage/' . str_replace('public/', '', $settings->logo)) : null;
    $given    = $A->givenLabel();
    $group    = $A->isGroup();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Claim stubs — {{ $A->name }}</title>
<style>
    @page { size: auto; margin: 8mm; }
    * { box-sizing: border-box; }
    html, body { background: #e5e7eb; }
    body { margin: 0; font-family: Arial, Helvetica, sans-serif; color: #111; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .toolbar { position: sticky; top: 0; z-index: 10; display: flex; justify-content: center; align-items: center; gap: 10px; padding: 10px; background: #1f2937; color: #e5e7eb; font: 13px system-ui, sans-serif; }
    .toolbar button { font: 600 13px system-ui, sans-serif; padding: 8px 16px; border-radius: 6px; border: 0; cursor: pointer; }
    .toolbar .primary { background: #727cf5 !important; color: #fff; }
    .toolbar .ghost   { background: #374151 !important; color: #e5e7eb; }
    .sheet { width: 8.5in; max-width: 100%; margin: 20px auto; padding: 0.3in; background: #fff; box-shadow: 0 2px 14px rgba(0,0,0,.15); }
    .grid { display: grid; grid-template-columns: 1fr 1fr; }
    .stub { height: 2.45in; border: 1px dashed #9ca3af; margin: -0.5px; padding: 0.14in 0.16in; display: flex; gap: 0.12in; break-inside: avoid; page-break-inside: avoid; overflow: hidden; }
    .stub .info { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    .top { display: flex; align-items: center; gap: 6px; font-size: 7.5pt; text-transform: uppercase; color: #374151; }
    .top img { width: 22px; height: 22px; object-fit: contain; }
    .top b { display: block; font-size: 8pt; color: #111; }
    .title { margin-top: 5px; font-size: 7pt; letter-spacing: .12em; font-weight: bold; color: #727cf5; text-transform: uppercase; }
    .ayuda { font-size: 9pt; font-weight: bold; line-height: 1.2; }
    .name { margin-top: 6px; font-size: 12.5pt; font-weight: bold; line-height: 1.15; }
    .meta { font-size: 8pt; color: #374151; margin-top: 2px; }
    .give { font-size: 8pt; margin-top: 4px; }
    .foot { margin-top: auto; font-size: 6.8pt; color: #4b5563; line-height: 1.3; }
    .qr { width: 1.15in; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; }
    .qr img { width: 1.1in; height: 1.1in; }
    .qr .code { margin-top: 4px; font: bold 9pt "Courier New", monospace; letter-spacing: .04em; }
    .qr .no { font-size: 7pt; color: #6b7280; margin-top: 2px; }
    .empty { text-align: center; padding: 60px 0; color: #6b7280; font-size: 11pt; }
    @media print { html, body { background: #fff; } .toolbar { display: none; } .sheet { width: auto; margin: 0; padding: 0; box-shadow: none; } }
</style>
</head>
<body>
<div class="toolbar">
    <span>{{ $recipients->count() }} stub{{ $recipients->count() === 1 ? '' : 's' }}{{ $zone ? ' · ' . $zone : '' }} · cut along the dashed lines</span>
    <button class="primary" onclick="window.print()">Print</button>
    <button class="ghost" onclick="window.close()">Close</button>
</div>
<div class="sheet">
    @if($recipients->isEmpty())
    <div class="empty">Nobody left to print a stub for: everyone{{ $zone ? ' in ' . $zone : '' }} has claimed, or the list is empty.</div>
    @else
    <div class="grid">
        @foreach($recipients as $i => $r)
        <div class="stub">
            <div class="info">
                <div class="top">
                    @if($logo)<img src="{{ $logo }}" alt="">@endif
                    <div><b>{{ $brgy }}</b>{{ $A->distribution_date ? 'Distribution: ' . $A->distribution_date->format('M d, Y') : 'Ayuda distribution' }}</div>
                </div>
                <div class="title">Claim stub</div>
                <div class="ayuda">{{ $A->name }}</div>
                <div class="name">{{ $r->receiverName() }}</div>
                <div class="meta">
                    {{ collect([$group ? 'For the whole ' . $A->unit . ($r->unitCode() ? ' (' . $r->unitCode() . ')' : '') : null, $r->zone?->description])->filter()->implode(' · ') }}
                </div>
                <div class="give"><b>Receives:</b> {{ $given }}</div>
                <div class="foot">
                    Bring this stub on distribution day. Good for one claim only. Keep it safe: whoever brings it can claim.
                </div>
            </div>
            <div class="qr">
                <img src="{{ \App\Support\Qr::svgDataUri($r->stub_code, 160) }}" alt="{{ $r->stub_code }}">
                <div class="code">{{ $r->stub_code }}</div>
                <div class="no">No. {{ str_pad($i + 1, 4, '0', STR_PAD_LEFT) }}</div>
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>
</body>
</html>
