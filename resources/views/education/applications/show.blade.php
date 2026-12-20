@extends('layouts.vertical', [
    'title'       => $application->studentName(),
    'tagline'     => ($application->program?->name ?? '') . ($application->program?->period() ? ' · ' . $application->program->period() : ''),
    'breadcrumbs' => [
        ['label' => 'Education Assistance',          'url' => route('education.dashboard')],
        ['label' => $application->program?->name ?? 'Program', 'url' => route('education.programs.show', $application->program_id)],
        ['label' => $application->studentName(),    'url' => ''],
    ],
    'mode'        => $mode ?? '',
    'demo'        => $demo ?? '',
])

@php
    $A = $application;
    $P = $A->program;
    $chk = $A->checklist();
    $have = $A->submitted->keyBy('id');
    $canEdit = auth()->user()->can('education.edit');
    $canApprove = auth()->user()->can('education.approve');
    $canRelease = auth()->user()->can('education.release');
    $slotsLeft = $P->slotsLeft();
    $released = $A->releases->sum('amount');
    $c = $A->citizen;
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
@if($errors->any())
<div class="mb-4 p-4 rounded-lg bg-danger/10 border border-danger/30">
    <ul class="text-sm text-danger list-disc pl-4 space-y-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif

{{-- ── Header ── --}}
<div class="card p-6 mb-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4 min-w-0">
            @if($c?->profile_url)
            <img src="{{ $c->profile_url }}" class="w-14 h-14 rounded-full object-cover" alt="">
            @else
            <div class="w-14 h-14 rounded-full bg-primary/10 text-primary font-bold text-lg flex items-center justify-center shrink-0">
                {{ collect(explode(' ', $A->studentName()))->filter()->map(fn($s) => mb_substr($s, 0, 1))->take(2)->implode('') }}
            </div>
            @endif
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-100">{{ $A->studentName() }}</h2>
                    @include('partials.dot-pill', ['label' => $A->statusLabel(), 'tone' => $A->statusTone()])
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    {{ collect([$c?->age !== null ? $c->age . ' yrs old' : null, $c ? ((int) $c->gender === 1 ? 'Male' : ((int) $c->gender === 2 ? 'Female' : null)) : null, $c?->full_address])->filter()->implode(' · ') }}
                </p>
                @if($c?->addressZone)
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Zone: <span class="font-medium text-gray-700 dark:text-gray-200">{{ $c->addressZone->description }}</span>@if($c->contact) · {{ $c->contact }}@endif</p>
                @endif
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            @if($c && auth()->user()->can('citizens.view'))
            <a href="{{ route('citizens.show', $c) }}" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white"><i class="mgc_user_3_line me-1"></i>Profile</a>
            @endif
            @if($canEdit)
            <a href="{{ route('education.applications.edit', $A) }}" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white"><i class="mgc_edit_line me-1"></i>Edit</a>
            @endif
            @can('education.delete')
            <button type="button" onclick="confirmDelete()" class="btn bg-danger/25 text-danger hover:bg-danger hover:text-white" title="Remove"><i class="mgc_delete_line"></i></button>
            <form id="delete-form" method="POST" action="{{ route('education.applications.destroy', $A) }}" class="hidden">@csrf @method('DELETE')</form>
            @endcan
        </div>
    </div>
</div>

<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">

        {{-- ── Status ── --}}
        <div class="card">
            <div class="card-header"><h4 class="card-title">Status</h4></div>
            <div class="p-6">
                <div class="flex flex-wrap items-center gap-3">
                    @include('partials.dot-pill', ['label' => $A->statusLabel(), 'tone' => $A->statusTone()])
                    @if($A->decided_at)
                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ $A->decided_at->format('M d, Y g:i A') }}{{ $A->decider ? ' by ' . $A->decider->name : '' }}</span>
                    @endif
                </div>
                @if($A->status_note)
                <p class="text-sm text-gray-600 dark:text-gray-300 mt-2">Reason: {{ $A->status_note }}</p>
                @endif
                @if($P->slots !== null)
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">Program slots: {{ $P->slots - $slotsLeft }} of {{ $P->slots }} taken · {{ $slotsLeft }} left</p>
                @endif

                @if($canApprove && $A->status !== 'released')
                <div class="flex flex-wrap gap-2 mt-4">
                    @if($A->status !== 'approved')
                    <button type="button" onclick="setStatus('approved')" class="btn bg-primary text-white" @if($chk['missing']) title="Requirements incomplete" @endif>
                        <i class="mgc_check_circle_line me-1"></i>Approve
                    </button>
                    @endif
                    @if($A->status !== 'waitlisted')
                    <button type="button" onclick="setStatus('waitlisted')" class="btn bg-warning/25 text-warning hover:bg-warning hover:text-white"><i class="mgc_time_line me-1"></i>Waitlist</button>
                    @endif
                    @if($A->status !== 'rejected')
                    <button type="button" onclick="setStatus('rejected')" class="btn bg-danger/25 text-danger hover:bg-danger hover:text-white"><i class="mgc_close_circle_line me-1"></i>Not approved</button>
                    @endif
                    @if($A->status !== 'pending')
                    <button type="button" onclick="setStatus('pending')" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white">Back to review</button>
                    @endif
                    @if($A->status !== 'cancelled')
                    <button type="button" onclick="setStatus('cancelled')" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white">Cancel</button>
                    @endif
                </div>
                @if($chk['missing'] && $A->status !== 'approved')
                <p class="text-xs text-warning mt-2">Approve is possible once all required items are checked. Missing: {{ implode(', ', $chk['missing']) }}.</p>
                @endif
                @elseif($canApprove && $A->status === 'released')
                <div class="mt-4">
                    <button type="button" onclick="setStatus('cancelled')" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white">Cancel</button>
                </div>
                @endif
                <form id="status-form" method="POST" action="{{ route('education.applications.status', $A) }}" class="hidden">
                    @csrf
                    <input type="hidden" name="status" id="status-input">
                    <input type="hidden" name="note" id="status-note">
                </form>
            </div>
        </div>

        {{-- ── School ── --}}
        <div class="card">
            <div class="card-header"><h4 class="card-title">School</h4></div>
            <div class="p-6 grid sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                @foreach([
                    ['School', $A->school_name],
                    ['School address', $A->school_address],
                    ['Location', $A->locationLabel()],
                    ['Level', $A->levelLabel() . ($A->year_level ? ' · ' . $A->year_level : '')],
                    ['Course / strand', $A->course],
                    ['General average', $A->gwa],
                    ['Parent / guardian', $A->guardian_name],
                    ['Guardian contact', $A->guardian_contact],
                ] as [$label, $value])
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">{{ $label }}</p>
                    <p class="text-gray-800 dark:text-gray-100">{{ $value ?: '—' }}</p>
                </div>
                @endforeach
                @if($A->remarks)
                <div class="sm:col-span-2">
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Remarks</p>
                    <p class="text-gray-800 dark:text-gray-100 whitespace-pre-line">{{ $A->remarks }}</p>
                </div>
                @endif
            </div>
        </div>

        {{-- ── Releases ── --}}
        <div class="card">
            <div class="card-header">
                <div class="flex justify-between items-center">
                    <h4 class="card-title">Releases <span class="text-sm font-normal text-gray-400">· ₱{{ number_format($released, 2) }} total</span></h4>
                    @if($canRelease && in_array($A->status, ['approved', 'released'], true))
                    <button type="button" data-fc-type="modal" data-fc-target="release-modal" class="btn btn-sm bg-success text-white"><i class="mgc_wallet_3_line me-1"></i>Record release</button>
                    @endif
                </div>
            </div>
            @if($A->releases->isEmpty())
            <div class="text-center py-10 text-gray-400 text-sm">
                <i class="mgc_wallet_3_line text-4xl mb-2 block opacity-30"></i>
                {{ in_array($A->status, ['approved'], true) ? 'Approved — not yet released.' : 'Nothing released yet. The student must be approved first.' }}
            </div>
            @else
            <div class="overflow-x-auto">
                <table class="table min-w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Date</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Received by</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Reference</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($A->releases as $r)
                        <tr>
                            <td class="px-5 py-3 text-gray-800 dark:text-gray-100 whitespace-nowrap">{{ $r->released_on->format('M d, Y') }}
                                <p class="text-xs text-gray-400">{{ $r->creator ? 'by ' . $r->creator->name : '' }}</p></td>
                            <td class="px-5 py-3 text-right font-medium text-gray-800 dark:text-gray-100 whitespace-nowrap">₱{{ number_format((float) $r->amount, 2) }}</td>
                            <td class="px-5 py-3 text-gray-700 dark:text-gray-300">{{ $r->received_by ?: '—' }}
                                @if($r->remarks)<p class="text-xs text-gray-400">{{ $r->remarks }}</p>@endif</td>
                            <td class="px-5 py-3 text-gray-700 dark:text-gray-300">{{ $r->reference ?: '—' }}</td>
                            <td class="px-5 py-3 text-right">
                                @if($canRelease)
                                <button type="button" onclick="removeRelease({{ $r->id }})" class="p-1.5 rounded text-gray-400 hover:text-danger hover:bg-danger/10" title="Remove"><i class="mgc_delete_line"></i></button>
                                <form id="release-del-{{ $r->id }}" method="POST" action="{{ route('education.applications.releases.destroy', [$A, $r]) }}" class="hidden">@csrf @method('DELETE')</form>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>

    <div class="space-y-6">
        {{-- ── Checklist ── --}}
        <div class="card">
            <div class="card-header">
                <div class="flex justify-between items-center">
                    <h4 class="card-title">Requirements</h4>
                    <span id="chk-progress">
                        @if($chk['total'])
                        @include('partials.dot-pill', ['label' => "{$chk['done']} / {$chk['total']}", 'tone' => $chk['missing'] ? 'yellow' : 'green'])
                        @endif
                    </span>
                </div>
            </div>
            <div class="p-5">
                @forelse($P->requirements as $r)
                <label class="flex items-start gap-2.5 py-1.5 {{ $canEdit ? 'cursor-pointer' : '' }} select-none">
                    <input type="checkbox" class="chk form-checkbox rounded text-success mt-0.5" value="{{ $r->id }}" @checked($have->has($r->id)) @disabled(!$canEdit)>
                    <span class="text-sm text-gray-700 dark:text-gray-200">{{ $r->name }}
                        @unless($r->is_required)<span class="text-xs text-gray-400">(optional)</span>@endunless
                        @if($have->has($r->id) && $have[$r->id]->pivot->created_at)
                        <span class="block text-xs text-gray-400">{{ $have[$r->id]->pivot->created_at->format('M d, Y') }}</span>
                        @endif
                    </span>
                </label>
                @empty
                <p class="text-sm text-gray-400">This program has no checklist.</p>
                @endforelse
                <p id="chk-missing" class="text-xs text-warning mt-3 {{ $chk['missing'] ? '' : 'hidden' }}">Missing: {{ implode(', ', $chk['missing']) }}</p>
                <p id="chk-done" class="text-xs text-success mt-3 {{ $chk['total'] && !$chk['missing'] ? '' : 'hidden' }}"><i class="mgc_check_circle_line"></i> All required items submitted.</p>
                @if($canEdit)<p class="text-xs text-gray-400 mt-3"><i class="mgc_save_line"></i> Each tick is saved right away and recorded in the Activity Logs.</p>@endif
            </div>
        </div>

        {{-- ── Program ── --}}
        <div class="card p-5 text-sm space-y-1">
            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Program</p>
            <a href="{{ route('education.programs.show', $P) }}" class="font-medium text-gray-800 dark:text-gray-100 hover:text-primary">{{ $P->name }}</a>
            <p class="text-gray-500 dark:text-gray-400">{{ $P->period() }}</p>
            <p class="text-gray-500 dark:text-gray-400">₱{{ number_format((float) $P->amount, 2) }} per release</p>
            <p class="text-xs text-gray-400 pt-2">Added {{ $A->created_at->format('M d, Y g:i A') }}{{ $A->creator ? ' by ' . $A->creator->name : '' }}</p>
        </div>

        @if($others->isNotEmpty())
        <div class="card">
            <div class="card-header"><h4 class="card-title">Other assistance</h4></div>
            <div class="p-5 space-y-2">
                @foreach($others as $o)
                <a href="{{ route('education.applications.show', $o) }}" class="flex justify-between items-center gap-2 text-sm hover:text-primary">
                    <span class="text-gray-700 dark:text-gray-200">{{ $o->program?->name }}{{ $o->program?->school_year ? ' (' . $o->program->school_year . ')' : '' }}</span>
                    @include('partials.dot-pill', ['label' => $o->statusLabel(), 'tone' => $o->statusTone()])
                </a>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</div>

{{-- ── Record release modal ── --}}
@if($canRelease && in_array($A->status, ['approved', 'released'], true))
<div id="release-modal" class="fc-modal hidden w-full h-full fixed top-0 start-0 z-50">
    <div class="fc-modal-open:opacity-100 fc-modal-open:duration-500 opacity-0 transition-all sm:max-w-lg sm:w-full m-3 sm:mx-auto">
        <form method="POST" action="{{ route('education.applications.releases.store', $A) }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-lg">
            @csrf
            <div class="flex justify-between items-center py-3 px-4 border-b dark:border-gray-700">
                <h3 class="font-bold text-gray-800 dark:text-white">Record release</h3>
                <button type="button" data-fc-dismiss="modal"><i class="mgc_close_line text-xl text-gray-500 dark:text-gray-400"></i></button>
            </div>
            <div class="p-4 grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Amount</label>
                    <input type="number" name="amount" value="{{ old('amount', (float) $P->amount) }}" min="0" step="0.01" required class="form-input w-full">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Release date</label>
                    <input type="date" name="released_on" value="{{ old('released_on', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required class="form-input w-full">
                </div>
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Received by</label>
                    <input type="text" name="received_by" value="{{ old('received_by') }}" maxlength="255" class="form-input w-full" placeholder="{{ $A->studentName() }}{{ $A->guardian_name ? ' or ' . $A->guardian_name : '' }}">
                    <p class="text-xs text-gray-400 mt-1">Leave blank if the student received it.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Voucher / reference no.</label>
                    <input type="text" name="reference" value="{{ old('reference') }}" maxlength="100" class="form-input w-full">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Remarks</label>
                    <input type="text" name="remarks" value="{{ old('remarks') }}" maxlength="500" class="form-input w-full">
                </div>
            </div>
            <div class="flex justify-end gap-2 py-3 px-4 border-t dark:border-gray-700">
                <button type="button" data-fc-dismiss="modal" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white">Cancel</button>
                <button type="submit" class="btn bg-success text-white"><i class="mgc_check_line me-1"></i>Save release</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('inline-scripts')
<script>
const swalColor = c => () => document.querySelector('.swal2-confirm').style.setProperty('background-color', c, 'important');

function setStatus(status) {
    const cfg = {
        approved:   { title: 'Approve this student?', text: 'They take one slot and can then be released the assistance.', btn: 'Yes, approve', color: '#727cf5' },
        waitlisted: { title: 'Put on the waitlist?', text: 'For when the slots are full. A note is optional.', btn: 'Waitlist', color: '#ffbc00', note: true },
        rejected:   { title: 'Mark as not approved?', text: 'Give the reason.', btn: 'Not approved', color: '#fa5c7c', note: true, required: true },
        cancelled:  { title: 'Cancel this record?', text: 'For example the student stopped school or moved away. Give the reason.', btn: 'Yes, cancel', color: '#fa5c7c', note: true, required: true },
        pending:    { title: 'Move back to review?', text: '', btn: 'Back to review', color: '#727cf5' },
    }[status];
    Swal.fire({
        title: cfg.title, text: cfg.text, icon: 'question',
        input: cfg.note ? 'text' : undefined,
        inputPlaceholder: cfg.note ? 'Reason' : undefined,
        inputValidator: cfg.required ? v => (!v || !v.trim()) && 'Give the reason.' : undefined,
        showCancelButton: true, confirmButtonText: cfg.btn, cancelButtonText: 'Back', reverseButtons: true,
        didOpen: swalColor(cfg.color),
    }).then(r => {
        if (!r.isConfirmed) return;
        document.getElementById('status-input').value = status;
        document.getElementById('status-note').value = cfg.note ? (r.value || '') : '';
        document.getElementById('status-form').submit();
    });
}

function confirmDelete() {
    Swal.fire({
        title: 'Remove this student from the program?',
        text: @js($A->releases->isNotEmpty() ? 'Assistance was already released. Remove the releases first, or set the status to Cancelled.' : 'The record will be removed.'),
        icon: 'warning', showCancelButton: true, confirmButtonText: 'Yes, remove', reverseButtons: true,
        didOpen: swalColor('#fa5c7c'),
    }).then(r => { if (r.isConfirmed) document.getElementById('delete-form').submit(); });
}

function removeRelease(id) {
    Swal.fire({
        title: 'Remove this release?', text: 'Use this only to fix a mistake.', icon: 'warning',
        showCancelButton: true, confirmButtonText: 'Yes, remove', reverseButtons: true,
        didOpen: swalColor('#fa5c7c'),
    }).then(r => { if (r.isConfirmed) document.getElementById('release-del-' + id).submit(); });
}

// Checklist: each tick saves at once.
const CHECK_URL = @json(route('education.applications.checklist', $A));
const PILL = { yellow: ['bg-yellow-100 text-yellow-800', 'bg-yellow-400'], green: ['bg-green-100 text-green-800', 'bg-green-400'] };
document.querySelectorAll('.chk').forEach(cb => cb.addEventListener('change', async () => {
    cb.disabled = true;
    try {
        const res = await fetch(CHECK_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
            body: JSON.stringify({ requirement_id: Number(cb.value), submitted: cb.checked }),
        });
        if (!res.ok) throw new Error();
        const d = await res.json();
        const tone = d.missing.length ? 'yellow' : 'green';
        document.getElementById('chk-progress').innerHTML = d.total
            ? `<span class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-full text-xs font-medium whitespace-nowrap ${PILL[tone][0]}"><span class="w-1.5 h-1.5 inline-block rounded-full ${PILL[tone][1]}"></span>${d.done} / ${d.total}</span>` : '';
        const miss = document.getElementById('chk-missing');
        miss.textContent = 'Missing: ' + d.missing.join(', ');
        miss.classList.toggle('hidden', !d.missing.length);
        document.getElementById('chk-done').classList.toggle('hidden', !(d.total && !d.missing.length));
        const name = cb.closest('label')?.querySelector('span')?.childNodes[0]?.textContent?.trim() || 'Requirement';
        window.Toast?.success(`${name}: ${cb.checked ? 'submitted' : 'removed'}`, { title: 'Saved', duration: 2500 });
    } catch (e) {
        cb.checked = !cb.checked;
        Swal.fire({ title: 'Not saved', text: 'Check the connection and try again.', icon: 'error',
            didOpen: () => document.querySelector('.swal2-confirm')?.style.setProperty('background-color', '#727cf5', 'important') });
    } finally {
        cb.disabled = false;
    }
}));

@if($errors->has('amount') || $errors->has('released_on'))
document.addEventListener('DOMContentLoaded', () => document.querySelector('[data-fc-target="release-modal"]')?.click());
@endif
</script>
@endpush
