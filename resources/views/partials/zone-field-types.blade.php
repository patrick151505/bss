{{--
    Blk / Lot / Phase follow the chosen zone (Settings → Zones): numbers only, or letters and
    numbers (Blk 4A, Lot 12-B). Zone <option>s carry data-types='{"blk":"number","lot":"text",...}';
    the inputs carry data-zone-field="blk|lot|phase". The zone select and its inputs are matched
    by the nearest [data-zone-scope], else the form, else the page. Include once per page.
--}}
<script>
window.ZoneFieldTypes = window.ZoneFieldTypes || (function () {
    const MAX_DIGITS = { blk: 4, lot: 4, phase: 2 };
    const MAX_TEXT   = { blk: 100, lot: 100, phase: 100 };   // may be a street or building name
    const EXAMPLE    = { blk: ['5', '4A'], lot: ['12', '12-B'], phase: ['2', '2B or Sampaguita St.'] };
    const LABEL      = { blk: 'Blk', lot: 'Lot', phase: 'Ph' };

    function scopeOf(el) {
        return el.closest('[data-zone-scope]') || el.form || document;
    }
    function zoneSelectIn(scope) {
        const opt = scope.querySelector('select option[data-types]');
        return opt ? opt.closest('select') : null;
    }
    function typesOf(select) {
        const opt = select && select.options[select.selectedIndex];
        try { return JSON.parse((opt && opt.dataset.types) || '{}'); } catch (e) { return {}; }
    }
    function setMode(input, text) {
        const f = input.dataset.zoneField;
        input.type = 'text';
        input.dataset.zoneMode = text ? 'text' : 'number';
        input.setAttribute('inputmode', text ? 'text' : 'numeric');
        input.maxLength = text ? (MAX_TEXT[f] || 20) : (MAX_DIGITS[f] || 4);
        input.removeAttribute('min');
        input.removeAttribute('max');
        if (!input.dataset.keepPlaceholder) input.placeholder = 'e.g. ' + (EXAMPLE[f] || ['1', '1A'])[text ? 1 : 0];
        input.title = text
            ? 'Starting with a number it shows as ' + (LABEL[f] || '') + ' ' + (EXAMPLE[f] || ['', '1A'])[1].split(' ')[0] + '; starting with a letter it shows as typed (e.g. a street)'
            : 'Numbers only';
    }
    function apply(select) {
        if (!select) return;
        const types = typesOf(select);
        scopeOf(select).querySelectorAll('[data-zone-field]').forEach(inp => setMode(inp, types[inp.dataset.zoneField] === 'text'));
    }
    function applyAll() {
        document.querySelectorAll('select').forEach(s => { if (s.querySelector('option[data-types]')) apply(s); });
    }

    document.addEventListener('change', e => {
        if (e.target.matches && e.target.matches('select') && e.target.querySelector('option[data-types]')) apply(e.target);
    });
    // Zone set by script (e.g. "use the household's address") without a change event: catch up on focus.
    document.addEventListener('focusin', e => {
        if (e.target.dataset && e.target.dataset.zoneField) apply(zoneSelectIn(scopeOf(e.target)));
    });
    document.addEventListener('input', e => {
        const t = e.target;
        if (!t.dataset || !t.dataset.zoneField) return;
        // Numbers only: digits. Letters allowed: kept as typed (may be a street), odd symbols dropped.
        let v = t.value;
        if (t.dataset.zoneMode !== 'text') v = v.replace(/\D/g, '');
        else v = v.replace(/[^\p{L}\p{N} .,'#&\/()-]/gu, '');
        if (v !== t.value) t.value = v;
    });
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', applyAll); else applyAll();

    return { apply, applyAll };
})();
</script>
