{{-- Ayuda summary report: totals, per ayuda, per zone, goods and why people qualified, for the dashboard's filters. --}}
@php
    $brgy     = $settings->barangay_name ?: 'Barangay';
    $location = collect([$settings->municipality, $settings->province])->filter()->implode(', ');
    $logo     = $settings->logo           ? asset('storage/' . str_replace('public/', '', $settings->logo))           : null;
    $munLogo  = $settings->municipal_logo ? asset('storage/' . str_replace('public/', '', $settings->municipal_logo)) : null;
    $cssText  = fn($s) => str_replace(['"', '\\', "\n", "\r", '<', '>'], '', (string) $s);
    $peso     = fn($v) => '₱' . number_format((float) $v, 2);
    $one      = $ayudaId ? $ayudas->first() : null;
    $scope    = collect([
        $one ? $one->name : ($year ? 'Year ' . $year : 'All years'),
        $zoneId ? ($zoneNames[$zoneId] ?? null) : 'All zones',
    ])->filter()->implode(' · ');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ayuda report — {{ $brgy }}</title>
<style>
    @page {
        size: auto; margin: 12mm 12mm 14mm;
        @bottom-left  { content: "{!! $cssText('Ayuda report · ' . $brgy) !!}"; font: 8pt Arial, sans-serif; color: #6b7280; }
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
    h2 { font-size: 11pt; margin: 18px 0 6px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #9ca3af; padding: 5px 6px; vertical-align: top; text-align: left; }
    th { background: #f3f4f6; font-size: 8.5pt; text-transform: uppercase; }
    td.n, th.n { text-align: right; white-space: nowrap; }
    tfoot td { font-weight: bold; background: #f9fafb; }
    tr { page-break-inside: avoid; }
    .small { font-size: 8.5pt; color: #4b5563; }
    .kpis { display: grid; grid-template-columns: repeat(5, 1fr); gap: 8px; margin-top: 14px; }
    .kpis div { border: 1px solid #d1d5db; border-radius: 6px; padding: 8px; text-align: center; }
    .kpis b { display: block; font-size: 13pt; }
    .kpis span { font-size: 8pt; text-transform: uppercase; color: #4b5563; }
    .signs { display: flex; justify-content: space-between; gap: 40px; margin-top: 36px; page-break-inside: avoid; }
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

    <h1>Ayuda Distribution Report</h1>
    <div class="sub">{{ $scope }}</div>
    <div class="sub small">As of {{ now()->format('F d, Y g:i A') }}</div>

    <div class="kpis">
        <div><b>{{ number_format($stats['ayudas']) }}</b><span>Ayuda</span></div>
        <div><b>{{ number_format($stats['total']) }}</b><span>On the lists</span></div>
        <div><b>{{ number_format($stats['claimed']) }}</b><span>Claimed ({{ $stats['pct'] }}%)</span></div>
        <div><b>{{ number_format($stats['left']) }}</b><span>Not yet</span></div>
        <div><b>{{ $peso($stats['cash']) }}</b><span>Cash released</span></div>
    </div>

    <h2>Per ayuda</h2>
    <table>
        <thead><tr><th>Ayuda</th><th>Date</th><th>Each gets</th><th>Status</th><th class="n">On the list</th><th class="n">Claimed</th><th class="n">Not yet</th><th class="n">Cash released</th></tr></thead>
        <tbody>
            @forelse($perAyuda as $p)
            <tr>
                <td>{{ $p['ayuda']->name }}<div class="small">{{ $p['ayuda']->unitLabel() }}</div></td>
                <td>{{ $p['ayuda']->distribution_date?->format('M d, Y') ?? '—' }}</td>
                <td>{{ $p['ayuda']->givenLabel() }}</td>
                <td>{{ $p['ayuda']->statusLabel() }}</td>
                <td class="n">{{ number_format($p['total']) }}</td>
                <td class="n">{{ number_format($p['claimed']) }} ({{ $p['pct'] }}%)</td>
                <td class="n">{{ number_format($p['left']) }}</td>
                <td class="n">{{ $p['cash'] ? $peso($p['cash']) : '—' }}</td>
            </tr>
            @empty
            <tr><td colspan="8" class="small">No ayuda for these filters.</td></tr>
            @endforelse
        </tbody>
        @if($perAyuda->count() > 1)
        <tfoot><tr><td colspan="4">Total</td><td class="n">{{ number_format($stats['total']) }}</td><td class="n">{{ number_format($stats['claimed']) }}</td><td class="n">{{ number_format($stats['left']) }}</td><td class="n">{{ $peso($stats['cash']) }}</td></tr></tfoot>
        @endif
    </table>

    <h2>Per zone</h2>
    <table>
        <thead><tr><th>Zone</th><th class="n">On the list</th><th class="n">Claimed</th><th class="n">Not yet</th><th class="n">Cash released</th></tr></thead>
        <tbody>
            @forelse($perZone as $z)
            <tr>
                <td>{{ $z['name'] }}</td>
                <td class="n">{{ number_format($z['total']) }}</td>
                <td class="n">{{ number_format($z['claimed']) }} ({{ $z['pct'] }}%)</td>
                <td class="n">{{ number_format($z['left']) }}</td>
                <td class="n">{{ $z['cash'] ? $peso($z['cash']) : '—' }}</td>
            </tr>
            @empty
            <tr><td colspan="5" class="small">Nobody on the lists yet.</td></tr>
            @endforelse
        </tbody>
        @if($perZone->count() > 1)
        <tfoot><tr><td>Total</td><td class="n">{{ number_format($stats['total']) }}</td><td class="n">{{ number_format($stats['claimed']) }}</td><td class="n">{{ number_format($stats['left']) }}</td><td class="n">{{ $peso($stats['cash']) }}</td></tr></tfoot>
        @endif
    </table>

    @if($goods->isNotEmpty())
    <h2>Goods from Inventory</h2>
    <table>
        <thead><tr><th>Item</th><th class="n">Given</th><th class="n">Still needed</th><th class="n">In stock now</th></tr></thead>
        <tbody>
            @foreach($goods as $g)
            <tr>
                <td>{{ $g['name'] }}</td>
                <td class="n">{{ number_format($g['given']) }} {{ $g['unit'] }}</td>
                <td class="n">{{ $g['needed'] ? number_format($g['needed']) . ' ' . $g['unit'] : '—' }}</td>
                <td class="n">{{ $g['in_stock'] === null ? 'Item removed' : number_format($g['in_stock']) . ' ' . $g['unit'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    @if($why->isNotEmpty())
    <h2>Why they qualified</h2>
    <table>
        <thead><tr><th>Reason</th><th class="n">On the lists</th></tr></thead>
        <tbody>
            @foreach($why as $w)
            <tr><td>{{ $w['label'] }}</td><td class="n">{{ number_format($w['value']) }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <div class="small" style="margin-top:4px">One person can be counted under more than one reason.</div>
    @endif

    <div class="signs">
        <div>Prepared by:<div class="line">{{ auth()->user()->name }}</div></div>
        <div>Noted by:<div class="line">&nbsp;</div><div class="small">Punong Barangay</div></div>
    </div>
</div>
</body>
</html>
