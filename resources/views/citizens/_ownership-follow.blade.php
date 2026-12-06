{{--
    A citizen's Owner Status always follows their household (Households → Edit Household).
    While the citizen is in, or is being added to, a household whose ownership is set, the
    Owner Status / House owner fields are filled from it and locked. Heads of a NEW household
    choose it here; the household takes their answer.

    @param \App\Models\Household|null $followHousehold  household the citizen is already in (Edit)
--}}
@php
    $ofHh = $followHousehold ?? null;
    $ofInit = $ofHh && $ofHh->ownership
        ? ['ownership' => $ofHh->ownership, 'owner_name' => $ofHh->owner_name, 'formatted_id' => $ofHh->formatted_id]
        : null;
@endphp
<script>
(function () {
    const LOCK = ['pointer-events-none', 'bg-gray-100', 'dark:bg-gray-700'];

    window.ownershipFollow = function (h, isNewHead) {
        const sel  = document.querySelector('select[name="owner_status"]');
        const name = document.querySelector('input[name="house_owner_name"]');
        const note = document.getElementById('owner-follow-note');
        if (!sel || !name || !note) return;

        const locked = !!(h && (h.ownership === 'owned' || h.ownership === 'rented'));
        if (locked) {
            sel.value  = h.ownership === 'owned' ? '1' : '0';
            name.value = h.ownership === 'rented' ? (h.owner_name || '') : '';
            sel.dispatchEvent(new Event('change'));
        }
        LOCK.forEach(c => { sel.classList.toggle(c, locked); name.classList.toggle(c, locked); });
        sel.tabIndex  = locked ? -1 : 0;
        name.readOnly = locked;

        if (locked) {
            note.textContent = 'Follows household ' + (h.formatted_id || '') + ' (' + (h.ownership === 'owned' ? 'Owned' : 'Rented') + '). Change it on the Households page with Edit Household.';
        } else if (h && !isNewHead) {
            note.textContent = 'Household ' + (h.formatted_id || '') + ' has no ownership set yet. Set it on the Households page with Edit Household; this citizen will then follow it.';
        } else if (isNewHead) {
            note.textContent = 'The new household will use this answer.';
        } else {
            note.textContent = '';
        }
        note.classList.toggle('hidden', note.textContent === '');
    };

    const init = @json($ofInit);
    window.OWNERSHIP_CURRENT = init;
    if (init) document.addEventListener('DOMContentLoaded', () => window.ownershipFollow(init));
})();
</script>
