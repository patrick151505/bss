<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\Citizen;
use App\Models\CitizenId;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Time In / Time Out at the kiosk. One scan of the Barangay ID either opens a
 * session (Time In) or closes the open one (Time Out). Who may scan is decided
 * by each attendance's conditions and dates, checked again at every scan.
 *
 * Every result is an array with "ok" (bool) and "message"; successful scans
 * add "action" (in|out), times and hours. When the person is in several open
 * attendances and none was chosen, "choose" lists them.
 */
class AttendanceScanner
{
    /** Attendances open today that this citizen is in (expired tags never count). */
    public static function attendancesFor(Citizen $c, bool $openToday = true): Collection
    {
        $tagIds = $c->tags()->pluck('eb_tags.id')->map(fn ($i) => (int) $i)->all();

        return Attendance::query()->when($openToday, fn ($q) => $q->openToday(), fn ($q) => $q->active())
            ->orderBy('name')->get()
            ->filter(fn (Attendance $a) => $a->matches($c, $tagIds))->values();
    }

    /** Has the citizen's latest Barangay ID run past its "valid until" date? */
    public static function idExpired(Citizen $c): bool
    {
        $until = CitizenId::withoutGlobalScopes()->where('citizen_id', $c->id)->latest('id')->value('valid_until');

        return $until !== null && \Carbon\Carbon::parse($until)->lt(today());
    }

    public static function scan(Citizen $c, ?int $attendanceId, User $kiosk): array
    {
        if (self::idExpired($c)) {
            return self::fail('Your Barangay ID has expired. Please go to the counter to renew it.');
        }

        $attendance = null;
        // A session already open picks its own attendance: Time Out always goes to it,
        // even if the person stopped matching or the attendance ended since Time In.
        AttendanceLog::closeStale($c->id);
        $open = AttendanceLog::withoutGlobalScopes()->where('citizen_id', $c->id)
            ->where('status', AttendanceLog::OPEN)->latest('time_in')->first();

        if (! $open) {
            $list = self::attendancesFor($c);
            if ($list->isEmpty()) {
                // In one that hasn't started or has ended: say so.
                $other = self::attendancesFor($c, false)->first();
                if ($other && $other->state() === 'scheduled') {
                    return self::fail("\"{$other->name}\" starts on {$other->starts_on->format('M d, Y')}. Please come back then.");
                }
                if ($other && $other->state() === 'ended') {
                    return self::fail("\"{$other->name}\" ended on {$other->ends_on->format('M d, Y')}. Please ask the staff.");
                }

                return self::fail('You are not included in any attendance. Please ask the staff.');
            }
            if ($attendanceId) {
                $attendance = $list->firstWhere('id', $attendanceId);
                if (! $attendance) {
                    return self::fail('This attendance is not available for you. Please ask the staff.');
                }
            } elseif ($list->count() > 1) {
                return [
                    'ok'      => true,
                    'choose'  => $list->map(fn ($a) => ['id' => $a->id, 'name' => $a->name, 'description' => $a->description])->all(),
                    'message' => 'Which attendance are you timing in for?',
                ];
            } else {
                $attendance = $list->first();
            }
        }

        $result = DB::transaction(function () use ($c, $kiosk, $attendance) {
            // Lock this person's sessions so two quick scans can't both act.
            $rows = AttendanceLog::withoutGlobalScopes()->where('citizen_id', $c->id)
                ->orderByDesc('time_in')->limit(5)->lockForUpdate()->get();
            $now = now();
            $open = $rows->firstWhere('status', AttendanceLog::OPEN);

            if ($open) {
                if ($open->time_in->diffInSeconds($now) < AttendanceLog::REPEAT_SECONDS) {
                    return ['repeat' => 'in', 'log' => $open];
                }
                $open->update([
                    'time_out'     => $now,
                    'status'       => AttendanceLog::CLOSED,
                    'minutes'      => AttendanceLog::minutesBetween($open->time_in, $now),
                    'out_kiosk_id' => $kiosk->id,
                ]);

                return ['action' => 'out', 'log' => $open];
            }

            $last = $rows->first(fn ($r) => $r->status === AttendanceLog::CLOSED && $r->time_out);
            if ($last && $last->time_out->diffInSeconds($now) < AttendanceLog::REPEAT_SECONDS) {
                return ['repeat' => 'out', 'log' => $last];
            }
            if (! $attendance) {
                return ['gone' => true];
            }

            return ['action' => 'in', 'log' => AttendanceLog::create([
                'attendance_id' => $attendance->id,
                'citizen_id'    => $c->id,
                'time_in'       => $now,
                'status'        => AttendanceLog::OPEN,
                'in_kiosk_id'   => $kiosk->id,
            ])];
        });

        if (isset($result['gone'])) {
            return self::fail('Please scan your ID again.');
        }

        /** @var AttendanceLog $log */
        $log = $result['log']->load('attendance');
        $base = [
            'attendance'  => $log->attendance?->name,
            'time_in'     => $log->time_in->format('g:i A'),
            'time_out'    => $log->time_out?->format('g:i A'),
            'today_total' => AttendanceLog::formatMinutes(self::minutesToday($c)),
        ];

        if (isset($result['repeat'])) {
            return ['ok' => true, 'repeat' => true, 'action' => $result['repeat'],
                'message' => $result['repeat'] === 'in'
                    ? 'Already timed in at '.$log->time_in->format('g:i A').'.'
                    : 'Already timed out at '.$log->time_out->format('g:i A').'.'] + $base;
        }

        $name = "{$c->lname}, {$c->fname}";
        if ($result['action'] === 'in') {
            ActivityLog::record('created', 'citizen', $c->id,
                "{$name} timed in for \"{$log->attendance?->name}\" at the kiosk ({$kiosk->name})",
                ['attendance_log_id' => $log->id]);
        } else {
            ActivityLog::record('updated', 'citizen', $c->id,
                "{$name} timed out of \"{$log->attendance?->name}\" at the kiosk ({$kiosk->name}) — {$log->hours_text}",
                ['attendance_log_id' => $log->id]);
        }

        return ['ok' => true, 'action' => $result['action'],
            'message' => $result['action'] === 'in' ? 'Time In recorded.' : 'Time Out recorded.',
            'hours'   => $result['action'] === 'out' ? $log->hours_text : null] + self::duty($log, $result['action']) + $base;
    }

    /**
     * With duty hours: minutes late on the first Time In of a duty day, or minutes
     * before the duty end on a Time Out. Shown on the kiosk result.
     */
    private static function duty(AttendanceLog $log, string $action): array
    {
        $a = $log->attendance;
        if (! $a?->hasSchedule()) {
            return [];
        }
        if ($action === 'in') {
            $earlier = AttendanceLog::withoutGlobalScopes()->counted()
                ->where('attendance_id', $a->id)->where('citizen_id', $log->citizen_id)->whereKeyNot($log->id)
                ->whereBetween('time_in', [$log->time_in->copy()->startOfDay(), $log->time_in])->exists();
            $late = $earlier ? 0 : $a->lateMinutes($log->time_in);

            return $late ? ['late' => AttendanceLog::formatMinutes($late), 'duty_start' => Attendance::timeText($a->duty_start)] : [];
        }
        $under = $a->undertimeMinutes($log->time_out, $log->time_in);

        return $under ? ['undertime' => AttendanceLog::formatMinutes($under), 'duty_end' => Attendance::timeText($a->duty_end)] : [];
    }

    /** Minutes worked in sessions that started today. */
    public static function minutesToday(Citizen $c): int
    {
        return (int) AttendanceLog::withoutGlobalScopes()->where('citizen_id', $c->id)
            ->where('status', AttendanceLog::CLOSED)
            ->whereBetween('time_in', [today(), today()->endOfDay()])->sum('minutes');
    }

    private static function fail(string $message): array
    {
        return ['ok' => false, 'message' => $message];
    }
}
