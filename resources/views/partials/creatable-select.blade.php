{{--
    Type-to-search picker with "Add" for a <select data-creatable data-create-url="...">
    (like Purpose on New Request). The <select> stays in the page, hidden, and keeps the
    chosen id, so the page's own code (select.value, selectedIndex, change events) works as
    before. Typing a name that is not in the list shows an  Add "…"  row: it is saved through
    data-create-url (POST {description}, returns {id, description}) and chosen.
    Optional: data-create-noun="relation" (used in messages). Include inside @push('inline-scripts').
--}}
<style>
    .cs-list .cs-opt.cs-active { background-color: rgb(114 124 245 / 0.12); }
</style>
<script>
(function () {
    if (window.CreatableSelect) return;

    const valueDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
    const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
    const norm = s => String(s || '').trim().replace(/\s+/g, ' ');

    function enhance(sel) {
        if (sel.dataset.csReady) return;
        sel.dataset.csReady = '1';

        const noun = sel.dataset.createNoun || 'item';
        const placeholderOpt = Array.from(sel.options).find(o => o.value === '');
        const placeholder = 'Search or type a ' + noun + '…';

        // ── Build the search box + list ──
        const wrap = document.createElement('div');
        wrap.className = 'relative';
        wrap.innerHTML =
            '<div class="relative">' +
                '<input type="text" autocomplete="off" maxlength="100" class="form-input w-full pr-9 cs-input" placeholder="' + esc(placeholder) + '">' +
                '<button type="button" tabindex="-1" class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600 cs-toggle">' +
                    '<i class="mgc_down_line cs-chevron"></i></button>' +
            '</div>' +
            '<div class="cs-list hidden absolute z-40 mt-1 w-full max-h-52 overflow-y-auto rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-lg"></div>' +
            '<p class="cs-hint hidden text-xs text-warning mt-1"></p>';
        sel.insertAdjacentElement('afterend', wrap);
        sel.classList.add('hidden');
        sel.tabIndex = -1;

        const input   = wrap.querySelector('.cs-input');
        const list    = wrap.querySelector('.cs-list');
        const chevron = wrap.querySelector('.cs-chevron');
        const hint    = wrap.querySelector('.cs-hint');

        // A required select that is hidden can't show the browser's message: check the box instead.
        if (sel.required) {
            sel.required = false;
            input.required = true;
        }

        let active = -1;   // highlighted row index
        let busy = false;

        const options = () => Array.from(sel.options).filter(o => o.value !== '');
        const selectedText = () => valueDesc.get.call(sel) !== '' && sel.selectedIndex >= 0
            ? sel.options[sel.selectedIndex].text.trim() : '';

        // Box shows the chosen option; called whenever the select changes, in any way.
        function sync() {
            input.value = selectedText();
            hint.classList.add('hidden');
            input.setCustomValidity('');
        }

        // Keep the box in step when page code sets select.value = '…'.
        Object.defineProperty(sel, 'value', {
            configurable: true,
            get() { return valueDesc.get.call(sel); },
            set(v) { valueDesc.set.call(sel, v); sync(); },
        });
        sel.addEventListener('change', sync);
        sel.form?.addEventListener('reset', () => setTimeout(sync));

        function rows() { return Array.from(list.querySelectorAll('[data-cs-row]')); }

        function render() {
            const q = norm(input.value).toLowerCase();
            const shown = q && q === selectedText().toLowerCase() ? options() : options().filter(o => !q || o.text.toLowerCase().includes(q));
            const exact = options().some(o => norm(o.text).toLowerCase() === q);

            let html = shown.map(o =>
                '<button type="button" data-cs-row data-id="' + esc(o.value) + '" class="cs-opt w-full text-left px-3 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-primary/10' +
                (o.value === sel.value ? ' font-semibold text-primary' : '') + '">' + esc(o.text.trim()) + '</button>').join('');
            if (q && !exact) {
                html += '<button type="button" data-cs-row data-add class="cs-opt w-full text-left px-3 py-2 text-sm text-primary hover:bg-primary/10 border-t border-gray-100 dark:border-gray-700">' +
                    '<i class="mgc_add_line"></i> Add "<span class="font-semibold">' + esc(norm(input.value)) + '</span>" as a new ' + esc(noun) + '</button>';
            }
            if (!html) {
                html = '<p class="px-3 py-2 text-sm text-gray-400">No ' + esc(noun) + ' found.</p>';
            }
            list.innerHTML = html;
            active = -1;
        }

        function open() {
            render();
            list.classList.remove('hidden');
            chevron.classList.replace('mgc_down_line', 'mgc_up_line');
        }
        function close() {
            list.classList.add('hidden');
            chevron.classList.replace('mgc_up_line', 'mgc_down_line');
        }

        function choose(id) {
            valueDesc.set.call(sel, id);
            sync();
            close();
            sel.dispatchEvent(new Event('change', { bubbles: true }));
        }

        function add() {
            const name = norm(input.value);
            if (!name || busy) return;
            // Already in the list (any capitals)? Just pick it.
            const same = options().find(o => norm(o.text).toLowerCase() === name.toLowerCase());
            if (same) { choose(same.value); return; }

            busy = true;
            input.disabled = true;
            fetch(sel.dataset.createUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify({ description: name }),
            })
            .then(r => r.json().then(d => ({ ok: r.ok, d })))
            .then(({ ok, d }) => {
                if (!ok || !d.id) throw new Error(d.errors?.description?.[0] || d.message || 'Could not add it.');
                // Same list on every picker of the page (e.g. two forms).
                document.querySelectorAll('select[data-creatable][data-create-url="' + CSS.escape(sel.dataset.createUrl) + '"]').forEach(s => {
                    if (!Array.from(s.options).some(o => o.value === String(d.id))) {
                        s.add(new Option(d.description, d.id));
                    }
                });
                choose(String(d.id));
                if (d.created && window.Swal) {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: '"' + d.description + '" added to the list', showConfirmButton: false, timer: 2200 });
                }
            })
            .catch(err => {
                hint.textContent = err.message;
                hint.classList.remove('hidden');
            })
            .finally(() => { busy = false; input.disabled = false; input.focus(); });
        }

        function pick(row) {
            if (!row) return;
            if (row.hasAttribute('data-add')) add(); else choose(row.dataset.id);
        }

        function highlight(i) {
            const r = rows();
            if (!r.length) return;
            active = (i + r.length) % r.length;
            r.forEach((el, n) => el.classList.toggle('cs-active', n === active));
            r[active].scrollIntoView({ block: 'nearest' });
        }

        // Text typed but nothing chosen from the list.
        function checkTyped() {
            const t = norm(input.value);
            if (!t) {
                if (sel.value) choose('');
                return;
            }
            if (t.toLowerCase() === selectedText().toLowerCase()) { input.value = selectedText(); return; }
            const same = options().find(o => norm(o.text).toLowerCase() === t.toLowerCase());
            if (same) { choose(same.value); return; }
            // Different text: the old choice no longer applies.
            if (sel.value) { valueDesc.set.call(sel, ''); sel.dispatchEvent(new Event('change', { bubbles: true })); input.value = t; }
            hint.textContent = '"' + t + '" is not in the list yet. Choose one, or click Add "' + t + '".';
            hint.classList.remove('hidden');
            input.setCustomValidity('Choose a ' + noun + ' from the list, or add "' + t + '".');
        }

        list.addEventListener('mousedown', e => e.preventDefault()); // keep focus in the box
        list.addEventListener('click', e => pick(e.target.closest('[data-cs-row]')));
        wrap.querySelector('.cs-toggle').addEventListener('click', () => {
            if (list.classList.contains('hidden')) { input.focus(); open(); } else close();
        });
        input.addEventListener('focus', () => { input.select(); open(); });
        input.addEventListener('input', () => { hint.classList.add('hidden'); input.setCustomValidity(''); open(); });
        input.addEventListener('blur', () => { setTimeout(() => { if (!busy) { close(); checkTyped(); } }, 120); });
        input.addEventListener('keydown', e => {
            if (e.key === 'ArrowDown') { e.preventDefault(); if (list.classList.contains('hidden')) open(); highlight(active + 1); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); highlight(active - 1); }
            else if (e.key === 'Enter') {
                e.preventDefault();
                const r = rows();
                if (active >= 0) { pick(r[active]); return; }
                const t = norm(input.value).toLowerCase();
                const same = options().find(o => norm(o.text).toLowerCase() === t);
                if (same) choose(same.value);
                else if (t) add();
            }
            else if (e.key === 'Escape') { close(); }
        });

        sync();
    }

    window.CreatableSelect = { enhance };
    document.querySelectorAll('select[data-creatable]').forEach(enhance);
})();
</script>
