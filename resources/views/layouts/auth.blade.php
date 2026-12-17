{{--
    Shell for the login-style screens (Login, Choose a PIN, Locked): barangay logo and
    name on top, one card in the middle. Sections: card. Stack: auth-scripts.
--}}
@php
    $setting  = \App\Models\Setting::instance();
    $brgyLogo = $setting->logo && \Illuminate\Support\Facades\Storage::exists($setting->logo)
        ? asset(str_replace('public/', 'storage/', $setting->logo))
        : null;
    $brgyName = $setting->barangay_name;
    $place    = collect([$setting->municipality, $setting->province])->filter()->implode(', ');
@endphp
<!DOCTYPE html>
<html lang="en" data-mode="dark">

<head>
    @include('layouts.shared/title-meta', ['title' => $title ?? 'Login'])

    @include('layouts.shared/head-css')
</head>

<body>

@include('layouts.shared/top-loader')

<div class="min-h-screen w-full bg-gradient-to-br from-rose-100 to-teal-100 dark:from-gray-700 dark:via-gray-900 dark:to-black
            flex flex-col justify-center items-center px-4 py-8 sm:py-12">

    <div class="w-full max-w-sm sm:max-w-md">

        @unless($hideLogo ?? false)
        {{-- Barangay logo + name --}}
        <div class="flex flex-col items-center text-center mb-6">
            @if($brgyLogo)
                <img src="{{ $brgyLogo }}" alt="{{ $brgyName ?: 'Barangay' }} logo"
                     class="w-24 h-24 sm:w-28 sm:h-28 rounded-full object-cover bg-white shadow-lg ring-4 ring-white/80 dark:ring-gray-700">
            @else
                <img class="block dark:hidden" style="height:3.5rem;" src="{{ asset('images/logo-dark.png') }}" alt="Logo">
                <img class="hidden dark:block" style="height:3.5rem;" src="{{ asset('images/logo-light.png') }}" alt="Logo">
            @endif

            @if($brgyName)
            <h1 class="mt-4 text-xl sm:text-2xl font-bold text-gray-800 dark:text-gray-100 leading-tight">{{ $brgyName }}</h1>
            @endif
            @if($place)
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $place }}</p>
            @endif
        </div>
        @endunless

        <div class="card overflow-hidden rounded-2xl shadow-xl">
            <div class="p-6 sm:p-8">
                @yield('card')
            </div>
        </div>

        <p class="text-center text-xs text-gray-500 dark:text-gray-400 mt-6">
            &copy; {{ date('Y') }} {{ $brgyName ?: 'Barangay' }}
        </p>
    </div>

</div>

@stack('auth-scripts')

</body>

</html>
