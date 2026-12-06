@extends('layouts.vertical', [
    'title'       => $ayuda->name,
    'tagline'     => collect([$ayuda->distribution_date?->format('M d, Y'), $ayuda->unitLabel(), $ayuda->givenLabel()])->filter()->implode(' · '),
    'breadcrumbs' => [
        ['label' => 'Ayuda',      'url' => route('ayuda.index')],
        ['label' => $ayuda->name, 'url' => ''],
    ],
    'mode'        => $mode ?? '',
    'demo'        => $demo ?? '',
])

@php
    $A = $ayuda;
    $canEdit = auth()->user()->can('ayuda.edit');
    $canRelease = auth()->user()->can('ayuda.release');
    $pct = $totals['total'] ? round($totals['claimed'] / $totals['total'] * 100) : 0;
    $filtersOn = request()->hasAny(['search', 'zone', 'claimed']);
    $unitWord = \App\Models\Ayuda::UNIT_NOUNS[$A->unit][0];
@endphp

@section('content')

@foreach(['success' => ['success', 'mgc_check_circle_line'], 'error' => ['danger', 'mgc_alert_line']] as $key => [$tone, $icon])
@if(session($key))
<div class="mb-4 p-4 rounded-lg bg-{{ $tone }}/10 border border-{{ $tone }}/30 flex gap-3">
    <i class="{{ $icon }} text-{{ $tone }} text-xl mt-0.5 shrink-0"></i>
    <p class="text-sm text-{{ $tone }} font-medium">{{ session($key) }}</p>
</div>
@endif
@endforeach

{{-- ── Header ── --}}
<div class="card p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
                <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-100">{{ $A->name }}</h2>
                @include('partials.dot-pill', ['label' => $A->statusLabel(), 'tone' => $A->statusTone()])
            </div>
            <p class="text-sm text-gray-600 dark:text-gray-300 mt-1">
                <span class="font-medium">Given:</span> {{ $A->givenLabel() }} · {{ $A->unitLabel() }}
                @if($A->isGroup())<span class="text-gray-500 dark:text-gray-400">· {{ \App\Models\Ayuda::CLAIM_BY[$A->claim_by] }}</span>@endif
            </p>
            <p class="text-sm text-gray-600 dark:text-gray-300"><span class="font-medium">Who qualifies:</span> {{ implode(' · ', $A->rulesSummary()) }}</p>
            @if($A->description)<p class="text-sm text-gray-500 dark:text-gray-400 mt-1 whitespace-pre-line">{{ $A->description }}</p>@endif
            @if($A->list_generated_at)<p class="text-xs text-gray-400 mt-1">List updated {{ $A->list_generated_at->format('M d, Y g:i A') }}</p>@endif
        </div>
        <div class="flex flex-wrap gap-2">
            @if($canRelease && $A->status === 'open')
            <a href="{{ route('ayuda.claim', $A) }}" class="btn bg-success text-white"><i class="mgc_qrcode_line me-1"></i>Release / scan</a>
            @endif
            @if($canEdit)
                @if($A->status === 'draft')
                <button type="button" onclick="setStatus('open')" class="btn bg-primary text-white"><i class="mgc_play_line me-1"></i>Start distribution</button>
                @elseif($A->status === 'open')
                <button type="button" onclick="setStatus('closed')" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white"><i class="mgc_lock_line me-1"></i>Close</button>
                @else
                <button type="button" onclick="setStatus('open')" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white"><i class="mgc_unlock_line me-1"></i>Reopen</button>
                @endif
            @endif
            <a href="{{ route('ayuda.print', array_filter(['ayuda' => $A->id, 'zone' => request('zone'), 'claimed' => request('claimed')])) }}" target="_blank" class="btn bg-primary/25 text-primary hover:bg-primary hover:text-white"><i class="mgc_print_line me-1"></i>Print list</a>
            @if($canEdit && $A->status !== 'closed' && $totals['left'])
            <a href="{{ route('ayuda.stubs', array_filter(['ayuda' => $A->id, 'zone' => request('zone')])) }}" target="_blank" class="btn bg-primary/25 text-primary hover:bg-primary hover:text-white" title="QR claim stubs for those not yet claimed{{ request('zone') ? ' in this zone' : '' }}"><i class="mgc_qrcode_2_line me-1"></i>Print claim stubs</a>
            @endif
            @if($canEdit)
            <a href="{{ route('ayuda.edit', $A) }}" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white"><i class="mgc_edit_line me-1"></i>Edit</a>
            @endif
            @can('ayuda.delete')
            <button type="button" onclick="confirmDelete()" class="btn bg-danger/25 text-danger hover:bg-danger hover:text-white" title="Delete"><i class="mgc_delete_line"></i></button>
            <form id="delete-form" method="POST" action="{{ route('ayuda.destroy', $A) }}" class="hidden">@csrf @method('DELETE')</form>
            @endcan
        </div>
    </div>
    <form id="status-form" method="POST" action="{{ route('ayuda.status', $A) }}" class="hidden">@csrf<input type="hidden" name="status" id="status-input"></form>
</div>

{{-- ── Numbers ── --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    @foreach([
        ['On the list',  $A->unitCount($totals['total']),  'mgc_user_3_line',       'bg-primary/10', 'text-primary', null],
        ['Claimed',      number_format($totals['claimed']), 'mgc_check_circle_line', 'bg-success/10', 'text-success', 'yes'],
        ['Not yet',      number_format($totals['left']),    'mgc_time_line',         'bg-warning/10', 'text-warning', 'no'],
        ['Cash released', $A->givesCash() ? '₱' . number_format($totals['amount'], 2) : '—', 'mgc_coin_line', 'bg-info/10', 'text-info', null],
    ] as [$label, $value, $icon, $bg, $fg, $claimed])
    <a @if($claimed) href="{{ route('ayuda.show', array_merge(['ayuda' => $A->id], request()->only('zone'), ['claimed' => $claimed])) }}" @endif class="card p-5 block {{ $claimed ? 'hover:shadow-md transition' : '' }}">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-full {{ $bg }} flex items-center justify-center shrink-0"><i class="{{ $icon }} {{ $fg }} text-2xl"></i></div>
            <div class="min-w-0">
                <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">{{ $label }}</p>
                <p class="text-xl font-bold text-gray-800 dark:text-gray-100 truncate">{{ $value }}</p>
            </div>
        </div>
    </a>
    @endforeach
</div>

@if($stock->isNotEmpty())
{{-- ── Goods from Inventory ── --}}
<div class="card mb-6">
    <div class="card-header">
        <h4 class="card-title">Goods from Inventory</h4>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Stock is taken out when someone claims and put back when a claim is undone.</p>
    </div>
    <div class="overflow-x-auto">
        <table class="table min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    @foreach(['Item', 'Each gets', 'Given so far', 'Still needed', 'In stock now'] as $h)
                    <th class="px-5 py-3 {{ $loop->first ? 'text-left' : 'text-right' }} text-xs font-medium text-gray-500 uppercase dark:text-gray-400">{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @foreach($stock as $s)
                @php $short = $s['in_stock'] !== null && $s['needed'] > $s['in_stock']; @endphp
                <tr>
                    <td class="px-5 py-3 text-gray-800 dark:text-gray-100">
                        @can('inventory_items.view')
                        <a href="{{ route('inventory.items.edit', $s['item_id']) }}" class="hover:text-primary">{{ $s['name'] }}</a>
                        @else{{ $s['name'] }}@endcan
                    </td>
                    <td class="px-5 py-3 text-right text-gray-700 dark:text-gray-300">{{ number_format($s['each']) }} {{ $s['unit'] }}</td>
                    <td class="px-5 py-3 text-right text-gray-700 dark:text-gray-300">{{ number_format($s['given']) }} {{ $s['unit'] }}</td>
                    <td class="px-5 py-3 text-right text-gray-700 dark:text-gray-300">{{ number_format($s['needed']) }} {{ $s['unit'] }}</td>
                    <td class="px-5 py-3 text-right font-medium {{ $short ? 'text-danger' : 'text-success' }}">
                        @if($s['in_stock'] === null)<span class="text-gray-400">Item removed</span>
                        @else{{ number_format($s['in_stock']) }} {{ $s['unit'] }}
                            @if($short)<span class="block text-xs font-normal">short {{ number_format($s['needed'] - $s['in_stock']) }}</span>@endif
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if($stock->contains(fn ($s) => $s['in_stock'] !== null && $s['needed'] > $s['in_stock']))
    <div class="px-5 py-3 border-t border-gray-100 dark:border-gray-700 text-xs text-warning flex gap-2">
        <i class="mgc_alert_line text-base"></i>Not enough stock for everyone still on the list. Add stock in Inventory; a claim is refused when an item runs out.
    </div>
    @endif
</div>
@endif

<div class="grid lg:grid-cols-3 gap-6">
    {{-- ── Per zone ── --}}
    <div class="card self-start">
        <div class="card-header">
            <h4 class="card-title">Per zone</h4>
            <div class="w-full h-2 bg-gray-100 dark:bg-gray-700 rounded-full mt-3"><div class="h-2 rounded-full bg-success" style="width: {{ $pct }}%"></div></div>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $pct }}% claimed</p>
        </div>
        <div class="overflow-x-auto">
            <table class="table min-w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Zone</th>
                        <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">List</th>
                        <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Claimed</th>
                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Not yet</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($perZone as $z)
                    <tr class="{{ (int) request('zone') === (int) $z['id'] && $z['id'] ? 'bg-primary/5' : '' }}">
                        <td class="px-4 py-2">
                            @if($z['id'])
                            <a href="{{ route('ayuda.show', ['ayuda' => $A->id, 'zone' => $z['id']]) }}" class="text-gray-800 dark:text-gray-100 hover:text-primary">{{ $z['name'] }}</a>
                            @else<span class="text-gray-500">{{ $z['name'] }}</span>@endif
                        </td>
                        <td class="px-3 py-2 text-right text-gray-700 dark:text-gray-300">{{ number_format($z['total']) }}</td>
                        <td class="px-3 py-2 text-right text-success">{{ number_format($z['claimed']) }}</td>
                        <td class="px-4 py-2 text-right {{ $z['left'] ? 'text-warning' : 'text-gray-400' }}">
                            @if($z['left'] && $z['id'])<a href="{{ route('ayuda.show', ['ayuda' => $A->id, 'zone' => $z['id'], 'claimed' => 'no']) }}" class="hover:underline">{{ number_format($z['left']) }}</a>@else{{ number_format($z['left']) }}@endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="text-center py-8 text-gray-400 text-sm">The list is empty.</td></tr>
                    @endforelse
                </tbody>
                @if($perZone->count() > 1)
                <tfoot class="bg-gray-50 dark:bg-gray-700/50 font-semibold text-gray-800 dark:text-gray-100">
                    <tr>
                        <td class="px-4 py-2">Total</td>
                        <td class="px-3 py-2 text-right">{{ number_format($totals['total']) }}</td>
                        <td class="px-3 py-2 text-right">{{ number_format($totals['claimed']) }}</td>
                        <td class="px-4 py-2 text-right">{{ number_format($totals['left']) }}</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
        @if($canEdit && $A->status !== 'closed')
        <div class="p-4 border-t border-gray-100 dark:border-gray-700 space-y-2">
            <form method="POST" action="{{ route('ayuda.generate', $A) }}">
                @csrf
                <button type="submit" class="btn bg-primary/25 text-primary hover:bg-primary hover:text-white w-full"><i class="mgc_refresh_2_line me-1"></i>Update list from the rules</button>
            </form>
            <p class="text-xs text-gray-400">Adds people who now qualify (new residents, new tags…) and removes unclaimed ones who no longer do. Claimed and hand-added entries stay.</p>
            @if($totals['left'] && $A->status === 'draft')
            <button type="button" onclick="confirmClear()" class="text-xs text-danger hover:underline">Clear unclaimed list</button>
            <form id="clear-form" method="POST" action="{{ route('ayuda.clear', $A) }}" class="hidden">@csrf</form>
            @endif
        </div>
        @endif
    </div>

    {{-- ── Recipients ── --}}
    <div class="card lg:col-span-2">
        <div class="card-header">
            <div class="flex justify-between items-center gap-3">
                <h4 class="card-title">Recipients</h4>
                @if($canEdit && $A->status !== 'closed')
                <button type="button" data-fc-type="modal" data-fc-target="add-modal" class="btn btn-sm bg-primary text-white"><i class="mgc_add_line me-1"></i>Add by hand</button>
                @endif
            </div>
        </div>

        <form method="GET" class="px-6 pt-4 pb-2 flex flex-wrap gap-3 items-end">
            <div class="flex-1 min-w-[12rem]">
                <div class="relative">
                    <i class="mgc_search_line absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm pointer-events-none"></i>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Name…" class="form-input ps-9 text-sm w-full">
                </div>
            </div>
            <select name="zone" class="form-select text-sm w-40" onchange="this.form.submit()">
                <option value="">All zones</option>
                @foreach($zones as $z)
                <option value="{{ $z->id }}" @selected((int) request('zone') === $z->id)>{{ $z->description }}</option>
                @endforeach
            </select>
            <select name="claimed" class="form-select text-sm w-40" onchange="this.form.submit()">
                <option value="">Claimed or not</option>
                <option value="no" @selected(request('claimed') === 'no')>Not yet claimed</option>
                <option value="yes" @selected(request('claimed') === 'yes')>Claimed</option>
            </select>
            @if($filtersOn)
            <a href="{{ route('ayuda.show', $A) }}" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white"><i class="mgc_close_line me-1"></i>Clear</a>
            @endif
        </form>

        <div class="overflow-x-auto mt-2">
            <table class="table min-w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">{{ $A->isGroup() ? 'Head / receiver' : 'Name' }}</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Qualifies because</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Claimed</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($recipients as $r)
                    <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40">
                        <td class="px-5 py-3 align-top">
                            <p class="font-medium text-gray-800 dark:text-gray-100">
                                @if($r->citizen && auth()->user()->can('citizens.view'))
                                <a href="{{ route('citizens.show', $r->citizen_id) }}" class="hover:text-primary">{{ $r->receiverName() }}</a>
                                @else{{ $r->receiverName() }}@endif
                            </p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ collect([$r->unitCode(), $r->zone?->description])->filter()->implode(' · ') }}</p>
                        </td>
                        <td class="px-5 py-3 align-top text-xs text-gray-600 dark:text-gray-300 max-w-xs">
                            {{ $r->qualified_by ?: '—' }}
                            @if($r->added_manually)<span class="ms-1 inline-flex py-0.5 px-1.5 rounded text-[10px] font-medium bg-gray-100 text-gray-700">by hand</span>@endif
                        </td>
                        <td class="px-5 py-3 align-top">
                            @if($r->claimed_at)
                            @include('partials.dot-pill', ['label' => 'Claimed', 'tone' => 'green'])
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $r->claimed_at->format('M d, Y g:i A') }}</p>
                            @if($r->claimed_with_stub)<p class="text-xs text-gray-500 dark:text-gray-400"><i class="mgc_qrcode_2_line"></i> With claim stub</p>@endif
                            @if($r->claimed_by_citizen_id && $r->claimed_by_citizen_id !== $r->citizen_id)
                            <p class="text-xs text-gray-500 dark:text-gray-400">Received by {{ $r->claimedBy?->full_name }}</p>
                            @endif
                            @else
                            @include('partials.dot-pill', ['label' => 'Not yet', 'tone' => 'yellow'])
                            @endif
                        </td>
                        <td class="px-5 py-3 align-top text-right whitespace-nowrap">
                            @if($r->claimed_at && $canRelease && $A->status !== 'closed')
                            <button type="button" onclick="unclaim({{ $r->id }}, @js($r->receiverName()))" class="text-xs text-gray-500 hover:text-danger">Undo</button>
                            <form id="unclaim-{{ $r->id }}" method="POST" action="{{ route('ayuda.recipients.unclaim', [$A, $r]) }}" class="hidden">@csrf</form>
                            @elseif(!$r->claimed_at && $canEdit && $A->status !== 'closed')
                            <a href="{{ route('ayuda.stubs', ['ayuda' => $A->id, 'recipient' => $r->id]) }}" target="_blank" class="p-1.5 rounded text-gray-400 hover:text-primary hover:bg-primary/10 inline-block" title="Print claim stub ({{ $r->stub_code }})"><i class="mgc_qrcode_2_line"></i></a>
                            <button type="button" onclick="removeRecipient({{ $r->id }}, @js($r->receiverName()))" class="p-1.5 rounded text-gray-400 hover:text-danger hover:bg-danger/10" title="Remove from the list"><i class="mgc_delete_line"></i></button>
                            <form id="remove-{{ $r->id }}" method="POST" action="{{ route('ayuda.recipients.destroy', [$A, $r]) }}" class="hidden">@csrf @method('DELETE')</form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="text-center py-12 text-gray-400">
                        <i class="mgc_gift_line text-4xl mb-2 block opacity-30"></i>
                        {{ $filtersOn ? 'Nobody matches these filters.' : 'The list is empty. Nobody matched the rules; edit the rules or add people by hand.' }}
                    </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($recipients->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">{{ $recipients->links() }}</div>
        @endif
    </div>
</div>

{{-- ── Add by hand ── --}}
@if($canEdit && $A->status !== 'closed')
<div id="add-modal" class="fc-modal hidden w-full h-full fixed top-0 start-0 z-50">
    <div class="fc-modal-open:opacity-100 fc-modal-open:duration-500 opacity-0 transition-all sm:max-w-lg sm:w-full m-3 sm:mx-auto">
        <form method="POST" action="{{ route('ayuda.recipients.store', $A) }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-lg">
            @csrf
            <input type="hidden" name="citizen_id" id="add-citizen-id">
            <div class="flex justify-between items-center py-3 px-4 border-b dark:border-gray-700">
                <h3 class="font-bold text-gray-800 dark:text-white">Add by hand</h3>
                <button type="button" data-fc-dismiss="modal"><i class="mgc_close_line text-xl text-gray-500 dark:text-gray-400"></i></button>
            </div>
            <div class="p-4 space-y-3">
                <p class="text-xs text-gray-500 dark:text-gray-400">For someone who should receive but doesn’t match the rules.{{ $A->isGroup() ? ' Their whole ' . $unitWord . ' is added, received by the head.' : '' }}</p>
                <div class="relative">
                    <i class="mgc_search_line absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm pointer-events-none"></i>
                    <input type="text" id="add-search" autocomplete="off" class="form-input ps-9 w-full" placeholder="Search name or contact no.">
                </div>
                <div id="add-results" class="space-y-1 max-h-64 overflow-y-auto"></div>
                <input type="text" name="remarks" maxlength="500" class="form-input w-full" placeholder="Reason (optional), e.g. approved by the Kapitan">
            </div>
            <div class="flex justify-end gap-2 py-3 px-4 border-t dark:border-gray-700">
                <button type="button" data-fc-dismiss="modal" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white">Cancel</button>
                <button type="submit" id="add-submit" disabled class="btn bg-primary text-white disabled:opacity-50">Add to the list</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('inline-scripts')
<script>
const swalColor = c => () => document.querySelector('.swal2-confirm').style.setProperty('background-color', c, 'important');
const ask = (opts, onYes) => Swal.fire(Object.assign({ icon: 'question', showCancelButton: true, reverseButtons: true, cancelButtonText: 'Back' }, opts))
    .then(r => { if (r.isConfirmed) onYes(r); });

function setStatus(s) {
    const cfg = {
        open:   ['Start the distribution?', 'Staff with the Release permission can then scan IDs and mark people as claimed.', 'Start', '#0acf97'],
        closed: ['Close this ayuda?', 'No more claims can be made. You can reopen it later.', 'Close', '#727cf5'],
    }[s];
    ask({ title: cfg[0], text: cfg[1], confirmButtonText: cfg[2], didOpen: swalColor(cfg[3]) }, () => {
        document.getElementById('status-input').value = s;
        document.getElementById('status-form').submit();
    });
}
function confirmDelete() {
    ask({ title: 'Delete this ayuda?', text: 'Only an ayuda with no claims can be deleted.', icon: 'warning', confirmButtonText: 'Yes, delete', didOpen: swalColor('#fa5c7c') },
        () => document.getElementById('delete-form').submit());
}
function confirmClear() {
    ask({ title: 'Clear the unclaimed list?', text: 'Everyone not yet claimed is removed, including hand-added people. Use “Update list” to make it again.', icon: 'warning', confirmButtonText: 'Clear', didOpen: swalColor('#fa5c7c') },
        () => document.getElementById('clear-form').submit());
}
function unclaim(id, name) {
    ask({ title: 'Undo this claim?', text: name + ' will show as not yet claimed. Use this only to fix a mistake.', icon: 'warning', confirmButtonText: 'Undo claim', didOpen: swalColor('#fa5c7c') },
        () => document.getElementById('unclaim-' + id).submit());
}
function removeRecipient(id, name) {
    ask({ title: 'Remove from the list?', text: name + ' will no longer be on this ayuda’s list.', icon: 'warning', confirmButtonText: 'Remove', didOpen: swalColor('#fa5c7c') },
        () => document.getElementById('remove-' + id).submit());
}

// Add by hand: search citizens and show whether they (or their family / household) are already listed.
(function () {
    const input = document.getElementById('add-search');
    if (!input) return;
    const URL_ = @json(route('ayuda.citizens', $A));
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    let timer = null, seq = 0, list = [];
    input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(async () => {
            const my = ++seq, q = input.value.trim(), box = document.getElementById('add-results');
            if (q.length < 2) { box.innerHTML = ''; return; }
            list = await (await fetch(URL_ + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } })).json();
            if (my !== seq) return;
            box.innerHTML = list.length ? list.map((p, i) => {
                const listed = p.recipient !== null, noUnit = p.state === 'no_unit';
                return `<button type="button" data-i="${i}" ${listed || noUnit ? 'disabled' : ''} class="w-full text-left px-3 py-2 rounded-md border border-transparent hover:bg-gray-50 dark:hover:bg-gray-700/50 disabled:opacity-60 disabled:cursor-not-allowed">
                    <span class="font-medium text-gray-800 dark:text-gray-100">${esc(p.citizen.name)}</span>
                    <span class="block text-xs ${listed || noUnit ? 'text-warning' : 'text-gray-500 dark:text-gray-400'}">${esc(listed ? 'Already on the list' + (p.recipient.is_receiver ? '' : ' (with ' + p.recipient.receiver + ')') : (noUnit ? p.message : [p.citizen.age !== null ? p.citizen.age + ' yrs' : null, p.citizen.zone].filter(Boolean).join(' · ')))}</span>
                </button>`;
            }).join('') : '<p class="text-sm text-gray-400 px-1">No citizen found.</p>';
        }, 250);
    });
    document.getElementById('add-results').addEventListener('click', e => {
        const b = e.target.closest('[data-i]'); if (!b || b.disabled) return;
        document.querySelectorAll('#add-results [data-i]').forEach(x => x.classList.remove('border-primary', 'bg-primary/5'));
        b.classList.add('border-primary', 'bg-primary/5');
        document.getElementById('add-citizen-id').value = list[b.dataset.i].citizen.id;
        document.getElementById('add-submit').disabled = false;
    });
})();
</script>
@endpush
