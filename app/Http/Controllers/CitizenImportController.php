<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Address;
use App\Models\Citizen;
use App\Models\CivilStatus;
use App\Support\CitizenFieldRules;
use App\Support\CitizenImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Citizens → Import CSV (permission citizens.import).
 *
 *  1. Download the template (columns follow Settings → Citizen Fields).
 *  2. Upload the filled file → every row is checked, nothing is saved yet.
 *  3. Review the check, then import the rows that passed.
 *
 * The uploaded file waits in storage/app/citizen-imports (not public) until it
 * is imported or a day passes.
 */
class CitizenImportController extends Controller
{
    private const DIR = 'citizen-imports';

    public function form()
    {
        $columns = [];
        foreach (CitizenImport::COLUMNS as $field => [$label, , $hint]) {
            $columns[] = ['label' => $label, 'hint' => $hint, 'required' => CitizenImport::required($field)];
        }

        return view('citizens.import.form', [
            'columns'       => $columns,
            'zones'         => Address::where('is_active', true)->orderBy('description')->get(),
            'civilStatuses' => CivilStatus::orderBy('id')->pluck('description'),
            'approves'      => auth()->user()->can('citizens.approve'),
            'photoRequired' => CitizenFieldRules::required('profile'),
            'maxRows'       => CitizenImport::MAX_ROWS,
        ]);
    }

    public function template()
    {
        [$header, $sample] = (new CitizenImport)->template();

        return response()->streamDownload(function () use ($header, $sample) {
            $h = fopen('php://output', 'w');
            fwrite($h, "\xEF\xBB\xBF");               // so Excel shows ñ correctly
            fputcsv($h, $header);
            fputcsv($h, $sample);
            fclose($h);
        }, 'citizens-import-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Save the upload and send the user to the check page. */
    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:5120|mimes:csv,txt',
        ], [
            'file.mimes' => 'Upload a CSV file. In Excel use File → Save As → "CSV UTF-8 (Comma delimited)".',
            'file.max'   => 'The file is too big (5 MB at most). Split it into smaller files.',
        ]);

        $this->cleanOld();

        $token = Str::random(32);
        $request->file('file')->storeAs(self::DIR, "{$token}.csv");
        session()->put("citizen_import.{$token}", $request->file('file')->getClientOriginalName());

        return redirect()->route('citizens.import.review', $token);
    }

    /** Check every row and show what will happen. Nothing is saved. */
    public function review(string $token)
    {
        [$path, $filename] = $this->fileFor($token);

        $importer = new CitizenImport;
        $read = $importer->read($path);
        if ($read['error']) {
            $this->forget($token);
            return redirect()->route('citizens.import.form')->withErrors(['file' => $read['error']]);
        }

        @set_time_limit(300);
        $results = $importer->check($read['rows']);

        $failed  = array_values(array_filter($results, fn ($r) => $r['errors']));
        $similar = array_values(array_filter($results, fn ($r) => !$r['errors'] && $r['similar']));
        $ready   = array_values(array_filter($results, fn ($r) => !$r['errors'] && !$r['similar']));

        $zones = Address::pluck('description', 'id');
        $civil = CivilStatus::pluck('description', 'id');

        return view('citizens.import.review', compact('token', 'filename', 'failed', 'similar', 'ready', 'zones', 'civil') + [
            'ignored'  => $read['ignored'],
            'samples'  => $read['samples'],
            'total'    => count($results),
            'approves' => auth()->user()->can('citizens.approve'),
        ]);
    }

    /** Import the rows that passed (checked again, in case something changed). */
    public function import(Request $request, string $token)
    {
        [$path, $filename] = $this->fileFor($token);
        $withSimilar = $request->boolean('include_similar');

        $importer = new CitizenImport;
        $read = $importer->read($path);
        if ($read['error']) {
            $this->forget($token);
            return redirect()->route('citizens.import.form')->withErrors(['file' => $read['error']]);
        }

        @set_time_limit(300);
        $results = $importer->check($read['rows']);
        $toSave  = array_filter($results, fn ($r) => !$r['errors'] && ($withSimilar || !$r['similar']));
        $skipped = count($results) - count($toSave);

        $approval = auth()->user()->can('citizens.approve') ? 2 : 1;   // Approved : Pending
        $ids = [];

        DB::transaction(function () use ($toSave, $approval, $filename, &$ids) {
            foreach ($toSave as $r) {
                $d = $r['data'];
                $qrcode = md5(Str::random(16) . microtime(true) . $r['row']);

                $citizen = Citizen::create([
                    'fname'             => $d['fname'],
                    'mname'             => $d['mname'],
                    'lname'             => $d['lname'],
                    'suffix'            => $d['suffix'],
                    'gender'            => $d['gender'],
                    'civil_status'      => $d['civil_status'],
                    'bday'              => $d['bday'],
                    'bplace'            => $d['bplace'],
                    'citizenship'       => $d['citizenship'],
                    'occupation'        => $d['occupation'],
                    'address'           => $d['address'],
                    'no'                => $d['no'],
                    'street'            => $d['street'],
                    'blk'               => $d['blk'],
                    'lot'               => $d['lot'],
                    'phase'             => $d['phase'],
                    'year_stay'         => $d['year_stay'],
                    'owner_status'      => $d['owner_status'],
                    'house_owner_name'  => $d['house_owner_name'],
                    'contact'           => $d['contact'],
                    'email'             => $d['email'],
                    'approval_status'   => $approval,
                    'is_active'         => 1,
                    'is_pwd'            => $d['is_pwd'],
                    'is_soloparents'    => $d['is_soloparents'],
                    'voters'            => $d['voters'],
                    'pricinct_no'       => $d['pricinct_no'],
                    'ic_fullname'       => $d['ic_fullname'],
                    'ic_relationship'   => $d['ic_relationship'],
                    'ic_contact'        => $d['ic_contact'],
                    'ic_email'          => $d['ic_email'],
                    'ic_address'        => $d['ic_address'],
                    'note'              => $d['note'],
                    'qrcode'            => $qrcode,
                    'date_created'      => now(),
                    'date_last_updated' => now(),
                ]);
                $ids[] = $citizen->id;

                ActivityLog::record(
                    'created', 'citizen', $citizen->id,
                    "{$citizen->lname}, {$citizen->fname} was registered (CSV import)",
                    ['citizen_id' => \App\Models\Setting::instance()->formatCitizenId($citizen->id), 'qrcode' => $qrcode,
                     'source' => 'CSV import', 'file' => $filename, 'row' => $r['row']]
                );
            }
        });

        ActivityLog::record(
            'imported', 'import', null,
            'Imported ' . count($ids) . ' citizens from a CSV file' . ($skipped ? " ({$skipped} rows skipped)" : ''),
            ['module' => 'citizens', 'file' => $filename, 'imported' => count($ids), 'skipped' => $skipped,
             'with_possible_duplicates' => $withSimilar]
        );

        $this->forget($token);

        $msg = count($ids) . ' ' . Str::plural('citizen', count($ids)) . ' imported'
            . ($approval === 1 ? ' as Pending (waiting for approval)' : '') . '.'
            . ($skipped ? " {$skipped} " . Str::plural('row', $skipped) . ' skipped.' : '')
            . ' Add them to households from the Households page.';

        return redirect()->route('citizens.index')->with('success', $msg);
    }

    /** Throw away an upload without importing. */
    public function cancel(string $token)
    {
        $this->fileFor($token);
        $this->forget($token);
        return redirect()->route('citizens.import.form')->with('success', 'The upload was cancelled. Nothing was imported.');
    }

    // ── helpers ─────────────────────────────────────────────────────

    /** The stored upload for this token — only the user who uploaded it can use it. */
    private function fileFor(string $token): array
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{32}$/', $token), 404);
        $filename = session("citizen_import.{$token}");
        $path = Storage::path(self::DIR . "/{$token}.csv");
        if ($filename === null || !is_file($path)) {
            abort(redirect()->route('citizens.import.form')->withErrors(['file' => 'That upload has expired. Upload the file again.']));
        }
        return [$path, $filename];
    }

    private function forget(string $token): void
    {
        Storage::delete(self::DIR . "/{$token}.csv");
        session()->forget("citizen_import.{$token}");
    }

    /** Uploads left behind for over a day. */
    private function cleanOld(): void
    {
        foreach (Storage::files(self::DIR) as $f) {
            if (Storage::lastModified($f) < now()->subDay()->getTimestamp()) {
                Storage::delete($f);
            }
        }
    }
}
