@extends('layouts.vertical', ['title' => ($type->exists ? 'Edit' : 'Create') . ' Document Type', 'sub_title' => 'Documents', 'mode' => $mode ?? '', 'demo' => $demo ?? ''])

@section('css')
<link href="https://cdn.jsdelivr.net/npm/summernote@0.9.0/dist/summernote-lite.min.css" rel="stylesheet">
<style>
#editor-wrapper {
    background: #e5e7eb;
    border-top: 1px solid #e5e7eb;
}
html[data-mode="dark"] #editor-wrapper { background: #262f3d; border-top-color: #374151; }

/* Paper sheet */
.note-editable {
    width: 8.5in !important;
    min-height: 11in !important;
    height: auto !important;
    max-height: none !important;
    overflow: visible !important;
    margin: 0 auto !important;
    box-shadow: 0 0 12px rgba(0,0,0,0.15) !important;
    font-family: "Times New Roman", Times, serif !important;
    font-size: 14px !important;
    line-height: 1.8 !important;
    color: #111827 !important;
    box-sizing: border-box !important;
    background-color: #fff !important;
}
.note-editing-area {
    height: auto !important;
    overflow: visible !important;
}
.note-codable {
    height: auto !important;
    min-height: 600px !important;
}

/* Editor area background */
.note-editing-area { background: #e5e7eb !important; padding: 24px !important; }
html[data-mode="dark"] .note-editing-area { background: #262f3d !important; }

/* Toolbar — flush against the card edges, pinned to the top while scrolling */
.note-toolbar {
    background: #f9fafb !important;
    border-bottom: 1px solid #e5e7eb !important;
    border-radius: 0 !important;
    position: sticky !important;
    top: 0 !important;
    z-index: 20 !important;
}
html[data-mode="dark"] .note-toolbar { background: #1e2530 !important; border-bottom: 1px solid #374151 !important; }

.note-statusbar { display: none !important; }
.note-editor.note-frame { border: none !important; border-radius: 0 !important; }

/* ── Fullscreen mode ── */
/* Toolbar pins to the very top of the fullscreen overlay. */
.note-editor.note-fullscreen .note-toolbar { top: 0 !important; }

/* Fullscreen editing area must be a fixed-height scroll container.
   The base .note-editing-area rule forces height:auto/overflow:visible, which
   kills scrolling — override both here so the grey area scrolls with the paper.
   Height = full viewport minus the toolbar (~42px). */
.note-editor.note-fullscreen .note-editing-area {
    background: #e5e7eb !important;
    height: calc(100vh - 42px) !important;
    max-height: calc(100vh - 42px) !important;
    overflow-y: auto !important;
    overflow-x: auto !important;
    padding: 24px !important;
}
html[data-mode="dark"] .note-editor.note-fullscreen .note-editing-area { background: #262f3d !important; }

.note-editor.note-fullscreen .note-editable {
    margin: 0 auto !important;
    overflow: visible !important;
}

/* ── Document typography reset ──────────────────────────────────────────
   The app loads Tailwind Preflight + a reboot which zero out margins on
   p/headings and strip list bullets GLOBALLY. That makes a "plain" <p>
   typed in the editor look unstyled and not match the printed document.
   Re-establish normal document defaults INSIDE the paper only, so what you
   author in the CMS renders like a real certificate (and matches print). */
.note-editable p { margin: 0 0 5px 0; line-height: 1.4; }
.note-editable h1 { font-size: 2em;    font-weight: bold; margin: 0.4em 0; line-height: 1.2; }
.note-editable h2 { font-size: 1.5em;  font-weight: bold; margin: 0.4em 0; line-height: 1.2; }
.note-editable h3 { font-size: 1.17em; font-weight: bold; margin: 0.4em 0; line-height: 1.2; }
.note-editable h4 { font-size: 1em;    font-weight: bold; margin: 0.4em 0; line-height: 1.2; }
.note-editable h5 { font-size: 0.83em; font-weight: bold; margin: 0.4em 0; }
.note-editable h6 { font-size: 0.75em; font-weight: bold; margin: 0.4em 0; }
.note-editable ul { list-style: disc;    margin: 0 0 10px 0; padding-left: 40px; }
.note-editable ol { list-style: decimal; margin: 0 0 10px 0; padding-left: 40px; }
.note-editable li { margin: 0; }
.note-editable blockquote { margin: 0 0 10px 40px; }
.note-editable strong, .note-editable b { font-weight: bold; }
.note-editable em, .note-editable i { font-style: italic; }
.note-editable u { text-decoration: underline; }
.note-editable a { color: inherit; text-decoration: underline; }
.note-editable hr { border: 0; border-top: 1px solid #999; margin: 12px 0; }

/* Table styles inside editor */
.note-editable table { border-collapse: collapse; width: 100%; margin: 8px 0; }
.note-editable td, .note-editable th { border: 1px solid #d1d5db; padding: 3px 0px; vertical-align: top; }
.note-editable th { background: #f3f4f6; font-weight: 600; }
/* Borderless table for layout (e.g. photo + signature side by side):
   add class="no-border" to the <table>. Removes the default grid, but a cell
   can opt back in — class="border" gives an underline, and inline border
   styles on a cell are respected (no !important, so they win). */
.note-editable table.no-border,
.note-editable table.no-border td,
.note-editable table.no-border th { border: none; background: transparent; }
.note-editable table.no-border td.border,
.note-editable table.no-border th.border,
.note-editable td.border,
.note-editable th.border { border-bottom: 1px solid #000; }

/* Toolbar buttons/dropdowns in dark mode */
html[data-mode="dark"] .note-toolbar .note-btn {
    background: #2a3441 !important;
    border-color: #3f4a5a !important;
    color: #d1d5db !important;
}
html[data-mode="dark"] .note-toolbar .note-btn:hover {
    background: #354152 !important;
}
html[data-mode="dark"] .note-toolbar .note-icon-caret { border-top-color: #d1d5db !important; }
html[data-mode="dark"] .note-dropdown-menu {
    background: #2a3441 !important;
    border-color: #3f4a5a !important;
}
html[data-mode="dark"] .note-dropdown-menu .note-dropdown-item {
    color: #d1d5db !important;
}
html[data-mode="dark"] .note-dropdown-menu .note-dropdown-item:hover {
    background: #354152 !important;
}
html[data-mode="dark"] .note-toolbar .note-color-select-btn { border-color: #3f4a5a !important; }

/* Custom field grid span in the preview modal, set inline via --field-col-span (1-12) */
@media (min-width: 1024px) {
    #custom-fields-preview-body > [style*="--field-col-span"] {
        grid-column: span var(--field-col-span) / span var(--field-col-span);
    }
}
</style>
@endsection

@section('content')

@if(session('success'))
<div class="mb-4 p-4 rounded-lg bg-success/10 border border-success/30 flex gap-3">
    <i class="mgc_check_circle_line text-success text-xl mt-0.5 shrink-0"></i>
    <p class="text-sm text-success font-medium">{{ session('success') }}</p>
</div>
@endif
@if($errors->any())
<div class="mb-4 p-4 rounded-lg bg-danger/10 border border-danger/30">
    <ul class="list-disc list-inside text-sm text-danger/80 space-y-0.5">
        @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
    </ul>
</div>
@endif

<div class="flex items-center justify-between gap-3 mb-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('documents.types.index') }}" class="text-gray-400 hover:text-primary">
            <i class="mgc_arrow_left_line text-lg"></i>
        </a>
        <div>
            <h4 class="text-lg font-semibold text-gray-800 dark:text-gray-100">
                {{ $type->exists ? 'Edit: ' . $type->name : 'New Document Type' }}
            </h4>
            <p class="text-sm text-gray-400">Configure the template, fields, and fee settings.</p>
        </div>
    </div>
    <div class="flex items-center gap-2 shrink-0">
        <a href="{{ route('documents.types.samples') }}" target="_blank" rel="noopener"
           class="btn border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300 flex items-center gap-1.5"
           title="Opens in a new tab, so your work here stays as it is. Copy a sample there, then paste it in the certificate.">
            <i class="mgc_copy_line"></i> Template Samples <i class="mgc_external_link_line text-xs"></i>
        </a>
        <button type="button" onclick="openPrintPreview()"
                class="btn border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300 flex items-center gap-1.5">
            <i class="mgc_print_line"></i> Print Preview
        </button>
    </div>
</div>

<form action="{{ $type->exists ? route('documents.types.update', $type) : route('documents.types.store') }}"
      method="POST" id="type-form">
    @csrf
    @if($type->exists) @method('PUT') @endif

    <div class="grid grid-cols-12 gap-6">

        {{-- ── Left: Settings ── --}}
        <div class="col-span-12 lg:col-span-4 flex flex-col gap-5">

            {{-- Basic Info --}}
            <div class="card p-5 space-y-4">
                <h6 class="font-semibold text-gray-700 dark:text-gray-200 flex items-center gap-2">
                    <i class="mgc_document_2_line text-primary"></i> Basic Info
                </h6>
                <div>
                    <label class="form-label text-sm">Document Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-input"
                           value="{{ old('name', $type->name) }}"
                           placeholder="e.g. Barangay Clearance" required maxlength="255">
                </div>
                <div>
                    <label class="form-label text-sm">Short Name</label>
                    <input type="text" name="short_name" class="form-input"
                           value="{{ old('short_name', $type->short_name) }}"
                           placeholder="e.g. Clearance" maxlength="100">
                </div>
                <div>
                    <label class="form-label text-sm">
                        Control No. Prefix <span class="text-danger">*</span>
                    </label>
                    <input type="text" name="prefix" id="prefix" class="form-input uppercase"
                           value="{{ old('prefix', $type->prefix) }}"
                           placeholder="e.g. BRG" maxlength="20" required
                           pattern="[A-Za-z0-9\-]+"
                           oninput="updatePrefixPreview()"
                           style="text-transform: uppercase;">
                    <p class="text-xs text-gray-400 mt-1">
                        Required and unique. Each issued document gets an auto-incrementing control number.
                        Preview: <code id="prefix-preview" class="bg-gray-100 dark:bg-gray-800 px-1 rounded text-primary">{{ ($type->prefix ? $type->prefix . '-' : 'BRG-') }}00001</code>
                        — use <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">&#123;&#123; doc_number &#125;&#125;</code> in the template.
                    </p>
                </div>

                {{-- Color code — unique per type; used on the dashboard charts and lists --}}
                @php $currentColor = strtolower(old('color', $defaultColor)); @endphp
                <div>
                    <label class="form-label text-sm">Color <span class="text-danger">*</span></label>
                    <input type="hidden" name="color" id="type-color" value="{{ $currentColor }}">

                    <div class="flex flex-wrap gap-2" id="color-swatches">
                        @foreach(\App\Models\DocumentType::PALETTE as $swatch)
                            @php $takenBy = $usedColors[$swatch] ?? null; @endphp
                            <button type="button"
                                class="color-swatch relative w-7 h-7 rounded-full transition {{ $takenBy ? 'opacity-30 cursor-not-allowed' : 'hover:scale-110' }} {{ $swatch === $currentColor ? 'ring-2 ring-offset-2 ring-gray-400 dark:ring-offset-gray-800' : '' }}"
                                style="background-color: {{ $swatch }};"
                                data-color="{{ $swatch }}"
                                @if($takenBy) disabled title="Used by {{ $takenBy }}" @else title="{{ $swatch }}" @endif
                                onclick="selectTypeColor('{{ $swatch }}')">
                                @if($takenBy)
                                    {{-- diagonal strike for colors already taken --}}
                                    <span class="absolute inset-0 flex items-center justify-center">
                                        <span class="block w-8 h-0.5 bg-white/90 rotate-45 rounded"></span>
                                    </span>
                                @endif
                                <i class="mgc_check_line absolute inset-0 items-center justify-center text-white text-sm swatch-check {{ $swatch === $currentColor ? 'flex' : 'hidden' }}"></i>
                            </button>
                        @endforeach
                    </div>

                    <div class="flex items-center gap-2 mt-3">
                        <input type="color" id="type-color-custom" value="{{ $currentColor }}"
                            class="w-9 h-9 rounded cursor-pointer border border-gray-300 dark:border-gray-600 bg-transparent p-0.5"
                            title="Pick a custom color" oninput="selectTypeColor(this.value)">
                        <span class="text-xs text-gray-500 dark:text-gray-400">or custom:</span>
                        <code id="type-color-hex" class="text-xs bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-200 px-1.5 py-0.5 rounded">{{ $currentColor }}</code>
                        <span class="ms-auto inline-flex items-center gap-1.5 text-xs font-medium px-2 py-1 rounded-full text-white" id="type-color-preview"
                              style="background-color: {{ $currentColor }};">
                            <i class="mgc_document_2_line"></i> <span id="type-color-preview-name">{{ old('name', $type->name) ?: 'Preview' }}</span>
                        </span>
                    </div>
                    <p id="type-color-taken" class="hidden text-xs text-danger mt-1"></p>
                    @error('color')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
                    <p class="text-xs text-gray-400 mt-1">Each document type has its own color so it's easy to spot on the dashboard and in lists. Crossed-out colors are already used.</p>
                </div>
                <div>
                    <label class="form-label text-sm">Description</label>
                    <textarea name="description" rows="2" class="form-input"
                              placeholder="Optional description…">{{ old('description', $type->description) }}</textarea>
                </div>
                <div class="flex items-center gap-3">
                    <input type="checkbox" name="is_active" id="is_active" value="1"
                           class="form-checkbox" {{ old('is_active', $type->is_active ?? true) ? 'checked' : '' }}>
                    <label for="is_active" class="text-sm text-gray-600 dark:text-gray-300">Active (visible for requests)</label>
                </div>
                <div class="flex items-center gap-3">
                    <input type="checkbox" name="requires_approval" id="requires_approval" value="1"
                           class="form-checkbox" {{ old('requires_approval', $type->requires_approval ?? true) ? 'checked' : '' }}>
                    <label for="requires_approval" class="text-sm text-gray-600 dark:text-gray-300">Requires approval before release</label>
                </div>
                <div class="flex items-start gap-3">
                    <input type="checkbox" name="allow_body_edit" id="allow_body_edit" value="1"
                           class="form-checkbox mt-0.5" {{ old('allow_body_edit', $type->allow_body_edit ?? false) ? 'checked' : '' }}>
                    <label for="allow_body_edit" class="text-sm text-gray-600 dark:text-gray-300">
                        Allow editing the certificate body when issuing
                        <span class="block text-xs text-gray-400">Staff can tweak the wording per request. Leave off to keep the template fixed.</span>
                    </label>
                </div>
                <div class="flex items-start gap-3">
                    <input type="checkbox" name="allow_walkin" id="allow_walkin" value="1"
                           class="form-checkbox mt-0.5" {{ old('allow_walkin', $type->allow_walkin ?? true) ? 'checked' : '' }}>
                    <label for="allow_walkin" class="text-sm text-gray-600 dark:text-gray-300">
                        Allow walk-ins (not registered residents)
                        @php
                            $walkinNeeds = ($type?->exists)
                                ? array_map(fn($k) => \App\Support\PersonFields::FIELDS[$k]['label'], \App\Support\PersonFields::required($type->loadMissing('fields')))
                                : [];
                        @endphp
                        <span class="block text-xs text-gray-400">
                            Walk-ins are asked for name, birthday{{ $walkinNeeds ? ', ' . strtolower(implode(', ', $walkinNeeds)) : '' }} —
                            based on what this certificate prints. Turn off for documents that require registered residency.
                        </span>
                    </label>
                </div>
                <div class="flex items-start gap-3">
                    <input type="checkbox" name="allow_kiosk" id="allow_kiosk" value="1"
                           class="form-checkbox mt-0.5" {{ old('allow_kiosk', $type->allow_kiosk ?? false) ? 'checked' : '' }}>
                    <label for="allow_kiosk" class="text-sm text-gray-600 dark:text-gray-300">
                        Offer at the kiosk
                        <span class="block text-xs text-gray-400">
                            Residents can request it themselves at the barangay hall kiosk by scanning their Barangay ID.
                            It always waits for approval, and staff print it at the counter.
                        </span>
                    </label>
                </div>
            </div>

            {{-- Fee Settings --}}
            <div class="card p-5 space-y-4">
                <h6 class="font-semibold text-gray-700 dark:text-gray-200 flex items-center gap-2">
                    <i class="mgc_wallet_3_line text-warning"></i> Fee Settings
                </h6>
                <div class="flex items-center gap-3">
                    <input type="checkbox" name="is_paid" id="is_paid" value="1"
                           class="form-checkbox"
                           {{ old('is_paid', $type->is_paid ?? false) ? 'checked' : '' }}
                           onchange="toggleFee(this)">
                    <label for="is_paid" class="text-sm text-gray-600 dark:text-gray-300 font-medium">This document has a fee</label>
                </div>
                @php
                    $discountRows = old('discounts', $type->discounts ?? []);
                    $discountTags = \App\Models\Tag::orderBy('name')->get(['id', 'name']);
                @endphp
                <div id="fee-field" class="space-y-4 {{ old('is_paid', $type->is_paid ?? false) ? '' : 'hidden' }}">
                    <div>
                        <label class="form-label text-sm"><span id="fee-label">{{ old('fee_variable', $type->fee_variable ?? false) ? 'Usual Fee (₱)' : 'Fee Amount (₱)' }}</span> <span class="text-danger">*</span></label>
                        <input type="number" name="fee" id="fee" class="form-input"
                               value="{{ old('fee', $type->fee ?? '') }}"
                               placeholder="0.00" min="0" step="0.01">
                        <p class="text-xs text-gray-400 mt-1">Official receipt number will be required upon release.</p>
                    </div>

                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" name="fee_variable" id="fee_variable" value="1" class="form-checkbox mt-0.5"
                               onchange="document.getElementById('fee-label').textContent = this.checked ? 'Usual Fee (₱)' : 'Fee Amount (₱)'"
                               @checked(old('fee_variable', $type->fee_variable ?? false))>
                        <span class="text-sm text-gray-600 dark:text-gray-300">
                            <span class="font-medium">The fee is not fixed</span>
                            <span class="block text-xs text-gray-400">Staff type the amount on each request (the amount above is filled in as a start). A kiosk request comes in with the usual fee and can be changed before release.</span>
                        </span>
                    </label>

                    {{-- Discounts --}}
                    <div class="pt-3 border-t border-gray-100 dark:border-gray-700">
                        <div class="flex items-center justify-between mb-1">
                            <p class="text-sm font-medium text-gray-700 dark:text-gray-200">Discounts</p>
                            <button type="button" onclick="addDiscountRow()" class="btn btn-sm bg-primary/10 text-primary"><i class="mgc_add_line"></i> Add</button>
                        </div>
                        <p class="text-xs text-gray-400 mb-2">Applied automatically when the person is in the group or has the tag. If more than one applies, the biggest discount is used. <b>100%</b> makes it free.</p>
                        <div id="discount-rows" class="space-y-2">
                            @foreach($discountRows as $i => $d)
                            <div class="discount-row flex items-center gap-2">
                                <select name="discounts[{{ $i }}][who]" class="form-select flex-1 text-sm">
                                    <option value="">— Who —</option>
                                    @foreach(\App\Models\DocumentType::DISCOUNT_GROUPS as $k => $label)
                                    <option value="{{ $k }}" @selected(($d['who'] ?? '') === $k)>{{ $label }}</option>
                                    @endforeach
                                    @if($discountTags->isNotEmpty())
                                    <optgroup label="Tags">
                                        @foreach($discountTags as $tg)
                                        <option value="tag:{{ $tg->id }}" @selected(($d['who'] ?? '') === 'tag:' . $tg->id)>{{ $tg->name }}</option>
                                        @endforeach
                                    </optgroup>
                                    @endif
                                </select>
                                <div class="relative w-24 shrink-0">
                                    <input type="number" name="discounts[{{ $i }}][percent]" value="{{ $d['percent'] ?? '' }}" min="1" max="100" step="1"
                                           class="form-input text-sm pe-7" placeholder="20">
                                    <span class="absolute inset-y-0 end-0 flex items-center pe-2.5 text-gray-400 text-sm">%</span>
                                </div>
                                <button type="button" onclick="this.closest('.discount-row').remove()" class="text-gray-400 hover:text-danger shrink-0" title="Remove"><i class="mgc_delete_2_line text-lg"></i></button>
                            </div>
                            @endforeach
                        </div>
                        <p id="discount-empty" class="text-xs text-gray-400 italic {{ $discountRows ? 'hidden' : '' }}">No discounts. Everyone pays the full fee.</p>
                        <template id="discount-row-tpl">
                            <div class="discount-row flex items-center gap-2">
                                <select name="discounts[__i__][who]" class="form-select flex-1 text-sm">
                                    <option value="">— Who —</option>
                                    @foreach(\App\Models\DocumentType::DISCOUNT_GROUPS as $k => $label)
                                    <option value="{{ $k }}">{{ $label }}</option>
                                    @endforeach
                                    @if($discountTags->isNotEmpty())
                                    <optgroup label="Tags">
                                        @foreach($discountTags as $tg)
                                        <option value="tag:{{ $tg->id }}">{{ $tg->name }}</option>
                                        @endforeach
                                    </optgroup>
                                    @endif
                                </select>
                                <div class="relative w-24 shrink-0">
                                    <input type="number" name="discounts[__i__][percent]" min="1" max="100" step="1" class="form-input text-sm pe-7" placeholder="20">
                                    <span class="absolute inset-y-0 end-0 flex items-center pe-2.5 text-gray-400 text-sm">%</span>
                                </div>
                                <button type="button" onclick="this.closest('.discount-row').remove()" class="text-gray-400 hover:text-danger shrink-0" title="Remove"><i class="mgc_delete_2_line text-lg"></i></button>
                            </div>
                        </template>
                    </div>
                </div>
                <div id="fee-free-label" class="{{ old('is_paid', $type->is_paid ?? false) ? 'hidden' : '' }}">
                    <div class="flex items-center gap-2 text-success text-sm font-medium">
                        <i class="mgc_check_circle_line"></i> This document is FREE
                    </div>
                </div>
            </div>

            {{-- Placeholder Reference --}}
            <div class="card p-5" data-placeholder-panel>
                <h6 class="font-semibold text-gray-700 dark:text-gray-200 flex items-center gap-2 mb-3">
                    <i class="mgc_code_line text-info"></i> Available Placeholders
                </h6>
                <p class="text-xs text-gray-400 mb-3">Click a tag to copy it — then paste into the certificate body. (If a "Default Value" field is focused, it inserts there instead.)</p>
                <div class="space-y-3">

                    {{-- Citizen --}}
                    <div>
                        <p class="text-[10px] uppercase tracking-wide text-gray-400 font-semibold mb-1.5">Citizen</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach([
                                'fullname'      => 'Full Name',
                                'firstname'     => 'First Name',
                                'middlename'    => 'Middle Name',
                                'lastname'      => 'Last Name',
                                'suffix'        => 'Suffix',
                                'gender'        => 'Gender',
                                'civil_status'  => 'Civil Status',
                                'birthday'      => 'Birthday',
                                'birthplace'    => 'Birthplace',
                                'age'           => 'Age',
                                'address'       => 'Address',
                                'contact'       => 'Contact No.',
                                'email'         => 'Email',
                                'occupation'    => 'Occupation',
                                'year_stay'     => 'Year of Stay',
                                'qrcode'        => 'QR Code',
                                'profile_photo_link' => 'Profile Photo URL (use as img src="")',
                            ] as $tag => $label)
                            <button type="button" onclick="copyTag('{{ $tag }}')" title="{{ $label }}"
                                    class="px-2 py-0.5 rounded text-[11px] font-mono bg-primary/10 text-primary hover:bg-primary/20 transition">
                                &#123;&#123; {{ $tag }} &#125;&#125;
                            </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Citizen fields the barangay added (Settings → Citizen Fields) --}}
                    @php $citizenCustom = \App\Support\CitizenCustomFields::all(); @endphp
                    @if($citizenCustom->isNotEmpty())
                    <div>
                        <p class="text-[10px] uppercase tracking-wide text-gray-400 font-semibold mb-1.5">Citizen: Additional Fields</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($citizenCustom as $cf)
                            <button type="button" onclick="copyTag('{{ $cf->key }}')" title="{{ $cf->label }}"
                                    class="px-2 py-0.5 rounded text-[11px] font-mono bg-primary/10 text-primary hover:bg-primary/20 transition">
                                &#123;&#123; {{ $cf->key }} &#125;&#125;
                            </button>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    {{-- Date --}}
                    <div>
                        <p class="text-[10px] uppercase tracking-wide text-gray-400 font-semibold mb-1.5">Date Issued</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach([
                                'date_day'    => 'Day (e.g. 15)',
                                'date_day_th' => 'Day ordinal (e.g. 15th)',
                                'date_month'  => 'Month (e.g. June)',
                                'date_year'   => 'Year (e.g. 2026)',
                                'date_full'   => 'Full date (June 15, 2026)',
                            ] as $tag => $label)
                            <button type="button" onclick="copyTag('{{ $tag }}')" title="{{ $label }}"
                                    class="px-2 py-0.5 rounded text-[11px] font-mono bg-success/10 text-success hover:bg-success/20 transition">
                                &#123;&#123; {{ $tag }} &#125;&#125;
                            </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Valid Until / Expiry --}}
                    <div>
                        <p class="text-[10px] uppercase tracking-wide text-gray-400 font-semibold mb-1.5">Valid Until (from issue date)</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach([
                                'expiry_3months' => 'Expires 3 months from issue',
                                'expiry_6months' => 'Expires 6 months from issue',
                                'expiry_1year'   => 'Expires 1 year from issue',
                            ] as $tag => $label)
                            <button type="button" onclick="copyTag('{{ $tag }}')" title="{{ $label }}"
                                    class="px-2 py-0.5 rounded text-[11px] font-mono bg-warning/10 text-warning hover:bg-warning/20 transition">
                                &#123;&#123; {{ $tag }} &#125;&#125;
                            </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Barangay / Request --}}
                    <div>
                        <p class="text-[10px] uppercase tracking-wide text-gray-400 font-semibold mb-1.5">Barangay & Request</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach([
                                'brgy_name'   => 'Barangay Name',
                                'city'        => 'City/Municipality',
                                'province'    => 'Province',
                                'captain'     => 'Barangay Captain',
                                'captain_position' => "Captain's position (Settings)",
                                'issued_by'   => 'Issued By (current user)',
                                'or_number'   => 'O.R. Number',
                                'doc_number'  => 'Document Control No.',
                                'purpose'     => 'Purpose of Request',
                                'remarks'     => 'Remarks (typed on New Request)',
                                'care_of'     => 'Care of (walk-ins: the vouching resident)',
                                'care_of_address' => "Care of — resident's address",
                                'captain_signature' => "Captain's Signature (image)",
                            ] as $tag => $label)
                            <button type="button" onclick="copyTag('{{ $tag }}')" title="{{ $label }}"
                                    class="px-2 py-0.5 rounded text-[11px] font-mono bg-info/10 text-info hover:bg-info/20 transition">
                                &#123;&#123; {{ $tag }} &#125;&#125;
                            </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Profile photo --}}
                    <div>
                        <p class="text-[10px] uppercase tracking-wide text-gray-400 font-semibold mb-1.5">Profile Photo</p>
                        <div class="flex flex-wrap gap-1.5">
                            <button type="button" onclick="copyTag('profile_photo [80,100]')" title="80×100 portrait"
                                    class="px-2 py-0.5 rounded text-[11px] font-mono bg-purple-100 text-purple-600 dark:bg-purple-900/30 dark:text-purple-400 hover:bg-purple-200 transition">
                                &#123;&#123; profile_photo [80,100] &#125;&#125;
                            </button>
                            <button type="button" onclick="copyTag('profile_photo [120,120]')" title="120×120 square"
                                    class="px-2 py-0.5 rounded text-[11px] font-mono bg-purple-100 text-purple-600 dark:bg-purple-900/30 dark:text-purple-400 hover:bg-purple-200 transition">
                                &#123;&#123; profile_photo [120,120] &#125;&#125;
                            </button>
                            <button type="button" onclick="copyTag('profile_photo_link')" title="URL only"
                                    class="px-2 py-0.5 rounded text-[11px] font-mono bg-purple-100 text-purple-600 dark:bg-purple-900/30 dark:text-purple-400 hover:bg-purple-200 transition">
                                &#123;&#123; profile_photo_link &#125;&#125;
                            </button>
                            <button type="button" onclick="copyTag('qr_image [90]')" title="Scannable QR code, 90px"
                                    class="px-2 py-0.5 rounded text-[11px] font-mono bg-purple-100 text-purple-600 dark:bg-purple-900/30 dark:text-purple-400 hover:bg-purple-200 transition">
                                &#123;&#123; qr_image [90] &#125;&#125;
                            </button>
                        </div>
                        <p class="text-[10px] text-gray-400 mt-1">Syntax: <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">&#123;&#123; profile_photo [width,height] &#125;&#125;</code> · <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">&#123;&#123; qr_image [size] &#125;&#125;</code></p>
                    </div>

                    {{-- Captain signature --}}
                    <div>
                        <p class="text-[10px] uppercase tracking-wide text-gray-400 font-semibold mb-1.5">Captain's Signature</p>
                        <div class="flex flex-wrap gap-1.5">
                            <button type="button" onclick="copyTag('captain_signature')" title="Default size"
                                    class="px-2 py-0.5 rounded text-[11px] font-mono bg-purple-100 text-purple-600 dark:bg-purple-900/30 dark:text-purple-400 hover:bg-purple-200 transition">
                                &#123;&#123; captain_signature &#125;&#125;
                            </button>
                            <button type="button" onclick="copyTag('captain_signature [150]')" title="150px wide, auto height"
                                    class="px-2 py-0.5 rounded text-[11px] font-mono bg-purple-100 text-purple-600 dark:bg-purple-900/30 dark:text-purple-400 hover:bg-purple-200 transition">
                                &#123;&#123; captain_signature [150] &#125;&#125;
                            </button>
                            <button type="button" onclick="copyTag('captain_signature [200,60]')" title="200×60"
                                    class="px-2 py-0.5 rounded text-[11px] font-mono bg-purple-100 text-purple-600 dark:bg-purple-900/30 dark:text-purple-400 hover:bg-purple-200 transition">
                                &#123;&#123; captain_signature [200,60] &#125;&#125;
                            </button>
                        </div>
                        <p class="text-[10px] text-gray-400 mt-1">Syntax: <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">&#123;&#123; captain_signature [width,height] &#125;&#125;</code> — width only keeps the aspect ratio. Set the image in <a href="{{ route('settings.index') }}" class="text-primary underline">Settings</a>.</p>
                    </div>

                    {{-- Custom fields --}}
                    <div id="custom-tags-ref">
                        <p class="text-[10px] uppercase tracking-wide text-gray-400 font-semibold mb-1.5">Custom Fields</p>
                        <div id="custom-tag-list" class="flex flex-wrap gap-1.5">
                            <span class="text-xs text-gray-400 italic">Add fields below to see them here.</span>
                        </div>
                    </div>

                </div>
            </div>

            {{-- Paper Template Selector --}}
            <div class="card p-5 space-y-3">
                <h6 class="font-semibold text-gray-700 dark:text-gray-200 flex items-center gap-2">
                    <i class="mgc_paper_line text-primary"></i> Paper Template
                </h6>
                <p class="text-xs text-gray-400 leading-relaxed">
                    Select a template, then choose <strong>Latest</strong> to always follow the template's current version,
                    or pin an exact version so new requests keep using it even after the template changes.
                    <a href="{{ route('documents.templates.index') }}" class="text-primary underline">Manage templates →</a>
                </p>

                @if($templates->isEmpty())
                <div class="rounded-lg border border-dashed border-gray-300 dark:border-gray-600 p-5 text-center">
                    <i class="mgc_paper_line text-2xl text-gray-300 dark:text-gray-600 block mb-1"></i>
                    <p class="text-xs text-gray-400">No templates yet.</p>
                    <a href="{{ route('documents.templates.create') }}" class="text-xs text-primary underline mt-1 inline-block">Create one →</a>
                </div>
                @else

                {{-- None --}}
                <label class="cursor-pointer block">
                    <input type="radio" name="document_template_id" value=""
                           id="tpl_none" class="sr-only peer"
                           onchange="showVersions(null)"
                           {{ old('document_template_id', $type->document_template_id) === null ? 'checked' : '' }}>
                    <div class="flex items-center gap-3 p-2.5 rounded-lg border-2 border-gray-200 dark:border-gray-700 peer-checked:border-primary peer-checked:bg-primary/5 transition">
                        <div class="w-10 h-14 rounded border border-gray-200 dark:border-gray-600 bg-gray-100 dark:bg-gray-800 flex items-center justify-center shrink-0">
                            <i class="mgc_close_line text-gray-400 text-xs"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-700 dark:text-gray-200">None</p>
                            <p class="text-[11px] text-gray-400">Auto-header from Barangay Settings</p>
                        </div>
                    </div>
                </label>

                {{-- Templates --}}
                @foreach($templates as $tpl)
                @php
                    $isSelected = (string) old('document_template_id', $type->document_template_id) === (string) $tpl->id;
                @endphp
                <label class="cursor-pointer block">
                    <input type="radio" name="document_template_id" value="{{ $tpl->id }}"
                           id="tpl_{{ $tpl->id }}" class="sr-only peer"
                           onchange="showVersions({{ $tpl->id }})"
                           {{ $isSelected ? 'checked' : '' }}>
                    <div class="flex items-center gap-3 p-2.5 rounded-lg border-2 border-gray-200 dark:border-gray-700 peer-checked:border-primary peer-checked:bg-primary/5 transition">
                        <div class="{{ ($tpl->currentVersion?->orientation ?? 'portrait') === 'landscape' ? 'w-14 h-10' : 'w-10 h-14' }} rounded border border-gray-200 dark:border-gray-600 overflow-hidden shrink-0 bg-gray-100 dark:bg-gray-800">
                            @if($tpl->currentVersion?->paper_bg)
                            <img src="{{ asset('storage/' . $tpl->currentVersion->paper_bg) }}"
                                 alt="{{ $tpl->name }}" class="w-full h-full object-cover object-top">
                            @else
                            <div class="w-full h-full flex items-center justify-center">
                                <i class="mgc_paper_line text-gray-300 text-xs"></i>
                            </div>
                            @endif
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-700 dark:text-gray-200 truncate">{{ $tpl->name }}</p>
                            <p class="text-[11px] text-gray-400">
                                {{ [
                                    'a4' => 'A4', 'letter' => 'Short (Letter)', 'half_letter' => 'Half Letter', 'long' => 'Long (Legal)',
                                ][$tpl->currentVersion?->paper_size] ?? strtoupper($tpl->currentVersion?->paper_size ?? 'A4') }} ·
                                {{ ucfirst($tpl->currentVersion?->orientation ?? 'portrait') }} ·
                                {{ $tpl->versions->count() }} version(s)
                            </p>
                        </div>
                    </div>
                </label>

                {{-- Version picker — shown when this template is selected --}}
                <div id="versions_{{ $tpl->id }}"
                     class="{{ $isSelected ? '' : 'hidden' }} ml-3 pl-3 border-l-2 border-primary/30 space-y-1.5">
                    <p class="text-[10px] uppercase tracking-wide text-gray-400 font-semibold mb-1">Pin a version</p>
                    @php
                        // "latest" (or empty) = follow the template's current version; otherwise a version id.
                        $curVer = (string) old('document_template_version_id', $type->document_template_version_id ?? 'latest');
                        $latestSelected = $isSelected && in_array($curVer, ['latest', ''], true);
                    @endphp

                    {{-- Latest: follows the template's current version automatically --}}
                    <label class="cursor-pointer block">
                        <input type="radio" name="document_template_version_id" value="latest"
                               class="sr-only peer tpl-ver-radio" data-tpl="{{ $tpl->id }}" data-current="{{ $tpl->current_version_id }}"
                               {{ $latestSelected ? 'checked' : '' }}>
                        <div class="flex items-center gap-2.5 px-3 py-2 rounded-lg border border-gray-200 dark:border-gray-700 peer-checked:border-primary peer-checked:bg-primary/5 transition">
                            <div class="w-8 h-10 rounded border border-dashed border-primary/40 flex items-center justify-center shrink-0 bg-primary/5">
                                <i class="mgc_refresh_2_line text-primary text-sm"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <span class="text-xs font-semibold text-gray-700 dark:text-gray-200">Latest</span>
                                <p class="text-[10px] text-gray-400">Always the current version (now v{{ $tpl->currentVersion?->version }}) — switches automatically when a new version is saved</p>
                            </div>
                        </div>
                    </label>

                    @foreach($tpl->versions as $ver)
                    @php
                        $verSelected = $isSelected && $curVer === (string) $ver->id;
                    @endphp
                    <label class="cursor-pointer block">
                        <input type="radio" name="document_template_version_id" value="{{ $ver->id }}"
                               class="sr-only peer tpl-ver-radio" data-tpl="{{ $tpl->id }}"
                               {{ $verSelected ? 'checked' : '' }}>
                        <div class="flex items-center gap-2.5 px-3 py-2 rounded-lg border border-gray-200 dark:border-gray-700 peer-checked:border-primary peer-checked:bg-primary/5 transition">
                            {{-- Thumbnail --}}
                            <div class="{{ ($ver->orientation ?? 'portrait') === 'landscape' ? 'w-10 h-8' : 'w-8 h-10' }} rounded border border-gray-200 dark:border-gray-600 overflow-hidden shrink-0 bg-white">
                                @if($ver->paper_bg)
                                <img src="{{ asset('storage/' . $ver->paper_bg) }}"
                                     class="w-full h-full object-cover object-top" alt="">
                                @else
                                <div class="w-full h-full flex items-center justify-center">
                                    <i class="mgc_paper_line text-gray-300 text-[9px]"></i>
                                </div>
                                @endif
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-xs font-semibold text-gray-700 dark:text-gray-200">v{{ $ver->version }}</span>
                                    @if($ver->id === $tpl->current_version_id)
                                    <span class="text-[9px] font-bold px-1 rounded bg-primary text-white">CURRENT</span>
                                    @endif
                                </div>
                                <p class="text-[10px] text-gray-400">
                                    {{ [
                                        'a4' => 'A4', 'letter' => 'Short (Letter)', 'half_letter' => 'Half Letter', 'long' => 'Long (Legal)',
                                    ][$ver->paper_size] ?? strtoupper($ver->paper_size ?? 'A4') }}
                                    · {{ ucfirst($ver->orientation ?? 'portrait') }}
                                </p>
                                @if($ver->change_note)
                                <p class="text-[10px] text-gray-400 truncate">{{ $ver->change_note }}</p>
                                @endif
                                <p class="text-[10px] text-gray-400">{{ $ver->created_at->format('M d, Y') }}</p>
                            </div>
                        </div>
                    </label>
                    @endforeach
                </div>
                @endforeach

                {{-- Hidden version field for when None is selected --}}
                <input type="hidden" id="version_none_clear" name="document_template_version_id"
                       {{ old('document_template_id', $type->document_template_id) === null ? '' : 'disabled' }}>

                @endif
            </div>

        </div>

        {{-- ── Right: Fields + Template ── --}}
        <div class="col-span-12 lg:col-span-8 flex flex-col gap-5">

            {{-- Custom Fields --}}
            <div class="card p-5">
                <div class="flex items-center justify-between mb-4">
                    <h6 class="font-semibold text-gray-700 dark:text-gray-200 flex items-center gap-2">
                        <i class="mgc_list_check_2_line text-purple-500"></i> Custom Fields
                        <span class="text-xs font-normal text-gray-400">(filled per request)</span>
                        <button type="button" data-fc-type="modal" data-fc-target="custom-fields-info-modal"
                                class="text-gray-400 hover:text-primary transition" title="What do these columns mean?">
                            <i class="mgc_information_line text-base"></i>
                        </button>
                    </h6>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="openCustomFieldsPreview()"
                                class="btn border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300 text-sm py-1.5 px-3 flex items-center gap-1">
                            <i class="mgc_eye_2_line"></i> Preview
                        </button>
                        <button type="button" onclick="addField()"
                                class="btn border-purple-400 text-purple-600 dark:text-purple-400 text-sm py-1.5 px-3 hover:bg-purple-50 dark:hover:bg-purple-900/20 flex items-center gap-1">
                            <i class="mgc_add_line"></i> Add Field
                        </button>
                    </div>
                </div>

                <div id="fields-container" class="space-y-3">
                    @forelse($type->fields ?? [] as $i => $field)
                    <div class="field-row grid grid-cols-12 gap-2 items-start p-3 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-200 dark:border-gray-700">
                        <div class="col-span-12 sm:col-span-3">
                            <label class="form-label text-xs mb-1">Field Key <span class="text-danger">*</span></label>
                            <input type="text" name="fields[{{ $i }}][field_key]"
                                   class="form-input text-sm py-1.5 field-key-input"
                                   value="{{ $field->field_key }}" placeholder="e.g. purpose"
                                   oninput="refreshCustomTags()">
                            <p class="text-[10px] text-gray-400 mt-0.5">becomes &#123;&#123; key &#125;&#125;</p>
                        </div>
                        <div class="col-span-12 sm:col-span-3">
                            <label class="form-label text-xs mb-1">Label <span class="text-danger">*</span></label>
                            <input type="text" name="fields[{{ $i }}][field_label]"
                                   class="form-input text-sm py-1.5"
                                   value="{{ $field->field_label }}" placeholder="e.g. Purpose of Request">
                        </div>
                        <div class="col-span-6 sm:col-span-2">
                            <label class="form-label text-xs mb-1">Type</label>
                            <select name="fields[{{ $i }}][field_type]"
                                    class="form-select text-sm py-1.5 field-type-select"
                                    onchange="toggleOptions(this)">
                                <option value="text"     {{ $field->field_type === 'text'     ? 'selected' : '' }}>Text</option>
                                <option value="textarea" {{ $field->field_type === 'textarea' ? 'selected' : '' }}>Textarea</option>
                                <option value="date"     {{ $field->field_type === 'date'     ? 'selected' : '' }}>Date</option>
                                <option value="select"   {{ $field->field_type === 'select'   ? 'selected' : '' }}>Select</option>
                            </select>
                        </div>
                        <div class="col-span-6 sm:col-span-2">
                            <label class="form-label text-xs mb-1">Column</label>
                            <select name="fields[{{ $i }}][column_width]" class="form-select text-sm py-1.5">
                                @for($w = 1; $w <= 12; $w++)
                                <option value="{{ $w }}" {{ (int) $field->column_width === $w ? 'selected' : '' }}>col-lg-{{ $w }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="col-span-6 sm:col-span-1">
                            <label class="form-label text-xs mb-1">Required</label>
                            <div class="flex items-center h-9">
                                <input type="checkbox" name="fields[{{ $i }}][is_required]" value="1"
                                       class="form-checkbox" {{ $field->is_required ? 'checked' : '' }}>
                                <span class="ms-2 text-xs text-gray-500">Yes</span>
                            </div>
                        </div>
                        <div class="col-span-6 sm:col-span-1 flex items-end pb-1">
                            <button type="button" onclick="removeField(this)"
                                    class="btn border-danger/40 text-danger text-sm py-1.5 px-2 hover:bg-danger/10 w-full flex justify-center">
                                <i class="mgc_delete_2_line"></i>
                            </button>
                        </div>
                        <div class="col-span-12">
                            <label class="form-label text-xs mb-1">Default Value <span class="text-gray-400">(optional)</span></label>
                            <input type="text" name="fields[{{ $i }}][default_value]"
                                   class="form-input text-sm py-1.5 field-default-input"
                                   value="{{ $field->default_value }}" placeholder="Pre-filled value, or click a placeholder above (e.g. &#123;&#123; date_full &#125;&#125;)">
                            <p class="text-[10px] text-gray-400 mt-0.5">Placeholder tags are resolved when the citizen leaves this field blank.</p>
                        </div>
                        <div class="col-span-12 field-options-wrap {{ $field->field_type === 'select' ? '' : 'hidden' }}">
                            <label class="form-label text-xs mb-1">Options <span class="text-gray-400">(one per line)</span></label>
                            <textarea name="fields[{{ $i }}][field_options]" rows="3"
                                      class="form-input text-sm py-1.5"
                                      placeholder="Option 1&#10;Option 2&#10;Option 3">{{ is_array($field->field_options) ? implode("\n", $field->field_options) : '' }}</textarea>
                        </div>
                    </div>
                    @empty
                    <div id="fields-empty" class="text-center py-6 text-gray-400 text-sm">
                        <i class="mgc_list_check_2_line text-2xl block mb-1"></i>
                        No custom fields yet. Click "Add Field" to add one.
                    </div>
                    @endforelse
                </div>
            </div>

            {{-- Template Body --}}
            <div class="card overflow-hidden">
                <div class="p-5 pb-3">
                    <h6 class="font-semibold text-gray-700 dark:text-gray-200 flex items-center gap-2 mb-1">
                        <i class="mgc_quill_pen_line text-primary"></i> Certificate Template
                    </h6>
                    <p class="text-xs text-gray-400">
                        Write the certificate body. Use <code class="bg-gray-100 dark:bg-gray-800 px-1 rounded">&#123;&#123; placeholder &#125;&#125;</code> tags from the left panel — click a tag to copy it, then paste it here.
                    </p>
                </div>

                <div id="editor-wrapper">
                    <textarea name="template_body" id="template_body">{{ old('template_body', $type->template_body) }}</textarea>
                </div>
            </div>

            <div class="flex gap-3 justify-end">
                <a href="{{ route('documents.types.index') }}"
                   class="btn border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300">
                    Cancel
                </a>
                <button type="submit" class="btn bg-primary text-white px-8 flex items-center gap-2">
                    <i class="mgc_save_line"></i>
                    {{ $type->exists ? 'Save Changes' : 'Create Document Type' }}
                </button>
            </div>
        </div>

    </div>
</form>

{{-- Custom Fields Info Modal --}}
<div id="custom-fields-info-modal" class="fc-modal hidden w-full h-full fixed top-0 start-0 z-50">
    <div class="fc-modal-open:opacity-100 fc-modal-open:duration-500 opacity-0 transition-all sm:max-w-lg sm:w-full m-3 sm:mx-auto">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg">
            <div class="flex justify-between items-center py-3 px-4 border-b dark:border-gray-700">
                <h3 class="font-bold text-gray-800 dark:text-white flex items-center gap-2">
                    <i class="mgc_information_line text-primary"></i> Custom Field Columns
                </h3>
                <button data-fc-dismiss="modal"><i class="mgc_close_line text-xl"></i></button>
            </div>
            <div class="p-4 space-y-4 max-h-[70vh] overflow-y-auto">

                <div>
                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">Field Key</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Internal key used in the placeholder tag — e.g. <code class="bg-gray-100 dark:bg-gray-700 px-1 rounded">purpose</code> becomes
                        <code class="bg-gray-100 dark:bg-gray-700 px-1 rounded">&#123;&#123; purpose &#125;&#125;</code> in the certificate body.
                        Letters, numbers, and underscores only — no spaces.
                    </p>
                </div>

                <div>
                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">Label</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        The question shown to staff on the request form, e.g. "Purpose of Request".
                    </p>
                </div>

                <div>
                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">Type</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        The kind of input shown on the request form: <strong>Text</strong> (single line),
                        <strong>Textarea</strong> (multi-line), <strong>Date</strong> (date picker), or
                        <strong>Select</strong> (dropdown with fixed Options).
                    </p>
                </div>

                <div>
                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">Column</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        How wide this field appears on the request form's grid (1–12).
                        <code class="bg-gray-100 dark:bg-gray-700 px-1 rounded">col-lg-12</code> = full width,
                        <code class="bg-gray-100 dark:bg-gray-700 px-1 rounded">col-lg-6</code> = half width, etc.
                    </p>
                </div>

                <div>
                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">Required</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        If checked, staff must fill this in before the request can be submitted.
                    </p>
                </div>

                <div>
                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">Default Value</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Optional pre-filled value. Can include placeholder tags (e.g. <code class="bg-gray-100 dark:bg-gray-700 px-1 rounded">&#123;&#123; date_full &#125;&#125;</code>) —
                        these resolve automatically when staff leave the field blank on the request form.
                    </p>
                </div>

                <div>
                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">Options</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Only shown for the <strong>Select</strong> type — one choice per line, shown as a dropdown on the request form.
                    </p>
                </div>

            </div>
            <div class="flex justify-end py-3 px-4 border-t dark:border-gray-700">
                <button data-fc-dismiss="modal" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- Custom Fields Preview Modal --}}
<div id="custom-fields-preview-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/60" onclick="if(event.target===this)closeCustomFieldsPreview()">
    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-2xl flex flex-col w-full max-w-2xl mx-4" style="max-height:90vh;">
        <div class="flex items-center justify-between px-5 py-3 border-b border-gray-200 dark:border-gray-700 flex-shrink-0">
            <h6 class="font-semibold text-gray-800 dark:text-gray-100 flex items-center gap-2">
                <i class="mgc_eye_2_line text-primary"></i> Custom Fields Preview
                <span class="text-xs font-normal text-gray-400">— as seen on the request form</span>
            </h6>
            <button type="button" onclick="closeCustomFieldsPreview()"
                    class="btn border-gray-300 dark:border-gray-600 text-gray-500 text-sm py-1.5 px-3">
                <i class="mgc_close_line"></i>
            </button>
        </div>
        <div class="overflow-y-auto flex-1 bg-gray-50 dark:bg-gray-800/50 p-6">
            <div id="custom-fields-preview-body" class="grid grid-cols-12 gap-3"></div>
        </div>
    </div>
</div>

{{-- Print Preview Modal --}}
<div id="print-preview-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/60" onclick="if(event.target===this)closePrintPreview()">
    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-2xl flex flex-col w-full max-w-4xl mx-4" style="max-height:90vh;">
        <div class="flex items-center justify-between px-5 py-3 border-b border-gray-200 dark:border-gray-700 flex-shrink-0">
            <h6 class="font-semibold text-gray-800 dark:text-gray-100 flex items-center gap-2">
                <i class="mgc_print_line text-primary"></i> Print Preview
            </h6>
            <div class="flex items-center gap-2">
                <button type="button" onclick="printPreview()"
                        class="btn bg-primary text-white text-sm py-1.5 px-4 flex items-center gap-1.5">
                    <i class="mgc_print_line"></i> Print
                </button>
                <button type="button" onclick="closePrintPreview()"
                        class="btn border-gray-300 dark:border-gray-600 text-gray-500 text-sm py-1.5 px-3">
                    <i class="mgc_close_line"></i>
                </button>
            </div>
        </div>
        <div class="overflow-y-auto flex-1 bg-gray-100 p-6">
            <iframe id="print-preview-frame"
                    style="width:8.5in; border:none; display:block; margin:0 auto; background:#fff; box-shadow:0 0 16px rgba(0,0,0,0.15);"
                    scrolling="no"
                    ></iframe>
        </div>
    </div>
</div>

@endsection

@section('script')
<script>
// Template version → paper settings map
const versionMap = {
    @foreach($templates as $tpl)
        @foreach($tpl->versions as $ver)
        {{ $ver->id }}: {
            bg:      '{{ $ver->paper_bg ? asset('storage/' . $ver->paper_bg) : '' }}',
            size:    '{{ $ver->paper_size  ?? 'letter' }}',
            orient:  '{{ $ver->orientation ?? 'portrait' }}',
            padTop:  {{ $ver->padding_top    ?? 50 }},
            padBot:  {{ $ver->padding_bottom ?? 20 }},
            padLeft: {{ $ver->padding_left   ?? 50 }},
            padRight:{{ $ver->padding_right  ?? 50 }},
        },
        @endforeach
    @endforeach
};

let fieldIndex = {{ $type->fields->count() ?? 0 }};

// in → CSS dimensions per paper size
const PAPER_SIZES = {
    a4:          ['8.27in', '11.69in'],
    letter:      ['8.5in',  '11in'],
    half_letter: ['5.5in',  '8.5in'],
    long:        ['8.5in',  '13in'],
};

function getPaperSettings() {
    const checked = document.querySelector('.tpl-ver-radio:checked');
    // "Latest" previews the template's current version.
    const verId = checked && (checked.value === 'latest' ? checked.dataset.current : checked.value);
    if (verId && versionMap[verId]) return versionMap[verId];
    return { bg: '', size: 'letter', orient: 'portrait', padTop: 50, padBot: 20, padLeft: 50, padRight: 50 };
}

// Resolve a version's paper size + orientation to [width, height] CSS values.
function paperDims(v) {
    let [w, h] = PAPER_SIZES[v.size] || PAPER_SIZES.letter;
    if (v.orient === 'landscape') { [w, h] = [h, w]; }
    return [w, h];
}

function applyPaperBg() {
    const v      = getPaperSettings();
    const editor = document.querySelector('.note-editable');
    if (!editor) return;

    // Size the paper sheet to the selected version's paper size + orientation
    const [pw, ph] = paperDims(v);
    editor.style.setProperty('width',      pw, 'important');
    editor.style.setProperty('min-height', ph, 'important');

    editor.style.setProperty('background-image',    v.bg ? `url('${v.bg}')` : 'none',   'important');
    editor.style.setProperty('background-size',     '100% auto',                         'important');
    editor.style.setProperty('background-position', 'top center',                        'important');
    editor.style.setProperty('background-repeat',   'repeat-y',                          'important');
    editor.style.setProperty('padding-top',         v.padTop   + 'px',                   'important');
    editor.style.setProperty('padding-bottom',      v.padBot   + 'px',                   'important');
    editor.style.setProperty('padding-left',        v.padLeft  + 'px',                   'important');
    editor.style.setProperty('padding-right',       v.padRight + 'px',                   'important');

    // Keep the placeholder text aligned with the paper sheet.
    // The placeholder is absolutely positioned inside .note-editing-area; align
    // it to the editable's actual box. Using getBoundingClientRect relative to
    // the editing area keeps it correct in both normal and fullscreen layouts
    // (offsetLeft/offsetTop are unreliable right after a fullscreen toggle).
    const placeholder = document.querySelector('.note-placeholder');
    const area        = document.querySelector('.note-editing-area');
    if (placeholder && area) {
        const eRect = editor.getBoundingClientRect();
        const aRect = area.getBoundingClientRect();
        placeholder.style.setProperty('left',           (eRect.left - aRect.left + area.scrollLeft) + 'px', 'important');
        placeholder.style.setProperty('top',            (eRect.top  - aRect.top  + area.scrollTop)  + 'px', 'important');
        placeholder.style.setProperty('width',           editor.offsetWidth + 'px', 'important');
        placeholder.style.setProperty('padding-top',    v.padTop   + 'px', 'important');
        placeholder.style.setProperty('padding-bottom', v.padBot   + 'px', 'important');
        placeholder.style.setProperty('padding-left',   v.padLeft  + 'px', 'important');
        placeholder.style.setProperty('padding-right',  v.padRight + 'px', 'important');
        placeholder.style.setProperty('box-sizing',     'border-box', 'important');
    }
}

function showVersions(tplId) {
    document.querySelectorAll('[id^="versions_"]').forEach(el => el.classList.add('hidden'));
    document.querySelectorAll('.tpl-ver-radio').forEach(r => r.disabled = true);
    if (tplId) {
        const panel = document.getElementById('versions_' + tplId);
        if (panel) {
            panel.classList.remove('hidden');
            panel.querySelectorAll('.tpl-ver-radio').forEach(r => r.disabled = false);
            if (!panel.querySelector('.tpl-ver-radio:checked')) {
                const first = panel.querySelector('.tpl-ver-radio');
                if (first) first.checked = true;
            }
        }
    }
    applyPaperBg();
}

var $sn = null; // set after Summernote loads
var lastFocusedDefaultInput = null; // tracks the last-focused "Default Value" input, if any

// Track focus on any custom field "Default Value" input so placeholder
// tag clicks know whether to insert into it instead of the certificate body.
// Clicking a placeholder button also fires focusin (buttons are focusable),
// so ignore focus changes caused by the placeholder panel itself — otherwise
// the click would wipe lastFocusedDefaultInput before copyTag() reads it.
document.addEventListener('focusin', function (e) {
    if (e.target.matches('.field-default-input')) {
        lastFocusedDefaultInput = e.target;
    } else if (!e.target.closest('#print-preview-modal') && !e.target.closest('[data-placeholder-panel]')) {
        lastFocusedDefaultInput = null;
    }
});

// Small toast helper (uses SweetAlert2, loaded globally in the layout).
function showCopyToast(tag) {
    if (typeof Swal === 'undefined') return;
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: tag + ' copied!',
        showConfirmButton: false,
        timer: 1500,
        timerProgressBar: true,
        customClass: { title: 'text-sm' },
    });
}

function copyTag(key) {
    const open  = '\x7B\x7B';
    const close = '\x7D\x7D';
    const tag   = open + ' ' + key + ' ' + close;

    // If a custom-field "Default Value" input is focused, insert into it directly.
    if (lastFocusedDefaultInput) {
        const input = lastFocusedDefaultInput;
        const start = input.selectionStart ?? input.value.length;
        const end   = input.selectionEnd ?? input.value.length;
        input.value = input.value.slice(0, start) + tag + input.value.slice(end);
        input.focus();
        input.setSelectionRange(start + tag.length, start + tag.length);
        return;
    }

    // Otherwise copy the tag to the clipboard, ready to paste into the editor.
    copyTextToClipboard(tag).then(() => showCopyToast(tag));
}

// Clipboard copy with a fallback for non-secure contexts (e.g. plain http on LAN
// where navigator.clipboard is unavailable).
function copyTextToClipboard(text) {
    if (navigator.clipboard && window.isSecureContext) {
        return navigator.clipboard.writeText(text);
    }
    return new Promise((resolve) => {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity  = '0';
        document.body.appendChild(ta);
        ta.focus();
        ta.select();
        try { document.execCommand('copy'); } catch (e) { /* ignore */ }
        document.body.removeChild(ta);
        resolve();
    });
}

function addField() {
    const empty = document.getElementById('fields-empty');
    if (empty) empty.remove();
    const i   = fieldIndex++;
    const div = document.createElement('div');
    div.className = 'field-row grid grid-cols-12 gap-2 items-start p-3 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-200 dark:border-gray-700';

    let columnOptions = '';
    for (let w = 1; w <= 12; w++) {
        columnOptions += `<option value="${w}" ${w === 12 ? 'selected' : ''}>col-lg-${w}</option>`;
    }

    div.innerHTML = `
        <div class="col-span-12 sm:col-span-3">
            <label class="form-label text-xs mb-1">Field Key <span class="text-danger">*</span></label>
            <input type="text" name="fields[${i}][field_key]"
                   class="form-input text-sm py-1.5 field-key-input"
                   placeholder="e.g. purpose" oninput="refreshCustomTags()">
            <p class="text-[10px] text-gray-400 mt-0.5">becomes &#123;&#123; key &#125;&#125;</p>
        </div>
        <div class="col-span-12 sm:col-span-3">
            <label class="form-label text-xs mb-1">Label <span class="text-danger">*</span></label>
            <input type="text" name="fields[${i}][field_label]"
                   class="form-input text-sm py-1.5" placeholder="e.g. Purpose of Request">
        </div>
        <div class="col-span-6 sm:col-span-2">
            <label class="form-label text-xs mb-1">Type</label>
            <select name="fields[${i}][field_type]"
                    class="form-select text-sm py-1.5 field-type-select"
                    onchange="toggleOptions(this)">
                <option value="text">Text</option>
                <option value="textarea">Textarea</option>
                <option value="date">Date</option>
                <option value="select">Select</option>
            </select>
        </div>
        <div class="col-span-6 sm:col-span-2">
            <label class="form-label text-xs mb-1">Column</label>
            <select name="fields[${i}][column_width]" class="form-select text-sm py-1.5">
                ${columnOptions}
            </select>
        </div>
        <div class="col-span-6 sm:col-span-1">
            <label class="form-label text-xs mb-1">Required</label>
            <div class="flex items-center h-9">
                <input type="checkbox" name="fields[${i}][is_required]" value="1" class="form-checkbox" checked>
                <span class="ms-2 text-xs text-gray-500">Yes</span>
            </div>
        </div>
        <div class="col-span-6 sm:col-span-1 flex items-end pb-1">
            <button type="button" onclick="removeField(this)"
                    class="btn border-danger/40 text-danger text-sm py-1.5 px-2 hover:bg-danger/10 w-full flex justify-center">
                <i class="mgc_delete_2_line"></i>
            </button>
        </div>
        <div class="col-span-12">
            <label class="form-label text-xs mb-1">Default Value <span class="text-gray-400">(optional)</span></label>
            <input type="text" name="fields[${i}][default_value]"
                   class="form-input text-sm py-1.5 field-default-input" placeholder="Pre-filled value, or click a placeholder above">
            <p class="text-[10px] text-gray-400 mt-0.5">Placeholder tags are resolved when the citizen leaves this field blank.</p>
        </div>
        <div class="col-span-12 field-options-wrap hidden">
            <label class="form-label text-xs mb-1">Options <span class="text-gray-400">(one per line)</span></label>
            <textarea name="fields[${i}][field_options]" rows="3"
                      class="form-input text-sm py-1.5"
                      placeholder="Option 1&#10;Option 2&#10;Option 3"></textarea>
        </div>
    `;
    document.getElementById('fields-container').appendChild(div);
}

function removeField(btn) {
    btn.closest('.field-row').remove();
    refreshCustomTags();
}

function toggleOptions(select) {
    const wrap = select.closest('.field-row').querySelector('.field-options-wrap');
    wrap.classList.toggle('hidden', select.value !== 'select');
}

let discountSeq = 1000;
function addDiscountRow() {
    const html = document.getElementById('discount-row-tpl').innerHTML.replaceAll('__i__', discountSeq++);
    document.getElementById('discount-rows').insertAdjacentHTML('beforeend', html);
    document.getElementById('discount-empty').classList.add('hidden');
}

function toggleFee(cb) {
    document.getElementById('fee-field').classList.toggle('hidden', !cb.checked);
    document.getElementById('fee-free-label').classList.toggle('hidden', cb.checked);
    if (!cb.checked) document.getElementById('fee').value = '';
}

function updatePrefixPreview() {
    const raw = document.getElementById('prefix').value.trim().toUpperCase();
    document.getElementById('prefix-preview').textContent = (raw ? raw + '-' : 'BRG-') + '00001';
}

// ── Type color ──────────────────────────────────────────────────────────
// Colors other types already use (color => type name). The server enforces
// uniqueness too; this just warns early for custom picks.
const USED_TYPE_COLORS = @json($usedColors);

function selectTypeColor(hex) {
    hex = String(hex).toLowerCase();
    const takenBy = USED_TYPE_COLORS[hex];
    const warn = document.getElementById('type-color-taken');
    warn.textContent = takenBy ? 'This color is already used by “' + takenBy + '” — pick another.' : '';
    warn.classList.toggle('hidden', !takenBy);

    document.getElementById('type-color').value = hex;
    document.getElementById('type-color-custom').value = hex;
    document.getElementById('type-color-hex').textContent = hex;
    document.getElementById('type-color-preview').style.backgroundColor = hex;

    document.querySelectorAll('.color-swatch').forEach(s => {
        const on = s.dataset.color === hex;
        s.classList.toggle('ring-2', on);
        s.classList.toggle('ring-offset-2', on);
        s.classList.toggle('ring-gray-400', on);
        s.classList.toggle('dark:ring-offset-gray-800', on);
        const check = s.querySelector('.swatch-check');
        check?.classList.toggle('hidden', !on);
        check?.classList.toggle('flex', on);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    selectTypeColor(document.getElementById('type-color').value);
    // Keep the preview chip's label in sync with the name field.
    const nameInput = document.querySelector('input[name="name"]');
    nameInput?.addEventListener('input', () => {
        document.getElementById('type-color-preview-name').textContent = nameInput.value.trim() || 'Preview';
    });
    // Block submitting a color another type already uses.
    document.getElementById('type-color').form?.addEventListener('submit', e => {
        const hex = document.getElementById('type-color').value;
        if (USED_TYPE_COLORS[hex]) {
            e.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'Color already used',
                text: 'This color is used by “' + USED_TYPE_COLORS[hex] + '”. Pick a different color so each document type is easy to recognise.',
                didOpen: () => {
                    document.querySelector('.swal2-confirm')?.style.setProperty('background-color', '#727cf5', 'important');
                },
            });
            document.getElementById('color-swatches').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
});

function openPrintPreview() {
    const html = $sn ? $sn('#template_body').summernote('code') : document.getElementById('template_body').value;

    // Resolve the selected version's paper background + size
    const v       = getPaperSettings();
    const [pw, ph] = paperDims(v);
    const bgStyle = v.bg ? `background-image:url('${v.bg}');background-size:cover;background-position:top center;background-repeat:no-repeat;` : 'background:#fff;';

    const frame = document.getElementById('print-preview-frame');
    frame.style.width = pw;
    const doc   = frame.contentDocument || frame.contentWindow.document;
    doc.open();
    doc.write(`<!DOCTYPE html><html><head><meta charset="utf-8">
        <style>
            @page { size: ${pw} ${ph}; margin: 0; }
            * { box-sizing: border-box; margin: 0; padding: 0; }
            body {
                width: ${pw}; min-height: ${ph};
                padding: ${v.padTop}px ${v.padRight}px ${v.padBot}px ${v.padLeft}px;
                font-family: "Times New Roman", Times, serif;
                font-size: 14px; line-height: 1.8; color: #111827;
                ${bgStyle}
            }
            /* Match the editor's document typography so print looks the same. */
            p { margin: 0 0 5px 0; line-height: 1.4; }
            h1 { font-size: 2em;    font-weight: bold; margin: 0.4em 0; }
            h2 { font-size: 1.5em;  font-weight: bold; margin: 0.4em 0; }
            h3 { font-size: 1.17em; font-weight: bold; margin: 0.4em 0; }
            h4 { font-size: 1em;    font-weight: bold; margin: 0.4em 0; }
            ul { list-style: disc;    margin: 0 0 10px 0; padding-left: 40px; }
            ol { list-style: decimal; margin: 0 0 10px 0; padding-left: 40px; }
            hr { border: 0; border-top: 1px solid #999; margin: 12px 0; }
            table { border-collapse: collapse; width: 100%; margin: 8px 0; }
            td, th { border: 1px solid #d1d5db; padding: 3px 0px; vertical-align: top; }
            th { background: #f3f4f6; font-weight: 600; }
            table.no-border, table.no-border td, table.no-border th { border: none; background: transparent; }
            table.no-border td.border, table.no-border th.border, td.border, th.border { border-bottom: 1px solid #000; }
            img { max-width: 100%; }
            @media print {
                body { margin: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            }
        </style>
    </head><body>${html}</body></html>`);
    doc.close();

    // Resize iframe to full content height so no internal scrollbar appears
    frame.onload = function () {
        frame.style.height = frame.contentDocument.body.scrollHeight + 'px';
    };
    // Fallback for same-document write (onload may not fire)
    setTimeout(function () {
        if (frame.contentDocument && frame.contentDocument.body) {
            frame.style.height = frame.contentDocument.body.scrollHeight + 'px';
        }
    }, 100);

    document.getElementById('print-preview-modal').classList.remove('hidden');
}

function closePrintPreview() {
    document.getElementById('print-preview-modal').classList.add('hidden');
}

function printPreview() {
    document.getElementById('print-preview-frame').contentWindow.print();
}

// ── Custom Fields Preview ──────────────────────────────────────────────
function escHtml(str) {
    return String(str ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}

function openCustomFieldsPreview() {
    const body = document.getElementById('custom-fields-preview-body');
    body.innerHTML = '';

    const rows = document.querySelectorAll('#fields-container .field-row');

    if (!rows.length) {
        body.innerHTML = '<p class="col-span-12 text-center text-gray-400 text-sm py-6">No custom fields yet. Add one to see its preview here.</p>';
    }

    rows.forEach(row => {
        const label    = row.querySelector('input[name*="[field_label]"]')?.value.trim() || '(Untitled field)';
        const type     = row.querySelector('select[name*="[field_type]"]')?.value || 'text';
        const colSpan  = Math.max(1, Math.min(12, parseInt(row.querySelector('select[name*="[column_width]"]')?.value) || 12));
        const required = row.querySelector('input[name*="[is_required]"]')?.checked;
        const defVal   = row.querySelector('input[name*="[default_value]"]')?.value || '';
        const options  = (row.querySelector('textarea[name*="[field_options]"]')?.value || '')
            .split('\n').map(o => o.trim()).filter(Boolean);

        const req   = required ? '<span class="text-danger">*</span>' : '';
        let   input = '';

        if (type === 'textarea') {
            input = `<textarea rows="2" class="form-input" disabled>${escHtml(defVal)}</textarea>`;
        } else if (type === 'select') {
            const opts = options.map(o => `<option>${escHtml(o)}</option>`).join('');
            input = `<select class="form-select" disabled><option>— Select —</option>${opts}</select>`;
        } else if (type === 'date') {
            input = `<input type="date" class="form-input" value="${escHtml(defVal)}" disabled>`;
        } else {
            input = `<input type="text" class="form-input" value="${escHtml(defVal)}" disabled>`;
        }

        body.insertAdjacentHTML('beforeend', `
            <div class="col-span-12" style="--field-col-span:${colSpan}">
                <label class="form-label text-sm">${escHtml(label)} ${req}</label>
                ${input}
            </div>
        `);
    });

    document.getElementById('custom-fields-preview-modal').classList.remove('hidden');
}

function closeCustomFieldsPreview() {
    document.getElementById('custom-fields-preview-modal').classList.add('hidden');
}

function refreshCustomTags() {
    const inputs = document.querySelectorAll('.field-key-input');
    const list   = document.getElementById('custom-tag-list');
    const tags   = [];
    inputs.forEach(inp => { const v = inp.value.trim(); if (v) tags.push(v); });
    if (tags.length === 0) {
        list.innerHTML = '<span class="text-xs text-gray-400 italic">Add fields below to see them here.</span>';
        return;
    }
    list.innerHTML = tags.map(t =>
        `<button type="button" onclick="copyTag('${t}')"
                 class="px-2 py-0.5 rounded text-[11px] font-mono bg-purple-100 text-purple-600 dark:bg-purple-900/30 dark:text-purple-400 hover:bg-purple-200 transition">
             &#123;&#123; ${t} &#125;&#125;
         </button>`
    ).join('');
}

// ── Signature layouts (toolbar "Signatures" button) ─────────────────────
// Each signer: label, signature space (or the captain's signature image), NAME, position — all centered.
function signerHtml(label, name, position, signature) {
    return `<p style="text-align:center;margin:0;">${label}</p>`
         + `<p style="text-align:center;margin:0;min-height:48px;height:48px;">${signature || '<br>'}</p>`
         + `<p style="text-align:center;margin:0;"><strong><u>${name}</u></strong></p>`
         + `<p style="text-align:center;margin:0;">${position}</p>`;
}
const SIGNATURE_LAYOUTS = {
    'Left and right': () =>
        `<table class="no-border" style="width:100%;margin-top:32px;"><tbody><tr>`
        + `<td style="width:50%;vertical-align:bottom;">${signerHtml('Prepared by:', '@{{ issued_by }}', 'Barangay Secretary')}</td>`
        + `<td style="width:50%;vertical-align:bottom;">${signerHtml('Approved by:', '@{{ captain }}', '@{{ captain_position }}', '@{{ captain_signature [150] }}')}</td>`
        + `</tr></tbody></table><p><br></p>`,
    'Left and right, one centered below': () =>
        `<table class="no-border" style="width:100%;margin-top:32px;"><tbody><tr>`
        + `<td style="width:50%;vertical-align:bottom;">${signerHtml('Prepared by:', '@{{ issued_by }}', 'Barangay Secretary')}</td>`
        + `<td style="width:50%;vertical-align:bottom;">${signerHtml('Certified by:', 'NAME', 'Barangay Kagawad')}</td>`
        + `</tr><tr><td colspan="2" style="padding-top:24px;">${signerHtml('Approved by:', '@{{ captain }}', '@{{ captain_position }}', '@{{ captain_signature [150] }}')}</td>`
        + `</tr></tbody></table><p><br></p>`,
    'Centered': () =>
        `<table class="no-border" style="width:100%;margin-top:32px;"><tbody><tr>`
        + `<td style="width:25%;"></td><td style="width:50%;">${signerHtml('Approved by:', '@{{ captain }}', '@{{ captain_position }}', '@{{ captain_signature [150] }}')}</td><td style="width:25%;"></td>`
        + `</tr></tbody></table><p><br></p>`,
    'Right only': () =>
        `<table class="no-border" style="width:100%;margin-top:32px;"><tbody><tr>`
        + `<td style="width:50%;"></td><td style="width:50%;">${signerHtml('', '@{{ captain }}', '@{{ captain_position }}', '@{{ captain_signature [150] }}')}</td>`
        + `</tr></tbody></table><p><br></p>`,
};
function signatureButton(context) {
    const ui = $.summernote.ui;
    return ui.buttonGroup([
        ui.button({
            className: 'dropdown-toggle',
            contents: '<i class="mgc_signature_line"></i> Signatures <span class="note-icon-caret"></span>',
            tooltip: 'Insert a signature block (left / right / centered)',
            data: { toggle: 'dropdown' },
        }),
        ui.dropdown({
            className: 'dropdown-style',
            items: Object.keys(SIGNATURE_LAYOUTS),
            click: function (e) {
                e.preventDefault();
                const key = $(e.target).closest('[data-value]').data('value');
                if (!SIGNATURE_LAYOUTS[key]) return;
                context.invoke('editor.restoreRange');
                context.invoke('editor.focus');
                context.invoke('editor.pasteHTML', SIGNATURE_LAYOUTS[key]());
            },
        }),
    ]).render();
}

// ── Summernote init ───────────────────────────────────────────────────
function initSummernote(jq) {
    $sn = jq; // expose to copyTag

    const v = getPaperSettings();

    jq('#template_body').summernote({
        height: null,
        minHeight: null,
        placeholder: 'Write the certificate body here…',
        toolbar: [
            ['style',   ['style']],
            ['font',    ['bold', 'italic', 'underline', 'strikethrough', 'clear']],
            ['fontname',['fontname']],
            ['fontsize',['fontsize']],
            ['color',   ['color']],
            ['para',    ['ul', 'ol', 'paragraph']],
            ['table',   ['table']],
            ['insert',  ['link', 'picture', 'hr', 'signatures']],
            ['view',    ['fullscreen', 'codeview', 'undo', 'redo']],
        ],
        buttons: { signatures: signatureButton },
        fontSizes: ['7','8','9','10','11','12','13','14','16','18','20','22','24','26','28','32','36','40','48','56','64','72'],
        fontNames: ['Times New Roman', 'Arial', 'Calibri', 'Verdana', 'Georgia', 'Courier New'],
        styleTags: ['p', 'h1', 'h2', 'h3', 'h4'],
        callbacks: {
            onInit: function () {
                // Remove inline height Summernote sets so editor grows with content
                var editable = document.querySelector('.note-editable');
                var editArea = document.querySelector('.note-editing-area');
                if (editable) editable.style.removeProperty('height');
                if (editArea) editArea.style.removeProperty('height');
                applyPaperBg();
            },
            onChange: function (contents) {
                jq('#template_body').val(contents);
            },
        },
    });

    // Wire version radios
    document.querySelectorAll('.tpl-ver-radio').forEach(r => {
        const panel = r.closest('[id^="versions_"]');
        if (panel && panel.classList.contains('hidden')) r.disabled = true;
        r.addEventListener('change', applyPaperBg);
    });

    // Set the fullscreen scroll-area height to the exact viewport minus the
    // measured toolbar height, so the paper scrolls and never gets clipped even
    // if the toolbar wraps to two rows on a narrow screen.
    function syncFullscreenHeight(editorEl) {
        const area    = editorEl.querySelector('.note-editing-area');
        const toolbar = editorEl.querySelector('.note-toolbar');
        if (!area) return;
        if (editorEl.classList.contains('note-fullscreen')) {
            const tb = toolbar ? toolbar.offsetHeight : 42;
            area.style.setProperty('height',     `calc(100vh - ${tb}px)`, 'important');
            area.style.setProperty('max-height', `calc(100vh - ${tb}px)`, 'important');
        } else {
            area.style.removeProperty('height');
            area.style.removeProperty('max-height');
        }
    }

    // Re-align the paper sheet + placeholder whenever fullscreen toggles.
    // Summernote toggles the .note-fullscreen class on its own button click;
    // the placeholder is absolutely positioned off the editor's offsets, so it
    // must be recomputed once the layout has switched. Watch the editor class.
    const editorEl = jq('#template_body').next('.note-editor')[0];
    if (editorEl && window.MutationObserver) {
        let wasFull = editorEl.classList.contains('note-fullscreen');
        new MutationObserver(() => {
            const isFull = editorEl.classList.contains('note-fullscreen');
            if (isFull !== wasFull) {
                wasFull = isFull;
                // Wait for Summernote's own layout pass, then realign twice
                // (rAF + a short timeout) to catch late reflows.
                requestAnimationFrame(() => { syncFullscreenHeight(editorEl); applyPaperBg(); });
                setTimeout(() => { syncFullscreenHeight(editorEl); applyPaperBg(); }, 60);
            }
        }).observe(editorEl, { attributes: true, attributeFilter: ['class'] });

        // Keep the fullscreen height correct on window resize.
        window.addEventListener('resize', () => {
            if (editorEl.classList.contains('note-fullscreen')) {
                syncFullscreenHeight(editorEl);
                applyPaperBg();
            }
        });
    }

    // On submit, make sure the textarea has latest content
    document.getElementById('type-form').addEventListener('submit', function () {
        jq('#template_body').val(jq('#template_body').summernote('code'));
    });

    refreshCustomTags();
    applyPaperBg();
}
</script>
@endsection

@push('inline-scripts')
@vite('resources/js/summernote-init.js')
<script>
(function waitForSummernote() {
    if (window.summernoteReady && window.$sn && typeof window.$sn('#template_body').summernote === 'function') {
        initSummernote(window.$sn);
    } else {
        setTimeout(waitForSummernote, 30);
    }
})();
</script>
@endpush
