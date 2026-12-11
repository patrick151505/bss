{{--
    Expired tags reminder, on the Citizens list only, for staff who can manage tags.
    Lists every citizen whose tag has passed its end date. "Skip for now" closes it,
    but it opens again on the next visit or refresh until each tag is renewed or removed.
    Not on a citizen's own page: that page asks about its own ended tags one by one.
--}}
@php
    $expiredTagRows = collect();
    $expiredTagTotal = 0;
    if (auth()->check() && auth()->user()->can('citizens.tag') && request()->routeIs('citizens.index')) {
        try {
            $q = \App\Models\Citizen::whereHas('expiredTags');
            $expiredTagTotal = (clone $q)->count();
            if ($expiredTagTotal) {
                $expiredTagRows = $q->with('expiredTags')->limit(15)->get()
                    ->flatMap(fn ($c) => $c->expiredTags->map(fn ($t) => [
                        'name'  => $c->full_name,
                        'url'   => route('citizens.show', $c->id),
                        'tag'   => $t->name,
                        'color' => $t->color,
                        'ended' => \Carbon\Carbon::parse($t->pivot->expires_at)->format('M d, Y'),
                    ]))->values();
            }
        } catch (\Throwable $e) {
            $expiredTagTotal = 0;   // never break a page over the reminder
        }
    }
@endphp
@if($expiredTagTotal)
<script>
(function () {
    const ROWS  = @json($expiredTagRows);
    const TOTAL = @json($expiredTagTotal);
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    function show() {
        const list = ROWS.map(r => `
            <a href="${esc(r.url)}" class="flex items-center justify-between gap-3 px-3 py-2 rounded-md hover:bg-gray-100 dark:hover:bg-gray-700 text-left">
                <span class="text-sm font-medium text-gray-800 dark:text-gray-100 truncate">${esc(r.name)}</span>
                <span class="flex items-center gap-2 shrink-0">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold text-white opacity-70" style="background:${esc(r.color || '#6c757d')}">${esc(r.tag)}</span>
                    <span class="text-[11px] text-danger whitespace-nowrap">Expired ${esc(r.ended)}</span>
                </span>
            </a>`).join('');
        const more = TOTAL > 15
            ? `<p class="text-xs text-gray-500 mt-2">…and ${TOTAL - 15} more citizen(s). They show here as you fix these.</p>` : '';

        Swal.fire({
            icon: 'warning',
            title: 'Tags that have expired',
            html: `<p class="text-sm text-gray-600 dark:text-gray-300 mb-3">${TOTAL} citizen(s) have a tag past its end date. It no longer counts for discounts, ayuda, events or filters. Open a citizen to renew or remove it.</p>
                   <div class="max-h-72 overflow-y-auto border rounded-lg dark:border-gray-700 divide-y dark:divide-gray-700">${list}</div>${more}`,
            confirmButtonText: 'Skip for now',
            width: 560,
            didOpen: () => {
                document.querySelector('.swal2-confirm')?.style.setProperty('background-color', '#6c757d', 'important');
            },
        });
    }

    const start = (tries = 0) => {
        if (window.Swal && !Swal.isVisible()) return show();
        if (tries < 50) setTimeout(() => start(tries + 1), 300);
    };
    if (document.readyState === 'complete') setTimeout(start, 600);
    else window.addEventListener('load', () => setTimeout(start, 600));
})();
</script>
@endif
