{{--
    Beneficiary form, shared by create and edit.
    Expects $application, $programs (with requirements), $schools, $locations, $checked, $student (array|null).
--}}
@php
    $A   = $application;
    $lbl = 'block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1';
    $studentInit = old('citizen_id') ? ($student && (int) $student['id'] === (int) old('citizen_id') ? $student : null) : $student;
    $programJson = $programs->map(fn($p) => [
        'id' => $p->id, 'name' => $p->name, 'period' => $p->period(), 'amount' => (float) $p->amount,
        'levels' => $p->levels ?? [], 'slots' => $p->slots, 'left' => $p->slotsLeft(), 'status' => $p->statusLabel(),
        'requirements' => $p->requirements->map(fn($r) => ['id' => $r->id, 'name' => $r->name, 'required' => $r->is_required])->values(),
    ])->values();
    $checkedNow = array_map('intval', old('submitted', $checked));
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

        {{-- Program --}}
        <div class="card">
            <div class="card-header"><h4 class="card-title">Program</h4></div>
            <div class="p-6">
                @if($A->exists)
                <input type="hidden" name="program_id" value="{{ $A->program_id }}">
                <p class="font-medium text-gray-800 dark:text-gray-100">{{ $A->program?->name }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $A->program?->period() }} · the program can’t be changed after the student was added</p>
                @elseif($programs->isEmpty())
                <p class="text-sm text-danger">No open program. Create a program (or open one) first.</p>
                @else
                <select name="program_id" id="program_id" class="form-select w-full" required>
                    <option value="">Choose a program…</option>
                    @foreach($programs as $p)
                    <option value="{{ $p->id }}" @selected((int) old('program_id', $A->program_id) === $p->id)>{{ $p->name }}{{ $p->period() ? ' — ' . $p->period() : '' }}</option>
                    @endforeach
                </select>
                <p id="program-info" class="text-xs text-gray-500 dark:text-gray-400 mt-2"></p>
                @endif
            </div>
        </div>

        {{-- Student --}}
        <div class="card">
            <div class="card-header"><h4 class="card-title">Student</h4></div>
            <div class="p-6">
                <input type="hidden" name="citizen_id" id="citizen_id" value="{{ $studentInit['id'] ?? '' }}">
                <div id="student-chip" class="hidden items-center gap-4 p-3 rounded-lg border border-gray-200 dark:border-gray-700">
                    <img id="sc-photo" class="w-12 h-12 rounded-full object-cover hidden" alt="">
                    <div id="sc-initials" class="w-12 h-12 rounded-full bg-primary/10 text-primary font-bold flex items-center justify-center shrink-0"></div>
                    <div class="min-w-0 flex-1">
                        <p id="sc-name" class="font-semibold text-gray-800 dark:text-gray-100"></p>
                        <p id="sc-meta" class="text-xs text-gray-500 dark:text-gray-400"></p>
                        <p id="sc-history" class="text-xs text-gray-500 dark:text-gray-400 mt-0.5"></p>
                    </div>
                    @unless($A->exists)
                    <button type="button" onclick="clearStudent()" class="btn btn-sm bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white">Change</button>
                    @endunless
                </div>
                <div id="student-search-wrap">
                    <div class="relative">
                        <i class="mgc_search_line absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm pointer-events-none"></i>
                        <input type="text" id="student-search" autocomplete="off" class="form-input ps-9 w-full"
                               placeholder="Search name or contact no., or scan the Barangay ID">
                    </div>
                    <div id="student-results" class="mt-2 space-y-1"></div>
                    <p class="text-xs text-gray-400 mt-1">The student must be in the citizen records. Add them on the Citizens page first if they are not.</p>
                </div>
            </div>
        </div>

        {{-- School --}}
        <div class="card">
            <div class="card-header"><h4 class="card-title">School</h4></div>
            <div class="p-6 grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="{{ $lbl }}">Level <span class="text-danger">*</span></label>
                    <select name="level" id="level" class="form-select w-full" required>
                        <option value="">—</option>
                        @foreach(\App\Models\EduProgram::LEVELS as $k => $label)
                        <option value="{{ $k }}" @selected(old('level', $A->level) === $k)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="{{ $lbl }}">Grade / year level</label>
                    <input type="text" name="year_level" value="{{ old('year_level', $A->year_level) }}" maxlength="50" class="form-input w-full" placeholder="e.g. Grade 11, 2nd year">
                </div>
                <div class="sm:col-span-2">
                    <label class="{{ $lbl }}">School name <span class="text-danger">*</span></label>
                    <input type="text" name="school_name" id="school_name" list="school-list" value="{{ old('school_name', $A->school_name) }}" maxlength="255" required autocomplete="off" class="form-input w-full" placeholder="Start typing — schools used before are suggested">
                    <datalist id="school-list">
                        @foreach($schools as $s)<option value="{{ $s['name'] }}">@endforeach
                    </datalist>
                </div>
                <div class="sm:col-span-2">
                    <label class="{{ $lbl }}">School address</label>
                    <input type="text" name="school_address" id="school_address" value="{{ old('school_address', $A->school_address) }}" maxlength="255" class="form-input w-full" placeholder="Town / city">
                </div>
                <div class="sm:col-span-2">
                    <label class="{{ $lbl }}">Where is the school? <span class="text-danger">*</span></label>
                    <div class="grid sm:grid-cols-3 gap-2">
                        @foreach($locations as $k => $label)
                        <label class="flex items-center gap-2 px-3 py-2.5 rounded-lg border border-gray-200 dark:border-gray-700 cursor-pointer text-sm text-gray-700 dark:text-gray-200">
                            <input type="radio" name="school_location" value="{{ $k }}" class="form-radio text-primary" @checked(old('school_location', $A->school_location) === $k)>
                            {{ $label }}
                        </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label class="{{ $lbl }}">Course / strand</label>
                    <input type="text" name="course" value="{{ old('course', $A->course) }}" maxlength="255" class="form-input w-full" placeholder="e.g. BS Education, STEM">
                </div>
                <div>
                    <label class="{{ $lbl }}">General average</label>
                    <input type="text" name="gwa" value="{{ old('gwa', $A->gwa) }}" maxlength="20" class="form-input w-full" placeholder="e.g. 89 or 1.75">
                </div>
            </div>
        </div>

        {{-- Parent / guardian --}}
        <div class="card">
            <div class="card-header"><h4 class="card-title">Parent / guardian</h4></div>
            <div class="p-6 grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="{{ $lbl }}">Name</label>
                    <input type="text" name="guardian_name" value="{{ old('guardian_name', $A->guardian_name) }}" maxlength="255" class="form-input w-full">
                </div>
                <div>
                    <label class="{{ $lbl }}">Contact no.</label>
                    <input type="text" name="guardian_contact" value="{{ old('guardian_contact', $A->guardian_contact) }}" maxlength="50" class="form-input w-full">
                </div>
                <div class="sm:col-span-2">
                    <label class="{{ $lbl }}">Remarks</label>
                    <textarea name="remarks" rows="2" class="form-input w-full">{{ old('remarks', $A->remarks) }}</textarea>
                </div>
            </div>
        </div>
    </div>

    {{-- Checklist + save --}}
    <div class="space-y-6">
        <div class="card lg:sticky lg:top-20">
            <div class="card-header">
                <div class="flex justify-between items-center">
                    <h4 class="card-title">Requirements</h4>
                    <span id="req-progress" class="text-xs font-medium text-gray-500 dark:text-gray-400"></span>
                </div>
            </div>
            <div class="p-5">
                <div id="req-box" class="space-y-1"></div>
                <p id="req-none" class="text-sm text-gray-400">Choose a program to see its checklist.</p>
                <p id="req-missing" class="hidden text-xs text-warning mt-3"></p>
                @if($A->exists)
                <p class="text-xs text-gray-400 mt-3"><i class="mgc_save_line"></i> Each tick is saved right away and recorded in the Activity Logs.</p>
                @else
                <p class="text-xs text-gray-400 mt-3">Ticked items are saved with the student when you press Save.</p>
                @endif
            </div>
            <div class="p-5 border-t border-gray-100 dark:border-gray-700 space-y-2">
                <button type="submit" name="after" value="show" class="btn bg-primary text-white w-full"><i class="mgc_check_line me-1"></i>Save</button>
                @unless($A->exists)
                <button type="submit" name="after" value="another" class="btn bg-primary/25 text-primary hover:bg-primary hover:text-white w-full"><i class="mgc_add_line me-1"></i>Save &amp; add another</button>
                @endunless
                <a href="{{ $A->exists ? route('education.applications.show', $A) : (request('program') ? route('education.programs.show', request('program')) : route('education.applications.index')) }}" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white w-full">Cancel</a>
            </div>
        </div>
    </div>
</div>

@push('inline-scripts')
@include('partials.scan-anywhere')
<script>
const STUDENTS_URL = @json(route('education.citizens'));
const PROGRAMS = @json($programJson);
const SCHOOLS = @json($schools);
const LEVELS = @json(\App\Models\EduProgram::LEVELS);
let CHECKED = new Set(@json($checkedNow));
const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const peso = v => '₱' + Number(v).toLocaleString(undefined, { minimumFractionDigits: 2 });

// ── Program: levels, slots and checklist ─────────────────────────────
function currentProgram() {
    const sel = document.getElementById('program_id');
    const id = sel ? Number(sel.value) : {{ (int) $A->program_id }};
    return PROGRAMS.find(p => p.id === id) || null;
}
function renderProgram() {
    const p = currentProgram();
    const info = document.getElementById('program-info');
    if (info) info.textContent = p ? [p.period, peso(p.amount) + ' per release', p.slots ? `${p.left} of ${p.slots} slots left` : 'no slot limit'].filter(Boolean).join(' · ') : '';

    // Only the levels the program covers.
    const level = document.getElementById('level');
    [...level.options].forEach(o => { if (o.value) o.hidden = !!p && !p.levels.includes(o.value); });
    if (p && level.value && !p.levels.includes(level.value)) level.value = '';
    if (p && p.levels.length === 1) level.value = p.levels[0];

    const box = document.getElementById('req-box');
    document.getElementById('req-none').classList.toggle('hidden', !!p);
    if (!p) { box.innerHTML = ''; updateProgress(); return; }
    box.innerHTML = p.requirements.length ? p.requirements.map(r => `
        <label class="flex items-start gap-2.5 py-1.5 cursor-pointer select-none">
            <input type="checkbox" name="submitted[]" value="${r.id}" class="req-check form-checkbox rounded text-success mt-0.5" ${CHECKED.has(r.id) ? 'checked' : ''}>
            <span class="text-sm text-gray-700 dark:text-gray-200">${esc(r.name)}${r.required ? '' : ' <span class="text-xs text-gray-400">(optional)</span>'}</span>
        </label>`).join('')
        : '<p class="text-sm text-gray-400">This program has no checklist.</p>';
    updateProgress();
}
function updateProgress() {
    const p = currentProgram();
    const checks = [...document.querySelectorAll('.req-check')];
    CHECKED = new Set(checks.filter(c => c.checked).map(c => Number(c.value)));
    const prog = document.getElementById('req-progress'), miss = document.getElementById('req-missing');
    if (!p || !p.requirements.length) { prog.textContent = ''; miss.classList.add('hidden'); return; }
    const missing = p.requirements.filter(r => r.required && !CHECKED.has(r.id));
    prog.textContent = `${CHECKED.size} / ${p.requirements.length}`;
    prog.className = 'text-xs font-medium ' + (missing.length ? 'text-warning' : 'text-success');
    miss.textContent = missing.length ? `Still missing ${missing.length} required item${missing.length > 1 ? 's' : ''}. The student can be saved now and approved once complete.` : '';
    miss.classList.toggle('hidden', !missing.length);
}
document.getElementById('program_id')?.addEventListener('change', renderProgram);
document.getElementById('req-box').addEventListener('change', updateProgress);

// Editing a student: each tick saves at once (and is logged), like on the beneficiary page.
const CHECK_URL = @json($A->exists ? route('education.applications.checklist', $A) : null);
if (CHECK_URL) document.getElementById('req-box').addEventListener('change', async e => {
    const cb = e.target.closest('.req-check');
    if (!cb) return;
    const name = cb.closest('label')?.querySelector('span')?.childNodes[0]?.textContent?.trim() || 'Requirement';
    cb.disabled = true;
    try {
        const res = await fetch(CHECK_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
            body: JSON.stringify({ requirement_id: Number(cb.value), submitted: cb.checked }),
        });
        if (!res.ok) throw new Error();
        window.Toast?.success(`${name}: ${cb.checked ? 'submitted' : 'removed'}`, { title: 'Saved', duration: 2500 });
    } catch (err) {
        cb.checked = !cb.checked;
        updateProgress();
        Swal.fire({
            title: 'Not saved', text: 'Check the connection and try again.', icon: 'error',
            didOpen: () => document.querySelector('.swal2-confirm')?.style.setProperty('background-color', '#727cf5', 'important'),
        });
    } finally {
        cb.disabled = false;
    }
});

// ── School: picking a known school fills its address and location ─────
document.getElementById('school_name').addEventListener('change', e => {
    const s = SCHOOLS.find(x => x.name.toLowerCase() === e.target.value.trim().toLowerCase());
    if (!s) return;
    const addr = document.getElementById('school_address');
    if (!addr.value && s.address) addr.value = s.address;
    const r = document.querySelector(`input[name=school_location][value="${s.location}"]`);
    if (r) r.checked = true;
});

// ── Student picker ─────────────────────────────────────────────────────
function showStudent(s) {
    document.getElementById('citizen_id').value = s.id;
    const chip = document.getElementById('student-chip');
    chip.classList.remove('hidden'); chip.classList.add('flex');
    document.getElementById('student-search-wrap').classList.add('hidden');
    document.getElementById('sc-name').textContent = s.name;
    document.getElementById('sc-meta').textContent = [s.age !== null ? s.age + ' yrs' : null, s.sex, s.zone || s.address].filter(Boolean).join(' · ');
    document.getElementById('sc-history').innerHTML = s.history.length
        ? 'Before: ' + s.history.map(h => `<a href="${esc(h.url)}" target="_blank" class="text-primary hover:underline">${esc(h.program)}</a> (${esc(h.status)})`).join(', ')
        : 'First time in Education Assistance';
    const img = document.getElementById('sc-photo'), ini = document.getElementById('sc-initials');
    if (s.photo) { img.src = s.photo; img.classList.remove('hidden'); ini.classList.add('hidden'); }
    else { img.classList.add('hidden'); ini.classList.remove('hidden'); ini.textContent = s.name.split(' ').filter(Boolean).map(x => x[0]).slice(0, 2).join('').toUpperCase(); }
}
function clearStudent() {
    document.getElementById('citizen_id').value = '';
    const chip = document.getElementById('student-chip');
    chip.classList.add('hidden'); chip.classList.remove('flex');
    document.getElementById('student-search-wrap').classList.remove('hidden');
    document.getElementById('student-results').innerHTML = '';
    const s = document.getElementById('student-search'); s.value = ''; s.focus();
}
let searchSeq = 0, searchTimer = null, lastResults = [];
async function searchStudents(q) {
    const seq = ++searchSeq, box = document.getElementById('student-results');
    if (q.trim().length < 2) { box.innerHTML = ''; return []; }
    const list = await (await fetch(STUDENTS_URL + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } })).json();
    if (seq !== searchSeq) return list;
    lastResults = list;
    box.innerHTML = list.length ? list.map((s, i) => `
        <button type="button" data-i="${i}" class="w-full text-left px-3 py-2 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700/50 flex justify-between gap-3">
            <span><span class="font-medium text-gray-800 dark:text-gray-100">${esc(s.name)}</span>
            <span class="block text-xs text-gray-500 dark:text-gray-400">${esc([s.age !== null ? s.age + ' yrs' : null, s.sex, s.zone || s.address].filter(Boolean).join(' · '))}</span></span>
            <span class="text-xs text-gray-400 whitespace-nowrap">${s.history.length ? s.history.length + ' before' : ''}</span>
        </button>`).join('')
        : '<p class="text-sm text-gray-400 px-1">No citizen found.</p>';
    return list;
}
document.getElementById('student-search').addEventListener('input', e => {
    clearTimeout(searchTimer); searchTimer = setTimeout(() => searchStudents(e.target.value), 250);
});
document.getElementById('student-results').addEventListener('click', e => {
    const b = e.target.closest('[data-i]'); if (b) showStudent(lastResults[b.dataset.i]);
});
@unless($A->exists)
listenForScans({
    skip: null,
    onScan: async code => {
        const list = await searchStudents(code);
        const s = list.find(x => x.qrcode === code);
        if (s) showStudent(s);
        else document.getElementById('student-results').innerHTML = '<p class="text-sm text-danger px-1">No citizen found for this ID.</p>';
    },
});
@endunless

@if($studentInit)
showStudent(@json($studentInit));
@endif
renderProgram();
</script>
@endpush
