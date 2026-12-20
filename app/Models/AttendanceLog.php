<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One Time In / Time Out session at the kiosk. Times come from the server
 * clock. Staff fixes keep the first times in original_time_in/out; a session
 * is never deleted, only voided with a reason.
 */
class AttendanceLog extends Model
{
    protected $table = 'eb_attendance_logs';

    protected $fillable = [
        'attendance_id', 'citizen_id', 'time_in', 'time_out', 'status', 'minutes',
        'in_kiosk_id', 'out_kiosk_id',
        'original_time_in', 'original_time_out', 'edited_by', 'edited_at', 'edit_reason',
        'voided_by', 'voided_at', 'void_reason',
    ];

    protected $casts = [
        'time_in'           => 'datetime',
        'time_out'          => 'datetime',
        'original_time_in'  => 'datetime',
        'original_time_out' => 'datetime',
        'edited_at'         => 'datetime',
        'voided_at'         => 'datetime',
        'minutes'           => 'integer',
    ];

    public const OPEN = 'open';
    public const CLOSED = 'closed';
    public const NO_OUT = 'no_out';
    public const VOID = 'void';

    /** A session still open after this many hours is closed as "No time out". */
    public const MAX_OPEN_HOURS = 16;

    /** A scan this soon after the last one is ignored (double scans). */
    public const REPEAT_SECONDS = 120;

    /** status => [label, pill classes, dot class] */
    public const STATUSES = [
        self::OPEN   => ['Timed in', 'bg-primary/25 text-sky-800 dark:text-sky-300', 'bg-primary'],
        self::CLOSED => ['Complete', 'bg-green-100 text-green-800 dark:bg-green-500/20 dark:text-green-300', 'bg-green-400'],
        self::NO_OUT => ['No time out', 'bg-yellow-100 text-yellow-800 dark:bg-yellow-500/20 dark:text-yellow-300', 'bg-yellow-400'],
        self::VOID   => ['Voided', 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300', 'bg-gray-400'],
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(\App\Support\ZoneAccess::SCOPE, \App\Support\ZoneAccess::byCitizenColumn('citizen_id'));
    }

    public function attendance()
    {
        return $this->belongsTo(Attendance::class, 'attendance_id');
    }

    /** Includes archived citizens, so old logs still show a name. */
    public function citizen()
    {
        return $this->belongsTo(Citizen::class, 'citizen_id')->withoutGlobalScopes(['active']);
    }

    public function inKiosk()
    {
        return $this->belongsTo(User::class, 'in_kiosk_id');
    }

    public function outKiosk()
    {
        return $this->belongsTo(User::class, 'out_kiosk_id');
    }

    public function editor()
    {
        return $this->belongsTo(User::class, 'edited_by');
    }

    public function voider()
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    /** Sessions that count towards hours and reports (everything but voided). */
    public function scopeCounted(Builder $q): Builder
    {
        return $q->where('status', '!=', self::VOID);
    }

    /** Sessions whose Time In falls between two dates (inclusive, whole days). */
    public function scopeBetweenDays(Builder $q, Carbon $from, Carbon $to): Builder
    {
        return $q->whereBetween('time_in', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]);
    }

    public static function minutesBetween(Carbon $in, Carbon $out): int
    {
        return max(0, intdiv($out->getTimestamp() - $in->getTimestamp(), 60));
    }

    /** "7h 05m", "45m", "0h". */
    public static function formatMinutes(?int $m): string
    {
        $m = (int) $m;
        if ($m < 60) {
            return $m ? "{$m}m" : '0h';
        }

        return intdiv($m, 60).'h '.str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT).'m';
    }

    public function getHoursTextAttribute(): string
    {
        return self::formatMinutes($this->minutes);
    }

    public function getStatusInfoAttribute(): array
    {
        return self::STATUSES[$this->status] ?? self::STATUSES[self::OPEN];
    }

    public function isEdited(): bool
    {
        return $this->edited_at !== null;
    }

    /**
     * Close every session left open longer than MAX_OPEN_HOURS as "No time out"
     * (0 hours). Runs hourly and before each kiosk scan. Returns how many closed.
     */
    public static function closeStale(?int $citizenId = null): int
    {
        $q = static::withoutGlobalScopes()
            ->where('status', self::OPEN)
            ->where('time_in', '<=', now()->subHours(self::MAX_OPEN_HOURS));
        if ($citizenId) {
            $q->where('citizen_id', $citizenId);
        }

        return $q->update(['status' => self::NO_OUT, 'minutes' => 0, 'updated_at' => now()]);
    }
}
