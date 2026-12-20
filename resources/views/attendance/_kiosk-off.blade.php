{{-- Shown while Settings → Kiosks → "Show Time In / Time Out" is off (the default). --}}
@unless(\App\Models\Setting::instance()->kiosk_attendance)
<div class="mb-4 p-4 rounded-lg bg-warning/10 border border-warning/30 flex gap-3">
    <i class="mgc_eye_close_line text-warning text-xl mt-0.5 shrink-0"></i>
    <p class="text-sm text-gray-700 dark:text-gray-200">
        <b>Time In / Time Out is hidden on the kiosk.</b> Nobody can time in until it is turned on in
        @if(auth()->user()->hasRole('Super Admin'))
        <a href="{{ route('settings.kiosks') }}" class="text-primary font-medium hover:underline">Settings → Kiosks → Show "Time In / Time Out"</a>.
        @else
        Settings → Kiosks (ask a Super Admin).
        @endif
    </p>
</div>
@endunless
