{{-- Evacuee masterlist for an incident (or one center), grouped by household, with the evacuee list's filters. --}}
@php
    $brgy     = $settings->barangay_name ?: 'Barangay';
    $location = collect([$settings->municipality, $settings->province])->filter()->implode(', ');
    $logo     = $settings->logo           ? asset('storage/' . str_replace('public/', '', $settings->logo))           : null;
    $munLogo  = $settings->municipal_logo ? asset('storage/' . str_replace('public/', '', $settings->municipal_logo)) : null;
    $cssText  = fn($s) => str_replace(['"', '\\', "\n", "\r", '<', '>'], '', (string) $s);
    $status   = request('status', 'inside');
    $statusLabel = match ($status) {
        'inside' => 'Inside the evacuation center' . ($center ? '' : 's'),
        'away'   => 'Not inside a center',
        'all'    => 'Everyone recorded',
        default  => \App\Models\BdrrmEvacuee::STATUSES[$status][0] ?? '',
    };
    $groups = $evacuees->groupBy(fn ($e) => \App\Support\Evacuation::familyKey($e));
    $counts = \App\Support\Evacuation::breakdown($evacuees);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Evacuee masterlist — {{ $incident->name }}</title>
<style>
    @page {
        size: auto; margin: 12mm 12mm 14mm;
        @bottom-left  { content: "{!! $cssText('Evacuee masterlist · ' . $incident->name) !!}"; font: 8pt Arial, sans-serif; color: #6b7280; }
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

    <h1>Evacuee Masterlist</h1>
    <div class="sub"><b>{{ $incident->name }}</b> · {{ $incident->typeLabel() }}{{ $incident->alert_level ? ' · ' . $incident->alert_level : '' }}</div>
    <div class="sub">{{ $center ? $center->name . ' · ' : '' }}{{ $statusLabel }}</div>
    <div class="sub small">As of {{ now()->format('F d, Y g:i A') }}</div>

    <div class="totals">
        <div><b>{{ number_format($counts['households']) }}</b> households</div>
        <div><b>{{ number_format($counts['families']) }}</b> families</div>
        <div><b>{{ number_format($counts['persons']) }}</b> persons</div>
        <div><b>{{ number_format($counts['male']) }}</b> male</div>
        <div><b>{{ number_format($counts['female']) }}</b> female</div>
    </div>

    @if($counts['persons'])
    <table class="summary">
        <thead><tr><th>Group</th><th class="n">Persons</th><th class="n">Households</th><th>Group</th><th class="n">Persons</th><th class="n">Households</th></tr></thead>
        <tbody>
            @php
                $rows = collect(\App\Support\Evacuation::GROUPS)
                    ->reject(fn ($l, $k) => $k === 'unknown' && ! $counts['groups'][$k]['persons'])
                    ->map(fn ($l, $k) => [$l, $counts['groups'][$k]])
                    ->values()->push(['Children 0 to 17 (total)', $counts['children']]);
                $half = (int) ceil($rows->count() / 2);
            @endphp
            @for($i = 0; $i < $half; $i++)
            <tr>
                @foreach([$rows[$i] ?? null, $rows[$i + $half] ?? null] as $r)
                @if($r)<td>{{ $r[0] }}</td><td class="n">{{ number_format($r[1]['persons']) }}</td><td class="n">{{ number_format($r[1]['households']) }}</td>
                @else<td></td><td></td><td></td>@endif
                @endforeach
            </tr>
            @endfor
        </tbody>
    </table>
    <div class="small" style="margin:3px 0 12px">Households = households with at least one such member on this list. A person can be in an age group and also PWD, solo parent, pregnant or lactating.</div>
    @endif

    <table>
        <thead><tr><th style="width:28px">#</th><th>Name</th><th class="n">Age</th><th class="n">Sex</th><th>Zone / from</th><th>Priority</th><th>{{ $status === 'inside' ? 'Center' : 'Status' }}</th><th>Checked in</th></tr></thead>
        <tbody>
            @php $n = 0; @endphp
            @forelse($groups as $key => $members)
            @php $first = $members->first(); @endphp
            <tr class="fam"><td colspan="8">
                {{ $first->household?->formatted_id ? $first->household->formatted_id . ' · ' : '' }}{{ $first->citizen_id ? ($first->citizen?->lname ? $first->citizen->lname . ' family' : 'Family') : ($first->family_label ?: 'Non-resident') }}
                ({{ $members->count() }})
            </td></tr>
            @foreach($members as $e)
            @php $c = $e->citizen; $sex = $e->displaySex(); @endphp
            <tr>
                <td class="n">{{ ++$n }}</td>
                <td>{{ $e->displayName() }}{{ $c ? '' : ' (non-resident)' }}</td>
                <td class="n">{{ $e->displayAge() ?? '' }}</td>
                <td class="n">{{ $sex === 1 ? 'M' : ($sex === 2 ? 'F' : '') }}</td>
                <td>{{ $e->zone?->description ?? '' }}{{ $e->origin ? ' / ' . $e->origin : '' }}</td>
                <td>{{ implode(', ', \App\Support\Evacuation::flags($e->displayAge(), (int) $c?->is_pwd === 1, (int) $c?->is_soloparents === 1, $e->is_pregnant, $e->is_lactating)) }}</td>
                <td>{{ $e->statusLabel() }}</td>
                <td>{{ $e->checked_in_at?->format('M d, Y g:i A') ?? '' }}</td>
            </tr>
            @endforeach
            @empty
            <tr><td colspan="8" class="small" style="text-align:center;padding:20px">Nobody on this list.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="signs">
        <div>Prepared by:<div class="line">{{ auth()->user()->name }}</div></div>
        <div>Noted by:<div class="line">&nbsp;</div><div class="small">Punong Barangay / BDRRM Chair</div></div>
    </div>
</div>
</body>
</html>
