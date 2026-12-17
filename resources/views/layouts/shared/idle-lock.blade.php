{{--
    Auto-lock when idle — the browser side (the server side is EnforceIdleLock).

    After the minutes set in Settings → General with no mouse, keyboard, scroll or touch,
    an overlay covers the page, so unsaved work stays where it is. Unlock with the PIN of
    this trusted device or the password, or log out. All open tabs share one idle clock
    (localStorage) and lock and unlock together. While the user is really active the page
    sends a small activity ping, at most about once a minute, so the server's clock agrees.

    Honest limit: the overlay only hides the page; the old page is still in the browser's
    memory. What protects the data is the server refusing every request while locked.

    Params: $lockPage (true on the full lock page: no timer, just the unlock form),
            $lockOverlay (false on stand-alone screens without the app's styles, e.g. the raffle:
            when it locks, the browser goes to the full lock page and comes back after unlocking).
--}}
@php
    $lockPage    = $lockPage ?? false;
    $lockOverlay = ($lockOverlay ?? true) && !$lockPage;
    $lockUser    = auth()->user();
    $lockMinutes = \App\Support\IdleLock::minutes();
    $lockDevice  = $lockUser ? \App\Support\TrustedDevices::current(request()) : null;
    $lockHasPin  = $lockDevice && $lockDevice->user_id === $lockUser?->id;
@endphp
@if($lockUser && ($lockMinutes > 0 || $lockPage))
@if($lockOverlay)
<div id="idle-lock" class="hidden fixed inset-0 items-center justify-center p-4 overflow-y-auto"
     style="z-index:100002; background:rgba(17,24,39,.88); -webkit-backdrop-filter:blur(10px); backdrop-filter:blur(10px);"
     role="dialog" aria-modal="true" aria-labelledby="idle-lock-title">
    <div class="w-full max-w-sm" style="margin:auto 0;">
        <div class="card overflow-hidden rounded-2xl shadow-xl">
            <div class="p-6 sm:p-8">
                @include('auth._unlock-card', ['lockUser' => $lockUser, 'lockHasPin' => $lockHasPin])
            </div>
        </div>
    </div>
</div>
@endif

<script>
(function () {
    const L = {
        page:     @json($lockPage),
        minutes:  @json($lockMinutes),
        pingMs:   @json(\App\Support\IdleLock::pingSeconds() * 1000),
        hasPin:   @json($lockHasPin),
        csrf:     document.querySelector('meta[name="csrf-token"]')?.content || @json(csrf_token()),
        urls: {
            ping:   @json(route('lock.ping')),
            engage: @json(route('lock.engage')),
            status: @json(route('lock.status')),
            unlock: @json(route('lock.unlock')),
            login:  @json(route('login')),
            lock:   @json(route('lock.show')),
        },
    };
    const KEY_LAST = 'eb.idle.last', KEY_LOCK = 'eb.idle.lock', KEY_PING = 'eb.idle.ping';
    const store = {
        get: k => { try { return localStorage.getItem(k); } catch (e) { return null; } },
        set: (k, v) => { try { localStorage.setItem(k, v); } catch (e) {} },
    };
    const overlay = document.getElementById('idle-lock');
    const form    = document.getElementById('idle-lock-form');
    const errBox  = document.getElementById('idle-lock-error');
    let locked = L.page, lastWrite = 0, mode = L.hasPin ? 'pin' : 'password', busy = false;

    const post = (url, body) => fetch(url, {
        method: 'POST', credentials: 'same-origin',
        headers: { 'X-CSRF-TOKEN': L.csrf, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify(body || {}),
    });
    const goLogin = () => { window.location.href = L.urls.login; };

    // ── Unlock form (overlay and lock page) ──────────────────────────────
    function setMode(m) {
        mode = m;
        document.querySelectorAll('[data-unlock-mode]').forEach(el => el.classList.toggle('hidden', el.dataset.unlockMode !== m));
        const sw = document.querySelector('[data-unlock-switch]');
        if (sw) sw.textContent = m === 'pin' ? 'Use password instead' : 'Use PIN instead';
        const hint = document.querySelector('[data-unlock-hint]');
        if (hint) hint.textContent = m === 'pin' ? 'Enter your PIN to continue.' : 'Enter your password to continue.';
        focusField();
    }
    function focusField() {
        setTimeout(() => {
            if (mode === 'pin') document.querySelector('[data-unlock-mode="pin"] [data-pin-boxes]')?.pinFocus?.();
            else document.getElementById('idle-lock-password')?.focus();
        }, 50);
    }
    function showError(msg) {
        errBox.querySelector('[data-text]').textContent = msg;
        errBox.classList.remove('hidden');
    }
    document.querySelector('[data-unlock-switch]')?.addEventListener('click', () => setMode(mode === 'pin' ? 'password' : 'pin'));

    form?.addEventListener('submit', function (e) {
        e.preventDefault();
        if (busy) return;
        const body = mode === 'pin'
            ? { pin: document.getElementById('idle-lock-pin')?.value || '' }
            : { password: document.getElementById('idle-lock-password').value };
        if (mode === 'pin' && !/^\d{6}$/.test(body.pin)) return showError('Type all 6 digits of your PIN.');
        if (mode === 'password' && !body.password) return showError('Type your password.');
        busy = true;
        const btn = document.getElementById('idle-lock-btn');
        btn.disabled = true; btn.textContent = 'Unlocking…';
        post(L.urls.unlock, body).then(r => r.json().catch(() => ({})).then(d => ({ status: r.status, d })))
            .then(({ status, d }) => {
                if (d.ok) return unlocked(d.redirect);
                if (d.logout || status === 401 || status === 419) { window.location.href = d.redirect || L.urls.login; return; }
                showError(d.message || 'Could not unlock. Please try again.');
                document.querySelector('[data-unlock-mode="pin"] [data-pin-boxes]')?.pinClear?.();
                const pw = document.getElementById('idle-lock-password'); if (pw) pw.value = '';
                focusField();
            })
            .catch(() => showError('No connection. Check the network and try again.'))
            .finally(() => { busy = false; btn.disabled = false; btn.textContent = 'Unlock'; });
    });

    function unlocked(redirect) {
        store.set(KEY_LOCK, 'open:' + Date.now());
        store.set(KEY_LAST, String(Date.now()));
        if (L.page) { window.location.href = redirect || '/'; return; }
        hide();
    }

    // ── Overlay ──────────────────────────────────────────────────────────
    function show() {
        if (!overlay) { window.location.href = L.urls.lock; return; }
        const wasLocked = locked;
        locked = true;
        overlay.classList.remove('hidden');
        overlay.classList.add('flex');
        // Everything behind the overlay can't be reached with Tab or a screen reader.
        Array.from(document.body.children).forEach(el => { if (el !== overlay && el.tagName !== 'SCRIPT') el.inert = true; });
        document.activeElement?.blur?.();
        if (!wasLocked) { errBox.classList.add('hidden'); setMode(L.hasPin ? 'pin' : 'password'); }
        if (window.Swal?.isVisible?.()) Swal.close();
    }
    function hide() {
        locked = false;
        if (!overlay) return;
        overlay.classList.add('hidden');
        overlay.classList.remove('flex');
        Array.from(document.body.children).forEach(el => { el.inert = false; });
        errBox.classList.add('hidden');
        document.querySelector('[data-unlock-mode="pin"] [data-pin-boxes]')?.pinClear?.();
        const pw = document.getElementById('idle-lock-password'); if (pw) pw.value = '';
    }

    // Lock this tab and tell the others and the server.
    function lockNow() {
        if (locked) return;
        store.set(KEY_LOCK, 'locked:' + Date.now());
        if (!overlay) {
            // No overlay here: lock on the server first (remembering this page), then open the lock page.
            locked = true;
            post(L.urls.engage, { return: window.location.href })
                .then(r => { if (r.status === 401 || r.status === 419) return goLogin(); show(); }, () => show());
            return;
        }
        show();
        post(L.urls.engage).then(r => { if (r.status === 401 || r.status === 419) goLogin(); }).catch(() => {});
    }

    // Another tab locked or unlocked.
    window.addEventListener('storage', e => {
        if (e.key !== KEY_LOCK || !e.newValue) return;
        if (e.newValue.startsWith('locked')) { L.page ? null : show(); }
        else if (L.page) { window.location.reload(); }   // the server sends us back where we were
        else { hide(); }
    });

    if (L.page) { focusField(); return; }

    // Any request refused because the session is locked (another tab, the server's own clock) → lock here too.
    if (window.fetch) {
        const _fetch = window.fetch;
        window.fetch = function () {
            return _fetch.apply(this, arguments).then(r => {
                if (r.status === 423) lockNow();
                return r;
            });
        };
    }
    if (window.jQuery) {
        jQuery(document).ajaxError((e, xhr) => { if (xhr.status === 423) lockNow(); });
    }

    // ── Shared idle clock ────────────────────────────────────────────────
    const lockMs = L.minutes * 60000;
    const last = () => parseInt(store.get(KEY_LAST) || '0', 10) || 0;

    function activity() {
        if (locked) return;
        const now = Date.now();
        if (now - lastWrite > 2000) { lastWrite = now; store.set(KEY_LAST, String(now)); }
        const lastPing = parseInt(store.get(KEY_PING) || '0', 10) || 0;
        if (now - lastPing >= L.pingMs) {
            store.set(KEY_PING, String(now));
            post(L.urls.ping).then(r => {
                if (r.status === 401 || r.status === 419) return goLogin();
                return r.json().then(d => { if (d.locked) lockNow(); });
            }).catch(() => {});
        }
    }
    ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'wheel', 'pointerdown'].forEach(ev =>
        window.addEventListener(ev, activity, { passive: true, capture: true }));

    function tick() {
        if (!locked && Date.now() - last() >= lockMs) lockNow();
    }

    // Opening a page is activity (the server counted it too).
    store.set(KEY_LAST, String(Date.now()));
    store.set(KEY_PING, String(Date.now()));
    if ((store.get(KEY_LOCK) || '').startsWith('locked')) store.set(KEY_LOCK, 'open:' + Date.now());

    setInterval(tick, 5000);
    // Coming back to the tab (or the laptop waking up): check at once.
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState !== 'visible') return;
        tick();
        if (!locked) {
            fetch(L.urls.status, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(r => { if (r.status === 401) return goLogin(); return r.json().then(d => { if (d.locked) lockNow(); }); })
                .catch(() => {});
        }
    });
})();
</script>
@endif
