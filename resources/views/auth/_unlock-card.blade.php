{{--
    The unlock form, used by the lock overlay on every page and by the full lock page.
    Params: $lockUser, $lockHasPin. Handled by layouts/shared/idle-lock (fetch, no page reload).
--}}
@php
    $initials = collect(preg_split('/\s+/', trim((string) $lockUser->name)))->filter()->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp
<div class="flex flex-col items-center text-center mb-5">
    <div class="w-14 h-14 rounded-full bg-primary/10 text-primary flex items-center justify-center text-lg font-bold mb-3" aria-hidden="true">{{ $initials }}</div>
    <h2 id="idle-lock-title" class="text-lg font-semibold text-gray-800 dark:text-gray-100">
        <i class="mgc_lock_line me-1"></i>Screen locked
    </h2>
    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $lockUser->name }}, you were away for a while.</p>
    <p class="text-sm text-gray-500 dark:text-gray-400" data-unlock-hint>
        {{ $lockHasPin ? 'Enter your PIN to continue.' : 'Enter your password to continue.' }}
    </p>
</div>

<div id="idle-lock-error" class="hidden mb-4 p-3 rounded-md bg-danger/10 border border-danger/30 text-sm text-danger font-medium flex gap-2" role="alert">
    <i class="mgc_alert_line text-lg shrink-0"></i><span data-text></span>
</div>

<form id="idle-lock-form" autocomplete="off" novalidate>
    @if($lockHasPin)
    <div data-unlock-mode="pin">
        @include('auth._pin-boxes', ['name' => 'pin', 'id' => 'idle-lock-pin', 'label' => 'PIN', 'autosubmit' => true])
    </div>
    @endif
    <div data-unlock-mode="password" class="{{ $lockHasPin ? 'hidden' : '' }}">
        <label for="idle-lock-password" class="block text-sm font-medium text-gray-600 dark:text-gray-200 mb-2 text-left">Password</label>
        <div class="relative">
            <i class="mgc_lock_line absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-lg pointer-events-none"></i>
            <input type="password" id="idle-lock-password" class="form-input ps-10 py-2.5 text-base sm:text-sm" autocomplete="current-password" placeholder="Enter your password">
            {{-- Gives password managers the account name --}}
            <input type="text" name="username" value="{{ $lockUser->email }}" autocomplete="username" class="hidden" tabindex="-1" aria-hidden="true">
        </div>
    </div>

    <button type="submit" id="idle-lock-btn" class="btn w-full text-white bg-primary py-3 text-base font-semibold mt-5">Unlock</button>
</form>

<div class="flex items-center justify-between gap-3 mt-5 text-sm">
    @if($lockHasPin)
    <button type="button" class="text-primary hover:underline" data-unlock-switch>Use password instead</button>
    @else
    <span></span>
    @endif
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="text-gray-500 dark:text-gray-400 hover:text-danger"><i class="mgc_exit_line me-1"></i>Log out</button>
    </form>
</div>
