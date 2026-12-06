{{-- Dot-pill badge. Expects $label and $tone (yellow | blue | orange | green | red | gray). --}}
@php
    [$pillCls, $dotCls] = [
        'yellow' => ['bg-yellow-100 text-yellow-800', 'bg-yellow-400'],
        'blue'   => ['bg-primary/25 text-sky-800',    'bg-primary'],
        'orange' => ['bg-orange-100 text-orange-800', 'bg-orange-400'],
        'green'  => ['bg-green-100 text-green-800',   'bg-green-400'],
        'red'    => ['bg-red-100 text-red-800',       'bg-red-400'],
        'gray'   => ['bg-gray-100 text-gray-800',     'bg-gray-400'],
    ][$tone ?? 'gray'] ?? ['bg-gray-100 text-gray-800', 'bg-gray-400'];
@endphp
<span class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-full text-xs font-medium whitespace-nowrap {{ $pillCls }}">
    <span class="w-1.5 h-1.5 inline-block rounded-full {{ $dotCls }}"></span>{{ $label }}
</span>
