@extends('layouts.vertical', [
    'title'       => 'Release Ayuda',
    'tagline'     => $ayuda->name . ' · ' . $ayuda->givenLabel(),
    'breadcrumbs' => [
        ['label' => 'Ayuda',      'url' => route('ayuda.index')],
        ['label' => $ayuda->name, 'url' => route('ayuda.show', $ayuda)],
        ['label' => 'Release',    'url' => ''],
    ],
    'mode'        => $mode ?? '',
    'demo'        => $demo ?? '',
])

@section('content')

@if($ayuda->status !== 'open')
<div class="mb-4 p-4 rounded-lg bg-warning/10 border border-warning/30 flex gap-3">
    <i class="mgc_alert_line text-warning text-xl mt-0.5 shrink-0"></i>
    <p class="text-sm text-warning font-medium">This ayuda is {{ strtolower($ayuda->statusLabel()) }}. Claims can only be made while it is distributing.</p>
</div>
@endif

<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="card p-6">
            <label for="scan" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Scan the Barangay ID or claim stub, or type a name</label>
            <div class="relative">
                <i class="mgc_qrcode_line absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-xl pointer-events-none"></i>
                <input type="text" id="scan" autocomplete="off" autofocus class="form-input ps-12 py-3 text-lg w-full" placeholder="Scan or type at least 2 letters…">
            </div>
            <p class="text-xs text-gray-400 mt-2">
                {{ $ayuda->unitLabel() }}.
                @if($ayuda->isGroup()){{ $ayuda->claim_by === 'head' ? 'Only the head can claim.' : 'Any member can claim for their ' . $ayuda->unit . '.' }}@endif
                Press Enter to release when one person is shown.
            </p>
        </div>

        <div id="results" class="space-y-3"></div>
    </div>

    <div class="space-y-6">
        <div class="card p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Claimed</p>
            <p class="text-3xl font-bold text-gray-800 dark:text-gray-100"><span id="c-claimed">{{ number_format($counts['claimed']) }}</span> <span class="text-base font-medium text-gray-400">/ {{ number_format($counts['total']) }}</span></p>
            <div class="w-full h-2 bg-gray-100 dark:bg-gray-700 rounded-full mt-2"><div id="c-bar" class="h-2 rounded-full bg-success" style="width: {{ $counts['total'] ? round($counts['claimed'] / $counts['total'] * 100) : 0 }}%"></div></div>
            <a href="{{ route('ayuda.show', $ayuda) }}" class="text-xs text-primary hover:underline mt-3 inline-block">Back to the list and per-zone report</a>
        </div>
        <div class="card p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Give each</p>
            <p class="text-base font-semibold text-gray-800 dark:text-gray-100 mt-1">{{ $ayuda->givenLabel() }}</p>
            @if($ayuda->givesGoods() && $ayuda->items->isNotEmpty())
            <div class="mt-3 space-y-1 text-sm">
                @foreach($ayuda->items as $l)
                @php $left = $l->item?->stock; @endphp
                <div class="flex justify-between gap-2">
                    <span class="text-gray-600 dark:text-gray-300">{{ $l->name }}</span>
                    <span class="{{ $left !== null && $left < $l->quantity ? 'text-danger font-medium' : 'text-gray-800 dark:text-gray-100' }}">{{ $left === null ? 'Item removed' : number_format($left) . ' ' . $l->unit . ' left' }}</span>
                </div>
                @endforeach
            </div>
            <p class="text-xs text-gray-400 mt-2">Stock goes down with each release. Reload to refresh.</p>
            @endif
        </div>
        <div class="card">
            <div class="card-header"><h4 class="card-title">Just released</h4></div>
            <div id="recent" class="p-4 space-y-2 text-sm">
                @forelse($recent as $r)
                <div class="flex justify-between gap-2">
                    <span class="text-gray-700 dark:text-gray-200">{{ $r->claimedBy?->full_name ?? $r->receiverName() }}</span>
                    <span class="text-xs text-gray-400 whitespace-nowrap">{{ $r->claimed_at->format('g:i A') }}</span>
                </div>
                @empty
                <p id="recent-empty" class="text-gray-400">Nobody yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('inline-scripts')
@include('partials.scan-anywhere')
<script>
(function () {
    const LOOKUP = @json(route('ayuda.lookup', $ayuda));
    const CLAIM  = @json(route('ayuda.recipients.claim', [$ayuda, '__R__']));
    const TOKEN  = @json(csrf_token());
    const TOTAL  = {{ (int) $counts['total'] }};
    let claimed  = {{ (int) $counts['claimed'] }};
    const input = document.getElementById('scan'), box = document.getElementById('results');
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const STYLE = {
        ready:      ['border-success',  'bg-success/10 text-success',   'mgc_check_circle_line', 'Can claim'],
        claimed:    ['border-danger',   'bg-danger/10 text-danger',     'mgc_close_circle_line', 'Already claimed'],
        not_listed: ['border-warning',  'bg-warning/10 text-warning',   'mgc_alert_line',        'Not on the list'],
        no_unit:    ['border-warning',  'bg-warning/10 text-warning',   'mgc_alert_line',        'Not on the list'],
        head_only:  ['border-warning',  'bg-warning/10 text-warning',   'mgc_user_3_line',       'Head only'],
        not_open:   ['border-gray-300', 'bg-gray-100 text-gray-700',    'mgc_time_line',         'Not distributing'],
        no_stock:   ['border-danger',   'bg-danger/10 text-danger',     'mgc_box_3_line',        'Out of stock'],
        bad_stub:   ['border-danger',   'bg-danger/10 text-danger',     'mgc_close_circle_line', 'Invalid stub'],
    };
    let people = [], seq = 0, timer = null;

    function card(p, i) {
        const [border, banner, icon, title] = STYLE[p.state] || STYLE.not_listed;
        const r = p.recipient;
        const initials = p.citizen.name.split(' ').filter(Boolean).map(s => s[0]).slice(0, 2).join('').toUpperCase();
        return `<div class="card border-2 ${border} overflow-hidden">
            <div class="px-5 py-2.5 flex items-center gap-2 font-semibold ${banner}"><i class="${icon} text-lg"></i>${title}</div>
            <div class="p-5 flex flex-wrap items-center gap-4">
                ${p.citizen.photo ? `<img src="${esc(p.citizen.photo)}" class="w-16 h-16 rounded-full object-cover" alt="">`
                    : `<div class="w-16 h-16 rounded-full bg-primary/10 text-primary font-bold text-xl flex items-center justify-center shrink-0">${esc(initials)}</div>`}
                <div class="min-w-0 flex-1">
                    <p class="text-lg font-semibold text-gray-800 dark:text-gray-100">${esc(p.citizen.name)}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">${esc([p.citizen.age !== null ? p.citizen.age + ' yrs' : null, p.citizen.zone].filter(Boolean).join(' · '))}</p>
                    <p class="text-sm text-gray-700 dark:text-gray-200 mt-1">${esc(p.message)}</p>
                    ${p.stub ? `<p class="text-xs text-primary mt-0.5"><i class="mgc_qrcode_2_line"></i> Claim stub ${esc(p.stub)}</p>` : ''}
                    ${r && r.qualified_by ? `<p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">${esc((r.code ? r.code + ' · ' : '') + r.qualified_by)}</p>` : ''}
                    ${r && r.claimed_at && r.released_by ? `<p class="text-xs text-gray-500 dark:text-gray-400">Released by ${esc(r.released_by)}</p>` : ''}
                </div>
                ${p.state === 'ready' ? `<button type="button" data-i="${i}" class="release-btn btn bg-success text-white text-base px-6 py-3"><i class="mgc_gift_line me-1"></i>Release</button>` : ''}
            </div>
        </div>`;
    }

    async function lookup(q) {
        const my = ++seq;
        if (q.trim().length < 2) { box.innerHTML = ''; people = []; return; }
        const res = await fetch(LOOKUP + '?q=' + encodeURIComponent(q.trim()), { headers: { Accept: 'application/json' } });
        if (my !== seq) return;
        people = await res.json();
        box.innerHTML = people.length ? people.map(card).join('')
            : '<div class="card p-6 text-center text-gray-400">No citizen found.</div>';
        if (people.length === 1 && people[0].scanned) beep(people[0].state === 'ready');
    }

    async function release(i) {
        const p = people[i];
        if (!p || p.state !== 'ready') return;
        const btn = box.querySelector(`.release-btn[data-i="${i}"]`);
        if (btn) { btn.disabled = true; btn.textContent = 'Releasing…'; }
        try {
            const res = await fetch(CLAIM.replace('__R__', p.recipient.id), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': TOKEN },
                body: JSON.stringify(p.stub ? { stub: p.stub } : { citizen_id: p.citizen.id }),
            });
            const d = await res.json();
            if (!res.ok || !d.ok) throw new Error(d.message || 'Not released.');
            claimed++;
            document.getElementById('c-claimed').textContent = claimed.toLocaleString();
            document.getElementById('c-bar').style.width = (TOTAL ? Math.round(claimed / TOTAL * 100) : 0) + '%';
            document.getElementById('recent-empty')?.remove();
            const now = new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
            document.getElementById('recent').insertAdjacentHTML('afterbegin',
                `<div class="flex justify-between gap-2"><span class="text-gray-700 dark:text-gray-200">${esc(p.citizen.name)}</span><span class="text-xs text-gray-400 whitespace-nowrap">${now}</span></div>`);
            box.innerHTML = `<div class="card border-2 border-success p-6 text-center">
                <i class="mgc_check_circle_line text-success text-5xl block mb-2"></i>
                <p class="text-lg font-semibold text-gray-800 dark:text-gray-100">${esc(d.message)}</p>
                <p class="text-sm text-gray-500 dark:text-gray-400">Ready for the next person.</p></div>`;
            people = [];
            input.value = '';
            input.focus();
        } catch (e) {
            Swal.fire({ title: 'Not released', text: e.message, icon: 'error' });
            lookup(input.value);
        }
    }

    // A short beep on scan: high = can claim, low = can't.
    function beep(ok) {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)(), o = ctx.createOscillator(), g = ctx.createGain();
            o.frequency.value = ok ? 880 : 220; g.gain.value = 0.08;
            o.connect(g); g.connect(ctx.destination); o.start(); o.stop(ctx.currentTime + (ok ? 0.12 : 0.35));
        } catch (e) {}
    }

    input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => lookup(input.value), 250); });
    input.addEventListener('keydown', e => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const ready = people.map((p, i) => [p, i]).filter(([p]) => p.state === 'ready');
        if (people.length === 1 && ready.length === 1) release(ready[0][1]);
    });
    box.addEventListener('click', e => { const b = e.target.closest('.release-btn'); if (b) release(Number(b.dataset.i)); });
    listenForScans({ skip: input, onScan: code => { input.value = code; lookup(code); input.focus(); } });
})();
</script>
@endpush
