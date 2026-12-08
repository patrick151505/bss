@extends('layouts.vertical', [
    'title'       => 'Purposes',
    'tagline'     => 'The list staff pick from in "Purpose" on New Request and at the kiosk.',
    'breadcrumbs' => [
        ['label' => 'Documents',      'url' => route('documents.requests.index')],
        ['label' => 'Document Types', 'url' => route('documents.types.index')],
        ['label' => 'Purposes',       'url' => ''],
    ],
    'mode'        => $mode ?? '',
    'demo'        => $demo ?? '',
])

@section('content')

@if(session('success'))
<div class="mb-4 p-4 rounded-lg bg-success/10 border border-success/30 flex gap-3">
    <i class="mgc_check_circle_line text-success text-xl mt-0.5 shrink-0"></i>
    <p class="text-sm text-success font-medium">{{ session('success') }}</p>
</div>
@endif
@if(session('error'))
<div class="mb-4 p-4 rounded-lg bg-danger/10 border border-danger/30 flex gap-3">
    <i class="mgc_alert_line text-danger text-xl mt-0.5 shrink-0"></i>
    <p class="text-sm text-danger font-medium">{{ session('error') }}</p>
</div>
@endif
@if($errors->any())
<div class="mb-4 p-4 rounded-lg bg-danger/10 border border-danger/30 flex gap-3">
    <i class="mgc_alert_line text-danger text-xl mt-0.5 shrink-0"></i>
    <p class="text-sm text-danger font-medium">{{ $errors->first() }}</p>
</div>
@endif

<div class="mb-4">
    <a href="{{ route('documents.types.index') }}" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white">
        <i class="mgc_arrow_left_line"></i> Back to Document Types
    </a>
</div>

<div class="card">
    <div class="card-header">
        <div class="flex justify-between items-center gap-3 flex-wrap">
            <h4 class="card-title">
                Purposes
                <span class="text-sm font-normal text-gray-400">({{ $purposes->count() }})</span>
            </h4>
            <div class="flex items-center gap-2 flex-wrap">
                {{-- A–Z (default) or manual drag-and-drop order --}}
                <div class="inline-flex rounded-md border border-gray-300 dark:border-gray-600 overflow-hidden text-sm">
                    @foreach(['az' => ['mgc_sort_ascending_line', 'A–Z'], 'manual' => ['mgc_menu_line', 'Manual']] as $mode => [$icon, $label])
                    @php $on = ($mode === 'manual') === $manual; @endphp
                    @can('documents.edit')
                    <form method="POST" action="{{ route('documents.purposes.sort-mode') }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="mode" value="{{ $mode }}">
                        <button type="submit" class="px-3 py-1.5 flex items-center gap-1 {{ $on ? 'bg-primary text-white' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}"
                                title="{{ $mode === 'az' ? 'Sort the Purpose list alphabetically' : 'Arrange the Purpose list by dragging' }}">
                            <i class="{{ $icon }}"></i> {{ $label }}
                        </button>
                    </form>
                    @else
                    <span class="px-3 py-1.5 flex items-center gap-1 {{ $on ? 'bg-primary text-white' : 'text-gray-400' }}"><i class="{{ $icon }}"></i> {{ $label }}</span>
                    @endcan
                    @endforeach
                </div>
            @can('documents.create')
            <button type="button" class="btn bg-primary text-white" onclick="openPurposeModal()">
                <i class="mgc_add_line me-1"></i> Add Purpose
            </button>
            @endcan
            </div>
        </div>
        @if($manual)
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-2" id="drag-hint">
            <i class="mgc_information_line"></i> Drag a row by its <i class="mgc_menu_line"></i> handle to change the order. It saves by itself.
            <span id="order-saved" class="hidden text-success ms-1"><i class="mgc_check_line"></i> Order saved</span>
        </p>
        @endif
    </div>

    <div class="overflow-x-auto">
        <table class="table min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400 w-24">#</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Purpose</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Used on</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Status</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Actions</th>
                </tr>
            </thead>
            <tbody id="purpose-rows" class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse($purposes as $p)
                <tr data-id="{{ $p->id }}">
                    <td class="px-5 py-3 whitespace-nowrap text-gray-400">
                        @if($manual)
                        @can('documents.edit')
                        <span class="drag-handle inline-flex items-center gap-2 select-none" style="cursor:move" title="Drag to move">
                            <i class="mgc_menu_line text-lg"></i><span class="row-no">{{ $loop->iteration }}</span>
                        </span>
                        @else
                        {{ $loop->iteration }}
                        @endcan
                        @else
                        {{ $loop->iteration }}
                        @endif
                    </td>
                    <td class="px-5 py-3 text-gray-800 dark:text-gray-200 font-medium">{{ $p->name }}</td>
                    <td class="px-5 py-3 text-gray-600 dark:text-gray-300 whitespace-nowrap">
                        {{ number_format($p->used) }} {{ \Illuminate\Support\Str::plural('request', $p->used) }}
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap">
                        @if($p->is_active)
                        <span class="inline-flex items-center gap-1.5 py-1.5 px-3 rounded-full text-xs font-medium bg-green-100 text-green-800">
                            <span class="w-1.5 h-1.5 inline-block bg-green-400 rounded-full"></span>Shown
                        </span>
                        @else
                        <span class="inline-flex items-center gap-1.5 py-1.5 px-3 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                            <span class="w-1.5 h-1.5 inline-block bg-gray-400 rounded-full"></span>Hidden
                        </span>
                        @endif
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap">
                        <div class="flex justify-end gap-1">
                            @can('documents.edit')
                            <button type="button" class="btn btn-sm bg-primary/25 text-primary hover:bg-primary hover:text-white" title="Rename"
                                    data-purpose="{{ json_encode(['name' => $p->name, 'used' => $p->used, 'url' => route('documents.purposes.update', $p)]) }}"
                                    onclick="openPurposeModal(JSON.parse(this.dataset.purpose))">
                                <i class="mgc_edit_line"></i>
                            </button>
                            <form method="POST" action="{{ route('documents.purposes.toggle', $p) }}">
                                @csrf @method('PATCH')
                                <button type="submit" title="{{ $p->is_active ? 'Hide from the Purpose list' : 'Show in the Purpose list' }}"
                                        class="btn btn-sm {{ $p->is_active ? 'bg-warning/25 text-warning hover:bg-warning' : 'bg-success/25 text-success hover:bg-success' }} hover:text-white">
                                    <i class="{{ $p->is_active ? 'mgc_eye_close_line' : 'mgc_eye_2_line' }}"></i>
                                </button>
                            </form>
                            @endcan
                            @can('documents.delete')
                            <form method="POST" action="{{ route('documents.purposes.destroy', $p) }}" id="del-purpose-{{ $p->id }}">
                                @csrf @method('DELETE')
                                <input type="hidden" name="replace_with" value="">
                                <button type="button" title="Delete" class="btn btn-sm bg-danger/25 text-danger hover:bg-danger hover:text-white"
                                        data-name="{{ $p->name }}"
                                        onclick="deletePurpose({{ $p->id }}, this.dataset.name, {{ $p->used }})">
                                    <i class="mgc_delete_line"></i>
                                </button>
                            </form>
                            @endcan
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center py-12 text-gray-400">
                    <i class="mgc_box_3_line text-4xl mb-2 block opacity-30"></i>No purposes yet. Add one, or type a new purpose on New Request and it is saved here.
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card p-5 mt-6 text-sm text-gray-600 dark:text-gray-300 space-y-2">
    <p class="flex gap-2"><i class="mgc_information_line text-info shrink-0 mt-0.5"></i>
        A purpose typed on New Request that isn't on the list is added here automatically.</p>
    <p class="flex gap-2"><i class="mgc_information_line text-info shrink-0 mt-0.5"></i>
        <span><b>Hidden</b> purposes are not offered on New Request or the kiosk, but past requests keep them. Deleting a purpose that is already used asks which purpose its requests should have instead.</span></p>
    <p class="flex gap-2"><i class="mgc_information_line text-info shrink-0 mt-0.5"></i>
        <span>The order here is the order on New Request and the kiosk (the kiosk shows the first 12). <b>A–Z</b> sorts by name; <b>Manual</b> lets you drag rows, starting from the A–Z order.</span></p>
</div>

{{-- Add / rename --}}
<div id="purpose-modal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true">
    <div class="absolute inset-0 bg-black/50" onclick="closePurposeModal()"></div>
    <div class="relative flex items-center justify-center min-h-screen p-4 pointer-events-none">
        <form method="POST" id="purpose-form" action="{{ route('documents.purposes.store') }}"
              class="pointer-events-auto w-full max-w-md bg-white dark:bg-gray-800 rounded-xl shadow-lg">
            @csrf
            <input type="hidden" name="_method" id="purpose-method" value="POST">
            <div class="flex justify-between items-center py-3 px-4 border-b dark:border-gray-700">
                <h3 class="font-bold text-gray-800 dark:text-white" id="purpose-modal-title">Add Purpose</h3>
                <button type="button" onclick="closePurposeModal()"><i class="mgc_close_line text-xl text-gray-500 dark:text-gray-300"></i></button>
            </div>
            <div class="p-4 space-y-3">
                <div>
                    <label class="form-label text-sm" for="purpose-name">Purpose <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="purpose-name" class="form-input" maxlength="255" required
                           placeholder="e.g. For Employment">
                </div>
                <label id="purpose-update-wrap" class="hidden flex items-start gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" name="update_requests" value="1" class="form-checkbox rounded text-primary mt-0.5">
                    <span>Also change it on the <b id="purpose-used"></b> past requests that used the old name (e.g. to fix a spelling mistake).</span>
                </label>
            </div>
            <div class="flex justify-end gap-2 py-3 px-4 border-t dark:border-gray-700">
                <button type="button" onclick="closePurposeModal()" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white">Cancel</button>
                <button type="submit" class="btn bg-primary text-white"><i class="mgc_save_line me-1"></i> Save</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('inline-scripts')
@if($manual)
@can('documents.edit')
<script src="{{ asset('js/sortable.min.js') }}"></script>
<script>
(function () {
    const body = document.getElementById('purpose-rows');
    if (!body || !window.Sortable) return;
    let timer;
    Sortable.create(body, {
        handle: '.drag-handle',
        animation: 150,
        ghostClass: 'opacity-50',
        onEnd: function () {
            const rows = [...body.querySelectorAll('tr[data-id]')];
            rows.forEach((tr, i) => { const n = tr.querySelector('.row-no'); if (n) n.textContent = i + 1; });
            fetch(@json(route('documents.purposes.reorder')), {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ ids: rows.map(tr => +tr.dataset.id) }),
            }).then(r => {
                if (!r.ok) throw new Error();
                const s = document.getElementById('order-saved');
                s.classList.remove('hidden');
                clearTimeout(timer);
                timer = setTimeout(() => s.classList.add('hidden'), 2000);
            }).catch(() => Swal.fire({ title: 'The order was not saved', text: 'Refresh the page and try again.', icon: 'error',
                didOpen: () => document.querySelector('.swal2-confirm').style.setProperty('background-color', '#727cf5', 'important') }));
        },
    });
})();
</script>
@endcan
@endif
<script>
function openPurposeModal(p) {
    const form = document.getElementById('purpose-form');
    const wrap = document.getElementById('purpose-update-wrap');
    form.reset();
    if (p) {
        form.action = p.url;
        document.getElementById('purpose-method').value = 'PUT';
        document.getElementById('purpose-modal-title').textContent = 'Rename Purpose';
        document.getElementById('purpose-name').value = p.name;
        document.getElementById('purpose-used').textContent = p.used;
        wrap.classList.toggle('hidden', !p.used);
    } else {
        form.action = @json(route('documents.purposes.store'));
        document.getElementById('purpose-method').value = 'POST';
        document.getElementById('purpose-modal-title').textContent = 'Add Purpose';
        wrap.classList.add('hidden');
    }
    document.getElementById('purpose-modal').classList.remove('hidden');
    setTimeout(() => document.getElementById('purpose-name').focus(), 50);
}
function closePurposeModal() {
    document.getElementById('purpose-modal').classList.add('hidden');
}
document.addEventListener('keydown', e => { if (e.key === 'Escape') closePurposeModal(); });

// Every purpose, for the "move its requests to" choice when deleting one that is in use.
const ALL_PURPOSES = @json($purposes->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'active' => (bool) $p->is_active])->values());

function deletePurpose(id, name, used) {
    const swalColor = (c) => () => document.querySelector('.swal2-confirm').style.setProperty('background-color', c, 'important');
    const form = document.getElementById('del-purpose-' + id);

    if (used > 0) {
        // Like deleting a tag: its requests must move to another purpose first.
        const options = {};
        ALL_PURPOSES.filter(p => p.id !== id).forEach(p => { options[p.id] = p.name + (p.active ? '' : ' (hidden)'); });
        if (!Object.keys(options).length) {
            Swal.fire({ title: "Can't delete \"" + name + "\"", icon: 'info', didOpen: swalColor('#727cf5'),
                text: 'It is used on ' + used + ' request' + (used === 1 ? '' : 's') + '. Add another purpose first to move them to, or hide this one instead.' });
            return;
        }
        Swal.fire({
            title: 'Delete "' + name + '"?',
            html: 'It is used on <b>' + used + '</b> request' + (used === 1 ? '' : 's') + '.<br>Choose the purpose those requests will have instead:',
            icon: 'warning',
            input: 'select',
            inputOptions: options,
            inputPlaceholder: '— Choose a purpose —',
            inputValidator: v => !v && 'Choose a purpose to move the requests to.',
            showCancelButton: true,
            confirmButtonText: 'Move and delete',
            reverseButtons: true,
            didOpen: swalColor('#fa5c7c'),
        }).then(r => {
            if (!r.isConfirmed) return;
            form.querySelector('[name="replace_with"]').value = r.value;
            form.submit();
        });
        return;
    }

    Swal.fire({
        title: 'Delete "' + name + '"?',
        text: 'It will no longer be offered in the Purpose list.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, delete',
        reverseButtons: true,
        didOpen: swalColor('#fa5c7c'),
    }).then(r => { if (r.isConfirmed) form.submit(); });
}
</script>
@endpush
