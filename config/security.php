<?php

/*
|--------------------------------------------------------------------------
| Login security limits — PIN on a trusted device and auto-lock when idle
|--------------------------------------------------------------------------
|
| Every number the two features use lives here. The auto-lock minutes are
| set by an admin in Settings → General (0 = off); auto_lock_default is only
| used until that has been saved.
|
*/

return [

    // ── PIN login on a trusted device ──────────────────────────────────────
    'device' => [
        // Name of the browser cookie that marks a trusted device (encrypted, httpOnly).
        'cookie'          => 'eb_device',
        // Days a device stays trusted after the password was used on it.
        'days'            => (int) env('TRUSTED_DEVICE_DAYS', 30),
        // Wrong PINs in a row before the device is forgotten (password needed again).
        'max_pin_tries'   => 5,
        // PIN tries allowed from one IP address per window (all devices together).
        'ip_tries'        => 10,
        'ip_window'       => 60,      // seconds
        // Times one user may set a PIN per window.
        'setup_tries'     => 5,
        'setup_window'    => 600,     // seconds
        // How long after a password login the "choose a PIN" step stays open.
        'setup_minutes'   => 10,
    ],

    // ── Auto-lock when idle ────────────────────────────────────────────────
    'lock' => [
        // Minutes of no activity before the screen locks, until Settings is saved (0 = off).
        'default_minutes' => 5,
        // Wrong PINs / passwords on the lock screen before a full logout.
        'max_unlock_tries' => 5,
        // Unlock tries allowed from one IP address per window.
        'ip_tries'        => 20,
        'ip_window'       => 60,      // seconds
        // Longest gap (seconds) between activity pings while the user is really active.
        'ping_seconds'    => 60,
    ],

];
