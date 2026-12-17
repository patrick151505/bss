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
use Illuminate\Validation\ValidationException;

/**
 * PIN login on a trusted device. The PIN only re-opens a session on a browser where
 * the password was already used; it never replaces the password for anything else.
 */
class PinLoginController extends Controller
{
    /** Log in with the PIN of the device this browser carries. */
    public function login(Request $request)
    {
        $request->validate(['pin' => 'required|string']);

        $ipKey = 'pin-ip|' . $request->ip();
        if (RateLimiter::tooManyAttempts($ipKey, (int) config('security.device.ip_tries', 10))) {
            $wait = RateLimiter::availableIn($ipKey);
            throw ValidationException::withMessages(['pin' => "Too many tries. Please wait {$wait} seconds."]);
        }
        RateLimiter::hit($ipKey, (int) config('security.device.ip_window', 60));

        $device = TrustedDevices::current($request);
        if (!$device) {
            // Unknown, forged, expired or deactivated: same answer for all, no detail.
            TrustedDevices::forget($request);
            return redirect()->route('login', ['with' => 'password'])
                ->withErrors(['email' => 'Please log in with your email and password.']);
        }

        $pin = (string) $request->input('pin');
        if (!preg_match('/^\d{6}$/', $pin) || !Hash::check($pin, $device->pin_hash)) {
            if (TrustedDevices::wrongPin($request, $device, 'login')) {
                return redirect()->route('login', ['with' => 'password'])
                    ->withErrors(['email' => 'Too many wrong PINs. This device was forgotten. Please log in with your password.']);
            }
            $left = TrustedDevices::triesLeft($device->fresh());
            throw ValidationException::withMessages(['pin' => "Wrong PIN. {$left} " . \Illuminate\Support\Str::plural('try', $left) . ' left.']);
        }

        $device->forceFill(['failed_attempts' => 0, 'last_used_at' => now(), 'ip' => $request->ip()])->save();

        $request->attributes->set('login_via', 'pin');
        Auth::login($device->user);
        $request->session()->regenerate();
        IdleLock::reset($request);

        return AuthenticatedSessionController::home($request);
    }

    /** "Forget this device" on the login page. */
    public function forget(Request $request)
    {
        $device = TrustedDevices::current($request);
        if ($device) {
            LoginLog::record('device_removed', $device->user, null, 'Forgotten on the login page: ' . $device->label);
        }
        TrustedDevices::forget($request);

        return redirect()->route('login', ['with' => 'password'])->with('status', 'This device was forgotten. Log in with your password.');
    }

    /** "Choose a PIN for this device", right after a password login with "Keep me logged in". */
    public function setup(Request $request)
    {
        if (!$this->setupOpen($request)) {
            return AuthenticatedSessionController::home($request);
        }

        return view('auth.pin-setup', ['replacing' => TrustedDevices::current($request)?->user_id === $request->user()->id]);
    }

    public function storeSetup(Request $request)
    {
        if (!$this->setupOpen($request)) {
            return AuthenticatedSessionController::home($request);
        }

        $key = 'pin-setup|' . $request->user()->id;
        if (RateLimiter::tooManyAttempts($key, (int) config('security.device.setup_tries', 5))) {
            throw ValidationException::withMessages(['pin' => 'Too many tries. Please wait ' . RateLimiter::availableIn($key) . ' seconds.']);
        }
        RateLimiter::hit($key, (int) config('security.device.setup_window', 600));

        $request->validate([
            'pin' => ['required', 'string', 'regex:/^\d{6}$/', 'confirmed', function ($attr, $value, $fail) {
                if (TrustedDevices::isWeakPin((string) $value)) {
                    $fail('That PIN is too easy to guess. Avoid one digit repeated (111111) and straight runs (123456).');
                }
            }],
        ], [
            'pin.regex'     => 'The PIN must be exactly 6 digits.',
            'pin.confirmed' => 'The two PINs do not match.',
        ]);

        TrustedDevices::create($request, $request->user(), (string) $request->input('pin'));
        LoginLog::record('pin_set', $request->user(), null, TrustedDevices::label($request));
        $request->session()->forget('pin_setup.until');

        return AuthenticatedSessionController::home($request)
            ->with('success', 'PIN saved. Next time on this device, log in with your PIN.');
    }

    public function skipSetup(Request $request)
    {
        $request->session()->forget('pin_setup.until');

        return AuthenticatedSessionController::home($request);
    }

    private function setupOpen(Request $request): bool
    {
        return (int) $request->session()->get('pin_setup.until', 0) >= now()->timestamp;
    }
}
