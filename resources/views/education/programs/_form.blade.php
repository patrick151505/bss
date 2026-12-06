{{-- Program form, shared by create and edit. Expects $program and $requirements (rows: id, name, is_required). --}}
@php
    $P   = $program;
    $lbl = 'block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1';
    $levels = old('levels', $P->levels ?? []);
    $reqRows = old('requirements', $requirements->all());
@endphp

@if($errors->any())
<div class="mb-4 p-4 rounded-lg bg-danger/10 border border-danger/30">
    <ul class="text-sm text-danger list-disc pl-4 space-y-1">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</div>
@endif

<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="card">
            <div class="card-header"><h4 class="card-title">Program details</h4></div>
            <div class="p-6 grid sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="{{ $lbl }}">Program name <span class="text-danger">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $P->name) }}" maxlength="255" required class="form-input w-full" placeholder="e.g. Barangay Educational Assistance 2026">
                </div>
                <div>
                    <label class="{{ $lbl }}">School year</label>
                    <input type="text" name="school_year" value="{{ old('school_year', $P->school_year) }}" maxlength="20" class="form-input w-full" placeholder="2026-2027">
                </div>
                <div>
                    <label class="{{ $lbl }}">Term</label>
                    <select name="term" class="form-select w-full">
                        <option value="">—</option>
                        @foreach(\App\Models\EduProgram::TERMS as $t)
                        <option value="{{ $t }}" @selected(old('term', $P->term) === $t)>{{ $t }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="{{ $lbl }}">Amount per release <span class="text-danger">*</span></label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">₱</span>
                        <input type="number" name="amount" value="{{ old('amount', $P->amount !== null ? (float) $P->amount : '') }}" min="0" step="0.01" required class="form-input ps-7 w-full" placeholder="0.00">
                    </div>
                    <p class="text-xs text-gray-400 mt-1">Given to each student every release.</p>
                </div>
                <div>
                    <label class="{{ $lbl }}">Number of slots</label>
                    <input type="number" name="slots" value="{{ old('slots', $P->slots) }}" min="1" class="form-input w-full" placeholder="Leave blank for no limit">
                    <p class="text-xs text-gray-400 mt-1">Approved and released students take a slot.</p>
                </div>
                <div class="sm:col-span-2">
                    <label class="{{ $lbl }}">Levels covered <span class="text-danger">*</span></label>
                    <div class="flex flex-wrap gap-2">
                        @foreach(\App\Models\EduProgram::LEVELS as $key => $label)
                        <label class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-gray-200 dark:border-gray-700 cursor-pointer text-sm text-gray-700 dark:text-gray-200">
                            <input type="checkbox" name="levels[]" value="{{ $key }}" class="form-checkbox rounded text-primary" @checked(in_array($key, $levels, true))>
                            {{ $label }}
                        </label>
                        @endforeach
                    </div>
                </div>
                <div class="sm:col-span-2">
                    <label class="{{ $lbl }}">Description / who can apply</label>
                    <textarea name="description" rows="3" class="form-input w-full" placeholder="e.g. For residents enrolled in a public school with a general average of 85 or higher.">{{ old('description', $P->description) }}</textarea>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div class="flex justify-between items-center">
                    <div>
                        <h4 class="card-title">Requirements checklist</h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Ticked off per student. A student can only be approved once every <b>required</b> item is submitted.</p>
                    </div>
                    <button type="button" onclick="addReq()" class="btn btn-sm bg-primary/25 text-primary hover:bg-primary hover:text-white shrink-0"><i class="mgc_add_line me-1"></i>Add</button>
                </div>
            </div>
            <div class="p-6">
                <div id="req-list" class="space-y-2">
                    @foreach($reqRows as $i => $r)
                    @include('education.programs._req-row', ['i' => $i, 'r' => $r])
                    @endforeach
                </div>
                <p id="req-empty" class="text-sm text-gray-400 {{ count($reqRows) ? 'hidden' : '' }}">No requirements. Click Add to list the documents students must submit.</p>
            </div>
        </div>
    </div>

    <div class="space-y-6">
        <div class="card p-6">
            <label class="{{ $lbl }}">Status</label>
            <div class="space-y-2">
                @foreach([
                    'open'     => 'Accepting new beneficiaries.',
                    'closed'   => 'No new beneficiaries; existing ones can still be approved and released.',
                    'finished' => 'Done. Kept for the records and reports.',
                ] as $k => $hint)
                <label class="flex gap-3 p-3 rounded-lg border border-gray-200 dark:border-gray-700 cursor-pointer">
                    <input type="radio" name="status" value="{{ $k }}" class="form-radio text-primary mt-0.5" @checked(old('status', $P->status) === $k)>
                    <span>
                        <span class="block text-sm font-medium text-gray-800 dark:text-gray-100">{{ \App\Models\EduProgram::STATUSES[$k][0] }}</span>
                        <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $hint }}</span>
                    </span>
                </label>
                @endforeach
            </div>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn bg-primary text-white flex-1"><i class="mgc_check_line me-1"></i>Save program</button>
            <a href="{{ $P->exists ? route('education.programs.show', $P) : route('education.programs.index') }}" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white">Cancel</a>
        </div>
    </div>
</div>

<template id="req-tpl">@include('education.programs._req-row', ['i' => '__I__', 'r' => ['id' => null, 'name' => '', 'is_required' => true]])</template>

@push('inline-scripts')
<script>
let reqIndex = {{ count($reqRows) + 1000 }};
function addReq() {
    const html = document.getElementById('req-tpl').innerHTML.replaceAll('__I__', reqIndex++);
    const list = document.getElementById('req-list');
    list.insertAdjacentHTML('beforeend', html);
    list.lastElementChild.querySelector('input[type=text]').focus();
    document.getElementById('req-empty').classList.add('hidden');
}
function removeReq(btn) {
    btn.closest('.req-row').remove();
    document.getElementById('req-empty').classList.toggle('hidden', document.querySelectorAll('#req-list .req-row').length > 0);
}
function moveReq(btn, dir) {
    const row = btn.closest('.req-row');
    const other = dir < 0 ? row.previousElementSibling : row.nextElementSibling;
    if (!other) return;
    dir < 0 ? other.before(row) : other.after(row);
}
</script>
@endpush
