<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Ayuda;
use App\Models\AyudaRecipient;
use App\Models\Citizen;
use App\Models\Tag;
use App\Support\AyudaRules;
use App\Support\ZoneAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Ayuda dashboard and reports across every distribution: per zone, per ayuda,
 * goods taken from Inventory, why people qualified and who received the most.
 * The dashboard, the printed summary and the CSV all use the same filters
 * (year, one ayuda, zone). Zone-limited accounts only see their zones.
 */
class AyudaReportController extends Controller
{
    public function dashboard(Request $request)
    {
        $f = $this->filters($request);
        $r = $this->report($f);

        // Claims over time: per day for one ayuda, otherwise per month for the last 12 months.
        $claims = $f['base']()->whereNotNull('eb_ayuda_recipients.claimed_at');
        if ($f['ayudaId']) {
            $rows = $claims->selectRaw('DATE(claimed_at) as d, COUNT(*) as n')->groupBy('d')->orderBy('d')->pluck('n', 'd');
            $overTime = $rows->map(fn ($n, $d) => ['label' => \Carbon\Carbon::parse($d)->format('M d, Y'), 'value' => (int) $n])->values();
            $overTimeTitle = 'Claims per day';
        } else {
            $months = collect(range(11, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i));
            $rows = $claims->where('eb_ayuda_recipients.claimed_at', '>=', $months->first())
                ->selectRaw("DATE_FORMAT(claimed_at, '%Y-%m') as ym, COUNT(*) as n")->groupBy('ym')->pluck('n', 'ym');
            $overTime = $months->map(fn ($m) => ['label' => $m->format('M Y'), 'value' => (int) ($rows[$m->format('Y-m')] ?? 0)])->values();
            $overTimeTitle = 'Claims per month';
        }

        $why  = $this->whyQualified($f);
        $top  = $this->mostAssisted($f);

        return view('ayuda.dashboard', $f + $r + compact('overTime', 'overTimeTitle', 'why', 'top'));
    }

    /** Printable summary report. */
    public function print(Request $request)
    {
        $f = $this->filters($request);
        $settings = \App\Models\Setting::instance();
        return view('ayuda.report_print', $f + $this->report($f) + ['settings' => $settings, 'why' => $this->whyQualified($f)]);
    }

    /** Every recipient for the filters as a spreadsheet (CSV). claimed=yes|no narrows it. */
    public function csv(Request $request)
    {
        $f = $this->filters($request);
        $query = $f['base']()
            ->when($request->claimed === 'yes', fn ($q) => $q->whereNotNull('eb_ayuda_recipients.claimed_at'))
            ->when($request->claimed === 'no', fn ($q) => $q->whereNull('eb_ayuda_recipients.claimed_at'))
            ->with(['ayuda.items', 'citizen', 'claimedBy', 'releaser', 'zone']);
        $names = $f['zoneNames'];

        $file = 'ayuda-recipients-' . now()->format('Y-m-d') . '.csv';
        return response()->streamDownload(function () use ($query, $names) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // so Excel reads ñ and ₱
            fputcsv($out, ['Ayuda', 'Distribution date', 'Per', 'Zone', 'Receiver', 'Qualified by', 'Added by hand',
                'Status', 'Claimed on', 'Received by', 'With claim stub', 'Released by', 'Cash', 'Goods', 'Remarks']);
            $query->orderBy('eb_ayuda_recipients.ayuda_id')->orderBy('eb_ayuda_recipients.zone_id')
                ->chunk(500, function ($rows) use ($out, $names) {
                    foreach ($rows as $r) {
                        $a = $r->ayuda;
                        $claimed = (bool) $r->claimed_at;
                        $goods = $a && $a->givesGoods() ? $a->items->map->label()->implode(', ') : ($a?->goods ?? '');
                        fputcsv($out, [
                            $a?->name, $a?->distribution_date?->format('M d, Y'), $a?->unitLabel(),
                            $names[$r->zone_id] ?? 'No zone', $r->receiverName(), $r->qualified_by,
                            $r->added_manually ? 'Yes' : '', $claimed ? 'Claimed' : 'Not yet',
                            $r->claimed_at?->format('M d, Y g:i A'), $claimed ? $r->claimedBy?->full_name : '',
                            $claimed && $r->claimed_with_stub ? 'Yes' : '',
                            $claimed ? $r->releaser?->name : '',
                            $claimed && $a?->givesCash() ? number_format((float) $a->amount, 2, '.', '') : '',
                            $claimed ? $goods : '', $r->remarks,
                        ]);
                    }
                });
            fclose($out);
        }, $file, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ── Shared ─────────────────────────────────────────────────────────────

    /** Filters from the request plus a fresh recipient query that applies them. */
    private function filters(Request $request): array
    {
        $yearExpr = 'YEAR(COALESCE(distribution_date, created_at))';
        $years = Ayuda::selectRaw("{$yearExpr} as y")->distinct()->orderByDesc('y')->pluck('y')->map(fn ($y) => (int) $y);
        $ayudaId = $request->integer('ayuda') ?: null;
        $year    = $ayudaId ? null : ($request->integer('year') ?: null);
        $zoneId  = $request->integer('zone') ?: null;

        $all = Ayuda::with('items.item')->orderByRaw('COALESCE(distribution_date, created_at) DESC')->get();
        $ayudas = $all
            ->when($ayudaId, fn ($c) => $c->where('id', $ayudaId))
            ->when($year, fn ($c) => $c->filter(fn ($a) => (int) ($a->distribution_date ?? $a->created_at)->format('Y') === $year))
            ->values();
        $ids = $ayudas->pluck('id')->all();

        $base = fn () => AyudaRecipient::query()
            ->whereIn('eb_ayuda_recipients.ayuda_id', $ids ?: [0])
            ->when($zoneId, fn ($q) => $q->where('eb_ayuda_recipients.zone_id', $zoneId));

        return [
            'years' => $years, 'year' => $year, 'ayudaId' => $ayudaId, 'zoneId' => $zoneId,
            'allAyudas' => $all, 'ayudas' => $ayudas, 'base' => $base,
            'zones' => Address::orderBy('description')->get(['id', 'description']),
            'zoneNames' => Address::withoutGlobalScope(ZoneAccess::SCOPE)->pluck('description', 'id'),
            'filters' => array_filter(['year' => $year, 'ayuda' => $ayudaId, 'zone' => $zoneId]),
        ];
    }

    /** Totals, per zone, per ayuda and goods, from one grouped query. */
    private function report(array $f): array
    {
        $rows = $f['base']()
            ->selectRaw('ayuda_id, zone_id, COUNT(*) as total, SUM(claimed_at IS NOT NULL) as claimed')
            ->groupBy('ayuda_id', 'zone_id')->get();
        $byId = $f['ayudas']->keyBy('id');
        $cashOf = fn ($ayudaId, $claimed) => ($a = $byId[$ayudaId] ?? null) && $a->givesCash() ? $claimed * (float) $a->amount : 0;

        // Per zone
        $perZone = $rows->groupBy(fn ($r) => (int) $r->zone_id)->map(function ($g, $z) use ($f, $cashOf) {
            $total = (int) $g->sum('total');
            $claimed = (int) $g->sum('claimed');
            return [
                'id' => $z ?: null, 'name' => $f['zoneNames'][$z] ?? 'No zone',
                'total' => $total, 'claimed' => $claimed, 'left' => $total - $claimed,
                'pct' => $total ? (int) round($claimed / $total * 100) : 0,
                'cash' => $g->sum(fn ($r) => $cashOf($r->ayuda_id, (int) $r->claimed)),
            ];
        })->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();

        // Per ayuda
        $perAyuda = $f['ayudas']->map(function (Ayuda $a) use ($rows, $cashOf) {
            $g = $rows->where('ayuda_id', $a->id);
            $total = (int) $g->sum('total');
            $claimed = (int) $g->sum('claimed');
            return [
                'ayuda' => $a, 'total' => $total, 'claimed' => $claimed, 'left' => $total - $claimed,
                'pct' => $total ? (int) round($claimed / $total * 100) : 0,
                'cash' => $cashOf($a->id, $claimed),
            ];
        });

        // Goods taken from Inventory (claimed × quantity each), and still needed for open lists.
        $goods = collect();
        foreach ($perAyuda as $p) {
            $a = $p['ayuda'];
            if (! $a->givesGoods()) continue;
            foreach ($a->items as $line) {
                $g = $goods->get($line->item_id, [
                    'item_id' => $line->item_id, 'name' => $line->item?->name ?? $line->name, 'unit' => $line->unit,
                    'given' => 0, 'needed' => 0, 'in_stock' => $line->item?->stock, 'ayudas' => 0,
                ]);
                $g['given']  += $p['claimed'] * $line->quantity;
                $g['needed'] += $a->status === 'closed' ? 0 : $p['left'] * $line->quantity;
                $g['ayudas']++;
                $goods->put($line->item_id, $g);
            }
        }
        $goods = $goods->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();

        $total = (int) $rows->sum('total');
        $claimed = (int) $rows->sum('claimed');
        $stats = [
            'ayudas'  => $f['ayudas']->count(),
            'open'    => $f['ayudas']->where('status', 'open')->count(),
            'total'   => $total, 'claimed' => $claimed, 'left' => $total - $claimed,
            'pct'     => $total ? (int) round($claimed / $total * 100) : 0,
            'cash'    => $perZone->sum('cash'),
        ];

        return compact('stats', 'perZone', 'perAyuda', 'goods');
    }

    /** How many on the list qualified through each category or tag (one person can count under several). */
    private function whyQualified(array $f): Collection
    {
        $tagIds = $f['ayudas']->flatMap(fn ($a) => AyudaRules::normalize($a->rules ?? [])['tags'])->unique()->values();
        $labels = collect(AyudaRules::SHORT)->values()
            ->merge($tagIds->isEmpty() ? [] : Tag::whereIn('id', $tagIds)->pluck('name'));

        $select = $labels->map(fn ($l, $i) => "SUM(CONCAT(', ', COALESCE(qualified_by, ''), ',') LIKE ?) as c{$i}")->implode(', ');
        $bindings = $labels->map(fn ($l) => '%, ' . str_replace(['%', '_'], ['\%', '\_'], $l) . ',%')->all();
        $row = $f['base']()->selectRaw(
            $select . ", SUM(added_manually = 1) as manual, SUM(added_manually = 0 AND COALESCE(qualified_by, '') = '') as everyone",
            $bindings
        )->first();

        return $labels->map(fn ($l, $i) => ['label' => $l, 'value' => (int) ($row->{"c{$i}"} ?? 0)])
            ->push(['label' => 'All residents (no category)', 'value' => (int) ($row->everyone ?? 0)])
            ->push(['label' => 'Added by hand', 'value' => (int) ($row->manual ?? 0)])
            ->filter(fn ($r) => $r['value'] > 0)->sortByDesc('value')->values();
    }

    /** Receivers with the most claims across the filtered ayuda. */
    private function mostAssisted(array $f): Collection
    {
        $rows = $f['base']()->whereNotNull('eb_ayuda_recipients.claimed_at')
            ->selectRaw('citizen_id, COUNT(*) as n')->groupBy('citizen_id')
            ->orderByDesc('n')->limit(10)->get();
        if ($rows->isEmpty()) return collect();
        $people = Citizen::withoutGlobalScopes()->with('addressZone')->whereIn('id', $rows->pluck('citizen_id'))->get()->keyBy('id');
        return $rows->map(fn ($r) => ['citizen' => $people[$r->citizen_id] ?? null, 'n' => (int) $r->n])
            ->filter(fn ($r) => $r['citizen'])->values();
    }
}
