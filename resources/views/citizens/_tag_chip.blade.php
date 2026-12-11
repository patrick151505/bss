{{--
    One citizen tag as a chip, marked by its end date (pivot expires_at):
      ended            → faded, "Expired" inside        (hover: Expired on …)
      ends in ≤30 days → amber outline, "Renew soon"    (hover: Ends on … (N days left))
      later end date   → small clock icon               (hover: Until …)
    Params: $tag (loaded through allTags, so it has ->pivot), $class (size/shape classes).
--}}
@php
    $end   = $tag->pivot?->expires_at ? \Carbon\Carbon::parse($tag->pivot->expires_at)->startOfDay() : null;
    $today = now()->startOfDay();
    $left  = $end ? (int) $today->diffInDays($end, false) : null;
    $ended = $end && $left < 0;
    $soon  = $end && ! $ended && $left <= 30;
    $title = match (true) {
        $ended  => 'Expired on ' . $end->format('M d, Y'),
        $soon   => 'Ends on ' . $end->format('M d, Y') . ' (' . ($left === 0 ? 'today' : $left . ' ' . \Illuminate\Support\Str::plural('day', $left) . ' left') . '). Needs renewal.',
        (bool) $end => 'Until ' . $end->format('M d, Y'),
        default => null,
    };
@endphp
<span class="{{ $class ?? 'inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold text-white whitespace-nowrap' }} cursor-default {{ $ended ? 'opacity-60' : '' }}"
      style="background:{{ $tag->color }};{{ $soon ? 'box-shadow:0 0 0 2px #fff,0 0 0 4px #E2A907;' : '' }}"
      @if($title) title="{{ $title }}" @endif>{{ $tag->name }}@if($ended)<span class="ms-1 px-1 rounded-full bg-white text-danger text-[10px] font-bold uppercase leading-none py-0.5">Expired</span>@elseif($soon)<span class="ms-1 px-1 rounded-full bg-white text-warning text-[10px] font-bold uppercase leading-none py-0.5">Renew soon</span>@elseif($end)<i class="mgc_time_line ms-1 opacity-80"></i>@endif</span>
