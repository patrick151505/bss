<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Address;
use App\Models\Blotter;
use App\Models\BlotterAction;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Blotter reports for a period (by date filed): cases by status, type, zone and month,
 * how long open cases have been waiting, hearings and other actions, people named in
 * more than one case. Plus print / CSV of the case list with its filters.
 */
class BlotterReportController extends Controller
{
    const PERIODS = ['this_month' => 'This month', 'last_month' => 'Last month', 'quarter' => 'This quarter', 'this_year' => 'This year', 'custom' => 'Custom'];

    // ── Report ─────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $f = $this->filters($request);
        return view('blotter.reports', $f + $this->report($f) + [
            'zones' => Address::orderBy('description')->get(['id', 'description']),
            'types' => $this->types(),
        ]);
    }

    public function print(Request $request)
    {
        $f = $this->filters($request);
        ActivityLog::record('printed', 'blotter', null, "Printed the blotter report ({$f['label']})", ['from' => $f['from'], 'to' => $f['to']]);
        return view('blotter.reports-print', $f + $this->report($f) + ['settings' => Setting::instance()]);
    }

    public function csv(Request $request)
    {
        $f = $this->filters($request);
        $r = $this->report($f);
        ActivityLog::record('exported', 'blotter', null, "Exported the blotter report to CSV ({$f['label']})", ['from' => $f['from'], 'to' => $f['to']]);

        return response()->streamDownload(function () use ($f, $r) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $put = fn (array $row) => fputcsv($out, $row);
            $put(['Blotter report', $f['label'], $f['filterText']]);
            $put([]);
            $put(['Summary']);
            foreach ($r['summary'] as $k => $v) $put([$k, $v]);
            $put([]);
            $put(['Status', 'Cases']);
            foreach ($r['byStatus'] as $row) $put([$row['label'], $row['cases']]);
            $put([]);
            $put(['Type of incident', 'Cases', 'Settled', 'Still open', 'Referred / dismissed / closed']);
            foreach ($r['byType'] as $row) $put([$row['label'], $row['cases'], $row['settled'], $row['open'], $row['other']]);
            $put([]);
            $put(['Zone', 'Cases', 'Settled', 'Still open']);
            foreach ($r['byZone'] as $row) $put([$row['zone'], $row['cases'], $row['settled'], $row['open']]);
            $put([]);
            $put(['Open cases waiting', 'Cases']);
            foreach ($r['openAge'] as $k => $n) $put([$k, $n]);
            $put([]);
            $put(['Action', 'Total', 'Held', 'Pending', 'Cancelled', 'Rescheduled']);
            foreach ($r['actions'] as $row) $put([$row['label'], $row['total'], $row['held'], $row['pending'], $row['cancelled'], $row['rescheduled']]);
            $put([]);
            $put(['Named in more than one case', 'As complainant', 'As respondent', 'Case numbers']);
            foreach ($r['repeat'] as $row) $put([$row['name'], $row['complainant'], $row['respondent'], implode(', ', $row['cases'])]);
            if ($r['byMonth']->count() > 1) {
                $put([]);
                $put(['Month', 'Cases filed', 'Settled']);
                foreach ($r['byMonth'] as $row) $put([$row['month'], $row['cases'], $row['settled']]);
            }
            fclose($out);
        }, 'blotter-report-' . $f['from'] . '-to-' . $f['to'] . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ── Case list (same filters as the Blotter page) ───────────────────────

    public function listPrint(Request $request)
    {
        $blotters = $this->listQuery($request)->get();
        ActivityLog::record('printed', 'blotter', null, 'Printed the blotter list (' . $blotters->count() . ' cases)', $this->listProps($request));
        return view('blotter.list-print', [
            'blotters' => $blotters, 'filterText' => $this->listFilterText($request), 'settings' => Setting::instance(),
        ]);
    }

    public function listCsv(Request $request)
    {
        $q = $this->listQuery($request);
        ActivityLog::record('exported', 'blotter', null, 'Exported the blotter list to CSV', $this->listProps($request));

        return response()->streamDownload(function () use ($q) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Case no.', 'Date filed', 'Incident date', 'Incident time', 'Type', 'Location', 'Complainants', 'Respondents',
                'Status', 'Settled on', 'Referred to', 'Days open / to settle', 'Hearings and other actions', 'Last action', 'Attending officer', 'Narrative', 'Remarks']);
            $q->chunk(300, function ($rows) use ($out) {
                foreach ($rows as $b) {
                    $last = $b->actions->first();
                    fputcsv($out, [
                        $b->blotter_no, $b->filed_date?->format('M d, Y'), $b->incident_date?->format('M d, Y'),
                        $b->incident_time ? Carbon::parse($b->incident_time)->format('g:i A') : '', $b->typeLabel(), $b->incident_location,
                        $b->partyNames('complainant'), $b->partyNames('respondent'), $b->statusLabel(),
                        $b->settled_date?->format('M d, Y'), $b->referred_to, $b->ageInDays(), $b->actions->count(),
                        $last ? (BlotterAction::ACTION_TYPES[$last->action_type] ?? $last->action_type) . ' · ' . $last->scheduled_date?->format('M d, Y')
                            . ' · ' . (BlotterAction::OUTCOMES[$last->outcome] ?? $last->outcome) : '',
                        $b->attending_officer, $b->narrative, $b->remarks,
                    ]);
                }
            });
            fclose($out);
        }, 'blotter-cases-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function listQuery(Request $request)
    {
        return Blotter::with(['parties', 'actions'])->listFilters($request)->orderByDesc('filed_date')->orderByDesc('id');
    }

    private function listFilterText(Request $request): string
    {
        return collect([
            $request->status ? (Blotter::STATUSES[$request->status] ?? $request->status) : 'All statuses',
            $request->type ? (Blotter::TYPES[$request->type] ?? $request->type) : 'All types',
            $request->filled('search') ? 'Search: "' . $request->search . '"' : null,
            ($request->date_from || $request->date_to)
                ? 'Filed ' . ($request->date_from ? Carbon::parse($request->date_from)->format('M d, Y') : 'start') . ' – ' . ($request->date_to ? Carbon::parse($request->date_to)->format('M d, Y') : 'today')
                : 'All dates',
        ])->filter()->implode(' · ');
    }

    private function listProps(Request $request): array
    {
        return array_filter($request->only(['search', 'status', 'type', 'date_from', 'date_to']));
    }

    // ── Report data ────────────────────────────────────────────────────────

    private function types(): Collection
    {
        return collect(Blotter::TYPES)->merge(
            Blotter::whereNotIn('type', array_keys(Blotter::TYPES))->whereNotNull('type')->distinct()->pluck('type')->mapWithKeys(fn ($t) => [$t => $t])
        );
    }

    private function filters(Request $request): array
    {
        $period = array_key_exists($request->period, self::PERIODS) ? $request->period : 'this_month';
        $now = now();
        [$from, $to] = match ($period) {
            'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            'quarter'    => [$now->copy()->firstOfQuarter(), $now->copy()->lastOfQuarter()],
            'this_year'  => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            'custom'     => [
                $request->filled('from') ? Carbon::parse($request->from) : $now->copy()->startOfMonth(),
                $request->filled('to') ? Carbon::parse($request->to) : $now->copy(),
            ],
            default      => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
        };
        if ($from->gt($to)) [$from, $to] = [$to, $from];

        $zone = $request->integer('zone') ?: null;
        $zoneName = $zone ? Address::whereKey($zone)->value('description') : null;
        $type = $request->filled('type') ? (string) $request->type : null;

        return [
            'period' => $period, 'from' => $from->toDateString(), 'to' => $to->toDateString(), 'zone' => $zone, 'type' => $type,
            'label' => $from->format('M d, Y') . ' – ' . $to->format('M d, Y'),
            'filterText' => collect([
                $zoneName ? "Zone: {$zoneName}" : 'All zones',
                $type ? 'Type: ' . (Blotter::TYPES[$type] ?? $type) : 'All types',
                'by date filed',
            ])->implode(' · '),
        ];
    }

    private function report(array $f): array
    {
        $rows = Blotter::with(['parties.citizen:id,address', 'parties.citizen.addressZone:id,description', 'actions'])
            ->whereDate('filed_date', '>=', $f['from'])->whereDate('filed_date', '<=', $f['to'])
            ->when($f['zone'], fn ($q, $z) => $q->whereHas('parties.citizen', fn ($c) => $c->where('address', $z)))
            ->when($f['type'], fn ($q, $t) => $q->where('type', $t))
            ->orderBy('filed_date')->get();

        $count = fn (Collection $g, string $s) => $g->where('status', $s)->count();
        $settled = $rows->where('status', 'settled');
        $resolved = $rows->whereIn('status', ['settled', 'referred', 'dismissed', 'closed']);
        $open = $rows->filter->isOpen();
        $daysToSettle = $settled->map->ageInDays()->filter(fn ($d) => $d !== null);
        $actions = $rows->flatMap->actions;

        $summary = [
            'Cases filed'               => $rows->count(),
            'Still open (filed / ongoing)' => $open->count(),
            'Settled'                   => $settled->count(),
            'Referred'                  => $count($rows, 'referred'),
            'Dismissed'                 => $count($rows, 'dismissed'),
            'Closed'                    => $count($rows, 'closed'),
            'Settlement rate'           => $rows->count() ? round($settled->count() / $rows->count() * 100) . '%' : '—',
            'Average days to settle'    => $daysToSettle->isNotEmpty() ? round($daysToSettle->avg(), 1) : '—',
            'Hearings and other actions' => $actions->count(),
            'Cases with a non-resident party' => $rows->filter(fn ($b) => $b->parties->contains(fn ($p) => ! $p->citizen_id))->count(),
        ];

        $byStatus = collect(Blotter::STATUSES)->map(fn ($label, $s) => ['status' => $s, 'label' => $label, 'cases' => $count($rows, $s)])->values();

        $byType = $rows->groupBy(fn ($b) => $b->typeLabel())->map(fn ($g, $label) => [
            'label' => $label, 'cases' => $g->count(), 'settled' => $count($g, 'settled'),
            'open' => $g->filter->isOpen()->count(), 'other' => $g->whereIn('status', ['referred', 'dismissed', 'closed'])->count(),
        ])->sortByDesc('cases')->values();

        // A case counts once in every zone that one of its parties lives in.
        $zoneCases = [];
        foreach ($rows as $b) {
            $zones = $b->parties->map(fn ($p) => $p->citizen_id ? ($p->citizen?->addressZone?->description ?? 'Zone not set') : null)->filter()->unique();
            if ($zones->isEmpty()) $zones = collect(['Non-residents only']);
            foreach ($zones as $z) $zoneCases[$z][] = $b;
        }
        $byZone = collect($zoneCases)->map(fn ($g, $z) => [
            'zone' => $z, 'cases' => count($g), 'settled' => collect($g)->where('status', 'settled')->count(), 'open' => collect($g)->filter->isOpen()->count(),
        ])->sortBy(fn ($r) => [$r['zone'] === 'Non-residents only' ? 1 : 0, $r['zone']])->values();

        // Open cases by how long they have waited since filing (Katarungang Pambarangay: 15 days with the
        // Punong Barangay, then the Pangkat). Counts every open case, not only those filed in the period.
        $allOpen = Blotter::whereIn('status', ['filed', 'ongoing'])
            ->when($f['zone'], fn ($q, $z) => $q->whereHas('parties.citizen', fn ($c) => $c->where('address', $z)))
            ->when($f['type'], fn ($q, $t) => $q->where('type', $t))
            ->get(['id', 'filed_date', 'status']);
        $openAge = ['15 days or less' => 0, '16 to 30 days' => 0, '31 to 60 days' => 0, 'More than 60 days' => 0];
        foreach ($allOpen as $b) {
            $d = $b->ageInDays() ?? 0;
            $openAge[match (true) { $d <= 15 => '15 days or less', $d <= 30 => '16 to 30 days', $d <= 60 => '31 to 60 days', default => 'More than 60 days' }]++;
        }

        $actionRows = collect(BlotterAction::ACTION_TYPES)->map(function ($label, $k) use ($actions) {
            $g = $actions->where('action_type', $k);
            return ['label' => $label, 'total' => $g->count()] + collect(array_keys(BlotterAction::OUTCOMES))->mapWithKeys(fn ($o) => [$o => $g->where('outcome', $o)->count()])->all();
        })->filter(fn ($r) => $r['total'] > 0)->values();

        // People named in more than one case in the period (citizen, or the same typed name).
        $repeat = $rows->flatMap(fn ($b) => $b->parties->map(fn ($p) => [
            'key' => $p->citizen_id ? "c{$p->citizen_id}" : 'n' . mb_strtolower(trim((string) $p->name)), 'name' => $p->name, 'role' => $p->role, 'case' => $b->blotter_no,
        ]))->filter(fn ($p) => trim((string) $p['name']) !== '')
            ->groupBy('key')
            ->map(fn ($g) => [
                'name' => $g->first()['name'], 'cases' => $g->pluck('case')->unique()->values()->all(),
                'complainant' => $g->where('role', 'complainant')->pluck('case')->unique()->count(),
                'respondent' => $g->where('role', 'respondent')->pluck('case')->unique()->count(),
            ])
            ->filter(fn ($r) => count($r['cases']) > 1)
            ->sortByDesc(fn ($r) => [$r['respondent'], count($r['cases'])])->values();

        $byMonth = $rows->groupBy(fn ($b) => $b->filed_date->format('Y-m'))
            ->map(fn ($g, $m) => ['month' => Carbon::parse("{$m}-01")->format('F Y'), 'cases' => $g->count(), 'settled' => $count($g, 'settled')])->values();

        return compact('summary', 'byStatus', 'byType', 'byZone', 'openAge', 'byMonth', 'repeat') + [
            'actions' => $actionRows, 'total' => $rows->count(), 'openTotal' => $allOpen->count(),
        ];
    }
}
