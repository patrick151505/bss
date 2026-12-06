{{--
    Fields the barangay added in Settings → Citizen Fields → Additional fields.
    Posted as custom[key]. Renders nothing when there are none.

    @param string        $form     'citizen' (Add / Edit) or 'minor' (Register Minor)
    @param Citizen|null  $citizen  the record being edited
--}}
@php
    $cfFields = \App\Support\CitizenCustomFields::forForm($form ?? 'citizen');
    $cfValues = isset($citizen) ? ($citizen->custom_fields ?? []) : [];
@endphp
@if($cfFields->isNotEmpty())
<div class="card">
    <div class="card-header">
        <h5 class="card-title"><i class="mgc_list_check_line me-2 text-primary"></i>Additional Information</h5>
    </div>
    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($cfFields as $f)
        @php
            $name  = "custom[{$f->key}]";
            $err   = "custom.{$f->key}";
            $value = old($err, $cfValues[$f->key] ?? '');
            $id    = 'cf-' . $f->key;
        @endphp
        <div class="{{ $f->type === 'textarea' ? 'md:col-span-2' : '' }}">
            <label for="{{ $id }}" class="form-label">{{ $f->label }} @if($f->is_required)<span class="text-danger">*</span>@endif</label>
            @switch($f->type)
                @case('textarea')
                    <textarea id="{{ $id }}" name="{{ $name }}" rows="3" class="form-input w-full @error($err) border-danger @enderror">{{ $value }}</textarea>
                    @break
                @case('select')
                    <select id="{{ $id }}" name="{{ $name }}" class="form-select @error($err) border-danger @enderror">
                        <option value="">— Select —</option>
                        @foreach($f->options ?? [] as $opt)
                        <option value="{{ $opt }}" @selected((string) $value === (string) $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                    @break
                @case('yesno')
                    <select id="{{ $id }}" name="{{ $name }}" class="form-select @error($err) border-danger @enderror">
                        <option value="">— Select —</option>
                        <option value="1" @selected((string) $value === '1')>Yes</option>
                        <option value="0" @selected((string) $value === '0')>No</option>
                    </select>
                    @break
                @case('date')
                    <input type="date" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" class="form-input @error($err) border-danger @enderror">
                    @break
                @case('number')
                    <input type="number" step="any" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" class="form-input @error($err) border-danger @enderror">
                    @break
                @default
                    <input type="text" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" maxlength="255" class="form-input @error($err) border-danger @enderror">
            @endswitch
            @if($f->help)<p class="text-xs text-gray-400 mt-1">{{ $f->help }}</p>@endif
            @error($err) <p class="text-danger text-xs mt-1">{{ $message }}</p> @enderror
        </div>
        @endforeach
    </div>
</div>
@endif
