<?php

namespace App\Support;

use App\Models\Attendance;
use App\Models\AttendanceLog;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Late, undertime and absent for an attendance with duty hours, worked out from
 * its counted time logs (voided ones never count):
 *  - Late: the first Time In of a duty day after start + grace; minutes from the start.
 *  - Undertime: the last Time Out of a duty day before the duty end (only when the
 *    day's last session has a Time Out).
 *  - Absent: a duty day with no Time In, for the citizens the attendance includes
 *    now. Today counts once the duty end (or the day) is over.
 */
class AttendanceDuty
{
    /** @var array<int, int> log id => minutes late (first log of a late day) */
    public array $late = [];

    /** @var array<int, int> log id => minutes of undertime (last log of the day) */
    public array $undertime = [];

    /** @var array<int, array{late_days:int, late_minutes:int, under_days:int, under_minutes:int, dates:array<string,bool>}> per citizen */
    public array $people = [];

    public function __construct(public Attendance $attendance) {}

    /** $counted: the attendance's counted logs for the period (no status filter). */
    public static function from(Attendance $a, Builder $counted): self
    {
        $duty = new self($a);
        if (! $a->hasSchedule()) {
            return $duty;
        }

        $logs = (clone $counted)->reorder()->orderBy('time_in')->orderBy('id')
            ->get(['id', 'citizen_id', 'time_in', 'time_out', 'status']);

        foreach ($logs->groupBy(fn ($l) => $l->citizen_id.'|'.$l->time_in->toDateString()) as $day) {
            $first = $day->first();
            $last = $day->last();
            $cid = (int) $first->citizen_id;
            $p = &$duty->people[$cid];
            $p ??= ['late_days' => 0, 'late_minutes' => 0, 'under_days' => 0, 'under_minutes' => 0, 'dates' => []];
            $p['dates'][$first->time_in->toDateString()] = true;

            if ($late = $a->lateMinutes($first->time_in)) {
                $duty->late[$first->id] = $late;
                $p['late_days']++;
                $p['late_minutes'] += $late;
            }
            if ($last->status === AttendanceLog::CLOSED && $last->time_out
                && ($under = $a->undertimeMinutes($last->time_out, $first->time_in))) {
                $duty->undertime[$last->id] = $under;
                $p['under_days']++;
                $p['under_minutes'] += $under;
            }
            unset($p);
        }

        return $duty;
    }

    /** The duty days from $from to $to that can count as absent (inside the attendance's dates, and already over). */
    public function dutyDates(Carbon $from, Carbon $to): array
    {
        $a = $this->attendance;
        if (! $a->hasSchedule()) {
            return [];
        }
        $start = $from->copy()->startOfDay();
        $firstDay = ($a->starts_on ?? $a->created_at ?? $start)->copy()->startOfDay();
        if ($start->lt($firstDay)) {
            $start = $firstDay;
        }

        $end = $to->copy()->startOfDay();
        if ($a->ends_on && $end->gt($a->ends_on)) {
            $end = $a->ends_on->copy()->startOfDay();
        }
        // Today counts only after the duty end; with no end time, only from tomorrow.
        $todayEnd = $a->dutyEndOn(today());
        $lastDay = ($todayEnd && now()->gte($todayEnd)) ? today() : today()->subDay();
        if ($end->gt($lastDay)) {
            $end = $lastDay;
        }

        $dates = [];
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            if ($a->isDutyDay($d)) {
                $dates[] = $d->toDateString();
            }
        }

        return $dates;
    }

    /** Absent duty days of one citizen within $dutyDates. */
    public function absentDays(int $citizenId, array $dutyDates): int
    {
        $worked = $this->people[$citizenId]['dates'] ?? [];

        return count(array_filter($dutyDates, fn ($d) => ! isset($worked[$d])));
    }

    public function person(int $citizenId): array
    {
        return $this->people[$citizenId] ?? ['late_days' => 0, 'late_minutes' => 0, 'under_days' => 0, 'under_minutes' => 0, 'dates' => []];
    }
}
