{{-- One attendance: summary per person (and every time log when asked), for the chosen period --}}
@php
    use App\Models\AttendanceLog;
    $brgy     = $settings->barangay_name ?: 'Barangay';
    $location = collect([$settings->municipality, $settings->province])->filter()->implode(', ');
    $logo     = $settings->logo           ? asset('storage/' . str_replace('public/', '', $settings->logo))           : null;
    $munLogo  = $settings->municipal_logo ? asset('storage/' . str_replace('public/', '', $settings->municipal_logo)) : null;
    $cssText  = fn($s) => str_replace(['"', '\\', "\n", "\r", '<', '>'], '', (string) $s);
    $sched    = $attendance->hasSchedule();
    $hasEnd   = $sched && $attendance->duty_end;
    $cols     = 6 + ($sched ? ($hasEnd ? 3 : 2) : 0);
    $mins     = fn ($m) => AttendanceLog::formatMinutes($m);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ $attendance->name }} · {{ $label }}</title>
<style>
    @page {
        size: auto; margin: 12mm 12mm 14mm;
        @bottom-left  { content: "{!! $cssText($attendance->name . ' · ' . $label) !!}"; font: 8pt Arial, sans-serif; color: #6b7280; }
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
    .sec { font-weight: bold; margin: 16px 0 4px; font-size: 10pt; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #9ca3af; padding: 4px 5px; vertical-align: top; text-align: left; }
    th { background: #f3f4f6; font-size: 8pt; text-transform: uppercase; }
    tr { page-break-inside: avoid; }
    td.n, th.n { text-align: right; white-space: nowrap; }
    tr.tot td { font-weight: bold; background: #f9fafb; }
    .signs { display: flex; justify-content: space-between; gap: 40px; margin-top: 30px; page-break-inside: avoid; }
    .signs > div { flex: 1; text-align: center; }
    .signs .line { border-top: 1px solid #111; margin-top: 34px; padding-top: 3px; font-weight: bold; }
    .note { font-size: 8pt; color: #4b5563; margin-top: 6px; }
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

    <h1>{{ $attendance->name }}</h1>
    <div class="sub"><b>{{ $label }}</b></div>
    @if($filterText)<div class="sub">{{ $filterText }}</div>@endif
    @if($sched)<div class="sub small">Duty hours: {{ $attendance->scheduleText() }}</div>@endif
    <div class="sub small">Printed {{ now()->format('F d, Y g:i A') }}</div>

    <div class="totals">
        <div><b>{{ number_format($summary->count()) }}</b> people</div>
        <div><b>{{ number_format($summary->sum('sessions')) }}</b> sessions</div>
        <div><b>{{ AttendanceLog::formatMinutes($summary->sum('minutes')) }}</b> total hours</div>
        <div><b>{{ number_format($summary->sum('no_out')) }}</b> no time out</div>
        @if($sched)
        <div><b>{{ number_format($summary->sum('late_days')) }}</b> late</div>
        @if($hasEnd)<div><b>{{ number_format($summary->sum('under_days')) }}</b> undertime</div>@endif
        <div><b>{{ number_format($summary->sum('absent')) }}</b> absent</div>
        @endif
    </div>

    <div class="sec">Hours per person</div>
    <table>
        <thead>
            <tr><th style="width:28px">#</th><th>Name</th><th class="n">Days</th><th class="n">Sessions</th><th class="n">Total hours</th><th class="n">No time out</th>@if($sched)<th class="n">Late</th>@if($hasEnd)<th class="n">Undertime</th>@endif<th class="n">Absent</th>@endif</tr>
        </thead>
        <tbody>
            @forelse($summary as $i => $r)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $r['name'] }}</td>
                <td class="n">{{ $r['days'] }}</td>
                <td class="n">{{ $r['sessions'] }}</td>
                <td class="n">{{ AttendanceLog::formatMinutes($r['minutes']) }}</td>
                <td class="n">{{ $r['no_out'] ?: '—' }}</td>
                @if($sched)
                <td class="n">{{ $r['late_days'] ? $r['late_days'] . ' (' . $mins($r['late_minutes']) . ')' : '—' }}</td>
                @if($hasEnd)<td class="n">{{ $r['under_days'] ? $r['under_days'] . ' (' . $mins($r['under_minutes']) . ')' : '—' }}</td>@endif
                <td class="n">{{ $r['absent'] === null ? '—' : $r['absent'] }}</td>
                @endif
            </tr>
            @empty
            <tr><td colspan="{{ $cols }}" style="text-align:center;color:#6b7280;padding:14px">No attendance for this period.</td></tr>
            @endforelse
            @if($summary->count() > 1)
            <tr class="tot">
                <td colspan="2">Total</td>
                <td class="n"></td>
                <td class="n">{{ $summary->sum('sessions') }}</td>
                <td class="n">{{ AttendanceLog::formatMinutes($summary->sum('minutes')) }}</td>
                <td class="n">{{ $summary->sum('no_out') ?: '—' }}</td>
                @if($sched)
                <td class="n">{{ $summary->sum('late_days') ?: '—' }}</td>
                @if($hasEnd)<td class="n">{{ $summary->sum('under_days') ?: '—' }}</td>@endif
                <td class="n">{{ $summary->sum('absent') ?: '—' }}</td>
                @endif
            </tr>
            @endif
        </tbody>
    </table>
    <p class="note">Hours count only sessions with both Time In and Time Out. A session left open for {{ AttendanceLog::MAX_OPEN_HOURS }} hours is closed as "No time out" (0 hours). Voided logs are not counted.@if($sched) Late: first Time In of a duty day after {{ \App\Models\Attendance::timeText($attendance->duty_start) }}{{ $attendance->grace_minutes ? ' + ' . $attendance->grace_minutes . ' min grace' : '' }}, counted from the duty start.@if($hasEnd) Undertime: last Time Out before {{ \App\Models\Attendance::timeText($attendance->duty_end) }}.@endif Absent: duty day with no Time In (people included now). Late and undertime show days (total time).@endif @if($logs !== null) * = time corrected by staff.@endif</p>

    @if($logs !== null)
    <div class="sec">Time logs</div>
    <table>
        <thead>
            <tr><th>Date</th><th>Name</th><th>Time In</th><th>Time Out</th><th class="n">Hours</th><th>Status</th></tr>
        </thead>
        <tbody>
            @forelse($logs as $l)
            <tr>
                <td style="white-space:nowrap">{{ $l->time_in->format('M d, Y') }}</td>
                <td>{{ $l->citizen ? "{$l->citizen->lname}, {$l->citizen->fname}" : '(removed)' }}</td>
                <td style="white-space:nowrap">{{ $l->time_in->format('g:i A') }}{{ $l->isEdited() ? ' *' : '' }}@if(isset($duty->late[$l->id]))<br><span class="small">Late {{ $mins($duty->late[$l->id]) }}</span>@endif</td>
                <td style="white-space:nowrap">{{ $l->time_out ? ($l->time_out->isSameDay($l->time_in) ? $l->time_out->format('g:i A') : $l->time_out->format('M d, g:i A')) : '—' }}@if(isset($duty->undertime[$l->id]))<br><span class="small">Undertime {{ $mins($duty->undertime[$l->id]) }}</span>@endif</td>
                <td class="n">{{ $l->status === AttendanceLog::CLOSED ? $l->hours_text : '—' }}</td>
                <td>{{ $l->status_info[0] }}</td>
            </tr>
            @empty
            <tr><td colspan="6" style="text-align:center;color:#6b7280;padding:14px">No time logs.</td></tr>
            @endforelse
        </tbody>
    </table>
    @endif

    <div class="signs">
        <div>Prepared by:<div class="line">{{ auth()->user()->name }}</div></div>
        <div>Noted by:<div class="line">{{ $settings->captain_name ?: "\u{00A0}" }}</div><div class="small">{{ $settings->captain_position ?: 'Punong Barangay' }}</div></div>
    </div>
</div>
</body>
</html>
