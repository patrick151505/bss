{{-- One requirement row in the program form. Expects $i and $r (id, name, is_required). --}}
<div class="req-row flex items-center gap-2">
    <input type="hidden" name="requirements[{{ $i }}][id]" value="{{ $r['id'] ?? '' }}">
    <div class="flex flex-col">
        <button type="button" onclick="moveReq(this, -1)" class="text-gray-400 hover:text-primary leading-none" title="Move up"><i class="mgc_up_line"></i></button>
        <button type="button" onclick="moveReq(this, 1)" class="text-gray-400 hover:text-primary leading-none" title="Move down"><i class="mgc_down_line"></i></button>
    </div>
    <input type="text" name="requirements[{{ $i }}][name]" value="{{ $r['name'] ?? '' }}" maxlength="255" class="form-input flex-1 text-sm" placeholder="e.g. Certificate of Enrollment">
    <label class="flex items-center gap-1.5 text-xs text-gray-600 dark:text-gray-300 whitespace-nowrap cursor-pointer select-none">
        <input type="checkbox" name="requirements[{{ $i }}][is_required]" value="1" class="form-checkbox rounded text-primary" @checked(!empty($r['is_required']))>
        Required
    </label>
    <button type="button" onclick="removeReq(this)" class="p-1.5 rounded text-gray-400 hover:text-danger hover:bg-danger/10" title="Remove"><i class="mgc_delete_line"></i></button>
</div>
