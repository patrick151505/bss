<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Providers\RouteServiceProvider;
use App\Support\IdleLock;
use App\Support\TrustedDevices;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;

class AuthenticatedSessionController extends Controller
{
    /** Cookie holding the email of the last "Keep me logged in" login on this device. */
    public const EMAIL_COOKIE = 'remembered_email';

    /**
     * The login page. On a trusted device it asks only for the PIN
     * (unless "Use password instead" was chosen: ?with=password).
     */
    public function create(Request $request)
    {
        $device = TrustedDevices::current($request);

        return view('auth.login', [
            'pinDevice' => $request->query('with') === 'password' ? null : $device,
            'hasDevice' => $device !== null,
        ]);
    }

    /**
     * Log in with email and password.
     */
    public function store(LoginRequest $request)
    {
        // On the app's request (the form request is a copy), where the login listener reads it.
        request()->attributes->set('login_via', $request->filled('remember') ? 'Keep me logged in' : null);

        $request->authenticate();

        $request->session()->regenerate();
        IdleLock::reset($request);

        // "Keep me logged in": keep the email filled in, then offer a PIN for this device.
        // Unticked: forget the email and any PIN this browser had.
        if ($request->filled('remember')) {
            Cookie::queue(self::EMAIL_COOKIE, $request->input('email'), 60 * 24 * 365);
            $request->session()->put('pin_setup.until', now()->addMinutes((int) config('security.device.setup_minutes', 10))->timestamp);

            return redirect()->route('login.pin-setup');
        }

        Cookie::queue(Cookie::forget(self::EMAIL_COOKIE));
        TrustedDevices::forget($request);

        return $this->home($request);
    }

    /** Where to go after logging in: the user's landing page, else where they were going. */
    public static function home(Request $request)
    {
        // A configured landing page is an explicit preference — honor it directly
        // rather than via intended(), which would otherwise prioritise whatever URL
        // the user was bounced to login from and ignore their setting.
        if ($landing = $request->user()->resolveLandingRoute()) {
            return redirect()->route($landing);
        }

        return redirect()->intended(RouteServiceProvider::HOME);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request)
    {
        // Log out THIS device only. The PIN for this device is kept, so next time
        // the login page asks only for the PIN.
        Auth::guard('web')->logoutCurrentDevice();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been logged out.');
    }
}
