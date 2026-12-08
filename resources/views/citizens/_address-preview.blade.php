{{--
    Live "Full address" on Add / Edit Citizen: the same format as the citizen profile —
    the resident's own address for the zone type, the zone, then the barangay, municipality
    and province from Settings. Blk / Lot / Phase starting with a number get their label
    (Blk 4A, Lot 12-B, Ph 2); starting with a letter they are shown as typed (a street).
--}}
@php $locality = \App\Models\Setting::instance()->locality(); @endphp
<div class="lg:col-span-3 md:col-span-2 p-3 rounded-lg bg-primary/5 border border-primary/20">
    <p class="text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1">
        <i class="mgc_location_line text-primary"></i> Full address
    </p>
    <p id="full-address-preview" class="text-sm font-medium text-gray-800 dark:text-gray-100" data-locality="{{ $locality }}">—</p>
    @if($locality === '')
        <p class="text-xs text-warning mt-1">
            <i class="mgc_alert_line"></i> The barangay, municipality and province are not set yet.
            @can('settings.edit')<a href="{{ route('settings.index') }}" class="underline" target="_blank">Set them in Settings</a>.@endcan
        </p>
    @endif
</div>
<script>
(function () {
    const out = document.getElementById('full-address-preview');
    const form = out.closest('form') || document;
    const zone = document.getElementById('address-select');
    if (!zone) return;
    const val = n => ((form.querySelector('[name="' + n + '"]') || {}).value || '').trim();
    const part = (v, label) => /^\d/.test(v) ? label + ' ' + v : v;   // number first: labelled; letter first: as typed

    function render() {
        const opt = zone.options[zone.selectedIndex];
        const subd = opt && opt.value ? parseInt(opt.dataset.subd || 0, 10) : null;
        const parts = [];
        if (subd === 1) {
            parts.push(part(val('blk'), 'Blk'), part(val('lot'), 'Lot'), part(val('phase'), 'Ph'), val('street'));
        } else if (subd === 2) {
            parts.push(val('complete_address'));
        } else if (subd === 0) {
            parts.push(val('no'), val('street'));
        } else {
            parts.push(val('complete_address'));
        }
        if (opt && opt.value) parts.push(opt.text.trim());
        parts.push(out.dataset.locality || '');
        const text = parts.map(s => (s || '').trim()).filter(Boolean).join(', ');
        out.textContent = text || '—';
    }

    ['input', 'change'].forEach(ev => form.addEventListener(ev, e => {
        if (e.target === zone || ['blk', 'lot', 'phase', 'street', 'no', 'complete_address'].includes(e.target.name)) render();
    }));
    render();
    // Values filled in by script (e.g. "use the household address") arrive without events: catch up shortly after.
    zone.addEventListener('change', () => setTimeout(render, 200));
    window.renderFullAddressPreview = render;
})();
</script>
