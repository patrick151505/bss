<?php

namespace App\Http\Controllers;

use App\Actions\Fortify\PasswordValidationRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    use PasswordValidationRules;

    public function edit()
    {
        $current = \App\Support\TrustedDevices::current(request());

        return view('profile.edit', [
            'user'          => auth()->user(),
            'devices'       => auth()->user()->trustedDevices()->valid()->orderByDesc('last_used_at')->get(),
            'currentDevice' => $current?->user_id === auth()->id() ? $current->id : null,
        ]);
    }

    public function updateInfo(Request $request)
    {
        $request->validate([
            'name'  => ['required', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
        ]);

        $user = auth()->user();
        $data = ['name' => $request->name];

        if ($request->hasFile('photo')) {
            if ($user->photo) {
                Storage::delete($user->photo);
            }

            $file     = $request->file('photo');
            $filename = $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->storeAs('public/users', $filename);
            $data['photo'] = 'public/users/' . $filename;
        }

        $user->update($data);

        return back()->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'string', 'current_password:web'],
            'password'         => $this->passwordRules(),
        ]);

        auth()->user()->forceFill(['password' => Hash::make($request->password)])->save();

        // Saving a new password also forgets every PIN device (User model).
        return back()->with('success', 'Password changed successfully. PINs on your remembered devices were removed.');
    }

    /** Remove one remembered (PIN) device. */
    public function destroyDevice(Request $request, \App\Models\TrustedDevice $device)
    {
        abort_unless($device->user_id === auth()->id(), 404);

        $isThis = \App\Support\TrustedDevices::current($request)?->id === $device->id;
        \App\Models\LoginLog::record('device_removed', auth()->user(), null, 'Removed on My Profile: ' . $device->label);
        $device->delete();
        if ($isThis) {
            \Illuminate\Support\Facades\Cookie::queue(\Illuminate\Support\Facades\Cookie::forget(\App\Support\TrustedDevices::cookieName()));
        }

        return redirect()->route('profile.edit', ['tab' => 'devices'])->with('success', 'Device removed. Its PIN no longer works.');
    }

    /**
     * Sign out everywhere: ends every other session of this account and forgets all its
     * PIN devices. Asks for the password (a PIN is never enough for this).
     */
    public function signOutEverywhere(Request $request)
    {
        $request->validate(['signout_password' => ['required', 'string', 'current_password:web']], [
            'signout_password.current_password' => 'The password is incorrect.',
        ]);

        // Re-saves the password hash: other sessions end (AuthenticateSession) and the
        // User model forgets every PIN device.
        \Illuminate\Support\Facades\Auth::logoutOtherDevices($request->input('signout_password'));
        auth()->user()->trustedDevices()->delete();
        \Illuminate\Support\Facades\Cookie::queue(\Illuminate\Support\Facades\Cookie::forget(\App\Support\TrustedDevices::cookieName()));
        \App\Models\LoginLog::record('signout_all', auth()->user());

        return redirect()->route('profile.edit', ['tab' => 'devices'])
            ->with('success', 'Signed out everywhere else. All remembered devices were removed.');
    }
}
