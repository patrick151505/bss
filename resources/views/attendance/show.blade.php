@extends('layouts.vertical', [
    'title'       => $attendance->name,
    'breadcrumbs' => [
        ['label' => 'Attendance', 'url' => route('attendance.index')],
        ['label' => $attendance->name, 'url' => ''],
    ],
    'tagline'     => 'Time logs and hours, with print and CSV for the period you pick',
    'mode'        => $mode ?? '',
    'demo'        => $demo ?? '',
])

@php
    use App\Models\AttendanceLog;
    [$stLabel, $stPill, $stDot] = $attendance->stateInfo();
    // Print / CSV / tab links keep the current filters.
    $q = array_filter(['period' => $period, 'from' => $period === 'custom' ? $from : null, 'to' => $period === 'custom' ? $to : null, 'search' => $search, 'sort' => $sort !== 'name' ? $sort : null]);
    $sched = $attendance->hasSchedule();
    $mins = fn ($m) => AttendanceLog::formatMinutes($m);
@endphp

@section('content')

@foreach(['success' => ['success', 'mgc_check_circle_line'], 'info' => ['info', 'mgc_information_line'], 'error' => ['danger', 'mgc_alert_line']] as $key => [$tone, $icon])
@if(session($key))
<div class="mb-4 p-4 rounded-lg bg-{{ $tone }}/10 border border-{{ $tone }}/30 flex gap-3">
    <i class="{{ $icon }} text-{{ $tone }} text-xl mt-0.5 shrink-0"></i>
    <p class="text-sm text-{{ $tone }} font-medium">{{ session($key) }}</p>
</div>
@endif
@endforeach
@if($errors->any())
<div class="mb-4 p-4 rounded-lg bg-danger/10 border border-danger/30 flex gap-3">
    <i class="mgc_alert_line text-danger text-xl mt-0.5 shrink-0"></i>
    <div class="text-sm text-danger font-medium">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
</div>
@endif

@include('attendance._kiosk-off')

{{-- The attendance --}}
<div class="card p-5 mb-5">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <div class="flex items-center gap-3 flex-wrap">
                <h4 class="text-lg font-semibold text-gray-800 dark:text-gray-100">{{ $attendance->name }}</h4>
                <span class="inline-flex items-center gap-1.5 py-1.5 px-3 rounded-full text-xs font-medium whitespace-nowrap {{ $stPill }}">
                    <span class="w-1.5 h-1.5 inline-block {{ $stDot }} rounded-full"></span>{{ $stLabel }}
                </span>
            </div>
            @if($attendance->description)<p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ $attendance->description }}</p>@endif
            <div class="flex flex-wrap gap-x-6 gap-y-1 mt-3 text-sm text-gray-600 dark:text-gray-300">
                <span><i class="mgc_user_3_line me-1 text-gray-400"></i>{{ $attendance->conditionsText() }} · <b class="text-gray-800 dark:text-gray-100">{{ number_format($included) }}</b> included</span>
                <span><i class="mgc_calendar_line me-1 text-gray-400"></i>{{ $attendance->periodText() }}</span>
                @if($sched)
                <span><i class="mgc_alarm_1_line me-1 text-gray-400"></i>Duty {{ $attendance->scheduleText() }}</span>
                @else
                @can('attendance.manage')
                <a href="{{ route('attendance.edit', $attendance) }}" class="text-primary hover:underline"><i class="mgc_alarm_1_line me-1"></i>Set duty hours to see who is late</a>
                @endcan
                @endif
            </div>
        </div>
        @can('attendance.manage')
        <a href="{{ route('attendance.edit', $attendance) }}" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white"><i class="mgc_edit_line me-1"></i>Edit</a>
        @endcan
    </div>
</div>

<div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4 mb-5">
    @foreach([
        ['Timed in now', number_format($stats['in_now']), 'mgc_enter_door_line', 'primary'],
        ['People', number_format($stats['people']), 'mgc_user_3_line', 'info'],
        ['Sessions', number_format($stats['sessions']), 'mgc_time_line', 'success'],
        ['Total hours', AttendanceLog::formatMinutes($stats['minutes']), 'mgc_sandglass_line', 'warning'],
        ['No time out', number_format($stats['no_out']), 'mgc_alert_line', 'danger'],
    ] as [$kLabel, $kValue, $kIcon, $kTone])
    <div class="card p-5">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-{{ $kTone }}/10 flex items-center justify-center shrink-0">
                <i class="{{ $kIcon }} text-{{ $kTone }} text-2xl"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">{{ $kLabel }}</p>
                <p class="text-2xl font-bold text-gray-800 dark:text-gray-100">{{ $kValue }}</p>
            </div>
        </div>
    </div>
    @endforeach
</div>

@if($sched)
{{-- Late / undertime / absent for this period: click to see who --}}
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-5">
    @foreach(array_filter([
        ['Late', $stats['late'], $stats['late'] ? $mins($stats['late_minutes']).' in total' : 'Nobody late', 'mgc_alarm_1_line', 'warning',
            route('attendance.show', ['attendance' => $attendance, 'tab' => 'logs', 'status' => 'late'] + $q)],
        $attendance->duty_end ? ['Undertime', $stats['under'], $stats['under'] ? $mins($stats['under_minutes']).' in total' : 'Nobody left early', 'mgc_exit_line', 'info',
            route('attendance.show', ['attendance' => $attendance, 'tab' => 'logs', 'status' => 'undertime'] + $q)] : null,
        ['Absent', $stats['absent'], 'Duty days with no Time In', 'mgc_user_remove_line', 'danger',
            route('attendance.show', ['attendance' => $attendance, 'tab' => 'summary', 'sort' => 'absent'] + array_diff_key($q, ['sort' => 1]))],
    ]) as [$kLabel, $kValue, $kSub, $kIcon, $kTone, $kUrl])
    <a href="{{ $kUrl }}" class="card p-5 hover:shadow-md transition-shadow block">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-{{ $kTone }}/10 flex items-center justify-center shrink-0">
                <i class="{{ $kIcon }} text-{{ $kTone }} text-2xl"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">{{ $kLabel }}</p>
                <p class="text-2xl font-bold text-gray-800 dark:text-gray-100">{{ number_format($kValue) }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $kSub }}</p>
            </div>
        </div>
    </a>
    @endforeach
</div>
@endif

<div class="card">
    <div class="card-header">
        <div class="flex justify-between items-center gap-3 flex-wrap">
            <div class="flex gap-1 border-b-0">
                @foreach(['logs' => ['Time logs', 'mgc_list_check_line'], 'summary' => ['Hours per person', 'mgc_chart_bar_line']] as $t => [$tLabel, $tIcon])
                <a href="{{ route('attendance.show', ['attendance' => $attendance, 'tab' => $t] + $q) }}"
                   class="px-3 py-2 text-sm font-medium border-b-2 {{ $tab === $t ? 'border-primary text-primary' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300' }}">
                    <i class="{{ $tIcon }} me-1"></i>{{ $tLabel }}
                </a>
                @endforeach
            </div>
            @can('attendance.reports')
            <div class="flex gap-2 flex-wrap">
                <a href="{{ route('attendance.print', ['attendance' => $attendance] + $q) }}" target="_blank" class="btn btn-sm bg-primary/25 text-primary hover:bg-primary hover:text-white"><i class="mgc_print_line me-1"></i>Print summary</a>
                <a href="{{ route('attendance.print', ['attendance' => $attendance, 'details' => 1] + $q) }}" target="_blank" class="btn btn-sm bg-primary/25 text-primary hover:bg-primary hover:text-white"><i class="mgc_print_line me-1"></i>Print with time logs</a>
                <a href="{{ route('attendance.csv', ['attendance' => $attendance] + $q) }}" class="btn btn-sm bg-success/25 text-success hover:bg-success hover:text-white"><i class="mgc_download_2_line me-1"></i>CSV</a>
            </div>
            @endcan
        </div>
    </div>

    @include('attendance._filters')
    <p class="px-6 pb-2 text-xs text-gray-500 dark:text-gray-400">Showing <b class="text-gray-700 dark:text-gray-200">{{ $label }}</b>{{ $filterText ? ' · ' . $filterText : '' }}@can('attendance.reports') — Print and CSV use this period and name.@endcan</p>

    @if($tab === 'summary')
    <div class="overflow-x-auto">
        <table class="table min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Name</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Days</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Sessions</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Total hours</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">No time out</th>
                    @if($sched)
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Late</th>
                    @if($attendance->duty_end)<th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Undertime</th>@endif
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Absent</th>
                    @endif
                    <th class="px-6 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($summary as $r)
                <tr>
                    <td class="px-5 py-3"><a href="{{ route('citizens.show', $r['citizen_id']) }}" class="font-medium text-gray-800 dark:text-gray-100 hover:text-primary">{{ $r['name'] }}</a></td>
                    <td class="px-5 py-3 text-right tabular-nums text-gray-800 dark:text-gray-200">{{ $r['days'] }}</td>
                    <td class="px-5 py-3 text-right tabular-nums text-gray-800 dark:text-gray-200">{{ $r['sessions'] }}</td>
                    <td class="px-5 py-3 text-right tabular-nums font-semibold text-gray-800 dark:text-gray-100">{{ AttendanceLog::formatMinutes($r['minutes']) }}</td>
                    <td class="px-5 py-3 text-right tabular-nums {{ $r['no_out'] ? 'text-warning font-semibold' : 'text-gray-400' }}">{{ $r['no_out'] ?: '—' }}</td>
                    @if($sched)
                    <td class="px-5 py-3 text-right tabular-nums whitespace-nowrap">
                        @if($r['late_days'])<span class="font-semibold text-warning">{{ $r['late_days'] }} {{ Str::plural('day', $r['late_days']) }}</span>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $mins($r['late_minutes']) }}</p>@else<span class="text-gray-400">—</span>@endif
                    </td>
                    @if($attendance->duty_end)
                    <td class="px-5 py-3 text-right tabular-nums whitespace-nowrap">
                        @if($r['under_days'])<span class="font-semibold text-info">{{ $r['under_days'] }} {{ Str::plural('day', $r['under_days']) }}</span>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $mins($r['under_minutes']) }}</p>@else<span class="text-gray-400">—</span>@endif
                    </td>
                    @endif
                    <td class="px-5 py-3 text-right tabular-nums whitespace-nowrap">
                        @if($r['absent'] === null)<span class="text-gray-400" title="No longer included in this attendance">—</span>
                        @elseif($r['absent'])<span class="font-semibold text-danger">{{ $r['absent'] }} {{ Str::plural('day', $r['absent']) }}</span>
                        @else<span class="text-gray-400">0</span>@endif
                    </td>
                    @endif
                    <td class="px-5 py-3 text-right whitespace-nowrap">
                        <a href="{{ route('attendance.show', ['attendance' => $attendance, 'tab' => 'logs', 'period' => 'custom', 'from' => $from, 'to' => $to, 'search' => $r['name']]) }}" class="text-xs text-primary hover:underline">Time logs</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="{{ 6 + ($sched ? ($attendance->duty_end ? 3 : 2) : 0) }}" class="text-center py-12 text-gray-400">
                    <i class="mgc_chart_bar_line text-4xl mb-2 block opacity-30"></i>No attendance for this period.
                </td></tr>
                @endforelse
                @if($summary->count() > 1)
                <tr class="bg-gray-50 dark:bg-gray-700/40 font-semibold">
                    <td class="px-5 py-3 text-gray-800 dark:text-gray-100">Total · {{ $summary->count() }} people</td>
                    <td></td>
                    <td class="px-5 py-3 text-right tabular-nums text-gray-800 dark:text-gray-100">{{ $summary->sum('sessions') }}</td>
                    <td class="px-5 py-3 text-right tabular-nums text-gray-800 dark:text-gray-100">{{ AttendanceLog::formatMinutes($summary->sum('minutes')) }}</td>
                    <td class="px-5 py-3 text-right tabular-nums text-gray-800 dark:text-gray-100">{{ $summary->sum('no_out') ?: '—' }}</td>
                    @if($sched)
                    <td class="px-5 py-3 text-right tabular-nums text-gray-800 dark:text-gray-100">{{ $summary->sum('late_days') ?: '—' }}</td>
                    @if($attendance->duty_end)<td class="px-5 py-3 text-right tabular-nums text-gray-800 dark:text-gray-100">{{ $summary->sum('under_days') ?: '—' }}</td>@endif
                    <td class="px-5 py-3 text-right tabular-nums text-gray-800 dark:text-gray-100">{{ $summary->sum('absent') ?: '—' }}</td>
                    @endif
                    <td></td>
                </tr>
                @endif
            </tbody>
        </table>
    </div>
    @else
    <div class="overflow-x-auto">
        <table class="table min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Date</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Time In</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Time Out</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Hours</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Status</th>
                    @if($canEdit)<th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Actions</th>@endif
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($logs as $l)
                @php
                    [$sLabel, $sPill, $sDot] = $l->status_info;
                    $c = $l->citizen;
                    $void = $l->status === AttendanceLog::VOID;
                    $own = $canEdit && ! \App\Http\Controllers\AttendanceLogController::mayChange(auth()->user(), $c);
                    $who = $c ? "{$c->lname}, {$c->fname}" : '';
                    $editData = ['url' => route('attendance.logs.update', $l), 'name' => $who,
                                 'in' => $l->time_in->format('Y-m-d\\TH:i'), 'out' => $l->time_out?->format('Y-m-d\\TH:i')];
                @endphp
                <tr class="{{ $void ? 'opacity-60' : '' }}">
                    <td class="px-5 py-3 align-top whitespace-nowrap text-gray-800 dark:text-gray-200">{{ $l->time_in->format('M d, Y') }}
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $l->time_in->format('l') }}</p>
                    </td>
                    <td class="px-5 py-3 align-top">
                        @if($c)
                        <a href="{{ route('citizens.show', $c->id) }}" class="font-medium text-gray-800 dark:text-gray-100 hover:text-primary">{{ $who }}</a>
                        @else
                        <span class="text-gray-400">(removed)</span>
                        @endif
                    </td>
                    <td class="px-5 py-3 align-top whitespace-nowrap">
                        <span class="text-gray-800 dark:text-gray-200 {{ $void ? 'line-through' : '' }}">{{ $l->time_in->format('g:i A') }}</span>
                        @if(isset($duty->late[$l->id]))
                        <span class="inline-flex items-center gap-1 py-0.5 px-2 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-500/20 dark:text-yellow-300 ms-1" title="Duty starts {{ \App\Models\Attendance::timeText($attendance->duty_start) }}{{ $attendance->grace_minutes ? ' · ' . $attendance->grace_minutes . ' min grace' : '' }}">Late {{ $mins($duty->late[$l->id]) }}</span>
                        @endif
                        @if($l->inKiosk)<p class="text-xs text-gray-400" title="Kiosk">{{ $l->inKiosk->name }}</p>@endif
                    </td>
                    <td class="px-5 py-3 align-top whitespace-nowrap">
                        @if($l->time_out)
                        <span class="text-gray-800 dark:text-gray-200 {{ $void ? 'line-through' : '' }}">{{ $l->time_out->isSameDay($l->time_in) ? $l->time_out->format('g:i A') : $l->time_out->format('M d, g:i A') }}</span>
                        @if(isset($duty->undertime[$l->id]))
                        <span class="inline-flex items-center gap-1 py-0.5 px-2 rounded-full text-xs font-medium bg-info/10 text-info ms-1" title="Duty ends {{ \App\Models\Attendance::timeText($attendance->duty_end) }}">Undertime {{ $mins($duty->undertime[$l->id]) }}</span>
                        @endif
                        @if($l->outKiosk)<p class="text-xs text-gray-400" title="Kiosk">{{ $l->outKiosk->name }}</p>@endif
                        @else
                        <span class="text-gray-400">—</span>
                        @endif
                    </td>
                    <td class="px-5 py-3 align-top text-right whitespace-nowrap font-medium text-gray-800 dark:text-gray-100 tabular-nums">
                        {{ $l->status === AttendanceLog::CLOSED ? $l->hours_text : '—' }}
                    </td>
                    <td class="px-5 py-3 align-top">
                        <span class="inline-flex items-center gap-1.5 py-1.5 px-3 rounded-full text-xs font-medium whitespace-nowrap {{ $sPill }}">
                            <span class="w-1.5 h-1.5 inline-block {{ $sDot }} rounded-full"></span>{{ $sLabel }}
                        </span>
                        @php
                            $fmtT = fn ($t) => $t?->format('M d, Y g:i A');
                            $histData = ($l->isEdited() || $void) ? [
                                'name'    => $who,
                                'first'   => [$fmtT($l->isEdited() ? $l->original_time_in : $l->time_in), $fmtT($l->isEdited() ? $l->original_time_out : $l->time_out)],
                                'now'     => [$fmtT($l->time_in), $fmtT($l->time_out)],
                                'status'  => $sLabel,
                                'entries' => $history[$l->id] ?? [],
                                // Older fixes may have no Activity Log details: fall back to what the log itself keeps.
                                'fallback' => array_values(array_filter([
                                    $l->isEdited() ? ['type' => 'edit', 'when' => $fmtT($l->edited_at), 'by' => $l->editor?->name ?? 'Unknown user', 'own' => false,
                                        'in' => [$fmtT($l->original_time_in), $fmtT($l->time_in)], 'out' => [$fmtT($l->original_time_out), $fmtT($l->time_out)], 'reason' => $l->edit_reason] : null,
                                    $void ? ['type' => 'void', 'when' => $fmtT($l->voided_at), 'by' => $l->voider?->name ?? 'Unknown user', 'own' => false,
                                        'in' => [null, null], 'out' => [null, null], 'reason' => $l->void_reason] : null,
                                ])),
                            ] : null;
                        @endphp
                        @if($l->isEdited())
                        <button type="button" class="text-xs text-warning mt-1 hover:underline flex items-center gap-1" title="See what was changed, by whom and why"
                            onclick='attHistory(@json($histData))'><i class="mgc_edit_line"></i> Edited</button>
                        @endif
                        @if($void)
                        <button type="button" class="text-xs text-gray-500 dark:text-gray-400 mt-1 max-w-xs text-left hover:underline" title="See the history of this time log"
                            onclick='attHistory(@json($histData))'>Reason: {{ $l->void_reason }}</button>
                        @endif
                    </td>
                    @if($canEdit)
                    <td class="px-5 py-3 align-top text-right whitespace-nowrap">
                        @if($void)
                        @elseif($own)
                        <span class="text-xs text-gray-400" title="Ask another staff member to change your own attendance">Your own record</span>
                        @else
                        <button type="button" class="btn btn-sm bg-primary/25 text-primary hover:bg-primary hover:text-white" title="Fix the times"
                            onclick='attEdit(@json($editData))'><i class="mgc_edit_line"></i></button>
                        <button type="button" class="btn btn-sm bg-danger/25 text-danger hover:bg-danger hover:text-white" title="Void"
                            onclick='attVoid(@json(route("attendance.logs.void", $l)), @json($who), @json($l->time_in->format("M d, Y g:i A")))'><i class="mgc_forbid_circle_line"></i></button>
                        @endif
                    </td>
                    @endif
                </tr>
                @empty
                <tr><td colspan="{{ $canEdit ? 7 : 6 }}" class="text-center py-12 text-gray-400">
                    <i class="mgc_time_line text-4xl mb-2 block opacity-30"></i>No time logs for this period.
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($logs->hasPages())
    <div class="px-6 py-4 border-t dark:border-gray-700">{{ $logs->links() }}</div>
    @endif
    @endif

    <p class="px-6 py-3 text-xs text-gray-500 dark:text-gray-400 border-t dark:border-gray-700">
        Hours count only sessions with both Time In and Time Out. A session left open for {{ AttendanceLog::MAX_OPEN_HOURS }} hours is closed as "No time out" with 0 hours. Voided logs are not counted.
        @if($sched)
        Late is the first Time In of a duty day after {{ \App\Models\Attendance::timeText($attendance->duty_start) }}{{ $attendance->grace_minutes ? ' + ' . $attendance->grace_minutes . ' min grace' : '' }}, counted from {{ \App\Models\Attendance::timeText($attendance->duty_start) }}.@if($attendance->duty_end) Undertime is the last Time Out before {{ \App\Models\Attendance::timeText($attendance->duty_end) }}.@endif
        Absent is a duty day ({{ $attendance->dutyDaysText() }}) with no Time In, for people included now; today counts once the duty is over.
        @endif
    </p>
</div>

@if($canEdit && $tab === 'logs')
{{-- Fix the times of one session --}}
<div id="att-edit-modal" class="fc-modal hidden w-full h-full fixed top-0 start-0 z-50">
    <div class="fc-modal-open:opacity-100 fc-modal-open:duration-500 opacity-0 transition-all sm:max-w-lg sm:w-full m-3 sm:mx-auto">
        <form method="POST" id="att-edit-form" class="bg-white dark:bg-gray-800 rounded-xl shadow-lg">
            @csrf @method('PATCH')
            <div class="flex justify-between items-center py-3 px-4 border-b dark:border-gray-700">
                <h3 class="font-bold text-gray-800 dark:text-white">Fix time log</h3>
                <button type="button" data-fc-dismiss="modal"><i class="mgc_close_line text-xl"></i></button>
            </div>
            <div class="p-4 space-y-4">
                <p class="text-sm text-gray-600 dark:text-gray-300"><b id="att-edit-name" class="text-gray-800 dark:text-gray-100"></b> · {{ $attendance->name }}</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-1.5">Time In <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="time_in" id="att-edit-in" class="form-input w-full text-sm" required max="{{ now()->format('Y-m-d\TH:i') }}">
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-1.5">Time Out</label>
                        <input type="datetime-local" name="time_out" id="att-edit-out" class="form-input w-full text-sm" max="{{ now()->format('Y-m-d\TH:i') }}">
                    </div>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Leave Time Out empty if the person is still timed in. The first recorded times are kept and shown as "Edited".</p>
                <div>
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-1.5">Reason <span class="text-danger">*</span></label>
                    <textarea name="reason" rows="2" maxlength="500" required class="form-input w-full text-sm" placeholder="e.g. Forgot to scan out, left at 5:00 PM (checked with the supervisor)"></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 py-3 px-4 border-t dark:border-gray-700">
                <button type="button" data-fc-dismiss="modal" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white">Cancel</button>
                <button type="submit" class="btn bg-primary text-white"><i class="mgc_check_line me-1"></i>Save</button>
            </div>
        </form>
    </div>
</div>
<button type="button" id="att-edit-open" data-fc-type="modal" data-fc-target="att-edit-modal" class="hidden"></button>

<form method="POST" id="att-void-form" class="hidden">
    @csrf
    <input type="hidden" name="reason" id="att-void-reason">
</form>
@endif

@if($tab === 'logs')
{{-- History of one time log: every fix and void, who, when and why --}}
<div id="att-hist-modal" class="fc-modal hidden w-full h-full fixed top-0 start-0 z-50">
    <div class="fc-modal-open:opacity-100 fc-modal-open:duration-500 opacity-0 transition-all sm:max-w-lg sm:w-full m-3 sm:mx-auto">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg">
            <div class="flex justify-between items-center py-3 px-4 border-b dark:border-gray-700">
                <h3 class="font-bold text-gray-800 dark:text-white"><i class="mgc_history_line me-1"></i>Time log history</h3>
                <button type="button" data-fc-dismiss="modal"><i class="mgc_close_line text-xl"></i></button>
            </div>
            <div class="p-4 space-y-4 overflow-y-auto" style="max-height:70vh" id="att-hist-body"></div>
            <div class="flex justify-end gap-2 py-3 px-4 border-t dark:border-gray-700">
                <button type="button" data-fc-dismiss="modal" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white">Close</button>
            </div>
        </div>
    </div>
</div>
<button type="button" id="att-hist-open" data-fc-type="modal" data-fc-target="att-hist-modal" class="hidden"></button>
@endif

@endsection

@if($tab === 'logs')
@push('inline-scripts')
<script>
function attHistory(d) {
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const t = v => v ? esc(v) : '<span class="text-gray-400">—</span>';
    const pair = (label, a, b) => `<div class="rounded-lg border border-gray-200 dark:border-gray-700 p-3">
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1">${label}</p>
            <p class="text-sm text-gray-800 dark:text-gray-200">In: <b>${t(a[0])}</b></p>
            <p class="text-sm text-gray-800 dark:text-gray-200">Out: <b>${t(a[1])}</b></p></div>`;
    const change = (label, c) => (c[0] === c[1]) ? '' : `<p class="text-sm text-gray-700 dark:text-gray-300">${label}:
            <span class="line-through text-gray-400">${c[0] ? esc(c[0]) : '—'}</span> <i class="mgc_arrow_right_line text-gray-400"></i>
            <b class="text-gray-800 dark:text-gray-100">${c[1] ? esc(c[1]) : '—'}</b></p>`;
    const entries = (d.entries && d.entries.length) ? d.entries : d.fallback;

    const items = entries.map((e, i) => {
        const isVoid = e.type === 'void';
        return `<div class="flex gap-3">
            <div class="w-9 h-9 rounded-full ${isVoid ? 'bg-danger/10 text-danger' : 'bg-warning/10 text-warning'} flex items-center justify-center shrink-0">
                <i class="${isVoid ? 'mgc_forbid_circle_line' : 'mgc_edit_line'} text-lg"></i></div>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-gray-800 dark:text-gray-100">${isVoid ? 'Voided' : 'Edited'} by ${esc(e.by)}
                    ${e.own ? '<span class="inline-flex items-center py-0.5 px-2 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800 ms-1">own time log</span>' : ''}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">${esc(e.when)}</p>
                ${isVoid ? '<p class="text-sm text-gray-700 dark:text-gray-300">No longer counted in hours, print and CSV.</p>' : change('Time In', e.in) + change('Time Out', e.out)}
                ${e.reason ? `<p class="text-sm text-gray-600 dark:text-gray-300 mt-1.5 p-2 rounded-lg bg-gray-50 dark:bg-gray-700/50"><span class="text-gray-500 dark:text-gray-400">Reason:</span> ${esc(e.reason)}</p>` : ''}
            </div></div>`;
    }).join('<div class="border-t border-dashed border-gray-200 dark:border-gray-700"></div>');

    document.getElementById('att-hist-body').innerHTML = `
        <p class="text-sm text-gray-600 dark:text-gray-300"><b class="text-gray-800 dark:text-gray-100">${esc(d.name)}</b> · ${esc(@json($attendance->name))} · ${esc(d.status)}</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">${pair('First recorded', d.first)}${pair('Now', d.now)}</div>
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Changes (${entries.length})</p>
        ${items || '<p class="text-sm text-gray-400">No changes recorded.</p>'}`;
    document.getElementById('att-hist-open').click();
}
</script>
@endpush
@endif

@if($canEdit && $tab === 'logs')
@push('inline-scripts')
<script>
function attEdit(d) {
    const f = document.getElementById('att-edit-form');
    f.action = d.url;
    document.getElementById('att-edit-name').textContent = d.name;
    document.getElementById('att-edit-in').value = d.in;
    document.getElementById('att-edit-out').value = d.out || '';
    f.querySelector('[name=reason]').value = '';
    document.getElementById('att-edit-open').click();
}
function attVoid(url, name, when) {
    const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    Swal.fire({
        title: 'Void this time log?',
        html: `<p style="margin-bottom:.5rem"><b>${esc(name)}</b> · Time In ${esc(when)}</p><p style="font-size:.875rem;color:#6b7280">It stays on record but no longer counts in hours, print and CSV. This can't be undone.</p>`,
        icon: 'warning',
        input: 'textarea',
        inputPlaceholder: 'Reason (required), e.g. Scanned the wrong ID',
        inputAttributes: { maxlength: 500 },
        inputValidator: v => !v.trim() ? 'Please give a reason.' : undefined,
        showCancelButton: true,
        confirmButtonText: 'Yes, void it',
        reverseButtons: true,
        didOpen: () => {
            document.querySelector('.swal2-confirm').style.setProperty('background-color', '#fa5c7c', 'important');
        },
    }).then(r => {
        if (!r.isConfirmed) return;
        const f = document.getElementById('att-void-form');
        f.action = url;
        document.getElementById('att-void-reason').value = r.value.trim();
        f.submit();
    });
}
</script>
@endpush
@endif
