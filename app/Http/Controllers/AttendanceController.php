<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\Citizen;
use App\Models\Setting;
use App\Models\Tag;
use App\Support\AttendanceDuty;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Attendances (e.g. "Employee Attendance"): who can Time In / Time Out at the
 * kiosk and from / until when. Each attendance has its own page with its time
 * logs, a summary per person and Print / CSV for the chosen period.
 * Fixing and voiding a time log: AttendanceLogController.
 */
class AttendanceController extends Controller
{
    public const PERIODS = [
        'today'      => 'Today',
        'yesterday'  => 'Yesterday',
        'this_week'  => 'This week',
        'last_week'  => 'Last week',
        'this_month' => 'This month',
        'last_month' => 'Last month',
        'whole'      => 'Whole attendance',
        'custom'     => 'Custom range',
    ];

    // ── List ───────────────────────────────────────────────────────────────

    public function index()
    {
        AttendanceLog::closeStale();
        $list = Attendance::withCount('logs')->orderByDesc('is_active')->orderBy('name')->get();
        $count = fn ($q) => $q->selectRaw('attendance_id, COUNT(*) n')->groupBy('attendance_id')->pluck('n', 'attendance_id');

        return view('attendance.index', [
            'attendances' => $list,
            'included'    => $list->mapWithKeys(fn ($a) => [$a->id => $a->citizenQuery()->count()]),
            'inNow'       => $count(AttendanceLog::where('status', AttendanceLog::OPEN)),
            'today'       => AttendanceLog::counted()->whereBetween('time_in', [today(), today()->endOfDay()])
                ->selectRaw('attendance_id, COUNT(DISTINCT citizen_id) n')->groupBy('attendance_id')->pluck('n', 'attendance_id'),
        ]);
    }

    public function create()
    {
        return view('attendance.form', [
            'attendance' => new Attendance(['is_active' => true, 'tag_match' => 'any', 'starts_on' => today()]),
            'tags'       => $this->tags(),
        ]);
    }

    public function store(Request $request)
    {
        $a = Attendance::create($this->validated($request) + ['created_by' => $request->user()->id]);
        ActivityLog::record('created', 'Attendance', $a->id, "Created attendance \"{$a->name}\" ({$a->conditionsText()} · {$a->periodText()}".($a->hasSchedule() ? ' · Duty '.$a->scheduleText() : '').')');

        return redirect()->route('attendance.show', $a)->with('success', "Attendance \"{$a->name}\" created. People included can now Time In at the kiosk".($a->isOpenToday() ? '.' : ' from its start date.'));
    }

    public function edit(Attendance $attendance)
    {
        return view('attendance.form', ['attendance' => $attendance, 'tags' => $this->tags()]);
    }

    public function update(Request $request, Attendance $attendance)
    {
        $describe = fn (Attendance $a) => $a->conditionsText().' · '.$a->periodText()
            .($a->hasSchedule() ? ' · Duty '.$a->scheduleText() : '').($a->is_active ? '' : ' · inactive');
        $before = $describe($attendance);
        $attendance->update($this->validated($request));
        $after = $describe($attendance);
        ActivityLog::record('updated', 'Attendance', $attendance->id,
            "Updated attendance \"{$attendance->name}\"".($before !== $after ? ": {$before} → {$after}" : ''));

        return redirect()->route('attendance.show', $attendance)->with('success', 'Attendance saved.');
    }

    public function destroy(Attendance $attendance)
    {
        if ($attendance->logs()->exists()) {
            return back()->with('error', "\"{$attendance->name}\" has time logs, so it can't be deleted. Make it inactive or set an end date instead.");
        }
        $attendance->delete();
        ActivityLog::record('deleted', 'Attendance', $attendance->id, "Deleted attendance \"{$attendance->name}\"");

        return redirect()->route('attendance.index')->with('success', "Attendance \"{$attendance->name}\" deleted.");
    }

    /** Live "N citizens included" on the form. */
    public function count(Request $request)
    {
        $a = new Attendance($this->conditions($request));

        return response()->json([
            'count' => $a->hasConditions() ? $a->citizenQuery()->count() : null,
            'text'  => $a->conditionsText(),
        ]);
    }

    // ── One attendance: time logs, summary, print, CSV ─────────────────────

    public function show(Request $request, Attendance $attendance)
    {
        AttendanceLog::closeStale();
        $tab = $request->input('tab') === 'summary' ? 'summary' : 'logs';
        $f = $this->filters($request, $attendance, $tab === 'summary' ? 'this_month' : 'today');

        $counted = $this->query($attendance, $f)->counted();
        $duty = $this->duty($attendance, $f);
        $stats = [
            'in_now'   => $attendance->logs()->where('status', AttendanceLog::OPEN)->count(),
            'sessions' => (clone $counted)->count(),
            'people'   => (clone $counted)->distinct('citizen_id')->count('citizen_id'),
            'minutes'  => (int) (clone $counted)->where('status', AttendanceLog::CLOSED)->sum('minutes'),
            'no_out'   => (clone $counted)->where('status', AttendanceLog::NO_OUT)->count(),
        ];
        if ($attendance->hasSchedule()) {
            // Absent counts everyone included, whatever the status filter.
            $summary = $this->summary($attendance, ['status' => null] + $f, $duty);
            $stats += [
                'late'          => count($duty->late),
                'late_minutes'  => array_sum($duty->late),
                'under'         => count($duty->undertime),
                'under_minutes' => array_sum($duty->undertime),
                'absent'        => $summary->sum('absent'),
            ];
        }

        $data = $f + [
            'attendance' => $attendance,
            'tab'        => $tab,
            'stats'      => $stats,
            'included'   => $attendance->citizenQuery()->count(),
            'periods'    => self::PERIODS,
            'canEdit'    => $request->user()->can('attendance.edit'),
            'duty'       => $duty,
        ];

        if ($tab === 'summary') {
            $data['summary'] = ($summary ?? null) && ! $f['status'] ? $summary : $this->summary($attendance, $f, $duty);
        } else {
            $data['logs'] = $this->query($attendance, $f)
                ->when(in_array($f['status'], ['late', 'undertime'], true),
                    fn ($q) => $q->whereIn('id', array_keys($f['status'] === 'late' ? $duty->late : $duty->undertime) ?: [0]))
                ->with(['citizen:id,fname,mname,lname,suffix,email', 'inKiosk:id,name', 'outKiosk:id,name', 'editor:id,name', 'voider:id,name'])
                ->orderByDesc('time_in')->paginate(50)->withQueryString();
            $data['history'] = $this->editHistory($data['logs']->getCollection());
        }

        return view('attendance.show', $data);
    }

    /**
     * Every fix and void of the edited / voided logs on this page, oldest first, from
     * the Activity Logs (each one keeps the times before and after, who and why).
     *
     * @return array<int, array<int, array<string, mixed>>> keyed by time log id
     */
    private function editHistory(Collection $logs): array
    {
        $ids = $logs->filter(fn (AttendanceLog $l) => $l->isEdited() || $l->status === AttendanceLog::VOID)->pluck('id')->map(fn ($id) => (int) $id);
        if ($ids->isEmpty()) {
            return [];
        }
        $fmt = fn (?string $t) => $t ? Carbon::parse($t)->format('M d, Y g:i A') : null;

        return ActivityLog::with('user:id,name')
            ->where('subject_type', 'citizen')->whereIn('action', ['updated', 'voided'])
            ->whereRaw("CAST(JSON_UNQUOTE(JSON_EXTRACT(properties, '$.attendance_log_id')) AS UNSIGNED) IN (".$ids->implode(',').')')
            ->orderBy('id')->get()
            ->groupBy(fn (ActivityLog $a) => (int) ($a->properties['attendance_log_id'] ?? 0))
            ->map(fn ($rows) => $rows->map(fn (ActivityLog $a) => [
                'type'   => $a->action === 'voided' ? 'void' : 'edit',
                'when'   => $a->created_at?->format('M d, Y g:i A'),
                'by'     => $a->user?->name ?? 'Unknown user',
                'own'    => (bool) ($a->properties['own_record'] ?? false),
                'in'     => [$fmt($a->properties['before']['time_in'] ?? null), $fmt($a->properties['after']['time_in'] ?? null)],
                'out'    => [$fmt($a->properties['before']['time_out'] ?? null), $fmt($a->properties['after']['time_out'] ?? null)],
                'reason' => $a->properties['reason'] ?? '',
            ])->values()->all())
            ->all();
    }

    public function print(Request $request, Attendance $attendance)
    {
        $f = $this->filters($request, $attendance, 'this_month');
        $details = $request->boolean('details');
        ActivityLog::record('printed', 'Attendance', $attendance->id, "Printed the attendance \"{$attendance->name}\" ({$f['label']})", ['from' => $f['from'], 'to' => $f['to']]);

        $duty = $this->duty($attendance, $f);

        return view('attendance.print', $f + [
            'attendance' => $attendance,
            'duty'       => $duty,
            'summary'    => $this->summary($attendance, $f, $duty),
            'logs'       => $details ? $this->detail($attendance, $f) : null,
            'settings'   => Setting::instance(),
        ]);
    }

    public function csv(Request $request, Attendance $attendance)
    {
        $f = $this->filters($request, $attendance, 'this_month');
        $duty = $this->duty($attendance, $f);
        $summary = $this->summary($attendance, $f, $duty);
        $logs = $this->detail($attendance, $f);
        $sched = $attendance->hasSchedule();
        ActivityLog::record('exported', 'Attendance', $attendance->id, "Exported the attendance \"{$attendance->name}\" to CSV ({$f['label']})", ['from' => $f['from'], 'to' => $f['to']]);

        $slug = \Illuminate\Support\Str::slug($attendance->name) ?: 'attendance';

        return response()->streamDownload(function () use ($attendance, $f, $summary, $logs, $duty, $sched) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $put = fn (array $row) => fputcsv($out, $row);
            $put([$attendance->name, $f['label'], $f['filterText']]);
            if ($sched) {
                $put(['Duty hours', $attendance->scheduleText()]);
            }
            $put([]);
            $put(['Summary']);
            $put(array_merge(['Name', 'Days', 'Sessions', 'Total hours', 'Hours (decimal)', 'No time out'],
                $sched ? ['Days late', 'Minutes late', 'Days undertime', 'Minutes undertime', 'Days absent'] : []));
            foreach ($summary as $r) {
                $put(array_merge([$r['name'], $r['days'], $r['sessions'], AttendanceLog::formatMinutes($r['minutes']), round($r['minutes'] / 60, 2), $r['no_out']],
                    $sched ? [$r['late_days'], $r['late_minutes'], $r['under_days'], $r['under_minutes'], $r['absent'] ?? ''] : []));
            }
            $put([]);
            $put(['Time logs']);
            $put(array_merge(['Date', 'Name', 'Time In', 'Time Out', 'Hours', 'Status', 'Edited', 'Edit reason'], $sched ? ['Minutes late', 'Minutes undertime'] : []));
            foreach ($logs as $l) {
                $put(array_merge([
                    $l->time_in->format('M d, Y'),
                    $l->citizen ? "{$l->citizen->lname}, {$l->citizen->fname}" : '(removed)',
                    $l->time_in->format('g:i A'),
                    $l->time_out ? ($l->time_out->isSameDay($l->time_in) ? $l->time_out->format('g:i A') : $l->time_out->format('M d, Y g:i A')) : '',
                    $l->status === AttendanceLog::CLOSED ? AttendanceLog::formatMinutes($l->minutes) : '',
                    $l->status_info[0],
                    $l->isEdited() ? 'Yes' : '',
                    $l->edit_reason,
                ], $sched ? [$duty->late[$l->id] ?? '', $duty->undertime[$l->id] ?? ''] : []));
            }
            fclose($out);
        }, "{$slug}-{$f['from']}-to-{$f['to']}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ── helpers ────────────────────────────────────────────────────────────

    /** Period, status and name search. "Whole attendance" runs from its start date to its end date (or today). */
    private function filters(Request $request, Attendance $a, string $default): array
    {
        $period = array_key_exists((string) $request->period, self::PERIODS) ? $request->period : $default;
        $now = now();
        $parse = function ($v, Carbon $fallback) {
            try {
                return $v ? Carbon::parse($v) : $fallback;
            } catch (\Throwable) {
                return $fallback;
            }
        };
        $firstLog = fn () => ($t = $a->logs()->min('time_in')) ? Carbon::parse($t) : $now->copy();
        [$from, $to] = match ($period) {
            'today'      => [$now->copy(), $now->copy()],
            'yesterday'  => [$now->copy()->subDay(), $now->copy()->subDay()],
            'this_week'  => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            'last_week'  => [$now->copy()->subWeek()->startOfWeek(), $now->copy()->subWeek()->endOfWeek()],
            'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            'whole'      => [$a->starts_on?->copy() ?? $firstLog(), $a->ends_on && $a->ends_on->lt($now) ? $a->ends_on->copy() : $now->copy()],
            'custom'     => [$parse($request->from, $now->copy()->startOfMonth()), $parse($request->to, $now->copy())],
            default      => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
        };
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        $status = array_key_exists((string) $request->status, self::statusOptions($a)) ? $request->status : null;
        $sort = $a->hasSchedule() && in_array($request->sort, ['late', 'absent', 'undertime'], true) ? $request->sort : 'name';
        $search = trim((string) $request->search) ?: null;
        $label = $from->isSameDay($to) ? $from->format('M d, Y') : $from->format('M d, Y').' – '.$to->format('M d, Y');

        return [
            'period' => $period, 'from' => $from->toDateString(), 'to' => $to->toDateString(),
            'status' => $status, 'search' => $search, 'label' => $label, 'sort' => $sort,
            'filterText' => collect([
                $status ? 'Status: '.self::statusOptions($a)[$status] : null,
                $search ? "Name: {$search}" : null,
            ])->filter()->implode(' · '),
        ];
    }

    /** Status filter choices: the log statuses, plus Late / Undertime when the attendance has duty hours. */
    public static function statusOptions(Attendance $a): array
    {
        $opts = array_map(fn ($s) => $s[0], AttendanceLog::STATUSES);
        if ($a->hasSchedule()) {
            $opts['late'] = 'Late';
            if ($a->duty_end) {
                $opts['undertime'] = 'Undertime';
            }
        }

        return $opts;
    }

    private function query(Attendance $a, array $f): Builder
    {
        $logStatus = array_key_exists((string) $f['status'], AttendanceLog::STATUSES) ? $f['status'] : null;

        return AttendanceLog::query()->where('attendance_id', $a->id)
            ->betweenDays(Carbon::parse($f['from']), Carbon::parse($f['to']))
            ->when($logStatus, fn ($q) => $q->where('status', $logStatus))
            ->when($f['search'], fn ($q) => $q->whereIn('citizen_id', $this->nameSearch(Citizen::withoutGlobalScopes(['active']), $f['search'])->pluck('id')));
    }

    private function nameSearch(Builder $citizens, string $search): Builder
    {
        return $citizens->where(function ($w) use ($search) {
            foreach (preg_split('/[\s,.]+/', $search, -1, PREG_SPLIT_NO_EMPTY) as $word) {
                $w->where(fn ($x) => $x->where('fname', 'like', "%{$word}%")->orWhere('lname', 'like', "%{$word}%")->orWhere('mname', 'like', "%{$word}%"));
            }
        });
    }

    /** Late / undertime / absent for the period and name (any status). */
    private function duty(Attendance $a, array $f): AttendanceDuty
    {
        return AttendanceDuty::from($a, $this->query($a, ['status' => null] + $f)->counted());
    }

    /**
     * Per person: days, sessions, hours worked, sessions with no Time Out; with duty
     * hours also days / minutes late and undertime and absent days. People the
     * attendance includes now who never timed in are listed too (all absent).
     */
    private function summary(Attendance $a, array $f, ?AttendanceDuty $duty = null): Collection
    {
        $rows = $this->query($a, $f)->counted()
            ->selectRaw('citizen_id, COUNT(DISTINCT DATE(time_in)) AS days, COUNT(*) AS sessions,
                SUM(CASE WHEN status = ? THEN minutes ELSE 0 END) AS minutes,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS no_out', [AttendanceLog::CLOSED, AttendanceLog::NO_OUT])
            ->groupBy('citizen_id')->get();

        $sched = $a->hasSchedule() && $duty;
        // Everyone included now (by name search) can be absent; only when no status filter narrows the list.
        $included = $sched && ! $f['status']
            ? ($f['search'] ? $this->nameSearch($a->citizenQuery(), $f['search']) : $a->citizenQuery())->pluck('id')->map(fn ($i) => (int) $i)->all()
            : [];
        $ids = $rows->pluck('citizen_id')->map(fn ($i) => (int) $i)->merge($included)->unique();
        $byId = $rows->keyBy(fn ($r) => (int) $r->citizen_id);
        $includedSet = array_flip($included);
        $dutyDates = $sched ? $duty->dutyDates(Carbon::parse($f['from']), Carbon::parse($f['to'])) : [];

        $people = Citizen::withoutGlobalScopes(['active'])->whereIn('id', $ids)
            ->get(['id', 'fname', 'mname', 'lname', 'suffix'])->keyBy('id');

        $list = $ids->map(function (int $id) use ($byId, $people, $sched, $duty, $dutyDates, $includedSet) {
            $r = $byId[$id] ?? null;
            $p = $people[$id] ?? null;
            $row = [
                'citizen_id' => $id,
                'name'       => $p ? "{$p->lname}, {$p->fname}".($p->mname ? ' '.mb_substr($p->mname, 0, 1).'.' : '') : '(removed)',
                'days'       => (int) ($r->days ?? 0),
                'sessions'   => (int) ($r->sessions ?? 0),
                'minutes'    => (int) ($r->minutes ?? 0),
                'no_out'     => (int) ($r->no_out ?? 0),
            ];
            if ($sched) {
                $d = $duty->person($id);
                $row += [
                    'late_days'     => $d['late_days'],
                    'late_minutes'  => $d['late_minutes'],
                    'under_days'    => $d['under_days'],
                    'under_minutes' => $d['under_minutes'],
                    // Absent only for people the attendance includes now (others may have left the group).
                    'absent'        => isset($includedSet[$id]) ? $duty->absentDays($id, $dutyDates) : null,
                ];
            }

            return $row;
        });

        $sorted = match ($f['sort'] ?? 'name') {
            'late'      => $list->sortBy([['late_days', 'desc'], ['late_minutes', 'desc'], ['name', 'asc']]),
            'absent'    => $list->sortBy([['absent', 'desc'], ['name', 'asc']]),
            'undertime' => $list->sortBy([['under_days', 'desc'], ['under_minutes', 'desc'], ['name', 'asc']]),
            default     => $list->sortBy('name'),
        };

        return $sorted->values();
    }

    private function detail(Attendance $a, array $f): Collection
    {
        return $this->query($a, $f)->counted()
            ->with('citizen:id,fname,mname,lname,suffix')
            ->orderBy('time_in')->get();
    }

    private function tags()
    {
        return Tag::orderBy('name')->get(['id', 'name', 'color', 'expire_value', 'expire_unit', 'expire_date']);
    }

    private function conditions(Request $request): array
    {
        $tagIds = collect((array) $request->input('tag_ids', []))->map(fn ($v) => (int) $v)->filter()->unique();
        $tagIds = Tag::whereIn('id', $tagIds)->pluck('id')->map(fn ($v) => (int) $v)->values()->all();
        $flags = array_values(array_intersect(array_keys(Attendance::FLAGS), (array) $request->input('flags', [])));
        $num = fn ($v) => ($v === null || $v === '') ? null : max(0, min(150, (int) $v));

        return [
            'tag_ids'   => $tagIds ?: null,
            'tag_match' => $request->input('tag_match') === 'all' ? 'all' : 'any',
            'flags'     => $flags ?: null,
            'age_min'   => $num($request->input('age_min')),
            'age_max'   => $num($request->input('age_max')),
        ];
    }

    private function validated(Request $request): array
    {
        $request->validate([
            'name'        => 'required|string|max:150',
            'description' => 'nullable|string|max:500',
            'tag_ids'     => 'nullable|array',
            'tag_ids.*'   => 'integer',
            'flags'       => 'nullable|array',
            'flags.*'     => 'string|in:'.implode(',', array_keys(Attendance::FLAGS)),
            'age_min'     => 'nullable|integer|min:0|max:150',
            'age_max'     => 'nullable|integer|min:0|max:150',
            'starts_on'   => 'nullable|date',
            'ends_on'     => 'exclude_if:no_end,1|nullable|date|after_or_equal:starts_on',
            'has_schedule'  => 'nullable|boolean',
            'duty_start'    => 'exclude_unless:has_schedule,1|required|date_format:H:i',
            'duty_end'      => 'exclude_unless:has_schedule,1|nullable|date_format:H:i|after:duty_start',
            'grace_minutes' => 'exclude_unless:has_schedule,1|nullable|integer|min:0|max:240',
            'duty_days'     => 'exclude_unless:has_schedule,1|required|array|min:1',
            'duty_days.*'   => 'integer|between:1,7',
        ], [
            'ends_on.after_or_equal' => 'The end date must be on or after the start date.',
            'duty_end.after'         => 'The duty end must be later than the duty start.',
            'duty_days.required'     => 'Pick at least one duty day.',
            'duty_days.min'          => 'Pick at least one duty day.',
        ], ['age_min' => 'lowest age', 'age_max' => 'highest age', 'starts_on' => 'start date', 'ends_on' => 'end date',
            'duty_start' => 'duty start', 'duty_end' => 'duty end', 'grace_minutes' => 'grace minutes']);

        $c = $this->conditions($request);
        if ($c['age_min'] !== null && $c['age_max'] !== null && $c['age_min'] > $c['age_max']) {
            throw ValidationException::withMessages(['age_max' => 'The highest age must be the same as or above the lowest age.']);
        }
        if (! (new Attendance($c))->hasConditions()) {
            throw ValidationException::withMessages(['tag_ids' => 'Set at least one condition (a tag, a group or an age range), so not everyone can time in.']);
        }

        return $c + [
            'name'        => trim($request->input('name')),
            'description' => trim((string) $request->input('description')) ?: null,
            'starts_on'   => $request->input('starts_on') ?: null,
            'ends_on'     => $request->input('no_end') ? null : ($request->input('ends_on') ?: null),
            'is_active'   => $request->boolean('is_active'),
        ] + $this->schedule($request);
    }

    /** Duty hours from the form; all cleared when "Set duty hours" is off. */
    private function schedule(Request $request): array
    {
        if (! $request->boolean('has_schedule')) {
            return ['duty_start' => null, 'duty_end' => null, 'grace_minutes' => 0, 'duty_days' => null];
        }
        $days = collect((array) $request->input('duty_days', []))->map(fn ($d) => (int) $d)
            ->filter(fn ($d) => $d >= 1 && $d <= 7)->unique()->sort()->values()->all();

        return [
            'duty_start'    => $request->input('duty_start'),
            'duty_end'      => $request->input('duty_end') ?: null,
            'grace_minutes' => (int) $request->input('grace_minutes', 0),
            'duty_days'     => $days,
        ];
    }
}
