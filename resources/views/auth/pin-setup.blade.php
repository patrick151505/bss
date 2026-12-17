@extends('layouts.auth', ['title' => 'Choose a PIN'])

@section('card')
    <div class="flex flex-col items-center text-center mb-5">
        <div class="w-14 h-14 rounded-full bg-primary/10 flex items-center justify-center mb-3" aria-hidden="true">
            <i class="mgc_safe_lock_line text-primary text-2xl"></i>
        </div>
        <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-100">Choose a PIN for this device</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Next time on this device, log in with this 6-digit PIN instead of your password.
            It also unlocks the screen after you've been away. It works only on this device,
            for {{ (int) config('security.device.days', 30) }} days.
        </p>
        @if($replacing)
        <p class="text-xs text-warning mt-2">This replaces the PIN this device already has.</p>
        @endif
    </div>

    @if($errors->any())
    <div class="mb-4 p-3 rounded-md bg-danger/10 border border-danger/30 text-sm text-danger font-medium flex gap-2" role="alert">
        <i class="mgc_alert_line text-lg shrink-0"></i><span>{{ $errors->first() }}</span>
    </div>
    @endif

    <form method="POST" action="{{ route('login.pin-setup.store') }}" id="pin-setup-form">
        @csrf
        <p class="text-sm font-medium text-gray-600 dark:text-gray-200 mb-2 text-center" aria-hidden="true">New PIN</p>
        @include('auth._pin-boxes', ['name' => 'pin', 'id' => 'setup-pin', 'label' => 'New PIN', 'autofocus' => true])

        <p class="text-sm font-medium text-gray-600 dark:text-gray-200 mb-2 mt-5 text-center" aria-hidden="true">Type it again</p>
        @include('auth._pin-boxes', ['name' => 'pin_confirmation', 'id' => 'setup-pin-confirm', 'label' => 'Confirm PIN'])

        <p id="pin-setup-hint" class="text-xs text-gray-400 dark:text-gray-500 mt-3 text-center" aria-live="polite">
            Avoid easy PINs like 111111 or 123456.
        </p>

        <button type="submit" class="btn w-full text-white bg-primary py-3 text-base font-semibold mt-5">Save PIN</button>
    </form>

    <form method="POST" action="{{ route('login.pin-setup.skip') }}" class="mt-3">
        @csrf
        <button type="submit" class="btn w-full bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white py-2.5">Skip for now</button>
    </form>
@endsection

@push('auth-scripts')
<script>
// Check on this side first so the PIN isn't sent when it can't be accepted (the server checks again).
document.getElementById('pin-setup-form').addEventListener('submit', function (e) {
    const pin  = document.getElementById('setup-pin').value;
    const pin2 = document.getElementById('setup-pin-confirm').value;
    const hint = document.getElementById('pin-setup-hint');
    let msg = '';
    if (!/^\d{6}$/.test(pin)) msg = 'Type all 6 digits of the PIN.';
    else if (pin2 !== pin) msg = 'The two PINs do not match.';
    if (msg) {
        e.preventDefault();
        hint.textContent = msg;
        hint.classList.add('text-danger');
    }
});
</script>
@endpush
