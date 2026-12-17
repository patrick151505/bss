<?php

namespace App\Support;

use App\Models\LoginLog;
use App\Models\TrustedDevice;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;

/**
 * PIN login on a trusted device: the device cookie, looking a device up, PIN rules.
 *
 * The cookie holds a 64-character random token. Laravel encrypts it (EncryptCookies);
 * it is httpOnly, SameSite=Lax and Secure in production. The database keeps only its
 * SHA-256 hash, so a copy of the table cannot be used to log in.
 */
class TrustedDevices
{
    public static function cookieName(): string
    {
        return config('security.device.cookie', 'eb_device');
    }

    /** The trusted device this browser carries, if it is valid and its user may log in. */
    public static function current(Request $request): ?TrustedDevice
    {
        $token = $request->cookie(self::cookieName());
        if (!is_string($token) || strlen($token) !== 64 || !ctype_xdigit($token)) {
            return null;
        }

        $hash   = hash('sha256', $token);
        $device = TrustedDevice::with('user')->where('token_hash', $hash)->first();

        // Constant-time check on top of the indexed lookup.
        if (!$device || !hash_equals($device->token_hash, $hash)) {
            return null;
        }

        if ($device->expires_at->isPast() || !$device->user || !$device->user->is_active) {
            $device->delete();
            return null;
        }

        return $device;
    }

    /** Create a device for $user on this browser with $pin and queue its cookie. Replaces this browser's old one. */
    public static function create(Request $request, User $user, string $pin): TrustedDevice
    {
        self::forget($request, false);

        $token  = bin2hex(random_bytes(32));
        $days   = (int) config('security.device.days', 30);
        $device = TrustedDevice::create([
            'user_id'      => $user->id,
            'token_hash'   => hash('sha256', $token),
            'pin_hash'     => Hash::make($pin),
            'label'        => self::label($request),
            'ip'           => $request->ip(),
            'last_used_at' => now(),
            'expires_at'   => now()->addDays($days),
        ]);

        Cookie::queue(self::makeCookie($request, $token, $days * 1440));

        return $device;
    }

    /** Remove this browser's device (if any) and its cookie. */
    public static function forget(Request $request, bool $clearCookie = true): void
    {
        $token = $request->cookie(self::cookieName());
        if (is_string($token) && $token !== '') {
            TrustedDevice::where('token_hash', hash('sha256', $token))->delete();
        }
        if ($clearCookie) {
            Cookie::queue(Cookie::forget(self::cookieName()));
        }
    }

    /** A wrong PIN on $device. Returns true when it was the last allowed try (device now forgotten). */
    public static function wrongPin(Request $request, TrustedDevice $device, string $where): bool
    {
        $device->increment('failed_attempts');
        $max = (int) config('security.device.max_pin_tries', 5);

        if ($device->failed_attempts >= $max) {
            LoginLog::record('device_forgotten', $device->user, null, "Too many wrong PINs ({$where})");
            $device->delete();
            Cookie::queue(Cookie::forget(self::cookieName()));
            return true;
        }

        LoginLog::record('pin_failed', $device->user, null, "Wrong PIN ({$where})");
        return false;
    }

    public static function triesLeft(TrustedDevice $device): int
    {
        return max(0, (int) config('security.device.max_pin_tries', 5) - $device->failed_attempts);
    }

    /** A PIN that is easy to guess: one digit repeated, a straight run, or a common pattern. */
    public static function isWeakPin(string $pin): bool
    {
        if (!preg_match('/^\d{6}$/', $pin)) {
            return true;
        }
        if (count(array_unique(str_split($pin))) === 1) {
            return true;                                         // 000000, 777777
        }
        $up = $down = true;
        for ($i = 1; $i < 6; $i++) {
            $d = (int) $pin[$i] - (int) $pin[$i - 1];
            $up   = $up && $d === 1;
            $down = $down && $d === -1;
        }
        if ($up || $down) {
            return true;                                         // 123456, 345678, 987654
        }
        if (preg_match('/^(\d\d)\1\1$/', $pin) || preg_match('/^(\d{3})\1$/', $pin)) {
            return true;                                         // 121212, 123123
        }
        return in_array($pin, ['112233', '111222', '000111', '123321', '654321', '102030', '696969', '520520'], true);
    }

    /** "Chrome on Windows" etc., from the browser's user agent. */
    public static function label(Request $request): string
    {
        $log = new LoginLog(['user_agent' => (string) $request->userAgent()]);
        return mb_substr($log->device(), 0, 150);
    }

    private static function makeCookie(Request $request, string $value, int $minutes): \Symfony\Component\HttpFoundation\Cookie
    {
        $secure = app()->environment('production') || $request->isSecure() || (bool) config('session.secure');

        return Cookie::make(
            self::cookieName(), $value, $minutes,
            config('session.path', '/'), config('session.domain'),
            $secure, true, false, 'lax'
        );
    }
}
