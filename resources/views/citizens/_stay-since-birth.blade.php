{{-- "Since birth" for Month / Year of Stay: fill it from the birthday and lock it while ticked. --}}
<script>
(function () {
    const box  = document.getElementById('stay-since-birth');
    const stay = document.getElementById('year-stay');
    const bday = document.querySelector('input[name="bday"]');
    if (!box || !stay || !bday) return;
    let typed = stay.value;
    function sync() {
        if (box.checked) {
            if (!stay.readOnly) typed = stay.value;
            stay.value = bday.value ? bday.value.slice(0, 7) : '';
            stay.readOnly = true;
            stay.classList.add('bg-gray-100', 'dark:bg-gray-700', 'pointer-events-none');
        } else {
            if (stay.readOnly) stay.value = typed;
            stay.readOnly = false;
            stay.classList.remove('bg-gray-100', 'dark:bg-gray-700', 'pointer-events-none');
        }
    }
    box.addEventListener('change', sync);
    bday.addEventListener('change', sync);
    bday.addEventListener('input', sync);
    sync();
})();
</script>
