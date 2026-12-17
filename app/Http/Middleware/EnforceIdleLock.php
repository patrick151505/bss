<?php

namespace App\Http\Middleware;

use App\Support\IdleLock;
use Closure;
use Illuminate\Http\Request;

/**
 * Auto-lock, enforced by the server. The lock overlay in the browser only hides the
 * page; this is what really protects it. While a session is locked every request is
 * refused except unlocking and logging out: pages are sent to the lock page, background
 * requests get 423. A request that arrives after the idle time (e.g. a laptop waking
 * up) locks first.
 *
 * Activity that keeps the session open: opening a page, saving (any non-GET request) and
 * the browser's activity ping. Background GETs (notification checks, searches typed by
 * someone already counted by the ping) do not, so an open tab on its own never stays open.
 */
class EnforceIdleLock
{
    /** Routes that work while locked. */
    private const OPEN_WHILE_LOCKED = ['lock.show', 'lock.unlock', 'lock.status', 'logout'];

    /** Routes that neither count as activity nor are checked (login pages, the lock's own calls). */
    private const SKIP = ['login', 'login.*', 'lock.*', 'logout'];

    public function handle(Request $request, Closure $next)
    {
        if (!$request->user() || !$request->hasSession() || !IdleLock::enabled()) {
            return $next($request);
        }

        $session = $request->session();
        if (!$session->has('idle.last')) {
            IdleLock::touch($request);              // session from before auto-lock existed
        }

        if (!IdleLock::isLocked($request) && IdleLock::isIdle($request)) {
            IdleLock::lock($request);
        }

        if (IdleLock::isLocked($request)) {
            if ($request->routeIs(...self::OPEN_WHILE_LOCKED)) {
                return $next($request);
            }
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => 'The screen is locked. Unlock to continue.', 'locked' => true], 423);
            }
            if ($request->isMethod('GET')) {
                $session->put('idle.return', $request->fullUrl());
            }
            return redirect()->route('lock.show');
        }

        if (!$request->routeIs(...self::SKIP)
            && (!$request->isMethod('GET') || !($request->ajax() || $request->expectsJson()))) {
            IdleLock::touch($request);
        }

        return $next($request);
    }
}
