{{-- One goods row in the ayuda wizard. Expects $i, $row (item_id, quantity) and $byCategory (items grouped by category name). --}}
<div class="item-row flex flex-wrap sm:flex-nowrap items-center gap-2">
    <select name="items[{{ $i }}][item_id]" class="item-select form-select flex-1 min-w-[12rem] text-sm">
        <option value="">Choose an item…</option>
        @foreach($byCategory as $cat => $list)
        <optgroup label="{{ $cat }}">
            @foreach($list as $it)
            <option value="{{ $it->id }}" @selected((int) ($row['item_id'] ?? 0) === $it->id)>{{ $it->name }}{{ $it->unit ? ' (' . $it->unit . ')' : '' }}</option>
            @endforeach
        </optgroup>
        @endforeach
    </select>
    <div class="flex items-center gap-1.5">
        <input type="number" name="items[{{ $i }}][quantity]" value="{{ $row['quantity'] ?? '' }}" min="1" class="item-qty form-input w-24 text-sm" placeholder="Qty">
        <span class="item-unit text-xs text-gray-500 dark:text-gray-400 w-10"></span>
    </div>
    <span class="item-stock text-xs whitespace-nowrap w-28 text-right text-gray-500 dark:text-gray-400"></span>
    <button type="button" onclick="removeItemRow(this)" class="p-1.5 rounded text-gray-400 hover:text-danger hover:bg-danger/10" title="Remove"><i class="mgc_delete_line"></i></button>
</div>
