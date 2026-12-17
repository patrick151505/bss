<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginLog;
use App\Support\IdleLock;
use App\Support\TrustedDevices;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Auto-lock when idle. The lock lives in the session (see EnforceIdleLock); these
 * endpoints are the only ones that work while it is locked, besides logging out.
 */
class IdleLockController extends Controller
{
    /** The full-page lock screen (a page opened while locked lands here). */
    public function show(Request $request)
    {
        if (!IdleLock::isLocked($request)) {
            return redirect($request->session()->pull('idle.return', url('/')));
        }

        return view('auth.locked', ['pinDevice' => $this->device($request)]);
    }

    /** Unlock with the PIN (trusted device of this user) or the password. JSON for the overlay, redirect for the page. */
    public function unlock(Request $request)
    {
        $ipKey = 'unlock-ip|' . $request->ip();
        if (RateLimiter::tooManyAttempts($ipKey, (int) config('security.lock.ip_tries', 20))) {
            return $this->fail($request, 'Too many tries. Please wait ' . RateLimiter::availableIn($ipKey) . ' seconds.', 429);
        }
        RateLimiter::hit($ipKey, (int) config('security.lock.ip_window', 60));

        $user = $request->user();
        if (!$user->is_active) {
            return $this->logout($request, 'Account is deactivated');
        }

        if (!IdleLock::isLocked($request)) {
            return $this->ok($request);
        }

        $device = $this->device($request);
        $pin    = (string) $request->input('pin', '');
        $method = $pin !== '' && $device ? 'pin' : 'password';

        $right = $method === 'pin'
            ? preg_match('/^\d{6}$/', $pin) && Hash::check($pin, $device->pin_hash)
            : Hash::check((string) $request->input('password', ''), $user->getAuthPassword());

        if (!$right) {
            $fails = (int) $request->session()->get('idle.fails', 0) + 1;
            $request->session()->put('idle.fails', $fails);
            $max = (int) config('security.lock.max_unlock_tries', 5);

            if ($method === 'pin' && TrustedDevices::wrongPin($request, $device, 'lock screen')) {
                return $this->logout($request, 'Too many wrong PINs on the lock screen');
            }
            if ($method === 'password') {
                LoginLog::record('unlock_failed', $user, null, 'Wrong password on the lock screen');
            }
            if ($fails >= $max) {
                return $this->logout($request, 'Too many wrong tries on the lock screen');
            }

            $left = $max - $fails;
            return $this->fail($request, 'Wrong ' . ($method === 'pin' ? 'PIN' : 'password') . ". {$left} " . \Illuminate\Support\Str::plural('try', $left) . ' left.');
        }

        if ($device && $method === 'pin') {
            $device->forceFill(['failed_attempts' => 0, 'last_used_at' => now()])->save();
        }
        $request->session()->regenerate();
        IdleLock::reset($request);
        LoginLog::record('unlocked', $user, null, $method === 'pin' ? 'With PIN' : 'With password');

        return $this->ok($request);
    }

    /** Activity ping, sent by the page at most about once a minute while the user is really active. */
    public function ping(Request $request)
    {
        if (IdleLock::enabled() && !IdleLock::isLocked($request)) {
            if (IdleLock::isIdle($request)) {
                IdleLock::lock($request);           // came too late: lock, don't revive
            } else {
                IdleLock::touch($request);
            }
        }

        return response()->json(['locked' => IdleLock::isLocked($request)]);
    }

    /** The page's own timer ran out: lock now (the server would on the next request anyway). */
    public function engage(Request $request)
    {
        if (IdleLock::enabled()) {
            IdleLock::lock($request);
            // A screen without the overlay (raffle) goes to the lock page: come back to it after.
            $back = (string) $request->input('return', '');
            if ($back !== '' && str_starts_with($back, url('/') . '/')) {
                $request->session()->put('idle.return', $back);
            }
        }

        return response()->json(['locked' => IdleLock::isLocked($request)]);
    }

    /** Is this session locked? Never counts as activity. */
    public function status(Request $request)
    {
        return response()->json(['locked' => IdleLock::isLocked($request)]);
    }

    private function device(Request $request)
    {
        $device = TrustedDevices::current($request);
        return $device && $device->user_id === $request->user()->id ? $device : null;
    }

    private function ok(Request $request)
    {
        $back = $request->session()->pull('idle.return', url('/'));

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'redirect' => $back])
            : redirect($back);
    }

    private function fail(Request $request, string $message, int $status = 422)
    {
        return $request->expectsJson()
            ? response()->json(['ok' => false, 'message' => $message], $status)
            : back()->withErrors(['unlock' => $message]);
    }

    /** Too many wrong tries (or a deactivated account): full logout, this device forgotten. */
    private function logout(Request $request, string $why)
    {
        $user = $request->user();
        LoginLog::record('lock_logout', $user, null, $why);

        $request->attributes->set('lock_logout', true);
        TrustedDevices::forget($request);
        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $message = 'You were logged out after too many wrong tries. Please log in with your password.';
        $request->session()->flash('status', $message);

        return $request->expectsJson()
            ? response()->json(['ok' => false, 'logout' => true, 'message' => $message, 'redirect' => route('login')], 401)
            : redirect()->route('login');
    }
}
