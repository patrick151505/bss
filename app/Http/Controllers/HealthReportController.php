<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Address;
use App\Models\HealthCheckup;
use App\Models\HealthCheckupType;
use App\Models\Setting;
use App\Support\ZoneAccess;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Health reports for a period: who was seen (residents / walk-ins, sex, age groups, zones),
 * types of check-up, readings that need attention, medicines given and referrals / follow-ups.
 * Shown on screen, printable (or saved as PDF from the print dialog) and as CSV.
 */
class HealthReportController extends Controller
{
    const PERIODS = ['this_month' => 'This month', 'last_month' => 'Last month', 'quarter' => 'This quarter', 'this_year' => 'This year', 'custom' => 'Custom'];

    const AGE_GROUPS = ['0 to 4', '5 to 17', '18 to 59', '60 and above', 'Age not recorded'];

    public function index(Request $request)
    {
        $f = $this->filters($request);
        return view('health.reports', $f + $this->report($f) + [
            'zones' => Address::orderBy('description')->get(['id', 'description']),
            'types' => HealthCheckupType::ordered()->pluck('name')
                ->merge(HealthCheckup::whereNotNull('checkup_type')->distinct()->pluck('checkup_type'))
                ->unique(fn ($n) => mb_strtolower($n))->values(),
        ]);
    }

    public function print(Request $request)
    {
        $f = $this->filters($request);
        ActivityLog::record('printed', 'HealthCheckup', null, "Printed the health report ({$f['label']})", ['from' => $f['from'], 'to' => $f['to']]);
        return view('health.reports-print', $f + $this->report($f) + ['settings' => Setting::instance()]);
    }

    /** The report tables as one CSV, section after section. */
    public function csv(Request $request)
    {
        $f = $this->filters($request);
        $r = $this->report($f);
        ActivityLog::record('exported', 'HealthCheckup', null, "Exported the health report to CSV ({$f['label']})", ['from' => $f['from'], 'to' => $f['to']]);

        return response()->streamDownload(function () use ($f, $r) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $put = fn (array $row) => fputcsv($out, $row);
            $put(['Health report', $f['label'], $f['filterText']]);
            $put([]);
            $put(['Summary']);
            foreach ($r['summary'] as $label => $n) $put([$label, $n]);
            $put([]);
            $put(['Patients by sex and age', 'Male', 'Female', 'Not recorded', 'Total']);
            foreach ($r['ageSex'] as $g => $row) $put([$g, $row['Male'], $row['Female'], $row['Unknown'], $row['total']]);
            $put([]);
            $put(['Type of check-up', 'Check-ups', 'Patients']);
            foreach ($r['byType'] as $row) $put([$row['type'], $row['checkups'], $row['patients']]);
            $put([]);
            $put(['Zone', 'Check-ups', 'Patients', 'High BP', 'Fever', 'High sugar']);
            foreach ($r['byZone'] as $row) $put([$row['zone'], $row['checkups'], $row['patients'], $row['high_bp'], $row['fever'], $row['high_sugar']]);
            $put([]);
            $put(['Readings that need attention', 'Check-ups', 'Patients']);
            foreach ($r['attention'] as $row) $put([$row['label'], $row['checkups'], $row['patients']]);
            $put([]);
            $put(['Medicine given', 'Quantity', 'Unit', 'Patients']);
            foreach ($r['medicines'] as $row) $put([$row['name'], $row['quantity'], $row['unit'], $row['patients']]);
            if ($r['byMonth']->count() > 1) {
                $put([]);
                $put(['Month', 'Check-ups', 'Patients']);
                foreach ($r['byMonth'] as $row) $put([$row['month'], $row['checkups'], $row['patients']]);
            }
            fclose($out);
        }, 'health-report-' . $f['from'] . '-to-' . $f['to'] . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Period (default this month), zone and type. Zone-limited accounts only get their zones (global scopes). */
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
        $label = $from->format('M d, Y') . ' – ' . $to->format('M d, Y');

        return [
            'period' => $period, 'from' => $from->toDateString(), 'to' => $to->toDateString(),
            'zone' => $zone, 'type' => $type, 'label' => $label,
            'filterText' => collect([$zoneName ? "Zone: {$zoneName}" : 'All zones', $type ? "Type: {$type}" : 'All types'])->implode(' · '),
        ];
    }

    private function report(array $f): array
    {
        $rows = HealthCheckup::with(['citizen:id,bday,gender,address', 'citizen.addressZone:id,description', 'medicines'])
            ->whereDate('checked_at', '>=', $f['from'])->whereDate('checked_at', '<=', $f['to'])
            ->when($f['zone'], fn ($q, $z) => $q->whereHas('citizen', fn ($c) => $c->where('address', $z)))
            ->when($f['type'], fn ($q, $t) => $q->where('checkup_type', $t))
            ->orderBy('checked_at')->get();

        // One patient = one citizen, or one walk-in name + age + sex.
        $patientKey = fn (HealthCheckup $c) => $c->citizen_id ? "c{$c->citizen_id}" : 'w' . mb_strtolower(trim((string) $c->patient_name)) . "|{$c->patient_age}|{$c->patient_sex}";
        $patients = fn (Collection $g) => $g->map($patientKey)->unique()->count();
        // Latest visit per patient, for sex / age counts (a patient is counted once).
        $people = $rows->groupBy($patientKey)->map->last();

        $ageGroup = fn (?int $a) => match (true) {
            $a === null => self::AGE_GROUPS[4], $a < 5 => self::AGE_GROUPS[0], $a < 18 => self::AGE_GROUPS[1],
            $a < 60 => self::AGE_GROUPS[2], default => self::AGE_GROUPS[3],
        };
        $ageSex = collect(self::AGE_GROUPS)->mapWithKeys(fn ($g) => [$g => ['Male' => 0, 'Female' => 0, 'Unknown' => 0, 'total' => 0]])->all();
        foreach ($people as $c) {
            $g = $ageGroup($c->patientAge());
            $s = $c->patientSex() ?? 'Unknown';
            $ageSex[$g][$s]++;
            $ageSex[$g]['total']++;
        }
        if (! $ageSex[self::AGE_GROUPS[4]]['total']) unset($ageSex[self::AGE_GROUPS[4]]);
        $sexTotals = ['Male' => $people->filter(fn ($c) => $c->patientSex() === 'Male')->count(), 'Female' => $people->filter(fn ($c) => $c->patientSex() === 'Female')->count()];

        $isHighBp = fn ($c) => $c->bp_systolic >= 140 || $c->bp_diastolic >= 90;
        $isFever = fn ($c) => $c->temperature >= 37.5;
        $isHighSugar = fn ($c) => ($sf = $c->sugarFlag()) && $sf[0] === 'High';

        $summary = [
            'Check-ups'               => $rows->count(),
            'Patients'                => $people->count(),
            'Residents'               => $people->filter(fn ($c) => $c->citizen_id)->count(),
            'Walk-ins (not in records)' => $people->reject(fn ($c) => $c->citizen_id)->count(),
            'Male patients'           => $sexTotals['Male'],
            'Female patients'         => $sexTotals['Female'],
            'Seniors (60+)'           => $people->filter(fn ($c) => ($a = $c->patientAge()) !== null && $a >= 60)->count(),
            'Children (0 to 17)'      => $people->filter(fn ($c) => ($a = $c->patientAge()) !== null && $a < 18)->count(),
            'Given medicines'         => $rows->filter(fn ($c) => $c->medicines->isNotEmpty())->count(),
            'Referred elsewhere'      => $rows->filter(fn ($c) => filled($c->referred_to))->count(),
            'With a follow-up date'   => $rows->filter(fn ($c) => $c->follow_up_on)->count(),
        ];

        $byType = $rows->groupBy(fn ($c) => $c->checkup_type ?: 'Not set')
            ->map(fn ($g, $t) => ['type' => $t, 'checkups' => $g->count(), 'patients' => $patients($g)])
            ->sortByDesc('checkups')->values();

        $byZone = $rows->groupBy(fn ($c) => $c->citizen_id ? ($c->citizen?->addressZone?->description ?? 'Zone not set') : 'Walk-ins')
            ->map(fn ($g, $z) => [
                'zone' => $z, 'checkups' => $g->count(), 'patients' => $patients($g),
                'high_bp' => $g->filter($isHighBp)->count(), 'fever' => $g->filter($isFever)->count(), 'high_sugar' => $g->filter($isHighSugar)->count(),
            ])
            ->sortBy(fn ($r) => [$r['zone'] === 'Walk-ins' ? 1 : 0, $r['zone']])->values();

        $flagIs = fn (string $method, array $labels) => fn ($c) => ($fl = $c->{$method}()) && in_array($fl[0], $labels, true);
        $attention = collect([
            ['High blood pressure (140/90 and up)', $isHighBp],
            ['Elevated BP / stage 1', $flagIs('bpFlag', ['Elevated', 'High (stage 1)'])],
            ['Fever (37.5 °C and up)', $isFever],
            ['High blood sugar', $isHighSugar],
            ['Blood sugar above normal', $flagIs('sugarFlag', ['Above normal'])],
            ['Low blood sugar', $flagIs('sugarFlag', ['Low'])],
            ['Low oxygen (below 95%)', $flagIs('o2Flag', ['Low', 'Slightly low'])],
            ['Underweight (BMI)', $flagIs('bmiFlag', ['Underweight'])],
            ['Overweight (BMI)', $flagIs('bmiFlag', ['Overweight'])],
            ['Obese (BMI)', $flagIs('bmiFlag', ['Obese'])],
        ])->map(function ($a) use ($rows, $patients) {
            $g = $rows->filter($a[1]);
            return ['label' => $a[0], 'checkups' => $g->count(), 'patients' => $patients($g)];
        });

        $medicines = $rows->flatMap(fn ($c) => $c->medicines->map(fn ($m) => ['m' => $m, 'p' => $patientKey($c)]))
            ->groupBy(fn ($x) => mb_strtolower($x['m']->name) . '|' . $x['m']->unit)
            ->map(fn ($g) => [
                'name' => $g->first()['m']->name, 'unit' => $g->first()['m']->unit,
                'quantity' => $g->sum(fn ($x) => (float) $x['m']->quantity), 'patients' => $g->pluck('p')->unique()->count(),
            ])->sortByDesc('quantity')->values();

        $byMonth = $rows->groupBy(fn ($c) => $c->checked_at->format('Y-m'))
            ->map(fn ($g, $m) => ['month' => Carbon::parse("{$m}-01")->format('F Y'), 'checkups' => $g->count(), 'patients' => $patients($g)])->values();

        return compact('summary', 'ageSex', 'byType', 'byZone', 'attention', 'medicines', 'byMonth') + ['total' => $rows->count()];
    }
}
