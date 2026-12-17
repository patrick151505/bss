{{--
    Six one-digit boxes for a PIN, filling one hidden input.
    Params: $name (hidden input name), $id (prefix for ids), $label (read by screen readers),
            $autofocus (bool), $autosubmit (submit the form when all 6 are typed).
    Numeric keyboard on phones, paste of the whole PIN into any box, Backspace / arrows move
    between boxes, Enter submits. Fits a 320px-wide phone.
--}}
@php
    $id = $id ?? $name;
@endphp
<div class="pin-boxes" data-pin-boxes data-target="{{ $id }}" @if($autosubmit ?? false) data-autosubmit @endif
     role="group" aria-labelledby="{{ $id }}-label">
    <span id="{{ $id }}-label" class="sr-only">{{ $label ?? 'PIN' }}</span>
    <input type="hidden" name="{{ $name }}" id="{{ $id }}">
    <div class="flex justify-center gap-2">
        @for($i = 1; $i <= 6; $i++)
        <input type="password" inputmode="numeric" pattern="[0-9]*" maxlength="1" autocomplete="off"
               aria-label="{{ $label ?? 'PIN' }}, digit {{ $i }} of 6"
               class="form-input text-center text-xl font-bold p-0 flex-1"
               style="max-width:3rem; min-width:0; height:3.25rem;"
               data-pin-digit @if($i === 1 && ($autofocus ?? false)) autofocus @endif>
        @endfor
    </div>
</div>

@once
<script>
// PIN boxes: one digit each, kept in the hidden input named by data-target.
(function () {
    function setup(group) {
        const boxes  = Array.from(group.querySelectorAll('[data-pin-digit]'));
        const hidden = document.getElementById(group.dataset.target);
        const form   = group.closest('form');
        const sync = () => {
            hidden.value = boxes.map(b => b.value).join('');
            if (group.hasAttribute('data-autosubmit') && /^\d{6}$/.test(hidden.value) && form) {
                form.requestSubmit ? form.requestSubmit() : form.submit();
            }
        };
        const fill = (from, digits) => {
            digits.split('').forEach((d, k) => { if (boxes[from + k]) boxes[from + k].value = d; });
            const next = boxes[Math.min(from + digits.length, 5)];
            next.focus();
            sync();
        };
        boxes.forEach((box, i) => {
            box.addEventListener('input', () => {
                const digits = box.value.replace(/\D/g, '');
                box.value = '';
                if (digits) fill(i, digits.slice(0, 6 - i)); else sync();
            });
            box.addEventListener('keydown', e => {
                if (e.key === 'Backspace' && !box.value && i > 0) { boxes[i - 1].value = ''; boxes[i - 1].focus(); sync(); e.preventDefault(); }
                else if (e.key === 'ArrowLeft' && i > 0) { boxes[i - 1].focus(); e.preventDefault(); }
                else if (e.key === 'ArrowRight' && i < 5) { boxes[i + 1].focus(); e.preventDefault(); }
            });
            box.addEventListener('paste', e => {
                const digits = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
                if (!digits) return;
                e.preventDefault();
                boxes.forEach(b => b.value = '');
                fill(0, digits);
            });
            box.addEventListener('focus', () => box.select());
        });
        group.pinClear = () => { boxes.forEach(b => b.value = ''); hidden.value = ''; boxes[0].focus(); };
        group.pinFocus = () => boxes[boxes.findIndex(b => !b.value) === -1 ? 5 : boxes.findIndex(b => !b.value)].focus();
    }
    window.setupPinBoxes = root => (root || document).querySelectorAll('[data-pin-boxes]').forEach(g => { if (!g.pinClear) setup(g); });
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => window.setupPinBoxes());
    else window.setupPinBoxes();
})();
</script>
@endonce
