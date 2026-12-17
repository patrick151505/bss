@php
    // Email remembered on this device by a previous "Keep me logged in" login.
    $rememberedEmail = request()->cookie(\App\Http\Controllers\Auth\AuthenticatedSessionController::EMAIL_COOKIE);
    $rememberChecked = old('remember', ($rememberedEmail || ($hasDevice ?? false)) ? '1' : null);
    $pinDevice = $pinDevice ?? null;
@endphp
@extends('layouts.auth', ['title' => 'Login'])

@section('card')
    @if($pinDevice)
        {{-- ── Trusted device: PIN only ── --}}
        @php
            $pinUser  = $pinDevice->user;
            $initials = collect(preg_split('/\s+/', trim($pinUser->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
        @endphp
        <div class="flex flex-col items-center text-center mb-5">
            <div class="w-14 h-14 rounded-full bg-primary/10 text-primary flex items-center justify-center text-lg font-bold mb-3" aria-hidden="true">{{ $initials }}</div>
            <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-100">Welcome back, {{ $pinUser->name }}</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">Enter your 6-digit PIN for this device.</p>
        </div>

        @if(session('status'))
        <div class="mb-4 p-3 rounded-md bg-success/10 border border-success/30 text-sm text-success font-medium flex gap-2">
            <i class="mgc_check_circle_line text-lg shrink-0"></i><span>{{ session('status') }}</span>
        </div>
        @endif

        @if($errors->any())
        <div class="mb-4 p-3 rounded-md bg-danger/10 border border-danger/30 text-sm text-danger font-medium flex gap-2" role="alert">
            <i class="mgc_alert_line text-lg shrink-0"></i><span>{{ $errors->first() }}</span>
        </div>
        @endif

        <form method="POST" action="{{ route('login.pin') }}" id="pin-login-form">
            @csrf
            @include('auth._pin-boxes', ['name' => 'pin', 'id' => 'login-pin', 'label' => 'PIN', 'autofocus' => true, 'autosubmit' => true])

            <button type="submit" id="pin-login-btn" class="btn w-full text-white bg-primary py-3 text-base font-semibold mt-6">
                Log In
            </button>
        </form>

        <div class="flex items-center justify-between gap-3 mt-5 text-sm">
            <a href="{{ route('login', ['with' => 'password']) }}" class="text-primary hover:underline">Use password instead</a>
            <form method="POST" action="{{ route('login.device.forget') }}" id="forget-device-form">
                @csrf
                <button type="button" id="forget-device-btn" class="text-gray-500 dark:text-gray-400 hover:text-danger">Forget this device</button>
            </form>
        </div>
    @else
        <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-100">Welcome back</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-6">Log in to continue.</p>

        @if(session('status'))
        <div class="mb-4 p-3 rounded-md bg-success/10 border border-success/30 text-sm text-success font-medium flex gap-2">
            <i class="mgc_check_circle_line text-lg shrink-0"></i><span>{{ session('status') }}</span>
        </div>
        @endif

        @if($errors->any())
        <div class="mb-4 p-3 rounded-md bg-danger/10 border border-danger/30 text-sm text-danger font-medium flex gap-2" role="alert">
            <i class="mgc_alert_line text-lg shrink-0"></i><span>{{ $errors->first() }}</span>
        </div>
        @endif

        <form method="POST" action="{{ route('login') }}" id="login-form">
            @csrf

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-600 dark:text-gray-200 mb-2"
                       for="LoggingEmailAddress">Email Address</label>
                <div class="relative">
                    <i class="mgc_mail_line absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-lg pointer-events-none"></i>
                    {{-- text-base (16px) stops phones from zooming in on focus --}}
                    <input id="LoggingEmailAddress" class="form-input ps-10 py-2.5 text-base sm:text-sm" type="email"
                           placeholder="Enter your email" value="{{ old('email', $rememberedEmail) }}" name="email"
                           autocomplete="username" inputmode="email" autocapitalize="none" required @unless($rememberedEmail) autofocus @endunless>
                </div>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-600 dark:text-gray-200 mb-2"
                       for="loggingPassword">Password</label>
                <div class="relative">
                    <i class="mgc_lock_line absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-lg pointer-events-none"></i>
                    <input id="loggingPassword" class="form-input ps-10 pe-11 py-2.5 text-base sm:text-sm" type="password"
                           placeholder="Enter your password" name="password" autocomplete="current-password" required @if($rememberedEmail) autofocus @endif>
                    <button type="button" id="pw-toggle" aria-label="Show password"
                            class="absolute right-1 top-1/2 -translate-y-1/2 w-9 h-9 flex items-center justify-center text-gray-400 hover:text-primary">
                        <i class="mgc_eye_line text-lg" id="pw-toggle-icon"></i>
                    </button>
                </div>
            </div>

            <div class="mb-6">
                <label class="inline-flex items-center gap-2 py-1 cursor-pointer text-sm text-gray-600 dark:text-gray-300" for="checkbox-signin">
                    <input type="checkbox" class="form-checkbox rounded w-4 h-4" id="checkbox-signin" name="remember" value="1" @checked($rememberChecked)>
                    Keep me logged in
                </label>
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5 ms-6">Next time on this device, log in with a 6-digit PIN. Don't tick on shared computers.</p>
            </div>

            <button type="submit" id="login-btn" class="btn w-full text-white bg-primary py-3 text-base font-semibold">
                <span id="login-btn-text">Log In</span>
            </button>
        </form>

        @if($hasDevice ?? false)
        <p class="text-center text-sm mt-5">
            <a href="{{ route('login') }}" class="text-primary hover:underline">Use my PIN instead</a>
        </p>
        @endif
    @endif
@endsection

@push('auth-scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// Show / hide password
document.getElementById('pw-toggle')?.addEventListener('click', function () {
    const inp = document.getElementById('loggingPassword');
    const show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    document.getElementById('pw-toggle-icon').className = (show ? 'mgc_eye_close_line' : 'mgc_eye_line') + ' text-lg';
    this.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
});
// Prevent double taps while logging in on slow connections
document.getElementById('login-form')?.addEventListener('submit', function () {
    const btn = document.getElementById('login-btn');
    btn.disabled = true;
    btn.classList.add('opacity-75');
    document.getElementById('login-btn-text').textContent = 'Logging in…';
});
document.getElementById('pin-login-form')?.addEventListener('submit', function (e) {
    if (!/^\d{6}$/.test(document.getElementById('login-pin').value)) { e.preventDefault(); return; }
    const btn = document.getElementById('pin-login-btn');
    btn.disabled = true;
    btn.textContent = 'Logging in…';
});
// "Forget this device": confirm first
document.getElementById('forget-device-btn')?.addEventListener('click', function () {
    const form = document.getElementById('forget-device-form');
    if (!window.Swal) { form.submit(); return; }
    Swal.fire({
        title: 'Forget this device?',
        text: 'Its PIN stops working here. Next time you log in with your email and password.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, forget it',
        reverseButtons: true,
        didOpen: () => {
            document.querySelector('.swal2-confirm')?.style.setProperty('background-color', '#fa5c7c', 'important');
            document.querySelector('.swal2-cancel')?.style.setProperty('background-color', '#6c757d', 'important');
        },
    }).then(r => { if (r.isConfirmed) form.submit(); });
});
</script>
@endpush
