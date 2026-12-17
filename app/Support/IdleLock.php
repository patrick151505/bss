<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\Request;

/**
 * Auto-lock when idle: the server side. The lock lives in the session, so every
 * tab of the same browser is locked and unlocked together.
 *
 * Session keys: idle.last (unix time of the last real activity), idle.locked,
 * idle.fails (wrong unlock tries), idle.return (page to go back to after unlocking).
 */
class IdleLock
{
    /** Idle minutes before locking; 0 = auto-lock is off. */
    public static function minutes(): int
    {
        try {
            $m = Setting::instance()->auto_lock_minutes;
        } catch (\Throwable $e) {
            $m = null;
        }
        return max(0, (int) ($m ?? config('security.lock.default_minutes', 5)));
    }

    public static function enabled(): bool
    {
        return self::minutes() > 0;
    }

    /** Seconds between activity pings: at most the configured gap, and well inside the lock time. */
    public static function pingSeconds(): int
    {
        $max = (int) config('security.lock.ping_seconds', 60);
        return max(10, min($max, intdiv(self::minutes() * 60, 3) ?: $max));
    }

    public static function isLocked(Request $request): bool
    {
        return (bool) $request->session()->get('idle.locked', false);
    }

    /** Past the idle time since the last activity? */
    public static function isIdle(Request $request): bool
    {
        $last = (int) $request->session()->get('idle.last', 0);
        return $last > 0 && (now()->timestamp - $last) >= self::minutes() * 60;
    }

    public static function touch(Request $request): void
    {
        $request->session()->put('idle.last', now()->timestamp);
    }

    /** Fresh, unlocked state: after any login or a successful unlock. */
    public static function reset(Request $request): void
    {
        $request->session()->put('idle.last', now()->timestamp);
        $request->session()->forget(['idle.locked', 'idle.fails']);
    }

    public static function lock(Request $request): void
    {
        if (self::isLocked($request)) {
            return;
        }
        $request->session()->put('idle.locked', true);
        \App\Models\LoginLog::record('screen_locked', $request->user(), null,
            'No activity for ' . self::minutes() . ' ' . \Illuminate\Support\Str::plural('minute', self::minutes()));
    }
}
