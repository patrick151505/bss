<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AttendanceLog;
use App\Models\Citizen;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Staff fixes to one time log (attendance.edit): change the times or void it,
 * always with a reason. The first recorded times are kept, every change goes to
 * the Activity Logs. Only a Super Admin can change their own attendance, and that
 * change is marked as their own in the Activity Logs.
 */
class AttendanceLogController extends Controller
{
    public function update(Request $request, AttendanceLog $log)
    {
        $this->guardEditable($request->user(), $log);

        $data = $request->validate([
            'time_in'  => 'required|date',
            'time_out' => 'nullable|date',
            'reason'   => 'required|string|max:500',
        ], [], ['time_in' => 'Time In', 'time_out' => 'Time Out']);

        $in = Carbon::parse($data['time_in'])->seconds(0);
        $out = ($data['time_out'] ?? null) ? Carbon::parse($data['time_out'])->seconds(0) : null;
        $now = now();

        if ($in->gt($now)) {
            throw ValidationException::withMessages(['time_in' => 'Time In cannot be in the future.']);
        }
        if ($out && $out->gt($now)) {
            throw ValidationException::withMessages(['time_out' => 'Time Out cannot be in the future.']);
        }
        if ($out && $out->lte($in)) {
            throw ValidationException::withMessages(['time_out' => 'Time Out must be later than Time In.']);
        }
        if ($out && $in->diffInHours($out) >= 24) {
            throw ValidationException::withMessages(['time_out' => 'A session cannot be 24 hours or longer.']);
        }

        if ($out) {
            $status = AttendanceLog::CLOSED;
        } elseif ($in->gt($now->copy()->subHours(AttendanceLog::MAX_OPEN_HOURS))) {
            $status = AttendanceLog::OPEN;
            $otherOpen = AttendanceLog::where('citizen_id', $log->citizen_id)->whereKeyNot($log->id)
                ->where('status', AttendanceLog::OPEN)->exists();
            if ($otherOpen) {
                throw ValidationException::withMessages(['time_out' => 'This person is timed in on another session. Enter a Time Out here.']);
            }
        } else {
            $status = AttendanceLog::NO_OUT;
        }

        $before = [$log->time_in, $log->time_out];
        $same = fn (?Carbon $a, ?Carbon $b) => ($a === null && $b === null) || ($a && $b && $a->eq($b));
        if ($same($before[0], $in) && $same($before[1], $out)) {
            return back()->with('info', 'No change: the times are the same.');
        }

        $first = ! $log->isEdited();
        $log->update([
            'original_time_in'  => $first ? $log->time_in : $log->original_time_in,
            'original_time_out' => $first ? $log->time_out : $log->original_time_out,
            'time_in'     => $in,
            'time_out'    => $out,
            'status'      => $status,
            'minutes'     => $out ? AttendanceLog::minutesBetween($in, $out) : 0,
            'edited_by'   => $request->user()->id,
            'edited_at'   => $now,
            'edit_reason' => $data['reason'],
        ]);

        $fmt = fn (?Carbon $t) => $t ? $t->format('M d, Y g:i A') : '—';
        $changes = [];
        if (! $same($before[0], $in)) {
            $changes[] = 'Time In '.$fmt($before[0]).' → '.$fmt($in);
        }
        if (! $same($before[1], $out)) {
            $changes[] = 'Time Out '.$fmt($before[1]).' → '.$fmt($out);
        }
        $c = $log->citizen;
        $own = self::isOwnRecord($request->user(), $c);
        ActivityLog::record('updated', 'citizen', $log->citizen_id,
            ($own ? 'Edited their own time log' : 'Edited the time log of')." {$c?->lname}, {$c?->fname} ({$log->attendance?->name}): ".implode('; ', $changes).". Reason: {$data['reason']}",
            ['attendance_log_id' => $log->id, 'own_record' => $own,
             'before' => ['time_in' => $before[0]?->toDateTimeString(), 'time_out' => $before[1]?->toDateTimeString()],
             'after'  => ['time_in' => $in->toDateTimeString(), 'time_out' => $out?->toDateTimeString()],
             'reason' => $data['reason']]);

        return back()->with('success', 'Time log updated.');
    }

    /** Void a time log (wrong person, test scan …). It stays on record but no longer counts. */
    public function void(Request $request, AttendanceLog $log)
    {
        $this->guardEditable($request->user(), $log);
        $data = $request->validate(['reason' => 'required|string|max:500']);

        $log->update([
            'status'      => AttendanceLog::VOID,
            'voided_by'   => $request->user()->id,
            'voided_at'   => now(),
            'void_reason' => $data['reason'],
        ]);

        $c = $log->citizen;
        $own = self::isOwnRecord($request->user(), $c);
        ActivityLog::record('voided', 'citizen', $log->citizen_id,
            ($own ? 'Voided their own time log' : 'Voided the time log of')." {$c?->lname}, {$c?->fname} ({$log->attendance?->name}, Time In {$log->time_in->format('M d, Y g:i A')}). Reason: {$data['reason']}",
            ['attendance_log_id' => $log->id, 'own_record' => $own, 'reason' => $data['reason']]);

        return back()->with('success', 'Time log voided. It stays on record but no longer counts.');
    }

    private function guardEditable(User $user, AttendanceLog $log): void
    {
        if ($log->status === AttendanceLog::VOID) {
            abort(422, 'This time log is voided and can no longer be changed.');
        }
        if (! self::mayChange($user, $log->citizen)) {
            abort(403, 'You cannot change your own attendance. Please ask another staff member.');
        }
    }

    /** Anyone with attendance.edit may change others' time logs; only a Super Admin may change their own. */
    public static function mayChange(User $user, ?Citizen $c): bool
    {
        return ! self::isOwnRecord($user, $c) || $user->hasRole('Super Admin');
    }

    /** Users aren't linked to citizens: the same email or full name counts as "own". */
    public static function isOwnRecord(User $user, ?Citizen $c): bool
    {
        if (! $c) {
            return false;
        }
        $norm = fn ($s) => mb_strtolower(preg_replace('/\s+/', ' ', trim((string) $s)));
        if ($c->email && $user->email && $norm($c->email) === $norm($user->email)) {
            return true;
        }
        $name = $norm($user->name);

        return $name !== '' && in_array($name, [
            $norm($c->full_name),
            $norm("{$c->fname} {$c->lname}"),
            $norm("{$c->lname}, {$c->fname}"),
        ], true);
    }
}
