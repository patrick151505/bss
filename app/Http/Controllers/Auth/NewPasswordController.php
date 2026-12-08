<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class NewPasswordController extends Controller
{
    /**
     * Display the password reset view.
     *
     * @return \Illuminate\View\View
     */
    public function create(Request $request)
    {
        return view('auth.reset-password', ['request' => $request]);
    }

    /**
     * Handle an incoming new password request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|confirmed|min:8',
        ]);

        // Here we will attempt to reset the user's password. If it is successful we
        // will update the password on an actual user model and persist it to the
        // database. Otherwise we will parse the error and return the response.
        $credentials = $request->only('email', 'password', 'password_confirmation', 'token');
        $setPassword = function ($user) use ($request) {
            $user->forceFill([
                'password' => Hash::make($request->password),
                'remember_token' => Str::random(60),
            ])->save();

            // A password is set now: any other open reset or invite link for this account stops working.
            Password::broker()->deleteToken($user);
            Password::broker('invites')->deleteToken($user);

            event(new PasswordReset($user));
        };

        $status = Password::reset($credentials, $setPassword);

        // Not a reset link? It may be an invite link for a new account (Users → Add User).
        $invited = false;
        if ($status === Password::INVALID_TOKEN) {
            $status = Password::broker('invites')->reset($credentials, $setPassword);
            $invited = $status === Password::PASSWORD_RESET;
        }

        if ($invited && ($user = \App\Models\User::where('email', $request->email)->first())) {
            \App\Models\ActivityLog::record('updated', 'user', $user->id, "{$user->name} set their password from the invite link");
            return redirect()->route('login')->with('status', 'Your password is set. You can log in now.');
        }

        // If the password was successfully reset, we will redirect the user back to
        // the application's home authenticated view. If there is an error we can
        // redirect them back to where they came from with their error message.
        return $status == Password::PASSWORD_RESET
                    ? redirect()->route('login')->with('status', __($status))
                    : back()->withInput($request->only('email', 'invite'))
                            ->withErrors(['email' => $request->boolean('invite') && $status === Password::INVALID_TOKEN
                                ? 'This invite link has expired or was already used. Ask your administrator to send a new one.'
                                : __($status)]);
    }
}
