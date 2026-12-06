@extends('layouts.vertical', [
    'title'       => 'Evacuation Check-in',
    'tagline'     => $incident->name . ($center ? ' · ' . $center->name : ''),
    'breadcrumbs' => [
        ['label' => 'BDRRM', 'url' => route('bdrrm.index')],
        ['label' => $incident->name, 'url' => route('bdrrm.show', $incident)],
        ['label' => 'Check-in', 'url' => ''],
    ],
    'mode'        => $mode ?? '',
    'demo'        => $demo ?? '',
])

@section('content')

@foreach(['success' => ['success', 'mgc_check_circle_line'], 'error' => ['danger', 'mgc_alert_line']] as $key => [$tone, $icon])
@if(session($key))
<div class="mb-4 p-4 rounded-lg bg-{{ $tone }}/10 border border-{{ $tone }}/30 flex gap-3">
    <i class="{{ $icon }} text-{{ $tone }} text-xl mt-0.5 shrink-0"></i>
    <p class="text-sm text-{{ $tone }} font-medium">{{ session($key) }}</p>
</div>
@endif
@endforeach
@if($errors->any())
<div class="mb-4 p-4 rounded-lg bg-danger/10 border border-danger/30 flex gap-3">
    <i class="mgc_alert_line text-danger text-xl mt-0.5 shrink-0"></i>
    <ul class="text-sm text-danger font-medium list-disc ps-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif

@if(! $incident->isActive())
<div class="mb-4 p-4 rounded-lg bg-warning/10 border border-warning/30 flex gap-3">
    <i class="mgc_alert_line text-warning text-xl mt-0.5 shrink-0"></i>
    <p class="text-sm text-warning font-medium">This incident is closed. Reopen it to check people in.</p>
</div>
@endif

@if($incident->centers->isEmpty())
<div class="card p-10 text-center text-gray-400">
    <i class="mgc_building_4_line text-5xl mb-2 block opacity-30"></i>
    No evacuation centers are open for this incident.
    @can('bdrrm.manage')<a href="{{ route('bdrrm.edit', $incident) }}" class="text-primary hover:underline">Open centers</a>@endcan
</div>
@elseif(! $center)
{{-- Step 0: which center is this device at? --}}
<div class="card p-6 max-w-3xl mx-auto">
    <div class="text-center mb-6">
        <div class="w-14 h-14 rounded-full bg-primary/10 flex items-center justify-center mx-auto mb-3"><i class="mgc_building_4_line text-primary text-3xl"></i></div>
        <h4 class="text-lg font-semibold text-gray-800 dark:text-gray-100">Which evacuation center are you at?</h4>
        <p class="text-sm text-gray-500 dark:text-gray-400">Tap your center. Everyone you check in on this screen is recorded there.</p>
    </div>
    <div class="grid sm:grid-cols-2 gap-3">
        @foreach($incident->centers as $c)
        <a href="{{ route('bdrrm.checkin', [$incident, 'center' => $c->id]) }}" class="block p-5 rounded-xl border-2 border-gray-200 dark:border-gray-700 hover:border-primary hover:bg-primary/5 transition">
            <p class="text-base font-semibold text-gray-800 dark:text-gray-100">{{ $c->name }}</p>
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ collect([$c->zone?->description, $c->capacity ? 'Fits ' . number_format($c->capacity) . ' persons' : null])->filter()->implode(' · ') ?: ' ' }}</p>
        </a>
        @endforeach
    </div>
</div>
@else
{{-- The center this device is checking in at --}}
<div class="mb-6 rounded-xl bg-primary text-white p-4 flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-3">
        <div class="w-11 h-11 rounded-full bg-white/20 flex items-center justify-center shrink-0"><i class="mgc_building_4_line text-2xl"></i></div>
        <div>
            <p class="text-xs uppercase tracking-wide opacity-80">You are checking in people at</p>
            <p class="text-lg font-semibold leading-tight">{{ $center->name }}</p>
        </div>
    </div>
    <div class="flex items-center gap-5">
        <div class="text-end">
            <p class="text-xs uppercase tracking-wide opacity-80">Inside now</p>
            <p class="text-2xl font-bold leading-tight"><span id="c-here">{{ number_format($insideHere) }}</span>@if($center->capacity)<span class="text-sm font-medium opacity-80"> / {{ number_format($center->capacity) }}</span>@endif</p>
        </div>
        @if($incident->centers->count() > 1)
        <a href="{{ route('bdrrm.checkin', $incident) }}" onclick="try { localStorage.removeItem('bdrrm-center-{{ $incident->id }}') } catch (e) {}" class="btn btn-sm bg-white/20 text-white hover:bg-white/30"><i class="mgc_transfer_line me-1"></i>Change center</a>
        @endif
    </div>
</div>

{{-- Who is inside this center now (updates after each save) --}}
@php
    $tiles = [
        ['households', 'Households',     'mgc_home_3_line',         'primary'],
        ['families',   'Families',       'mgc_group_line',          'primary'],
        ['persons',    'Persons',        'mgc_user_3_line',         'primary'],
        ['senior',     'Seniors (60+)',  'mgc_walk_line',           'warning'],
        ['pwd',        'PWD',            'mgc_wheel_line',          'warning'],
        ['children',   'Children 0-17',  'mgc_balloon_2_line',      'info'],
        ['under5',     'Under 5',        'mgc_baby_carriage_line',  'info'],
        ['pregnant',   'Pregnant',       'mgc_heart_line',          'danger'],
        ['lactating',  'Breastfeeding',  'mgc_baby_line',           'danger'],
        ['solo',       'Solo parents',   'mgc_user_4_line',         'success'],
    ];
@endphp
<div class="card p-4 mb-6">
    <div class="flex flex-wrap justify-between items-center gap-2 mb-3">
        <p class="text-sm font-semibold text-gray-800 dark:text-gray-100">Inside {{ $center->name }} now</p>
        <p class="text-xs text-gray-500 dark:text-gray-400">
            <span data-stat="male">{{ number_format($stats['male']) }}</span> male ·
            <span data-stat="female">{{ number_format($stats['female']) }}</span> female ·
            <span data-stat="infant">{{ number_format($stats['infant']) }}</span> infants under 1 ·
            <span data-stat="non_resident">{{ number_format($stats['non_resident']) }}</span> non-residents
        </p>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
        @foreach($tiles as [$key, $label, $icon, $tone])
        <div class="rounded-lg bg-{{ $tone }}/10 px-3 py-2.5 flex items-center gap-2.5">
            <i class="{{ $icon }} text-{{ $tone }} text-xl shrink-0"></i>
            <div class="min-w-0">
                <p class="text-xl font-bold text-gray-800 dark:text-gray-100 leading-tight" data-stat="{{ $key }}">{{ number_format($stats[$key]) }}</p>
                <p class="text-xs text-gray-600 dark:text-gray-300 truncate">{{ $label }}</p>
            </div>
        </div>
        @endforeach
    </div>
</div>

<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-4">
        {{-- Step 1 --}}
        <div class="card p-5">
            <div class="flex items-center gap-2 mb-3">
                <span class="w-7 h-7 rounded-full bg-primary text-white text-sm font-bold flex items-center justify-center">1</span>
                <label for="scan" class="text-base font-semibold text-gray-800 dark:text-gray-100">Scan the Barangay ID, or type a name</label>
            </div>
            <div class="relative">
                <i class="mgc_qrcode_line absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-2xl pointer-events-none"></i>
                <input type="text" id="scan" autocomplete="off" autofocus class="form-input ps-14 py-4 text-lg w-full" placeholder="Scan now, or type a name…" @disabled(! $incident->isActive())>
            </div>
        </div>

        <div id="flash"></div>
        <div id="results">
            {{-- How it works (shown until someone is scanned) --}}
            <div id="howto" class="card p-6">
                <p class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">How it works</p>
                <div class="grid sm:grid-cols-3 gap-4">
                    @foreach([
                        ['mgc_qrcode_line', 'Scan one ID', 'The whole household appears: every family and member.'],
                        ['mgc_check_circle_line', 'Mark each person', 'Tap Here for those with you. Tap Not here and pick where the others are.'],
                        ['mgc_save_line', 'Save', 'Press Save or Enter. Then scan the next household.'],
                    ] as $i => [$icon, $title, $text])
                    <div class="flex gap-3">
                        <span class="w-9 h-9 rounded-full bg-primary/10 text-primary flex items-center justify-center shrink-0"><i class="{{ $icon }} text-xl"></i></span>
                        <div>
                            <p class="font-medium text-gray-800 dark:text-gray-100">{{ $i + 1 }}. {{ $title }}</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $text }}</p>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="space-y-6">
        <div class="card">
            <div class="card-header"><h4 class="card-title">Just checked in</h4></div>
            <div id="recent" class="p-4 space-y-2 text-sm max-h-80 overflow-y-auto">
                @forelse($recent as $r)
                <div class="flex justify-between gap-2">
                    <span class="text-gray-700 dark:text-gray-200">{{ $r->displayName() }}</span>
                    <span class="text-xs text-gray-400 whitespace-nowrap">{{ $r->updated_at->format('g:i A') }}</span>
                </div>
                @empty
                <p id="recent-empty" class="text-gray-400">Nobody yet.</p>
                @endforelse
            </div>
            <div class="px-4 pb-4 flex gap-3 text-sm">
                <a href="{{ route('bdrrm.evacuees', [$incident, 'center' => $center->id]) }}" class="text-primary hover:underline"><i class="mgc_list_check_line me-1"></i>Everyone inside</a>
                <a href="{{ route('bdrrm.show', $incident) }}" class="text-primary hover:underline"><i class="mgc_chart_bar_line me-1"></i>Dashboard</a>
            </div>
        </div>

        <div class="card">
            <button type="button" class="w-full p-4 flex justify-between items-center text-left" onclick="toggleAccordion('nr-body', 'nr-chevron')">
                <span>
                    <span class="block font-semibold text-gray-800 dark:text-gray-100"><i class="mgc_user_add_line me-1 text-primary"></i>Person not in the records?</span>
                    <span class="block text-xs text-gray-500 dark:text-gray-400">Visitors or people from another barangay</span>
                </span>
                <i id="nr-chevron" class="{{ $errors->any() ? 'mgc_up_line' : 'mgc_down_line' }} text-gray-500"></i>
            </button>
            <form id="nr-body" method="POST" action="{{ route('bdrrm.nonresident', $incident) }}" class="px-4 pb-4 space-y-3 {{ $errors->any() ? '' : 'hidden' }}">
                @csrf
                <input type="hidden" name="center_id" value="{{ $center->id }}">
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Full name <span class="text-danger">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" class="form-input w-full" required maxlength="150">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Age</label>
                        <input type="number" name="age" value="{{ old('age') }}" min="0" max="130" class="form-input w-full">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Sex</label>
                        <select name="sex" class="form-select w-full">
                            <option value="">—</option>
                            <option value="1" @selected(old('sex') == '1')>Male</option>
                            <option value="2" @selected(old('sex') == '2')>Female</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Where they came from</label>
                    <input type="text" name="origin" value="{{ old('origin') }}" class="form-input w-full" maxlength="255" placeholder="e.g. Brgy. San Jose">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Came with (family / group)</label>
                    <input type="text" name="family_label" value="{{ old('family_label') }}" class="form-input w-full" maxlength="150" placeholder="e.g. Santos family">
                    <p class="text-xs text-gray-400 mt-1">Use the same name for people who came together.</p>
                </div>
                <div class="flex gap-4 text-sm text-gray-700 dark:text-gray-200">
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_pregnant" value="1" class="form-checkbox rounded text-primary">Pregnant</label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_lactating" value="1" class="form-checkbox rounded text-primary">Breastfeeding</label>
                </div>
                <button type="submit" class="btn bg-primary text-white w-full" @disabled(! $incident->isActive())><i class="mgc_add_line me-1"></i>Check in here</button>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@if($center && $incident->isActive())
@push('inline-scripts')
@include('partials.scan-anywhere')
<script>
function toggleAccordion(bodyId, chevronId) {
    const opening = document.getElementById(bodyId).classList.contains('hidden');
    document.getElementById(bodyId).classList.toggle('hidden');
    document.getElementById(chevronId).classList.toggle('mgc_down_line', !opening);
    document.getElementById(chevronId).classList.toggle('mgc_up_line', opening);
}
(function () {
    const LOOKUP = @json(route('bdrrm.lookup', $incident));
    const UNIT   = @json(route('bdrrm.unit', $incident));
    const SAVE   = @json(route('bdrrm.checkin.save', $incident));
    const TOKEN  = @json(csrf_token());
    const CENTER = { id: {{ $center->id }}, name: @json($center->name) };
    // Where someone is when they are not here (short labels for the buttons).
    const AWAY = {
        relatives:   ['With relatives / elsewhere', 'mgc_home_4_line',       'with relatives'],
        stayed_home: ['Stayed home',                'mgc_home_3_line',       'stayed home'],
        went_home:   ['Went back home',             'mgc_exit_door_line',    'went back home'],
        injured:     ['Injured / in hospital',      'mgc_hospital_line',     'injured / in hospital'],
        missing:     ['Missing',                    'mgc_alert_line',        'missing'],
        deceased:    ['Deceased',                   'mgc_close_circle_line', 'deceased'],
    };
    const DOT = { green: 'bg-success', blue: 'bg-primary', orange: 'bg-warning', red: 'bg-danger', gray: 'bg-gray-400' };
    const input = document.getElementById('scan'), box = document.getElementById('results'), flash = document.getElementById('flash');
    const howto = document.getElementById('howto')?.outerHTML || '';
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    let unit = null, state = {}, seq = 0, timer = null, saving = false;

    const members = () => unit ? unit.families.flatMap(f => f.members) : [];
    const hereNow = m => m.record?.status === 'inside' && m.record.center_id === CENTER.id;

    /**
     * state[id].pick: null = leave as it is, 'here' = check in here, 'away' = not here (reason not chosen yet),
     * or a reason key (relatives, missing …).
     */
    function initState(scannedHere) {
        state = {};
        members().forEach(m => {
            const r = m.record;
            state[m.id] = { pick: null, pregnant: !!r?.pregnant, lactating: !!r?.lactating, origP: !!r?.pregnant, origL: !!r?.lactating };
            if (scannedHere && m.scanned && !hereNow(m)) state[m.id].pick = 'here';
        });
    }

    // What the person will be after saving: 'here', a reason key, 'other' (in another center), 'away' (reason missing) or null (not recorded).
    function effective(m) {
        const p = state[m.id].pick;
        if (p) return p;
        if (!m.record) return null;
        if (m.record.status === 'inside') return hereNow(m) ? 'here' : 'other';
        return m.record.status;
    }
    const changed = m => {
        const s = state[m.id];
        return (s.pick && s.pick !== 'away') || s.pregnant !== s.origP || s.lactating !== s.origL;
    };

    // ── Name search results ──
    function showPeople(people) {
        unit = null;
        box.innerHTML = people.length ? `<div class="card overflow-hidden">
            <p class="px-5 py-3 text-sm text-gray-500 dark:text-gray-400 border-b dark:border-gray-700">Tap the person to open their household.</p>
            <div class="divide-y dark:divide-gray-700">${people.map(p => `
            <button type="button" data-id="${p.id}" class="pick w-full text-left px-5 py-4 hover:bg-primary/5 flex justify-between items-center gap-3">
                <span><span class="text-base font-medium text-gray-800 dark:text-gray-100">${esc(p.name)}</span>
                <span class="block text-sm text-gray-500 dark:text-gray-400">${esc(p.detail)}</span></span>
                <span class="text-sm ${p.status ? 'text-primary' : 'text-gray-400'} whitespace-nowrap">${esc(p.status || 'Not recorded yet')} <i class="mgc_right_line"></i></span>
            </button>`).join('')}</div></div>`
            : `<div class="card p-8 text-center"><i class="mgc_search_line text-4xl text-gray-300 block mb-2"></i>
                <p class="text-gray-600 dark:text-gray-300">Nobody found with that name.</p>
                <p class="text-sm text-gray-400">If they are not in the records, use <b>Person not in the records?</b> on the right.</p></div>`;
    }

    // ── Household card ──
    function nowText(m) {
        const r = m.record;
        if (!r) return '<span class="text-gray-400">Not recorded yet</span>';
        return `<span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full ${DOT[r.tone] || DOT.gray}"></span>${esc(hereNow(m) ? 'Already here' : r.label)}</span>`
            + (r.since ? ` <span class="text-gray-400">· since ${esc(r.since)}</span>` : '');
    }

    function memberRow(m) {
        const s = state[m.id], eff = effective(m);
        const isHere = eff === 'here', isAway = eff && !['here', 'other'].includes(eff);
        const initials = m.name.split(' ').filter(Boolean).map(x => x[0]).slice(0, 2).join('').toUpperCase();
        const flags = m.flags.filter(f => f !== 'Pregnant' && f !== 'Lactating');
        const canMother = m.sex !== 1 && m.age !== null && m.age >= 10 && m.age <= 55;
        const tint = isHere ? 'bg-success/5' : (eff === 'missing' ? 'bg-danger/5' : (eff === 'away' ? 'bg-warning/10' : ''));
        const btn = (on, onCls) => on ? onCls : 'bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:border-gray-400';
        return `<div class="px-5 py-4 ${tint}">
            <div class="flex flex-wrap items-center gap-4">
                ${m.photo ? `<img src="${esc(m.photo)}" class="w-12 h-12 rounded-full object-cover shrink-0" alt="">`
                    : `<div class="w-12 h-12 rounded-full bg-primary/10 text-primary font-bold flex items-center justify-center shrink-0">${esc(initials)}</div>`}
                <div class="min-w-0 flex-1">
                    <p class="text-base font-semibold text-gray-800 dark:text-gray-100">${esc(m.name)}
                        ${m.is_head ? '<span class="ms-1 text-xs font-medium py-0.5 px-2 rounded-full bg-primary/10 text-primary">Head</span>' : ''}
                        ${m.scanned ? '<span class="ms-1 text-xs font-medium py-0.5 px-2 rounded-full bg-success/10 text-success"><i class="mgc_qrcode_line"></i> Scanned</span>' : ''}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">${esc([m.age !== null ? m.age + ' yrs old' : null, m.sex === 1 ? 'Male' : (m.sex === 2 ? 'Female' : null)].filter(Boolean).join(' · '))}
                        ${flags.map(f => `<span class="ms-1 text-xs font-medium py-0.5 px-2 rounded-full bg-orange-100 text-orange-800">${esc(f)}</span>`).join('')}</p>
                    <p class="text-sm text-gray-600 dark:text-gray-300 mt-0.5">Now: ${nowText(m)}
                        ${s.pick || s.pregnant !== s.origP || s.lactating !== s.origL ? `<button type="button" data-undo="${m.id}" class="ms-2 text-xs text-primary hover:underline"><i class="mgc_back_line"></i> Undo</button>` : ''}</p>
                </div>
                <div class="flex gap-2 w-full sm:w-auto">
                    <button type="button" data-here="${m.id}" class="flex-1 sm:flex-none px-5 py-2.5 rounded-lg border-2 font-semibold text-sm ${btn(isHere, 'bg-success border-success text-white')}"><i class="mgc_check_line me-1"></i>Here</button>
                    <button type="button" data-away="${m.id}" class="flex-1 sm:flex-none px-5 py-2.5 rounded-lg border-2 font-semibold text-sm ${btn(isAway || eff === 'other', eff === 'missing' ? 'bg-danger border-danger text-white' : 'bg-gray-700 border-gray-700 text-white')}">Not here</button>
                </div>
            </div>
            ${isAway || eff === 'other' ? `<div class="mt-3 sm:ps-16">
                ${eff === 'other' ? `<p class="text-sm text-gray-600 dark:text-gray-300 mb-2">Staying at <b>${esc(m.record.center)}</b>. Tap <b>Here</b> if they moved to this center.</p>` : ''}
                ${eff !== 'other' ? `<p class="text-sm font-medium ${eff === 'away' ? 'text-warning' : 'text-gray-600 dark:text-gray-300'} mb-2">${eff === 'away' ? 'Where is ' + esc(m.name.split(' ')[0]) + '? Pick one:' : 'Where they are:'}</p>
                <div class="flex flex-wrap gap-2">${Object.entries(AWAY).map(([k, [label, icon]]) => `
                    <button type="button" data-reason="${k}" data-id="${m.id}" class="px-3 py-2 rounded-lg border text-sm ${eff === k
                        ? (k === 'missing' || k === 'deceased' ? 'bg-danger border-danger text-white' : 'bg-primary border-primary text-white')
                        : 'bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:border-primary'}"><i class="${icon} me-1"></i>${esc(label)}</button>`).join('')}</div>` : ''}
            </div>` : ''}
            ${canMother ? `<div class="mt-3 sm:ps-16 flex gap-2">
                ${['pregnant', 'lactating'].map(k => `<button type="button" data-flag="${k}" data-id="${m.id}" class="px-3 py-1.5 rounded-full border text-xs font-medium ${s[k]
                    ? 'bg-pink-100 border-pink-300 text-pink-800' : 'bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-600 text-gray-500 dark:text-gray-400'}">${s[k] ? '<i class="mgc_check_line me-0.5"></i>' : ''}${k === 'pregnant' ? 'Pregnant' : 'Breastfeeding'}</button>`).join('')}
            </div>` : ''}
        </div>`;
    }

    // Plain sentence of what Save will do.
    function summary() {
        const list = members().filter(changed);
        const here = list.filter(m => state[m.id].pick === 'here');
        const parts = [];
        if (here.length) parts.push(`check in <b>${here.length}</b> at ${esc(CENTER.name)}`);
        Object.entries(AWAY).forEach(([k, a]) => {
            const n = list.filter(m => state[m.id].pick === k).length;
            if (n) parts.push(`mark <b>${n}</b> ${a[2]}`);
        });
        const flagsOnly = list.filter(m => !state[m.id].pick).length;
        if (flagsOnly) parts.push(`update <b>${flagsOnly}</b> pregnant / breastfeeding`);
        const pending = members().filter(m => state[m.id].pick === 'away');
        return { parts, pending, count: list.length };
    }

    function render() {
        if (!unit) return;
        const all = members(), total = all.length;
        const here = all.filter(m => effective(m) === 'here' || effective(m) === 'other').length;
        const known = all.filter(m => { const e = effective(m); return e && e !== 'away' && e !== 'missing'; }).length;
        const { parts, pending, count } = summary();
        const allDone = known === total;
        const sentence = pending.length
            ? `<span class="text-warning font-medium"><i class="mgc_alert_line me-1"></i>Pick where ${esc(pending.map(m => m.name.split(' ')[0]).join(', '))} ${pending.length === 1 ? 'is' : 'are'}.</span>`
            : (parts.length ? `Save will ${parts.join(', ')}.` : '<span class="text-gray-400">Nothing to save yet. Tap Here or Not here for each person.</span>');

        box.innerHTML = `<div class="card overflow-hidden">
            <div class="px-5 py-4 border-b dark:border-gray-700">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <span class="w-7 h-7 rounded-full bg-primary text-white text-sm font-bold flex items-center justify-center">2</span>
                            <p class="text-base font-semibold text-gray-800 dark:text-gray-100">Who is here?</p>
                        </div>
                        <p class="text-lg font-semibold text-gray-800 dark:text-gray-100">${esc(unit.title)} ${unit.code ? `<span class="text-sm font-normal text-gray-400">${esc(unit.code)}</span>` : ''}</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">${esc(unit.address || '')} · ${total} member${total === 1 ? '' : 's'}</p>
                    </div>
                    <button type="button" id="all-here" class="btn bg-success/25 text-success hover:bg-success hover:text-white"><i class="mgc_check_line me-1"></i>Everyone is here</button>
                </div>
                <div class="mt-3">
                    <div class="flex justify-between text-sm mb-1">
                        <span class="text-gray-600 dark:text-gray-300"><b>${here}</b> of ${total} in an evacuation center</span>
                        <span class="${allDone ? 'text-success font-medium' : 'text-gray-500 dark:text-gray-400'}">${allDone ? '<i class="mgc_check_circle_line me-1"></i>Everyone accounted for' : (total - known) + ' not yet accounted for'}</span>
                    </div>
                    <div class="w-full h-2 bg-gray-100 dark:bg-gray-700 rounded-full flex overflow-hidden">
                        <div class="h-2 bg-success" style="width:${total ? here / total * 100 : 0}%"></div>
                        <div class="h-2 bg-primary/50" style="width:${total ? (known - here) / total * 100 : 0}%"></div>
                    </div>
                </div>
            </div>
            ${unit.families.map(f => `
                ${unit.families.length > 1 ? `<div class="px-5 py-2 bg-gray-50 dark:bg-gray-700/50 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">${esc(f.title)}${f.code ? ' · ' + esc(f.code) : ''}</div>` : ''}
                <div class="divide-y dark:divide-gray-700">${f.members.map(memberRow).join('')}</div>`).join('')}
            <div class="sticky bottom-0 px-5 py-4 border-t dark:border-gray-700 bg-white dark:bg-gray-800 flex flex-wrap items-center gap-3">
                <span class="w-7 h-7 rounded-full bg-primary text-white text-sm font-bold flex items-center justify-center shrink-0">3</span>
                <p class="flex-1 min-w-[12rem] text-sm text-gray-700 dark:text-gray-200">${sentence}</p>
                <button type="button" id="cancel-btn" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white">Cancel</button>
                <button type="button" id="save-btn" class="btn bg-primary text-white px-8 py-2.5 text-base" ${count && !pending.length ? '' : 'disabled'}><i class="mgc_save_line me-1"></i>Save</button>
            </div>
        </div>`;
    }

    function showUnit(u, scannedHere) { unit = u; initState(scannedHere); render(); }
    function reset() { unit = null; state = {}; box.innerHTML = howto; input.value = ''; input.focus(); }

    async function lookup(q) {
        const my = ++seq;
        if (q.trim().length < 2) { if (!unit) box.innerHTML = howto; return; }
        flash.innerHTML = '';
        const res = await fetch(LOOKUP + '?q=' + encodeURIComponent(q.trim()), { headers: { Accept: 'application/json' } });
        if (my !== seq) return;
        const d = await res.json();
        if (d.unit) { showUnit(d.unit, true); beep(true); } else showPeople(d.people || []);
    }

    async function loadUnit(id, scannedHere) {
        const res = await fetch(UNIT + '?citizen=' + id, { headers: { Accept: 'application/json' } });
        if (!res.ok) { Swal.fire({ title: 'Not found', text: 'That citizen could not be opened.', icon: 'error' }); return; }
        flash.innerHTML = '';
        showUnit((await res.json()).unit, scannedHere);
    }

    async function save() {
        if (!unit || saving) return;
        const { pending } = summary();
        if (pending.length) { render(); return; }
        const payload = {};
        members().filter(changed).forEach(m => {
            const s = state[m.id];
            payload[m.id] = { status: s.pick || 'keep', pregnant: s.pregnant ? 1 : 0, lactating: s.lactating ? 1 : 0 };
        });
        if (!Object.keys(payload).length) return;
        saving = true;
        const btn = document.getElementById('save-btn');
        if (btn) { btn.disabled = true; btn.textContent = 'Saving…'; }
        try {
            const res = await fetch(SAVE, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': TOKEN },
                body: JSON.stringify({ anchor: unit.anchor, center_id: CENTER.id, members: payload }),
            });
            const d = await res.json();
            if (!res.ok || !d.ok) throw new Error(d.message || 'Not saved.');
            document.getElementById('c-here').textContent = Number(d.here).toLocaleString();
            // Refresh the stat bar; briefly highlight the numbers that changed.
            Object.entries(d.stats || {}).forEach(([k, v]) => document.querySelectorAll(`[data-stat="${k}"]`).forEach(el => {
                const txt = Number(v).toLocaleString();
                if (el.textContent.trim() === txt) return;
                el.textContent = txt;
                el.classList.add('text-success');
                setTimeout(() => el.classList.remove('text-success'), 2500);
            }));
            if (d.names.length) {
                document.getElementById('recent-empty')?.remove();
                const now = new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
                d.names.slice().reverse().forEach(n => document.getElementById('recent').insertAdjacentHTML('afterbegin',
                    `<div class="flex justify-between gap-2"><span class="text-gray-700 dark:text-gray-200">${esc(n)}</span><span class="text-xs text-gray-400 whitespace-nowrap">${now}</span></div>`));
            }
            const done = d.unit.counts;
            flash.innerHTML = `<div class="card border-2 border-success p-5 flex items-center gap-4">
                <i class="mgc_check_circle_fill text-success text-4xl shrink-0"></i>
                <div class="flex-1">
                    <p class="text-base font-semibold text-gray-800 dark:text-gray-100">Saved: ${esc(d.unit.title)}</p>
                    <p class="text-sm text-gray-600 dark:text-gray-300">${esc(d.message)} ${done.complete ? 'Everyone in this household is accounted for.' : (done.total - done.accounted) + ' still not accounted for.'}</p>
                </div>
                <p class="text-sm text-primary font-medium whitespace-nowrap"><i class="mgc_qrcode_line me-1"></i>Scan the next one</p>
            </div>`;
            beep(true);
            reset();
        } catch (e) {
            Swal.fire({ title: 'Not saved', text: e.message, icon: 'error' });
            render();
        } finally { saving = false; }
    }

    function beep(ok) {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)(), o = ctx.createOscillator(), g = ctx.createGain();
            o.frequency.value = ok ? 880 : 220; g.gain.value = 0.08;
            o.connect(g); g.connect(ctx.destination); o.start(); o.stop(ctx.currentTime + 0.12);
        } catch (e) {}
    }

    // ── Events ──
    box.addEventListener('click', e => {
        const t = e.target.closest('button');
        if (!t) return;
        if (t.classList.contains('pick')) return loadUnit(t.dataset.id, true);
        const find = id => members().find(x => String(x.id) === String(id));
        if (t.dataset.here) {
            const m = find(t.dataset.here), s = state[m.id];
            if (effective(m) === 'here') s.pick = s.pick === 'here' ? null : 'away';   // tap again: undo / they left
            else s.pick = hereNow(m) ? null : 'here';
            return render();
        }
        if (t.dataset.away) {
            const m = find(t.dataset.away), eff = effective(m);
            if (eff === 'here' || eff === null || eff === 'other') state[m.id].pick = 'away';
            return render();
        }
        if (t.dataset.reason) {
            const m = find(t.dataset.id), r = t.dataset.reason;
            state[m.id].pick = m.record && m.record.status === r ? null : r;   // their current status = no change
            return render();
        }
        if (t.dataset.undo) {
            const s = state[t.dataset.undo];
            Object.assign(s, { pick: null, pregnant: s.origP, lactating: s.origL });
            return render();
        }
        if (t.dataset.flag) {
            const s = state[t.dataset.id];
            s[t.dataset.flag] = !s[t.dataset.flag];
            return render();
        }
        if (t.id === 'all-here') {
            members().forEach(m => state[m.id].pick = hereNow(m) ? null : 'here');
            return render();
        }
        if (t.id === 'cancel-btn') return reset();
        if (t.id === 'save-btn') save();
    });
    input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => lookup(input.value), 250); });
    input.addEventListener('keydown', e => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        if (unit) save();
    });
    listenForScans({ skip: input, onScan: code => { input.value = code; lookup(code); input.focus(); } });

    // Remember the center on this device; open a household straight from the dashboard.
    try { localStorage.setItem('bdrrm-center-{{ $incident->id }}', CENTER.id); } catch (e) {}
    @if(request()->integer('citizen'))
    loadUnit({{ request()->integer('citizen') }}, false);
    @endif
})();
</script>
@endpush
@endif

@if(! $center && $incident->centers->count() > 1)
@push('inline-scripts')
<script>
// Go straight back to the center this device used last.
try {
    const last = localStorage.getItem('bdrrm-center-{{ $incident->id }}');
    const ids = @json($incident->centers->pluck('id'));
    if (last && ids.includes(Number(last))) {
        const u = new URL(location.href); u.searchParams.set('center', last); location.replace(u);
    }
} catch (e) {}
</script>
@endpush
@endif
