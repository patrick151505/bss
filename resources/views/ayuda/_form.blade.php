{{--
    Ayuda wizard, shared by create and edit. Expects $ayuda, $zones, $tags, $hasList, $inventory, $hasClaims.
    Every step is part of the one <form>, so nothing is lost moving back and forth; the server
    checks everything again on save and the wizard opens the step holding the first error.
--}}
@php
    $A     = $ayuda;
    $lbl   = 'block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1';
    $rules = \App\Support\AyudaRules::normalize(old('rules', $A->rules ?? []));
    $unit  = old('unit', $A->unit);
    $type  = old('aid_type', $A->aid_type ?: 'cash');
    $box   = 'flex items-center gap-2 px-3 py-2 rounded-lg border border-gray-200 dark:border-gray-700 cursor-pointer text-sm text-gray-700 dark:text-gray-200';
    $itemRows = old('items', $A->exists ? $A->items->map(fn($i) => ['item_id' => $i->item_id, 'quantity' => $i->quantity])->all() : []);
    if (!$itemRows) $itemRows = [['item_id' => '', 'quantity' => '']];
    $inventoryJson = $inventory->map(fn($i) => ['id' => $i->id, 'name' => $i->name, 'unit' => $i->unit, 'stock' => (int) $i->stock, 'category' => $i->category?->name ?? 'Other'])->values();
    $byCategory = $inventory->groupBy(fn($i) => $i->category?->name ?? 'Other')->sortKeys();

    $steps = [
        ['key' => 'given',   'label' => 'What’s given',  'sub' => 'Cash or goods',          'icon' => 'mgc_gift_line'],
        ['key' => 'receive', 'label' => 'Who receives',  'sub' => 'Citizen, family, household', 'icon' => 'mgc_user_3_line'],
        ['key' => 'rules',   'label' => 'Who qualifies', 'sub' => 'Rules',                  'icon' => 'mgc_filter_line'],
        ['key' => 'review',  'label' => 'Review',        'sub' => 'Check and save',         'icon' => 'mgc_file_check_line'],
    ];
    $errorStep = fn(string $f) => match (true) {
        str_starts_with($f, 'rules') => 'rules',
        in_array($f, ['unit', 'claim_by'], true) => 'receive',
        default => 'given',
    };
    $firstErrorStep = $errors->any() ? $errorStep($errors->keys()[0]) : null;
@endphp

@if($errors->any())
<div class="mb-4 p-4 rounded-lg bg-danger/10 border border-danger/30">
    <ul class="text-sm text-danger list-disc pl-4 space-y-1">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</div>
@endif

{{-- ── Stepper ── --}}
<div class="card mb-6">
    <ol class="flex items-center gap-1.5 md:gap-2 p-3 md:p-4" id="wizard-steps">
        @foreach($steps as $i => $s)
        <li class="flex items-center gap-1.5 md:gap-2 {{ $loop->last ? '' : 'flex-1' }} min-w-0">
            <button type="button" data-goto="{{ $s['key'] }}" class="wizard-tab flex items-center gap-3 text-left rounded-lg px-1.5 py-1 disabled:cursor-not-allowed" disabled>
                <span class="wizard-dot w-8 h-8 md:w-10 md:h-10 rounded-full flex items-center justify-center shrink-0 text-base font-semibold border-2 transition">
                    <span class="wizard-num">{{ $i + 1 }}</span>
                    <i class="wizard-check mgc_check_line hidden"></i>
                </span>
                <span class="hidden lg:block whitespace-nowrap">
                    <span class="wizard-label block text-sm font-semibold">{{ $s['label'] }}</span>
                    <span class="block text-xs text-gray-400">{{ $s['sub'] }}</span>
                </span>
            </button>
            @unless($loop->last)
            <span class="wizard-line flex-1 h-0.5 min-w-[8px] rounded-full bg-gray-200 dark:bg-gray-700 transition"></span>
            @endunless
        </li>
        @endforeach
    </ol>
</div>

<div id="wizard-error" class="hidden mb-4 p-4 rounded-lg bg-danger/10 border border-danger/30 flex gap-3" role="alert">
    <i class="mgc_alert_line text-danger text-xl mt-0.5 shrink-0"></i>
    <ul id="wizard-error-list" class="text-sm text-danger font-medium space-y-0.5"></ul>
</div>

{{-- ══ Step 1: what's given ══ --}}
<div class="wizard-step hidden" data-step="given">
    <div class="grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="card">
                <div class="card-header"><h4 class="card-title">Ayuda</h4></div>
                <div class="p-6 grid sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="{{ $lbl }}">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="f-name" value="{{ old('name', $A->name) }}" maxlength="255" class="form-input w-full" placeholder="e.g. Christmas relief packs 2026, Senior cash gift">
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Distribution date</label>
                        <input type="date" name="distribution_date" value="{{ old('distribution_date', $A->distribution_date?->toDateString()) }}" class="form-input w-full">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="{{ $lbl }}">Notes</label>
                        <textarea name="description" rows="2" class="form-input w-full" placeholder="Source of funds, venue, reminders…">{{ old('description', $A->description) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">What each recipient gets</h4>
                    @if($hasClaims)
                    <p class="text-xs text-warning mt-1">People have already claimed, so this can’t be changed (the stock has moved).</p>
                    @endif
                </div>
                <div class="p-6 space-y-5">
                    @if($hasClaims)
                    {{-- Locked: send the current values back unchanged. --}}
                    <input type="hidden" name="aid_type" value="{{ $A->aid_type }}">
                    <input type="hidden" name="amount" value="{{ $A->amount }}">
                    @foreach($A->items as $i => $it)
                    <input type="hidden" name="items[{{ $i }}][item_id]" value="{{ $it->item_id }}">
                    <input type="hidden" name="items[{{ $i }}][quantity]" value="{{ $it->quantity }}">
                    @endforeach
                    <p class="text-sm text-gray-800 dark:text-gray-100">{{ \App\Models\Ayuda::AID_TYPES[$A->aid_type] ?? '' }}: <b>{{ $A->givenLabel() }}</b></p>
                    @else
                    <div class="grid sm:grid-cols-3 gap-2">
                        @foreach([
                            'cash'  => ['Cash',         'mgc_coin_line',  'A fixed amount each.'],
                            'goods' => ['Goods',        'mgc_box_3_line', 'Items from Inventory; stock goes down per claim.'],
                            'both'  => ['Cash + goods', 'mgc_gift_line',  'Both, released together.'],
                        ] as $k => [$label, $icon, $hint])
                        <label class="flex gap-3 p-3 rounded-lg border border-gray-200 dark:border-gray-700 cursor-pointer">
                            <input type="radio" name="aid_type" value="{{ $k }}" class="type-radio form-radio text-primary mt-0.5" @checked($type === $k)>
                            <span>
                                <span class="flex items-center gap-1.5 text-sm font-medium text-gray-800 dark:text-gray-100"><i class="{{ $icon }} text-primary"></i>{{ $label }}</span>
                                <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $hint }}</span>
                            </span>
                        </label>
                        @endforeach
                    </div>

                    <div id="cash-box" class="{{ in_array($type, ['cash', 'both'], true) ? '' : 'hidden' }}">
                        <label class="{{ $lbl }}">Cash per recipient <span class="text-danger">*</span></label>
                        <div class="relative max-w-xs">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">₱</span>
                            <input type="number" name="amount" id="f-amount" value="{{ old('amount', $A->amount !== null ? (float) $A->amount : '') }}" min="0" step="0.01" class="form-input ps-7 w-full" placeholder="0.00">
                        </div>
                    </div>

                    <div id="goods-box" class="{{ in_array($type, ['goods', 'both'], true) ? '' : 'hidden' }}">
                        <div class="flex justify-between items-center mb-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Goods per recipient <span class="text-danger">*</span></label>
                            <button type="button" onclick="addItemRow()" class="btn btn-sm bg-primary/25 text-primary hover:bg-primary hover:text-white"><i class="mgc_add_line me-1"></i>Add item</button>
                        </div>
                        @if($inventory->isEmpty())
                        <div class="p-4 rounded-lg bg-warning/10 border border-warning/30 text-sm text-warning">
                            No active items in Inventory yet. Register the goods first (e.g. Rice, Canned goods)
                            @can('inventory_items.create')in <a href="{{ route('inventory.items.create') }}" target="_blank" class="underline font-medium">Inventory → Items</a>@endcan, then come back.
                        </div>
                        @endif
                        <div id="item-rows" class="space-y-2">
                            @foreach($itemRows as $i => $row)
                            @include('ayuda._item-row', ['i' => $i, 'row' => $row])
                            @endforeach
                        </div>
                        <p class="text-xs text-gray-400 mt-2">Only items registered in Inventory can be given. Stock is taken out each time someone claims, and put back if a claim is undone.
                            @can('inventory_items.create')Not listed? <a href="{{ route('inventory.items.create') }}" target="_blank" class="text-primary hover:underline">Add it in Inventory</a> and reload this page.@endcan</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>
        <div>
            <div class="card p-5 text-sm text-gray-600 dark:text-gray-300 space-y-2">
                <p class="font-medium text-gray-800 dark:text-gray-100"><i class="mgc_information_line text-primary me-1"></i>How it works</p>
                <p>1. Say what each recipient gets.</p>
                <p>2. Choose if it is per citizen, per family or per household.</p>
                <p>3. Set the rules for who qualifies. A list is made from them.</p>
                <p>4. Start the distribution and scan Barangay IDs to release.</p>
            </div>
        </div>
    </div>
</div>

{{-- ══ Step 2: who receives ══ --}}
<div class="wizard-step hidden" data-step="receive">
    <div class="card">
        <div class="card-header"><h4 class="card-title">Who receives</h4></div>
        <div class="p-6 space-y-5">
            <div class="grid sm:grid-cols-3 gap-2">
                @foreach([
                    'citizen'   => ['Per citizen',   'mgc_user_3_line',  'Each qualifying person gets one.'],
                    'family'    => ['Per family',    'mgc_group_line',   'One per family with a qualifying member.'],
                    'household' => ['Per household', 'mgc_home_4_line',  'One per household with a qualifying member.'],
                ] as $k => [$label, $icon, $hint])
                <label class="flex gap-3 p-4 rounded-lg border border-gray-200 dark:border-gray-700 cursor-pointer">
                    <input type="radio" name="unit" value="{{ $k }}" class="unit-radio form-radio text-primary mt-0.5" @checked($unit === $k) @disabled($hasList && $A->unit !== $k)>
                    <span>
                        <span class="flex items-center gap-1.5 text-sm font-medium text-gray-800 dark:text-gray-100"><i class="{{ $icon }} text-primary"></i>{{ $label }}</span>
                        <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $hint }}</span>
                    </span>
                </label>
                @endforeach
            </div>
            @if($hasList)
            <p class="text-xs text-gray-500 dark:text-gray-400">The list is already made. To change this, clear the unclaimed list on the ayuda page first.</p>
            @endif

            <div id="claim-by-box" class="{{ $unit === 'citizen' ? 'hidden' : '' }}">
                <label class="{{ $lbl }}">Who can claim for a family / household?</label>
                <div class="grid sm:grid-cols-2 gap-2">
                    @foreach([
                        'any'  => ['Any member can claim for the head', 'Scanning any member’s ID releases it for the whole family / household. The person who received it is recorded.'],
                        'head' => ['Only the head can claim', 'Other members are told to bring the head.'],
                    ] as $k => [$label, $hint])
                    <label class="flex gap-3 p-3 rounded-lg border border-gray-200 dark:border-gray-700 cursor-pointer">
                        <input type="radio" name="claim_by" value="{{ $k }}" class="form-radio text-primary mt-0.5" @checked(old('claim_by', $A->claim_by) === $k)>
                        <span>
                            <span class="block text-sm font-medium text-gray-800 dark:text-gray-100">{{ $label }}</span>
                            <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $hint }}</span>
                        </span>
                    </label>
                    @endforeach
                </div>
                <p class="text-xs text-gray-400 mt-1">Either way, each family / household can claim only once.</p>
            </div>
        </div>
    </div>
</div>

{{-- ══ Step 3: who qualifies ══ --}}
<div class="wizard-step hidden" data-step="rules">
    <div class="grid lg:grid-cols-3 gap-6">
        <div class="card lg:col-span-2">
            <div class="card-header">
                <h4 class="card-title">Who qualifies</h4>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Tick nothing to include all residents. <span class="unit-group-hint {{ $unit === 'citizen' ? 'hidden' : '' }}">A family / household qualifies when any member does.</span></p>
            </div>
            <div class="p-6 space-y-5">
                <div>
                    <label class="{{ $lbl }}">Categories</label>
                    <div class="flex flex-wrap gap-2">
                        @foreach(\App\Support\AyudaRules::CATEGORIES as $k => $label)
                        <label class="{{ $box }}">
                            <input type="checkbox" name="rules[categories][]" value="{{ $k }}" class="rule form-checkbox rounded text-primary" @checked(in_array($k, $rules['categories'], true))>
                            {{ $label }}
                        </label>
                        @endforeach
                    </div>
                </div>
                @if($tags->isNotEmpty())
                <div>
                    <label class="{{ $lbl }}">Tags</label>
                    <div class="flex flex-wrap gap-2">
                        @foreach($tags as $t)
                        <label class="{{ $box }}">
                            <input type="checkbox" name="rules[tags][]" value="{{ $t->id }}" class="rule form-checkbox rounded text-primary" @checked(in_array($t->id, $rules['tags'], true))>
                            @if($t->color)<span class="w-2 h-2 rounded-full inline-block" style="background: {{ $t->color }}"></span>@endif
                            {{ $t->name }}
                        </label>
                        @endforeach
                    </div>
                </div>
                @endif
                <div>
                    <label class="{{ $lbl }}">When more than one is ticked</label>
                    <div class="grid sm:grid-cols-2 gap-2">
                        <label class="{{ $box }}">
                            <input type="radio" name="rules[match]" value="any" class="rule form-radio text-primary" @checked($rules['match'] === 'any')>
                            <span><b>Any</b> of them <span class="text-xs text-gray-500 dark:text-gray-400">(e.g. senior <i>or</i> PWD)</span></span>
                        </label>
                        <label class="{{ $box }}">
                            <input type="radio" name="rules[match]" value="all" class="rule form-radio text-primary" @checked($rules['match'] === 'all')>
                            <span><b>All</b> of them <span class="text-xs text-gray-500 dark:text-gray-400">(e.g. senior <i>and</i> PWD)</span></span>
                        </label>
                    </div>
                </div>
                <div>
                    <div class="flex justify-between items-center mb-1">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Zones</label>
                        <span class="text-xs text-gray-400">None ticked = every zone</span>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @foreach($zones as $z)
                        <label class="{{ $box }}">
                            <input type="checkbox" name="rules[zones][]" value="{{ $z->id }}" class="rule form-checkbox rounded text-primary" @checked(in_array($z->id, $rules['zones'], true))>
                            {{ $z->description }}
                        </label>
                        @endforeach
                    </div>
                </div>
                <div class="grid sm:grid-cols-3 gap-4">
                    <div>
                        <label class="{{ $lbl }}">Age from</label>
                        <input type="number" name="rules[age_min]" value="{{ $rules['age_min'] }}" min="0" max="130" class="rule form-input w-full" placeholder="Any">
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Age to</label>
                        <input type="number" name="rules[age_max]" value="{{ $rules['age_max'] }}" min="0" max="130" class="rule form-input w-full" placeholder="Any">
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Sex</label>
                        <select name="rules[sex]" class="rule form-select w-full">
                            <option value="">Any</option>
                            <option value="1" @selected($rules['sex'] === 1)>Male</option>
                            <option value="2" @selected($rules['sex'] === 2)>Female</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        <div>
            <div class="card lg:sticky lg:top-20">
                <div class="card-header"><h4 class="card-title">Qualify now</h4></div>
                <div class="p-5">
                    <p class="text-3xl font-bold text-primary pv-total">…</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400 pv-label">counting…</p>
                    <div class="pv-zones mt-4 space-y-1 text-sm max-h-72 overflow-y-auto"></div>
                    <p class="text-xs text-gray-400 mt-3">Only active residents are counted.</p>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ══ Step 4: review ══ --}}
<div class="wizard-step hidden" data-step="review">
    <div class="grid lg:grid-cols-3 gap-6">
        <div class="card lg:col-span-2">
            <div class="card-header"><h4 class="card-title">Review</h4></div>
            <div class="p-6 divide-y divide-gray-100 dark:divide-gray-700 text-sm" id="review-box"></div>
        </div>
        <div class="space-y-6">
            <div class="card">
                <div class="card-header"><h4 class="card-title">Qualify now</h4></div>
                <div class="p-5">
                    <p class="text-3xl font-bold text-primary pv-total">…</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400 pv-label"></p>
                    <div class="pv-zones mt-4 space-y-1 text-sm max-h-60 overflow-y-auto"></div>
                </div>
            </div>
            <div class="card" id="need-card">
                <div class="card-header"><h4 class="card-title">Stock needed</h4></div>
                <div class="p-5 space-y-2 text-sm" id="need-box"></div>
            </div>
        </div>
    </div>
</div>

{{-- ── Buttons ── --}}
<div class="flex flex-wrap justify-between items-center gap-3 mt-6">
    <div class="flex gap-2">
        <button type="button" id="wizard-back" onclick="wizardGo(-1)" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white hidden"><i class="mgc_arrow_left_line me-1"></i>Back</button>
        <a href="{{ $A->exists ? route('ayuda.show', $A) : route('ayuda.index') }}" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white">Cancel</a>
    </div>
    <div class="flex items-center gap-2">
        <span id="wizard-count" class="text-xs text-gray-400 me-1"></span>
        <button type="button" id="wizard-next" onclick="wizardGo(1)" class="btn bg-primary text-white">Next<i class="mgc_arrow_right_line ms-1"></i></button>
        <button type="submit" id="wizard-save" class="btn bg-primary text-white hidden"><i class="mgc_check_line me-1"></i>{{ $A->exists ? 'Save changes' : 'Save & make the list' }}</button>
    </div>
</div>

<template id="item-row-tpl">@include('ayuda._item-row', ['i' => '__I__', 'row' => ['item_id' => '', 'quantity' => '']])</template>

@push('inline-scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form   = document.querySelector('form[data-ayuda-form]');
    const STEPS  = @json(array_column($steps, 'key'));
    const LABELS = @json(array_column($steps, 'label'));
    const INVENTORY = @json($inventoryJson);
    const HAS_CLAIMS = @json($hasClaims);
    const PREVIEW_URL = @json(route('ayuda.preview'));
    const ZONES = @json($zones->pluck('description', 'id'));
    const TAGS  = @json($tags->pluck('name', 'id'));
    const CATS  = @json(\App\Support\AyudaRules::CATEGORIES);
    const UNITS = @json(\App\Models\Ayuda::UNITS);
    const q = s => document.querySelector(s);
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const peso = v => '₱' + Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: 2 });
    let current = 0, reached = {{ $A->exists ? count($steps) - 1 : 0 }}, preview = { total: 0, label: '', zones: [] };

    const typeVal = () => form.querySelector('[name=aid_type]:checked')?.value || form.querySelector('input[type=hidden][name=aid_type]')?.value || 'cash';
    const unitVal = () => form.querySelector('.unit-radio:checked')?.value || 'citizen';
    const itemRows = () => [...form.querySelectorAll('.item-row')].map(r => ({
        row: r, sel: r.querySelector('.item-select'), qty: r.querySelector('.item-qty'),
        item: INVENTORY.find(i => i.id === Number(r.querySelector('.item-select').value)),
        n: Number(r.querySelector('.item-qty').value || 0),
    }));

    // ── Goods rows ──
    let rowIndex = 1000;
    window.addItemRow = () => {
        q('#item-rows').insertAdjacentHTML('beforeend', q('#item-row-tpl').innerHTML.replaceAll('__I__', rowIndex++));
        updateStockHints();
        q('#item-rows').lastElementChild.querySelector('.item-select').focus();
    };
    window.removeItemRow = btn => {
        btn.closest('.item-row').remove();
        if (!form.querySelector('.item-row')) addItemRow();
    };
    function updateStockHints() {
        itemRows().forEach(({ row, item }) => {
            const hint = row.querySelector('.item-stock');
            hint.textContent = item ? `${item.stock.toLocaleString()} ${item.unit || ''} in stock` : '';
            hint.className = 'item-stock text-xs whitespace-nowrap w-28 text-right ' + (item && item.stock <= 0 ? 'text-danger' : 'text-gray-500 dark:text-gray-400');
            const unit = row.querySelector('.item-unit');
            if (unit) unit.textContent = item?.unit || '';
        });
    }

    // ── Checks per step (the server checks everything again on save) ──
    const CHECKS = {
        given() {
            const errs = [];
            if (!q('#f-name').value.trim()) errs.push([q('#f-name'), 'Enter the name of the ayuda.']);
            if (HAS_CLAIMS) return errs;
            const t = typeVal();
            if (['cash', 'both'].includes(t) && !(Number(q('#f-amount').value) > 0)) errs.push([q('#f-amount'), 'Enter the cash amount each recipient gets.']);
            if (['goods', 'both'].includes(t)) {
                const rows = itemRows();
                const filled = rows.filter(r => r.sel.value || r.qty.value);
                if (!filled.length) errs.push([rows[0]?.sel, 'Add at least one item from Inventory.']);
                filled.forEach(r => {
                    if (!r.sel.value) errs.push([r.sel, 'Pick the item for each quantity entered.']);
                    else if (!(r.n >= 1)) errs.push([r.qty, `Enter how many ${r.item?.name || 'of the item'} each recipient gets.`]);
                });
            }
            return errs;
        },
        receive: () => [],
        rules() {
            const min = form.querySelector('[name="rules[age_min]"]').value, max = form.querySelector('[name="rules[age_max]"]').value;
            return min !== '' && max !== '' && Number(max) < Number(min) ? [[form.querySelector('[name="rules[age_max]"]'), 'The highest age can’t be lower than the lowest age.']] : [];
        },
        review: () => [],
    };
    function validate(key) {
        const errs = (CHECKS[key] || (() => []))();
        q('#wizard-error').classList.toggle('hidden', !errs.length);
        q('#wizard-error-list').innerHTML = errs.map(e => `<li>${esc(e[1])}</li>`).join('');
        if (errs.length) errs[0][0]?.focus();
        return !errs.length;
    }

    // ── Steps ──
    function show(i) {
        current = i; reached = Math.max(reached, i);
        const key = STEPS[i];
        document.querySelectorAll('.wizard-step').forEach(s => s.classList.toggle('hidden', s.dataset.step !== key));
        document.querySelectorAll('#wizard-steps .wizard-tab').forEach((b, n) => {
            const done = n < i, on = n === i;
            b.disabled = n > reached;
            b.querySelector('.wizard-dot').className = 'wizard-dot w-8 h-8 md:w-10 md:h-10 rounded-full flex items-center justify-center shrink-0 text-base font-semibold border-2 transition '
                + (on ? 'border-primary bg-primary text-white' : done ? 'border-success bg-success/10 text-success' : 'border-gray-200 dark:border-gray-600 text-gray-400');
            b.querySelector('.wizard-num').classList.toggle('hidden', done);
            b.querySelector('.wizard-check').classList.toggle('hidden', !done);
            const l = b.querySelector('.wizard-label');
            if (l) { l.classList.toggle('text-gray-800', on || done); l.classList.toggle('dark:text-gray-100', on || done); l.classList.toggle('text-gray-400', !on && !done); }
            b.setAttribute('aria-current', on ? 'step' : 'false');
        });
        document.querySelectorAll('#wizard-steps .wizard-line').forEach((l, n) => {
            l.classList.toggle('bg-success', n < i); l.classList.toggle('bg-gray-200', n >= i); l.classList.toggle('dark:bg-gray-700', n >= i);
        });
        const last = i === STEPS.length - 1;
        q('#wizard-back').classList.toggle('hidden', i === 0);
        q('#wizard-next').classList.toggle('hidden', last);
        q('#wizard-save').classList.toggle('hidden', !last);
        q('#wizard-count').textContent = `Step ${i + 1} of ${STEPS.length} · ${LABELS[i]}`;
        if (key === 'rules' || key === 'review') refreshPreview();
        if (key === 'review') renderReview();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
    window.wizardGo = dir => {
        if (dir > 0 && !validate(STEPS[current])) return;
        if (dir < 0) q('#wizard-error').classList.add('hidden');
        show(Math.min(STEPS.length - 1, Math.max(0, current + dir)));
    };
    document.addEventListener('click', e => {
        const b = e.target.closest('[data-goto]');
        if (!b || b.disabled) return;
        const to = STEPS.indexOf(b.dataset.goto);
        for (let n = current; n < to; n++) { if (!validate(STEPS[n])) { show(n); validate(STEPS[n]); return; } }
        q('#wizard-error').classList.add('hidden');
        show(to);
    });
    // Enter moves to the next step instead of saving half a form.
    form.addEventListener('keydown', e => {
        if (e.key !== 'Enter' || e.target.matches('textarea, button, [type=submit]')) return;
        e.preventDefault();
        if (current < STEPS.length - 1) wizardGo(1);
    });
    // Saving from the last step re-checks every step.
    form.addEventListener('submit', e => {
        for (let n = 0; n < STEPS.length; n++) { if (!validate(STEPS[n])) { e.preventDefault(); show(n); validate(STEPS[n]); return; } }
    });

    // ── Live count ──
    let seq = 0, timer = null;
    async function refreshPreview() {
        const my = ++seq, fd = new FormData(form);
        fd.set('unit', unitVal()); fd.delete('_method');
        try {
            const res = await fetch(PREVIEW_URL, { method: 'POST', body: fd, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) } });
            if (!res.ok || my !== seq) return;
            preview = await res.json();
            document.querySelectorAll('.pv-total').forEach(el => el.textContent = preview.total.toLocaleString());
            document.querySelectorAll('.pv-label').forEach(el => el.textContent = preview.label.replace(/^[\d,]+\s/, '') + (preview.total === 1 ? ' qualifies' : ' qualify'));
            document.querySelectorAll('.pv-zones').forEach(el => el.innerHTML = preview.zones.map(z =>
                `<div class="flex justify-between gap-2"><span class="text-gray-600 dark:text-gray-300">${esc(z.zone)}</span><span class="font-medium text-gray-800 dark:text-gray-100">${z.n.toLocaleString()}</span></div>`).join('')
                || '<p class="text-gray-400">Nobody matches these rules.</p>');
            if (STEPS[current] === 'review') renderNeed();
        } catch (e) {}
    }
    const later = () => { clearTimeout(timer); timer = setTimeout(refreshPreview, 300); };

    // ── Review ──
    function given() {
        const t = typeVal(), parts = [];
        if (HAS_CLAIMS) return @json($A->exists ? $A->givenLabel() : '');
        if (['cash', 'both'].includes(t)) parts.push(peso(q('#f-amount').value));
        if (['goods', 'both'].includes(t)) parts.push(itemRows().filter(r => r.item && r.n).map(r => `${r.n} ${r.item.unit || ''} ${r.item.name}`.replace(/\s+/g, ' ')).join(', '));
        return parts.filter(Boolean).join(' + ');
    }
    function renderReview() {
        const checked = sel => [...form.querySelectorAll(sel + ':checked')].map(c => c.value);
        const cats = checked('[name="rules[categories][]"]').map(c => CATS[c]).concat(checked('[name="rules[tags][]"]').map(t => `tag “${TAGS[t]}”`));
        const match = form.querySelector('[name="rules[match]"]:checked')?.value === 'all' ? ' and ' : ' or ';
        const zones = checked('[name="rules[zones][]"]').map(z => ZONES[z]);
        const min = form.querySelector('[name="rules[age_min]"]').value, max = form.querySelector('[name="rules[age_max]"]').value;
        const sex = { 1: 'Male only', 2: 'Female only' }[form.querySelector('[name="rules[sex]"]').value];
        const unit = unitVal(), claimBy = form.querySelector('[name=claim_by]:checked')?.value;
        const rows = [
            ['Name', esc(q('#f-name').value) + (form.querySelector('[name=distribution_date]').value ? ' · ' + esc(new Date(form.querySelector('[name=distribution_date]').value + 'T00:00').toLocaleDateString(undefined, { month: 'short', day: '2-digit', year: 'numeric' })) : ''), 'given'],
            ['Each gets', esc(given()) || '—', 'given'],
            ['Who receives', esc(UNITS[unit]) + (unit !== 'citizen' ? ' · ' + (claimBy === 'head' ? 'only the head can claim' : 'any member can claim for the head') : ''), 'receive'],
            ['Who qualifies', esc(cats.length ? cats.join(match) : 'All residents'), 'rules'],
            ['Zones', esc(zones.length ? zones.join(', ') : 'Every zone'), 'rules'],
            ['Also', esc([min || max ? `Age ${min || '0'}–${max || 'any'}` : null, sex].filter(Boolean).join(' · ') || '—'), 'rules'],
        ];
        q('#review-box').innerHTML = rows.map(([k, v, step]) => `
            <div class="flex justify-between gap-4 py-3">
                <div><p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">${k}</p><p class="text-gray-800 dark:text-gray-100 mt-0.5">${v}</p></div>
                <button type="button" data-goto="${step}" class="text-xs text-primary hover:underline shrink-0">Edit</button>
            </div>`).join('');
        renderNeed();
    }
    function renderNeed() {
        const goods = ['goods', 'both'].includes(typeVal()) && !HAS_CLAIMS;
        q('#need-card').classList.toggle('hidden', !goods);
        if (!goods) return;
        const lines = itemRows().filter(r => r.item && r.n).map(r => {
            const need = r.n * preview.total, short = need > r.item.stock;
            return `<div class="flex justify-between gap-2">
                <span class="text-gray-700 dark:text-gray-200">${esc(r.item.name)}</span>
                <span class="text-right ${short ? 'text-danger' : 'text-success'}">${need.toLocaleString()} ${esc(r.item.unit || '')} needed<br><span class="text-xs text-gray-500 dark:text-gray-400">${r.item.stock.toLocaleString()} in stock${short ? ' · short ' + (need - r.item.stock).toLocaleString() : ''}</span></span>
            </div>`;
        });
        const anyShort = itemRows().some(r => r.item && r.n * preview.total > r.item.stock);
        q('#need-box').innerHTML = lines.join('') + (anyShort
            ? '<p class="text-xs text-warning pt-2">Not enough stock for everyone on the list yet. You can still save; add stock in Inventory before or during the distribution. A claim is refused when stock runs out.</p>'
            : '<p class="text-xs text-gray-400 pt-2">Enough stock for everyone who qualifies now.</p>');
    }

    // ── Reacting to changes ──
    form.addEventListener('change', e => {
        if (e.target.classList.contains('type-radio')) {
            const t = e.target.value;
            q('#cash-box').classList.toggle('hidden', !['cash', 'both'].includes(t));
            q('#goods-box').classList.toggle('hidden', !['goods', 'both'].includes(t));
        }
        if (e.target.classList.contains('unit-radio')) {
            const citizen = e.target.value === 'citizen';
            q('#claim-by-box').classList.toggle('hidden', citizen);
            document.querySelectorAll('.unit-group-hint').forEach(el => el.classList.toggle('hidden', citizen));
            later();
        }
        if (e.target.classList.contains('item-select')) updateStockHints();
        if (e.target.classList.contains('rule')) later();
    });
    form.addEventListener('input', e => { if (e.target.matches('input[type=number].rule')) later(); });

    updateStockHints();
    show({{ $firstErrorStep ? array_search($firstErrorStep, array_column($steps, 'key')) : 0 }});
});
</script>
@endpush
