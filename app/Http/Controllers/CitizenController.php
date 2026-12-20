<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Address;
use App\Models\ApprovalStatus;
use App\Models\Citizen;
use App\Models\CivilStatus;
use App\Models\Family;
use App\Models\Household;
use App\Models\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CitizenController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->only(self::LIST_FILTERS);

        // The list defaults to voters only. A request that has been through
        // the filter form always carries `voters` (even as an empty string
        // for "All"), so only a first, unfiltered visit gets the default.
        if (! $request->has('voters')) {
            $filters['voters'] = '1';
        }

        $query = Citizen::with(['civilStatus', 'addressZone', 'approvalStatus', 'family.household', 'tags', 'allTags', 'activeHold'])
            // The list only ever shows active citizens; there is no filter for
            // this, so archived records never surface here.
            ->where('is_active', 1)
            ->tap(fn ($q) => $this->applyFilters($q, $filters))
            ->when(true, function ($q) use ($request) {
                // Only whitelisted columns are sortable, so the value can go
                // straight into orderBy without risking injection.
                $sortable = ['name', 'date_created', 'date_last_updated'];
                $sort     = $request->get('sort');
                $dir      = strtolower($request->get('dir')) === 'asc' ? 'asc' : 'desc';

                // "name" is a virtual column: surname, then first name.
                if ($sort === 'name') {
                    $q->orderBy('lname', $dir)->orderBy('fname', $dir);
                    return;
                }

                if (in_array($sort, $sortable, true)) {
                    $q->orderBy($sort, $dir);
                    return;
                }

                $q->orderBy('lname')->orderBy('fname');
            });

        $perPage = (int) $request->get('per_page', 15);
        $citizens = $query->paginate(in_array($perPage, [15, 25, 50, 100]) ? $perPage : 15)
            ->withQueryString();

        $sort = in_array($request->get('sort'), ['name', 'date_created', 'date_last_updated'], true)
            ? $request->get('sort')
            : null;
        $dir  = strtolower($request->get('dir')) === 'asc' ? 'asc' : 'desc';

        if ($request->ajax()) {
            return response()->json([
                'html'  => view('citizens._table', compact('citizens', 'sort', 'dir'))->render(),
                'total' => $citizens->total(),
                'stats' => $this->listStats($filters),
            ]);
        }

        return view('citizens.index', [
            'citizens'        => $citizens,
            'filters'         => $filters,
            'sort'            => $sort,
            'dir'             => $dir,
            'civilStatuses'   => CivilStatus::orderBy('description')->get(),
            'addresses'       => Address::where('is_active', true)->ordered()->get(),
            'approvalStatuses'=> ApprovalStatus::orderBy('id')->get(),
            'allTags'         => \App\Models\Tag::orderBy('name')->get(),
            'stats'           => $this->listStats($filters),
            'savedFilters'    => \App\Models\SavedFilter::visibleTo(auth()->id(), 'citizens'),
        ]);
    }

    /**
     * Counts for the quick-filter cards above the list. They follow the list's
     * other filters (zone, search, tags, household…) but not the group filters
     * the cards themselves set (voter, senior, PWD, solo parent, age), so each
     * card still says how many a click on it would show.
     */
    private function listStats(array $filters = []): array
    {
        $base = array_diff_key($filters, array_flip(['voters', 'senior', 'is_pwd', 'is_soloparents', 'age_min', 'age_max', 'verification']));
        $age = 'TIMESTAMPDIFF(YEAR, bday, CURDATE())';
        $cutoff = \App\Models\Setting::instance()->verificationCutoff()->format('Y-m-d H:i:s');
        $row = Citizen::query()->where('is_active', 1)->tap(fn ($q) => $this->applyFilters($q, $base))->selectRaw("
            COUNT(*) AS total,
            SUM(voters = 1) AS voters,
            SUM({$age} >= 60) AS seniors,
            SUM(is_pwd = 1) AS pwd,
            SUM(is_soloparents = 1) AS solo,
            SUM({$age} < 18) AS minors,
            SUM(is_verify = 1 AND verified_at IS NOT NULL AND verified_at <= ?) AS reverify
        ", [$cutoff])->toBase()->first();

        return array_map('intval', (array) $row);
    }

    /**
     * Bulk actions on the citizens ticked in the list.
     * action: tag_add | tag_remove (tag_id) · archive (reason)
     */
    public function bulk(Request $request)
    {
        $data = $request->validate([
            'action' => 'required|in:tag_add,tag_remove,archive',
            'ids'    => 'required|array|min:1|max:500',
            'ids.*'  => 'integer',
            'tag_id' => 'required_if:action,tag_add,tag_remove|nullable|integer|exists:eb_tags,id',
            'reason' => 'required_if:action,archive|nullable|string|min:5|max:500',
        ], [
            'reason.required_if' => 'A reason is required before archiving.',
            'reason.min'         => 'Please give a slightly fuller reason (at least 5 characters).',
            'tag_id.required_if' => 'Choose a tag.',
            'ids.max'            => 'Select up to 500 citizens at a time.',
        ]);

        $permission = $data['action'] === 'archive' ? 'citizens.archive' : 'citizens.tag';
        abort_unless(auth()->user()->can($permission), 403);

        // Global scopes keep this to citizens the user may see (zone access).
        $citizens = Citizen::whereIn('id', $data['ids'])->where('is_active', 1)->get();
        if ($citizens->isEmpty()) {
            return response()->json(['ok' => false, 'message' => 'None of the selected citizens can be changed.'], 422);
        }

        $done = 0;
        DB::transaction(function () use ($data, $citizens, &$done) {
            if ($data['action'] === 'archive') {
                foreach ($citizens as $c) {
                    $c->update([
                        'is_active'         => 0,
                        'archive_reason'    => $data['reason'],
                        'archived_at'       => now(),
                        'archived_by'       => auth()->id(),
                        'date_last_updated' => now(),
                    ]);
                    ActivityLog::record('archived', 'citizen', $c->id,
                        "{$c->lname}, {$c->fname} was archived (bulk)", ['reason' => $data['reason']]);
                    $done++;
                }
                return;
            }

            $tag = \App\Models\Tag::find($data['tag_id']);
            $links = DB::table('eb_citizen_tag')->where('tag_id', $tag->id)
                ->whereIn('citizen_id', $citizens->pluck('id'))->pluck('expires_at', 'citizen_id');
            $today = now()->toDateString();

            foreach ($citizens as $c) {
                $already = $links->has($c->id);
                $ended   = $already && $links[$c->id] && substr($links[$c->id], 0, 10) < $today;
                $what    = $data['action'] === 'tag_add' ? 'Tag added' : 'Tag removed';
                if ($data['action'] === 'tag_add' && ! $already) {
                    // A tag that ends gets its usual length from today.
                    $c->allTags()->attach($tag->id, ['expires_at' => $tag->defaultExpiry()?->toDateString()]);
                } elseif ($data['action'] === 'tag_add' && $ended) {
                    // Already had it but it ended: adding it again renews it.
                    $c->allTags()->updateExistingPivot($tag->id, ['expires_at' => $tag->defaultExpiry()?->toDateString()]);
                    $what = 'Tag renewed';
                } elseif ($data['action'] === 'tag_remove' && $already) {
                    $c->allTags()->detach($tag->id);
                } else {
                    continue;
                }
                ActivityLog::record('tags_updated', 'citizen', $c->id,
                    "{$what} for {$c->lname}, {$c->fname} (bulk)",
                    [$data['action'] === 'tag_add' ? 'added' : 'removed' => $tag->name]);
                $done++;
            }
        });

        $n = number_format($done) . ' ' . ($done === 1 ? 'citizen' : 'citizens');
        $message = match ($data['action']) {
            'archive'    => "{$n} moved to the Archive.",
            'tag_add'    => $done ? "Tag added to {$n}." : 'They all have this tag already.',
            'tag_remove' => $done ? "Tag removed from {$n}." : 'None of them had this tag.',
        };

        return response()->json(['ok' => true, 'count' => $done, 'message' => $message]);
    }

    /** Save the current list filters under a name (Citizens → Saved filters). */
    public function saveFilter(Request $request)
    {
        $data = $request->validate([
            'name'      => 'required|string|max:80',
            'query'     => 'nullable|string|max:2000',
            'is_shared' => 'nullable|boolean',
        ]);

        // Keep only real filter keys, so a saved filter can never carry anything else.
        parse_str(ltrim((string) ($data['query'] ?? ''), '?'), $parsed);
        $clean = array_intersect_key($parsed, array_flip(array_merge(self::LIST_FILTERS, ['sort', 'dir', 'per_page'])));
        $clean = array_filter($clean, fn ($v) => $v !== '' && $v !== []);
        // An empty "voters" means "All" and must survive, or the list falls back to voters only.
        if (($parsed['voters'] ?? null) === '') {
            $clean['voters'] = '';
        }

        $filter = \App\Models\SavedFilter::create([
            'user_id'   => auth()->id(),
            'module'    => 'citizens',
            'name'      => trim($data['name']),
            'query'     => http_build_query($clean),
            'is_shared' => (bool) ($data['is_shared'] ?? false),
        ]);

        return response()->json(['ok' => true, 'filter' => $filter->only('id', 'name', 'query', 'is_shared')]);
    }

    public function deleteFilter(\App\Models\SavedFilter $savedFilter)
    {
        abort_unless((int) $savedFilter->user_id === (int) auth()->id(), 403, 'Only the person who saved this filter can delete it.');
        $savedFilter->delete();

        return response()->json(['ok' => true]);
    }

    /** Filter keys the Citizens list understands (also used by Export and Saved filters). */
    public const LIST_FILTERS = [
        'search', 'gender', 'civil_status', 'address',
        'approval_status', 'age_min', 'age_max',
        'voters', 'is_pwd', 'is_soloparents', 'senior',
        'household_search', 'hh_role', 'hh_assigned', 'tags', 'income_class',
        'verification',
    ];

    /** The Citizens list filters, shared by the list and Export so both give the same records. */
    private function applyFilters($query, array $filters): void
    {
        $query
            ->when($filters['search'] ?? null, fn($q, $search) => $q->searchName($search))
            ->when($filters['gender'] ?? null, fn($q, $v) => $q->where('gender', $v))
            ->when($filters['civil_status'] ?? null, fn($q, $v) => $q->where('civil_status', $v))
            ->when($filters['address'] ?? null, fn($q, $v) => $q->where('address', $v))
            ->when($filters['approval_status'] ?? null, fn($q, $v) => $q->where('approval_status', $v))
            // "Non-Voter" is the value 0, which a truthy check would drop,
            // so test for presence instead.
            ->when(($filters['voters'] ?? '') !== '', fn($q) => $q->where('voters', $filters['voters']))
            // "Non-PWD" / "Not solo parent" are 0, so test for presence, not truthiness.
            ->when(($filters['is_pwd'] ?? '') !== '', fn($q) => $q->where('is_pwd', $filters['is_pwd']))
            // Voter verification: expired = due for a COMELEC re-check; current = still good.
            ->when(($filters['verification'] ?? '') === 'expired', fn($q) => $q->verificationExpired())
            ->when(($filters['verification'] ?? '') === 'current', fn($q) => $q->where('is_verify', 1)
                ->where('verified_at', '>', \App\Models\Setting::instance()->verificationCutoff()))
            ->when(($filters['is_soloparents'] ?? '') !== '', fn($q) => $q->where('is_soloparents', $filters['is_soloparents']))
            ->when($filters['age_min'] ?? null, function ($q, $v) {
                $q->whereRaw('TIMESTAMPDIFF(YEAR, bday, CURDATE()) >= ?', [$v]);
            })
            ->when(($filters['age_max'] ?? '') !== '', function ($q) use ($filters) {
                $q->whereRaw('TIMESTAMPDIFF(YEAR, bday, CURDATE()) <= ?', [(int) $filters['age_max']]);
            })
            ->when(($filters['senior'] ?? null) !== null && $filters['senior'] !== '', function ($q) use ($filters) {
                if ($filters['senior'] == '1') {
                    $q->whereRaw('TIMESTAMPDIFF(YEAR, bday, CURDATE()) >= 60');
                } else {
                    $q->whereRaw('TIMESTAMPDIFF(YEAR, bday, CURDATE()) < 60');
                }
            })
            ->when(($filters['hh_assigned'] ?? '') !== '', function ($q) use ($filters) {
                if ($filters['hh_assigned'] == '1') {
                    $q->whereNotNull('familyId');
                } else {
                    $q->whereNull('familyId');
                }
            })
            ->when(($filters['hh_role'] ?? '') !== '', fn($q) => $q->where('isHead', $filters['hh_role']))
            // Optional income classification (only when switched on and allowed)
            ->when(($filters['income_class'] ?? '') !== '' && \App\Support\IncomeClass::visibleTo(auth()->user()),
                fn($q) => \App\Support\IncomeClass::applyCitizenFilter($q, $filters['income_class']))
            ->when(!empty($filters['tags']), function ($q) use ($filters) {
                $tagIds = array_filter((array) $filters['tags']);
                if ($tagIds) {
                    $q->whereHas('tags', fn($q) => $q->whereIn('eb_tags.id', $tagIds));
                }
            })
            ->when(($filters['household_search'] ?? '') !== '', function ($q) use ($filters) {
                $term = $filters['household_search'];
                $q->whereHas('family.household', function ($q) use ($term) {
                    $q->where('no', 'like', "%$term%")
                      ->orWhere('phaseStreet', 'like', "%$term%")
                      ->orWhere('completeAdress', 'like', "%$term%");
                });
            });
    }

    public function export(Request $request)
    {
        $filters = $request->only(self::LIST_FILTERS);

        // Bulk "Export selected" sends the ticked citizens instead of filters.
        $ids = array_values(array_filter(array_map('intval', (array) $request->input('ids', []))));

        $query = Citizen::with(['civilStatus', 'addressZone', 'approvalStatus'])
            // Mirrors the list: exports cover active citizens only.
            ->where('is_active', 1)
            ->when($ids, fn ($q) => $q->whereIn('id', $ids))
            ->when(! $ids, fn ($q) => $this->applyFilters($q, $filters))
            ->orderBy('lname')
            ->orderBy('fname');

        $format      = $request->input('format', 'csv');
        $selectedKeys = $request->input('fields', []);

        $allFields = [
            'citizen_id'        => ['label' => 'Citizen ID',        'value' => fn($c) => \App\Models\Setting::instance()->formatCitizenId($c->id)],
            'lname'             => ['label' => 'Last Name',          'value' => fn($c) => $c->lname ?? ''],
            'fname'             => ['label' => 'First Name',         'value' => fn($c) => $c->fname ?? ''],
            'mname'             => ['label' => 'Middle Name',        'value' => fn($c) => $c->mname ?? ''],
            'suffix'            => ['label' => 'Suffix',             'value' => fn($c) => $c->suffix ?? ''],
            'gender'            => ['label' => 'Gender',             'value' => fn($c) => $c->gender == 1 ? 'Male' : 'Female'],
            'civil_status'      => ['label' => 'Civil Status',       'value' => fn($c) => $c->civilStatus->description ?? ''],
            'bday'              => ['label' => 'Birthday',           'value' => fn($c) => $c->bday ? $c->bday->format('Y-m-d') : ''],
            'age'               => ['label' => 'Age',                'value' => fn($c) => $c->age ?? ''],
            'bplace'            => ['label' => 'Place of Birth',     'value' => fn($c) => $c->bplace ?? ''],
            'citizenship'       => ['label' => 'Citizenship',        'value' => fn($c) => $c->citizenship ?? ''],
            'occupation'        => ['label' => 'Occupation',         'value' => fn($c) => $c->occupation ?? ''],
            'zone'              => ['label' => 'Zone / Area',        'value' => fn($c) => $c->addressZone->description ?? ''],
            'full_address'      => ['label' => 'Full Address',       'value' => fn($c) => $this->buildFullAddress($c)],
            'year_stay'         => ['label' => 'Year of Stay',       'value' => fn($c) => $c->year_stay ? $c->year_stay->format('Y-m') : ''],
            'owner_status'      => ['label' => 'Owner Status',       'value' => fn($c) => $c->owner_status == 1 ? 'Owner' : 'Renter / Others'],
            'house_owner_name'  => ['label' => 'House Owner',        'value' => fn($c) => $c->owner_status == 1 ? '' : ($c->house_owner_name ?? '')],
            'contact'           => ['label' => 'Contact No',         'value' => fn($c) => $c->contact ?? ''],
            'email'             => ['label' => 'Email',              'value' => fn($c) => $c->email ?? ''],
            'approval_status'   => ['label' => 'Approval Status',    'value' => fn($c) => $c->approvalStatus->description ?? ''],
            'is_active'         => ['label' => 'Active',             'value' => fn($c) => $c->is_active ? 'Active' : 'Inactive'],
            'is_pwd'            => ['label' => 'PWD',                'value' => fn($c) => $c->is_pwd ? 'Yes' : 'No'],
            'is_soloparents'    => ['label' => 'Solo Parent',        'value' => fn($c) => $c->is_soloparents ? 'Yes' : 'No'],
            'voters'            => ['label' => 'Voter',              'value' => fn($c) => $c->voters ? 'Yes' : 'No'],
            'pricinct_no'       => ['label' => 'Precinct No',        'value' => fn($c) => $c->pricinct_no ?? ''],
            'is_id_release'     => ['label' => 'ID Released',        'value' => fn($c) => $c->is_id_release ? 'Yes' : 'No'],
            'is_verify'         => ['label' => 'Verified',           'value' => fn($c) => $c->is_verify ? 'Yes' : 'No'],
            'ic_fullname'       => ['label' => 'ICE Full Name',      'value' => fn($c) => $c->ic_fullname ?? ''],
            'ic_relationship'   => ['label' => 'ICE Relationship',   'value' => fn($c) => $c->ic_relationship ?? ''],
            'ic_contact'        => ['label' => 'ICE Contact',        'value' => fn($c) => $c->ic_contact ?? ''],
            'ic_email'          => ['label' => 'ICE Email',          'value' => fn($c) => $c->ic_email ?? ''],
            'ic_address'        => ['label' => 'ICE Address',        'value' => fn($c) => $c->ic_address ?? ''],
            'note'              => ['label' => 'Notes',              'value' => fn($c) => $c->note ?? ''],
            'date_created'      => ['label' => 'Date Created',       'value' => fn($c) => $c->date_created ? $c->date_created->format('Y-m-d') : ''],
            'date_last_updated' => ['label' => 'Date Last Updated',  'value' => fn($c) => $c->date_last_updated ? $c->date_last_updated->format('Y-m-d') : ''],
        ];

        $orderedFields = [];
        foreach ($selectedKeys as $key) {
            if (isset($allFields[$key])) {
                $orderedFields[$key] = $allFields[$key];
            }
        }

        if (empty($orderedFields)) {
            foreach (['citizen_id', 'lname', 'fname', 'gender', 'zone', 'contact', 'approval_status'] as $key) {
                $orderedFields[$key] = $allFields[$key];
            }
        }

        $filename    = 'citizens_' . date('Ymd_His');
        $exportCount = $query->count();

        $activeFilters = $ids ? ['selected' => count($ids)] : array_filter($filters, fn($v) => $v !== '' && $v !== null && $v !== []);

        ActivityLog::record(
            'exported', 'export', null,
            "Exported {$exportCount} citizen records as " . strtoupper($format),
            [
                'module'          => 'citizens',
                'format'          => $format,
                'record_count'    => $exportCount,
                'fields_selected' => count($orderedFields),
                'filters'         => $activeFilters,
            ]
        );

        if ($format === 'pdf') {
            $citizens = $query->get();
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('citizens.export_pdf', [
                'citizens' => $citizens,
                'fields'   => $orderedFields,
            ])->setPaper('a4', 'landscape');

            return $pdf->download($filename . '.pdf');
        }

        return response()->streamDownload(function () use ($query, $orderedFields) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, array_column($orderedFields, 'label'));

            $query->chunk(200, function ($citizens) use ($handle, $orderedFields) {
                foreach ($citizens as $c) {
                    $row = [];
                    foreach ($orderedFields as $fieldDef) {
                        $row[] = ($fieldDef['value'])($c);
                    }
                    fputcsv($handle, $row);
                }
            });

            fclose($handle);
        }, $filename . '.csv', [
            'Content-Type'  => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma'        => 'no-cache',
        ]);
    }

    private function buildFullAddress(Citizen $c): string
    {
        return $c->full_address;
    }

    public function create()
    {
        return view('citizens.create', [
            'civilStatuses'   => CivilStatus::orderBy('description')->get(),
            'addresses'       => Address::where('is_active', true)->ordered()->get(),
            'approvalStatuses'=> ApprovalStatus::orderBy('id')->get(),
            'relations'       => Relation::orderBy('description')->get(),
            'allTags'         => \App\Models\Tag::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $rules = [
            'fname'           => 'required|max:250',
            'lname'           => 'required|max:250',
            'mname'           => 'nullable|max:250',
            'suffix'          => 'nullable|max:50',
            'gender'          => 'required|in:0,1',
            'civil_status'    => 'required|exists:eb_civil,id',
            'bday'            => 'required|date|before:today',
            'bplace'          => 'required|max:250',
            'citizenship'     => 'required|max:250',
            'occupation'      => 'nullable|max:250',
            'address'         => ['required', 'exists:eb_address,id', \App\Support\ZoneAccess::rule()],
            'year_stay'       => 'required|date',
            'owner_status'    => 'required|in:0,1',
            'house_owner_name' => 'nullable|string|max:150',
            'email'           => 'nullable|email|max:250',
            'approval_status' => (auth()->user()->can('citizens.approve') ? 'required' : 'nullable') . '|exists:eb_approval_status,id',
            'is_active'       => 'required|in:0,1',
            'is_pwd'          => 'required|in:0,1',
            'is_soloparents'  => 'required|in:0,1',
            'voters'          => 'required|in:0,1',
            'is_verify'       => 'nullable|in:0,1',
            'ic_fullname'     => 'nullable|max:250',
            'ic_relationship' => 'nullable|max:250',
            'ic_address'      => 'nullable|max:500',
            'ic_contact'      => 'nullable|max:11',
            'ic_email'        => 'nullable|email|max:250',
            'note'            => 'nullable|max:1000',
            'profile'         => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ];

        if ($request->voters == 1) {
            $rules['pricinct_no'] = 'required|min:5|max:6';
        }

        $rules['contact'] = [
            'nullable',
            function ($attr, $value, $fail) {
                if ($value && (substr($value, 0, 2) !== '09' || strlen($value) !== 11)) {
                    $fail('Contact No. must be 11 digits starting with 09.');
                }
            },
        ];

        $rules['ic_contact'] = [
            'nullable',
            function ($attr, $value, $fail) {
                if ($value && (substr($value, 0, 2) !== '09' || strlen($value) !== 11)) {
                    $fail('Emergency contact no. must be 11 digits starting with 09.');
                }
            },
        ];

        // Blk / Lot / Phase: required and numbers-only or letters, as set on the zone (Settings → Zones)
        $addressRecord = Address::find($request->address);
        $rules = array_merge($rules, Address::subFieldRules($addressRecord));
        if ($addressRecord && in_array('street', $addressRecord->requiredFields(), true)) {
            $rules['street'] = 'required|max:250';
        }

        $messages = [
            'pricinct_no.required' => 'Precinct No. is required for registered voters.',
            'pricinct_no.min'      => 'Precinct No. must be at least 5 characters (e.g. 0055F).',
            'pricinct_no.max'      => 'Precinct No. must not exceed 6 characters.',
            'bday.before'          => 'Birthday must be a past date.',
        ];

        // Settings → Citizen Fields decides what else is required / unique.
        $rules = \App\Support\CitizenFieldRules::apply($rules) + \App\Support\CitizenCustomFields::rules();
        $this->staySinceBirth($request);
        $request->validate($rules, $messages + Address::subFieldMessages(), \App\Support\CitizenFieldRules::attributes() + \App\Support\CitizenCustomFields::attributes());

        // A renter who will head a new household must name the house owner.
        if ($request->input('hh_role') === 'household_head' && (string) $request->input('owner_status') === '0' && trim((string) $request->input('house_owner_name')) === '') {
            return back()->withInput()->withErrors(['house_owner_name' => "Enter the house owner's name: this citizen will head a new household and does not own the house."]);
        }
        // A new household must not take another household's address (Unit / Interior tells them apart).
        if ($request->input('hh_role') === 'household_head' && ($same = $this->sameAddressHousehold($request))) {
            return back()->withInput()->withErrors(['hh_role' => Household::sameAddressMessage($same)]);
        }

        // Duplicate check across ALL records (archived, walk-ins, other zones).
        $dup = \App\Support\CitizenDuplicates::check($request->fname, $request->lname, $request->bday, null, $request->mname);
        if ($dup['block']) {
            return back()->withInput()->withErrors(['fname' => $dup['block']]);
        }
        if ($dup['similar']->isNotEmpty() && !$request->boolean('confirm_duplicate')) {
            return back()->withInput()->withErrors([
                'duplicate' => 'This may be someone already recorded. Check the possible matches, then tick "This is a different person" to save.',
            ]);
        }

        $qrcode = md5(\Illuminate\Support\Str::random(12) . date('Y-m-d H:i:s'));

        $profilePath = null;
        if ($request->hasFile('profile')) {
            $file     = $request->file('profile');
            $filename = $qrcode . '.' . $file->getClientOriginalExtension();
            $file->storeAs('public/citizen', $filename);
            $profilePath = 'public/citizen/' . $filename;
        }

        $citizen = Citizen::create([
            'custom_fields'     => \App\Support\CitizenCustomFields::values($request),
            'fname'             => $request->fname,
            'mname'             => $request->mname,
            'lname'             => $request->lname,
            'suffix'            => $request->suffix,
            'gender'            => $request->gender,
            'civil_status'      => $request->civil_status,
            'bday'              => $request->bday,
            'bplace'            => $request->bplace,
            'citizenship'       => $request->citizenship,
            'occupation'        => $request->occupation,
            'address'           => $request->address,
            'no'                => $request->no,
            'street'            => $request->street,
            'blk'               => $request->blk,
            'lot'               => $request->lot,
            'phase'             => $request->phase,
            'complete_address'  => $request->complete_address,
            'year_stay'         => $request->year_stay ? $request->year_stay . '-01' : null,
            'stay_since_birth'  => $request->boolean('stay_since_birth'),
            'owner_status'      => $request->owner_status,
            'house_owner_name'  => $request->owner_status == 0 ? (trim((string) $request->house_owner_name) ?: null) : null,
            'contact'           => $request->contact,
            'email'             => $request->email,
            'approval_status'   => $this->approvalFor($request),
            'is_active'         => $request->is_active,
            'is_pwd'            => $request->is_pwd,
            'is_soloparents'    => $request->is_soloparents,
            'voters'            => $request->voters,
            'pricinct_no'       => $request->voters == 1 ? $request->pricinct_no : null,
            'is_verify'         => $request->is_verify,
            'ic_fullname'       => $request->ic_fullname,
            'ic_relationship'   => $request->ic_relationship,
            'ic_contact'        => $request->ic_contact,
            'ic_email'          => $request->ic_email,
            'ic_address'        => $request->ic_address,
            'note'              => $request->note,
            'profile'           => $profilePath,
            'qrcode'            => $qrcode,
            'date_created'      => now(),
            'date_last_updated' => now(),
        ]);

        ActivityLog::record(
            'created', 'citizen', $citizen->id,
            "{$citizen->lname}, {$citizen->fname} was registered",
            ['citizen_id' => \App\Models\Setting::instance()->formatCitizenId($citizen->id), 'qrcode' => $qrcode]
        );

        // ── Household assignment (optional) ───────────────────────────────────
        $hhRole = $request->input('hh_role'); // 'household_head' | 'family_head' | 'member'

        if ($hhRole === 'household_head') {
            $household = Household::create([
                'addressId'        => $citizen->address,
                'blk'              => $citizen->blk,
                'lot'              => $citizen->lot,
                'phaseStreet'      => $citizen->street ?? $citizen->phase,
                'no'               => $citizen->no,
                'completeAdress'   => $citizen->complete_address,
                'internal'         => $request->input('hh_internal') ?: null,
                ...Household::ownershipFromCitizen($citizen),
                'citizenHeadId'    => $citizen->id,
                'user_id'          => auth()->id(),
                'date_created'     => now(),
                'date_lastupdated' => now(),
            ]);
            $family = Family::create([
                'householdId'       => $household->id,
                'citizenId'         => $citizen->id,
                'date_created'      => now(),
                'date_last_updated' => now(),
            ]);
            $citizen->update(['familyId' => $family->id, 'isHead' => 2, 'date_last_updated' => now()]);

        } elseif ($hhRole === 'family_head') {
            $householdId = (int) $request->input('hh_household_id');
            if ($householdId) {
                $family = Family::create([
                    'householdId'       => $householdId,
                    'citizenId'         => $citizen->id,
                    'date_created'      => now(),
                    'date_last_updated' => now(),
                ]);
                $citizen->update(['familyId' => $family->id, 'isHead' => 1, 'date_last_updated' => now()]);
            }

        } elseif ($hhRole === 'member') {
            $familyId   = (int) $request->input('hh_family_id');
            $relationId = (int) $request->input('hh_relation_id');
            if ($familyId && $relationId) {
                $citizen->update([
                    'familyId'          => $familyId,
                    'isHead'            => 0,
                    'relationId'        => $relationId,
                    'date_last_updated' => now(),
                ]);
            }
        }

        // Tags that end get their end date (typed, or the tag's usual length from today).
        $citizen->syncTagsWithExpiry((array) $request->input('tags', []), (array) $request->input('tag_expires', []));

        // Owner Status follows the household the citizen is now in.
        Household::syncCitizenOwnership($citizen->fresh());

        return redirect()->route('citizens.show', $citizen->id)
            ->with('success', 'Citizen record created successfully.');
    }

    public function show(Citizen $citizen)
    {
        $citizen->load(['civilStatus', 'addressZone', 'approvalStatus', 'approvedBy', 'relation', 'tags', 'allTags',
            'activeHold.placedBy', 'holds.placedBy', 'holds.liftedBy', 'holds.blotter']);

        $encrypted = [
            'mname', 'bplace', 'contact', 'email', 'complete_address',
            'ic_email', 'ic_fullname', 'ic_contact', 'ic_address', 'ic_relationship',
        ];

        foreach ($encrypted as $field) {
            $citizen->$field = $this->safeDecrypt($citizen->$field);
        }

        $currentFamily    = $citizen->familyId ? Family::with(['household.address', 'head', 'members.relation'])->find($citizen->familyId) : null;
        $currentHousehold = $currentFamily?->household;

        if ($currentHousehold) {
            $currentHousehold->load(['householdHead', 'families.head', 'families.members.relation']);
        }

        // Profiling history
        $eventAttendances  = $citizen->eventAttendances()->with('event')->orderByDesc('time_in')->get();
        $eventWins         = $citizen->eventWins()->with('event')->orderByDesc('drawn_at')->get();
        $inventoryReleases = $citizen->inventoryReleases()->with(['items.item', 'releasedBy'])->orderByDesc('created_at')->get();
        $documentRequests  = $citizen->documentRequests()->with('documentType')->orderByDesc('created_at')->get();

        // Everything in the Activity Logs about this citizen (only for users who may see the logs).
        $activity = auth()->user()->can('activity_logs.view')
            ? $this->citizenActivity($citizen, $documentRequests->pluck('id'))
            : null;

        return view('citizens.show', compact(
            'citizen', 'currentFamily', 'currentHousehold',
            'eventAttendances', 'eventWins', 'inventoryReleases', 'documentRequests', 'activity'
        ));
    }

    /**
     * Activity log entries about one citizen, newest first: the citizen record
     * itself (edits, photo, tags, hold, archive), Barangay ID release, and
     * the citizen's document requests, health check-ups and blotter cases.
     */
    private function citizenActivity(Citizen $citizen, $documentIds)
    {
        $healthIds  = auth()->user()->can('health.view')
            ? \App\Models\HealthCheckup::where('citizen_id', $citizen->id)->pluck('id')
            : collect();
        $blotterIds = \App\Models\BlotterParty::where('citizen_id', $citizen->id)->pluck('blotter_id')->unique();
        $eduIds     = auth()->user()->can('education.view')
            ? \App\Models\EduApplication::withTrashed()->where('citizen_id', $citizen->id)->pluck('id')
            : collect();

        // subject_type casing differs between older and newer entries ("Citizen" / "citizen"),
        // so match case-insensitively.
        $type = fn($q, string $t, $ids) => $q->orWhere(fn($w) => $w->whereRaw('LOWER(subject_type) = ?', [strtolower($t)])->whereIn('subject_id', $ids));

        return ActivityLog::with('user')
            ->where(function ($q) use ($citizen, $documentIds, $healthIds, $blotterIds, $eduIds, $type) {
                $type($q, 'citizen', [$citizen->id]);
                $type($q, 'citizen_id', [$citizen->id]);
                if ($documentIds->isNotEmpty()) $type($q, 'document_request', $documentIds);
                if ($healthIds->isNotEmpty())   $type($q, 'HealthCheckup', $healthIds);
                if ($blotterIds->isNotEmpty())  $type($q, 'blotter', $blotterIds);
                if ($eduIds->isNotEmpty())      $type($q, 'edu_application', $eduIds);
            })
            ->orderByDesc('created_at')->orderByDesc('id')
            ->limit(200)
            ->get();
    }

    /** Parts of the profile that can be put in the PDF (checklist before export). */
    const PDF_SECTIONS = [
        'photo'     => 'Photo',
        'personal'  => 'Personal Information',
        'address'   => 'Address & Residency',
        'household' => 'Household',
        'contact'   => 'Contact Information',
        'emergency' => 'In Case of Emergency',
        'custom'    => 'Additional Information',
        'tags'      => 'Tags',
        'notes'     => 'Notes',
    ];

    /** The citizen's profile (what the view page shows) as a downloadable PDF, with the parts ticked before export. */
    public function profilePdf(Request $request, Citizen $citizen)
    {
        $show = array_values(array_intersect(array_keys(self::PDF_SECTIONS), (array) $request->input('sections', [])));
        if (! $show) $show = array_keys(self::PDF_SECTIONS);

        $citizen->load(['civilStatus', 'addressZone', 'approvalStatus', 'relation', 'tags', 'allTags', 'activeHold']);
        foreach (['mname', 'bplace', 'contact', 'email', 'complete_address',
                  'ic_email', 'ic_fullname', 'ic_contact', 'ic_address', 'ic_relationship'] as $field) {
            $citizen->$field = $this->safeDecrypt($citizen->$field);
        }

        $family    = $citizen->familyId ? Family::with(['household.householdHead', 'head'])->find($citizen->familyId) : null;
        $household = $family?->household;
        $setting   = \App\Models\Setting::instance();

        // Pictures go in as data URIs, so the PDF needs no web requests.
        $image = function (?string $path) {
            if (! $path) return null;
            $file = storage_path('app/public/' . preg_replace('#^public/#', '', $path));
            if (! is_file($file)) return null;
            $mime = mime_content_type($file) ?: 'image/png';
            return str_starts_with($mime, 'image/') ? 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($file)) : null;
        };

        $name = trim($citizen->lname . ', ' . $citizen->fname . ' ' . ($citizen->mname ?? '') . ' ' . ($citizen->suffix ?? ''));
        $left = array_diff(array_keys(self::PDF_SECTIONS), $show);
        ActivityLog::record('exported', 'Citizen', $citizen->id, "Exported the profile of {$name} to PDF"
            . ($left ? ' (without ' . implode(', ', array_map(fn ($k) => self::PDF_SECTIONS[$k], $left)) . ')' : ''));

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('citizens.profile-pdf', [
            'citizen'     => $citizen,
            'family'      => $family,
            'household'   => $household,
            'setting'     => $setting,
            'idFormat'    => $setting->formatCitizenId($citizen->id),
            'fullAddress' => collect([$citizen->full_address, $setting->locality()])->filter()->implode(', '),
            'custom'      => \App\Support\CitizenCustomFields::forDisplay($citizen),
            'photo'       => in_array('photo', $show, true) ? $image($citizen->profile) : null,
            'logo'        => $image($setting->logo),
            'munLogo'     => $image($setting->municipal_logo),
            'show'        => $show,
        ])->setPaper('a4');

        $file = \Illuminate\Support\Str::slug('citizen ' . $setting->formatCitizenId($citizen->id) . ' ' . $citizen->lname . ' ' . $citizen->fname);
        return $pdf->download($file . '.pdf');
    }

    /** "Since birth" ticked: Month / Year of Stay is the birth month (also re-applied on save by the model). */
    private function staySinceBirth(Request $request): void
    {
        if ($request->boolean('stay_since_birth') && $request->filled('bday')) {
            try {
                $request->merge(['year_stay' => \Carbon\Carbon::parse($request->bday)->format('Y-m')]);
            } catch (\Throwable) {
                // a bad birthday is reported by the bday rule
            }
        }
    }

    private function safeDecrypt(?string $value): ?string
    {
        if (empty($value)) return $value;
        try {
            return \Illuminate\Support\Facades\Crypt::decrypt($value);
        } catch (\Illuminate\Contracts\Encryption\DecryptException) {
            return $value;
        }
    }

    public function edit(Citizen $citizen)
    {
        $encrypted = [
            'mname', 'bplace', 'contact', 'email', 'complete_address',
            'ic_email', 'ic_fullname', 'ic_contact', 'ic_address', 'ic_relationship',
        ];

        foreach ($encrypted as $field) {
            $citizen->$field = $this->safeDecrypt($citizen->$field);
        }

        // Load current household assignment for the card
        $currentFamily    = $citizen->familyId ? Family::with(['household.address', 'head'])->find($citizen->familyId) : null;
        $currentHousehold = $currentFamily?->household;

        return view('citizens.edit', [
            'citizen'          => $citizen,
            'civilStatuses'    => CivilStatus::orderBy('description')->get(),
            'addresses'        => Address::where('is_active', true)->ordered()->get(),
            'approvalStatuses' => ApprovalStatus::orderBy('id')->get(),
            'relations'        => Relation::orderBy('description')->get(),
            'currentFamily'    => $currentFamily,
            'currentHousehold' => $currentHousehold,
            'allTags'          => \App\Models\Tag::orderBy('name')->get(),
            'citizenTagIds'    => $citizen->allTags()->pluck('eb_tags.id')->toArray(),
            // tag id => end date (Y-m-d) for tags that end, so the form shows and keeps them.
            'citizenTagExpiry' => $citizen->allTags()->get()->mapWithKeys(fn ($t) => [$t->id => $t->pivot->expires_at ? substr($t->pivot->expires_at, 0, 10) : null])->filter()->all(),
        ]);
    }

    public function update(Request $request, Citizen $citizen)
    {
        $rules = [
            'fname'           => 'required|max:250',
            'lname'           => 'required|max:250',
            'mname'           => 'nullable|max:250',
            'suffix'          => 'nullable|max:50',
            'gender'          => 'required|in:0,1',
            'civil_status'    => 'required|exists:eb_civil,id',
            'bday'            => 'required|date|before:today',
            'bplace'          => 'required|max:250',
            'citizenship'     => 'required|max:250',
            'occupation'      => 'nullable|max:250',
            'address'         => ['required', 'exists:eb_address,id', \App\Support\ZoneAccess::rule()],
            'year_stay'       => 'required|date',
            'owner_status'    => 'required|in:0,1',
            'house_owner_name' => 'nullable|string|max:150',
            'email'           => 'nullable|email|max:250',
            'approval_status' => (auth()->user()->can('citizens.approve') ? 'required' : 'nullable') . '|exists:eb_approval_status,id',
            'is_active'       => 'required|in:0,1',
            'is_pwd'          => 'required|in:0,1',
            'is_soloparents'  => 'required|in:0,1',
            'voters'          => 'required|in:0,1',
            'is_verify'       => 'nullable|in:0,1',
            'ic_fullname'     => 'nullable|max:250',
            'ic_relationship' => 'nullable|max:250',
            'ic_address'      => 'nullable|max:500',
            'ic_contact'      => 'nullable|max:11',
            'ic_email'        => 'nullable|email|max:250',
            'note'            => 'nullable|max:1000',
            'profile'         => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ];

        // Voter requires precinct no.
        if ($request->voters == 1) {
            $rules['pricinct_no'] = 'required|min:5|max:6';
        }

        // Contact number format
        $rules['contact'] = [
            'nullable',
            function ($attr, $value, $fail) {
                if ($value && (substr($value, 0, 2) !== '09' || strlen($value) !== 11)) {
                    $fail('Contact No. must be 11 digits starting with 09.');
                }
            },
        ];

        $rules['ic_contact'] = [
            'nullable',
            function ($attr, $value, $fail) {
                if ($value && (substr($value, 0, 2) !== '09' || strlen($value) !== 11)) {
                    $fail('Emergency contact no. must be 11 digits starting with 09.');
                }
            },
        ];

        // Blk / Lot / Phase: required and numbers-only or letters, as set on the zone (Settings → Zones)
        $addressRecord = Address::find($request->address);
        $rules = array_merge($rules, Address::subFieldRules($addressRecord));
        if ($addressRecord && in_array('street', $addressRecord->requiredFields(), true)) {
            $rules['street'] = 'required|max:250';
        }

        $messages = [
            'pricinct_no.required' => 'Precinct No. is required for registered voters.',
            'pricinct_no.min'      => 'Precinct No. must be at least 5 characters (e.g. 0055F).',
            'pricinct_no.max'      => 'Precinct No. must not exceed 6 characters.',
            'bday.before'          => 'Birthday must be a past date.',
        ];

        $rules = \App\Support\CitizenFieldRules::apply($rules, 'citizen', $citizen) + \App\Support\CitizenCustomFields::rules();
        $this->staySinceBirth($request);
        $request->validate($rules, $messages + Address::subFieldMessages(), \App\Support\CitizenFieldRules::attributes() + \App\Support\CitizenCustomFields::attributes());

        // A renter who will head a new household must name the house owner.
        if ($request->input('hh_action') === 'assign' && $request->input('hh_role') === 'household_head' && (string) $request->input('owner_status') === '0' && trim((string) $request->input('house_owner_name')) === '') {
            return back()->withInput()->withErrors(['house_owner_name' => "Enter the house owner's name: this citizen will head a new household and does not own the house."]);
        }
        // A new household must not take another household's address (Unit / Interior tells them apart).
        if ($request->input('hh_action') === 'assign' && $request->input('hh_role') === 'household_head'
            && ($same = $this->sameAddressHousehold($request))) {
            return back()->withInput()->withErrors(['hh_role' => Household::sameAddressMessage($same)]);
        }

        // Renaming / re-dating someone into an existing person is blocked.
        $nameChanged = \App\Support\CitizenDuplicates::norm($request->fname) !== \App\Support\CitizenDuplicates::norm($citizen->fname)
            || \App\Support\CitizenDuplicates::norm($request->lname) !== \App\Support\CitizenDuplicates::norm($citizen->lname)
            || \App\Support\CitizenDuplicates::norm($request->mname) !== \App\Support\CitizenDuplicates::norm($citizen->mname)
            || $request->bday !== $citizen->bday?->format('Y-m-d');
        if ($nameChanged) {
            $dup = \App\Support\CitizenDuplicates::check($request->fname, $request->lname, $request->bday, $citizen->id, $request->mname);
            if ($dup['block']) {
                return back()->withInput()->withErrors(['fname' => $dup['block']]);
            }
        }

        // Before / after of every editable field, for the Activity Log.
        $before = \App\Support\CitizenChanges::snapshot($citizen);

        // Profile photo upload
        $profilePath = $citizen->profile;
        if ($request->hasFile('profile')) {
            $file     = $request->file('profile');
            $filename = $citizen->qrcode . '.' . $file->getClientOriginalExtension();
            $file->storeAs('public/citizen', $filename);
            $profilePath = 'public/citizen/' . $filename;
        }

        $citizen->update([
            'custom_fields'   => \App\Support\CitizenCustomFields::values($request, 'citizen', $citizen),
            'fname'           => $request->fname,
            'mname'           => $request->mname,
            'lname'           => $request->lname,
            'suffix'          => $request->suffix,
            'gender'          => $request->gender,
            'civil_status'    => $request->civil_status,
            'bday'            => $request->bday,
            'bplace'          => $request->bplace,
            'citizenship'     => $request->citizenship,
            'occupation'      => $request->occupation,
            'address'         => $request->address,
            'no'              => $request->no,
            'street'          => $request->street,
            'blk'             => $request->blk,
            'lot'             => $request->lot,
            'phase'           => $request->phase,
            'complete_address'=> $request->complete_address,
            'year_stay'       => $request->year_stay ? $request->year_stay . '-01' : null,
            'stay_since_birth' => $request->boolean('stay_since_birth'),
            'owner_status'    => $request->owner_status,
            'house_owner_name' => $request->owner_status == 0 ? (trim((string) $request->house_owner_name) ?: null) : null,
            'contact'         => $request->contact,
            'email'           => $request->email,
            'approval_status' => $this->approvalFor($request, $citizen),
            'is_active'       => $request->is_active,
            'is_pwd'          => $request->is_pwd,
            'is_soloparents'  => $request->is_soloparents,
            'voters'          => $request->voters,
            'pricinct_no'     => $request->voters == 1 ? $request->pricinct_no : null,
            'is_verify'       => $request->is_verify,
            'ic_fullname'     => $request->ic_fullname,
            'ic_relationship' => $request->ic_relationship,
            'ic_contact'      => $request->ic_contact,
            'ic_email'        => $request->ic_email,
            'ic_address'      => $request->ic_address,
            'note'            => $request->note,
            'profile'         => $profilePath,
            'date_last_updated' => now(),
        ]);

        $changed = \App\Support\CitizenChanges::diff($before, \App\Support\CitizenChanges::snapshot($citizen->refresh()), $request->hasFile('profile'));
        ActivityLog::record(
            'updated', 'citizen', $citizen->id,
            $changed
                ? "{$citizen->lname}, {$citizen->fname} was updated (" . count($changed) . ' ' . (count($changed) === 1 ? 'field' : 'fields') . ')'
                : "{$citizen->lname}, {$citizen->fname} was saved with no changes",
            ['changed' => $changed]
        );

        // ── Household assignment (optional) ───────────────────────────────────
        $hhRole   = $request->input('hh_role');
        $hhAction = $request->input('hh_action'); // 'assign' | 'remove' | '' (no change)

        if ($hhAction === 'remove') {
            // Detach from current family — mirrors removeFamilyMember logic
            $oldFamily = $citizen->familyId ? Family::find($citizen->familyId) : null;
            if ($oldFamily) {
                // If this citizen was the household head, clear citizenHeadId
                $household = Household::find($oldFamily->householdId);
                if ($household && $household->citizenHeadId === $citizen->id) {
                    $household->update(['citizenHeadId' => null]);
                }
                // If they were the family head (isHead=1 or 2), delete the family record
                if (in_array($citizen->isHead, [1, 2])) {
                    $memberCount = Citizen::where('familyId', $oldFamily->id)->where('isHead', 0)->count();
                    if ($memberCount === 0) {
                        $oldFamily->delete();
                    }
                }
            }
            $citizen->update(['familyId' => null, 'isHead' => 0, 'relationId' => null, 'date_last_updated' => now()]);

        } elseif ($hhAction === 'assign' && $hhRole) {
            // Remove old assignment first if any
            if ($citizen->familyId) {
                $oldFamily = Family::find($citizen->familyId);
                if ($oldFamily) {
                    $household = Household::find($oldFamily->householdId);
                    if ($household && $household->citizenHeadId === $citizen->id) {
                        $household->update(['citizenHeadId' => null]);
                    }
                    if (in_array($citizen->isHead, [1, 2])) {
                        $memberCount = Citizen::where('familyId', $oldFamily->id)->where('isHead', 0)->count();
                        if ($memberCount === 0) $oldFamily->delete();
                    }
                }
                $citizen->update(['familyId' => null, 'isHead' => 0, 'relationId' => null]);
            }

            if ($hhRole === 'household_head') {
                $household = Household::create([
                    'addressId'        => $citizen->address,
                    'blk'              => $citizen->blk,
                    'lot'              => $citizen->lot,
                    'phaseStreet'      => $citizen->street ?? $citizen->phase,
                    'no'               => $citizen->no,
                    'completeAdress'   => $citizen->complete_address,
                    'internal'         => $request->input('hh_internal') ?: null,
                    ...Household::ownershipFromCitizen($citizen),
                    'citizenHeadId'    => $citizen->id,
                    'user_id'          => auth()->id(),
                    'date_created'     => now(),
                    'date_lastupdated' => now(),
                ]);
                $family = Family::create([
                    'householdId'       => $household->id,
                    'citizenId'         => $citizen->id,
                    'date_created'      => now(),
                    'date_last_updated' => now(),
                ]);
                $citizen->update(['familyId' => $family->id, 'isHead' => 2, 'date_last_updated' => now()]);

            } elseif ($hhRole === 'family_head') {
                $householdId = (int) $request->input('hh_household_id');
                if ($householdId) {
                    $family = Family::create([
                        'householdId'       => $householdId,
                        'citizenId'         => $citizen->id,
                        'date_created'      => now(),
                        'date_last_updated' => now(),
                    ]);
                    $citizen->update(['familyId' => $family->id, 'isHead' => 1, 'date_last_updated' => now()]);
                }

            } elseif ($hhRole === 'member') {
                $familyId   = (int) $request->input('hh_family_id');
                $relationId = (int) $request->input('hh_relation_id');
                if ($familyId && $relationId) {
                    $citizen->update([
                        'familyId'          => $familyId,
                        'isHead'            => 0,
                        'relationId'        => $relationId,
                        'date_last_updated' => now(),
                    ]);
                }
            }
        }

        // Every tag, ended ones too: an ended tag left ticked on the form is kept (it can be renewed by changing its date).
        $tagLabel   = fn ($t) => $t->name . ($t->pivot->expires_at ? ' (until ' . \Carbon\Carbon::parse($t->pivot->expires_at)->format('M d, Y') . ')' : '');
        $tagsBefore = $citizen->allTags()->orderBy('name')->get()->map($tagLabel)->all();
        $citizen->syncTagsWithExpiry((array) $request->input('tags', []), (array) $request->input('tag_expires', []));
        $tagsAfter  = $citizen->allTags()->orderBy('name')->get()->map($tagLabel)->all();

        if ($tagsBefore !== $tagsAfter) {
            ActivityLog::record('tags_updated', 'citizen', $citizen->id,
                "Tags updated for {$citizen->lname}, {$citizen->fname}",
                ['before' => $tagsBefore, 'after' => $tagsAfter]
            );
        }

        // Owner Status follows the household the citizen is in.
        Household::syncCitizenOwnership($citizen->fresh());

        return redirect()->route('citizens.show', $citizen->id)
            ->with('success', 'Citizen record updated successfully.');
    }

    /**
     * Archive rather than delete. Barangay records are referenced by blotter
     * entries, document requests, households and IDs, so the row is kept and
     * only hidden from the active list.
     */
    public function destroy(Request $request, Citizen $citizen)
    {
        $data = $request->validate(
            ['reason' => 'required|string|min:5|max:500'],
            [
                'reason.required' => 'A reason is required before archiving a citizen.',
                'reason.min'      => 'Please give a slightly fuller reason (at least 5 characters).',
            ]
        );

        $citizen->update([
            'is_active'         => 0,
            'archive_reason'    => $data['reason'],
            'archived_at'       => now(),
            'archived_by'       => auth()->id(),
            'date_last_updated' => now(),
        ]);

        ActivityLog::record(
            'archived', 'citizen', $citizen->id,
            "{$citizen->lname}, {$citizen->fname} was archived",
            ['reason' => $data['reason']]
        );

        return redirect()
            ->route('citizens.index')
            ->with('success', "\"{$citizen->full_name}\" moved to the Archive.");
    }

    /** Citizens that have been archived. */
    /**
     * Live duplicate check for the Add / Edit / Register Minor forms.
     * GET ?fname=&lname=&bday=&except=
     */
    /** The household already at the address on this citizen form (for "Head of Household"), or null. */
    private function sameAddressHousehold(Request $request): ?Household
    {
        return Household::findSameAddress([
            'addressId'      => $request->input('address'),
            'internal'       => $request->input('hh_internal'),
            'blk'            => $request->input('blk'),
            'lot'            => $request->input('lot'),
            'phaseStreet'    => $request->input('street') ?? $request->input('phase'),
            'no'             => $request->input('no'),
            'completeAdress' => $request->input('complete_address'),
        ]);
    }

    public function duplicateCheck(Request $request)
    {
        $except = $request->integer('except') ?: null;
        $dup = \App\Support\CitizenDuplicates::check($request->fname, $request->lname, $request->bday, $except, $request->mname);

        return response()->json([
            'block'   => $dup['block'],
            'exact'   => $dup['block'] ? \App\Support\CitizenDuplicates::describe($dup['exact']) : null,
            'similar' => $dup['similar']->map(fn ($c) => \App\Support\CitizenDuplicates::describe($c))->values(),
        ]);
    }

    public function inactive(Request $request)
    {
        // The Archive is only for those who can archive or restore citizens.
        abort_unless($request->user()?->canAny(['citizens.archive', 'citizens.restore']), 403,
            'You do not have permission to open the Archive.');

        $search = $request->get('search');

        $citizens = Citizen::onlyInactive()
            ->with(['civilStatus', 'addressZone', 'approvalStatus', 'archivedBy'])
            ->when($search, fn($q) => $q->searchName($search))
            ->orderByDesc('date_last_updated')
            ->paginate(15)
            ->withQueryString();

        return view('citizens.inactive', compact('citizens', 'search'));
    }


    /**
     * Return an archived citizen to the active list.
     *
     * Resolved by id rather than route-model binding: the global "active"
     * scope hides archived citizens, so binding would 404.
     */
    public function restore(int $citizenId)
    {
        $citizen = Citizen::withInactive()->findOrFail($citizenId);

        if ($citizen->is_active) {
            return back()->with('error', 'That citizen is already active.');
        }

        $citizen->update([
            'is_active'         => 1,
            // These describe the archived state only.
            'archive_reason'    => null,
            'archived_at'       => null,
            'archived_by'       => null,
            'date_last_updated' => now(),
        ]);

        ActivityLog::record(
            'restored', 'citizen', $citizen->id,
            "{$citizen->lname}, {$citizen->fname} was restored to active"
        );

        return back()->with('success', "\"{$citizen->full_name}\" restored to active.");
    }

    public function detail(Citizen $citizen)
    {
        $citizen->loadMissing('addressZone', 'civilStatus');
        return response()->json([
            'id'             => $citizen->id,
            'full_name'      => $citizen->full_name,
            'fname'          => $citizen->fname,
            'lname'          => $citizen->lname,
            'mname'          => $citizen->mname,
            'suffix'         => $citizen->suffix,
            'qrcode'         => $citizen->qrcode,
            'bday'           => $citizen->bday?->format('M d, Y'),
            'gender'         => match((int)$citizen->gender) { 1 => 'Male', 2 => 'Female', default => '—' },
            'contact'        => $citizen->contact,
            'address'        => $citizen->full_address,
            'year_stay'      => $citizen->year_stay?->format('Y'),
            'civil_status'   => $citizen->civilStatus?->description,
            'ic_fullname'    => $citizen->ic_fullname,
            'ic_contact'     => $citizen->ic_contact,
            'ic_relationship'=> $citizen->ic_relationship,
            'ic_address'     => $citizen->ic_address,
            'profile'        => $citizen->profile_url,
        ]);
    }

    // Everything a citizen has been involved in, newest first — used by the pop-up
    // that opens when an ID is scanned on the Citizens page. Look up by ?code=
    // (the QR on their ID) or ?id=. Each section is only included when the user
    // may view that module.
    public function activity(Request $request)
    {
        $user  = auth()->user();
        $query = Citizen::with(['addressZone', 'activeHold', 'family.household', 'allTags']);
        $citizen = $request->filled('code')
            ? $query->where('qrcode', trim((string) $request->input('code')))->first()
            : $query->find((int) $request->input('id'));

        if (!$citizen) {
            return response()->json(['found' => false, 'message' => 'No citizen found for this code.'], 404);
        }

        $items  = collect();
        $counts = [];
        // tone: success | warning | danger | info | gray (rendered as the project's dot-pill badges)
        $add = function (string $cat, string $icon, string $title, ?string $sub, ?string $label, string $tone, $when, ?string $url = null) use (&$items) {
            $at = $when ? \Carbon\Carbon::parse($when) : null;
            $items->push([
                'cat' => $cat, 'icon' => $icon, 'title' => $title, 'sub' => $sub,
                'label' => $label, 'tone' => $tone, 'url' => $url,
                'date' => $at?->format('M d, Y g:i A'), 'sort' => $at?->timestamp ?? 0,
            ]);
        };
        $docTone = ['pending' => 'warning', 'approved' => 'info', 'ready_for_release' => 'info', 'released' => 'success', 'rejected' => 'danger', 'voided' => 'danger'];
        $nice    = fn(?string $v) => $v ? ucfirst(str_replace('_', ' ', $v)) : null;   // ready_for_release → Ready for release

        if ($user->can('documents.view')) {
            $q = $citizen->documentRequests()->with('documentType');
            $counts['documents'] = (clone $q)->count();
            foreach ($q->orderByDesc('created_at')->limit(50)->get() as $r) {
                $add('documents', 'mgc_file_line', $r->documentType?->name ?? 'Document',
                    trim(($r->doc_number ? "#{$r->doc_number}" : '') . ($r->purpose ? " · {$r->purpose}" : ''), ' ·'),
                    $nice($r->status), $docTone[$r->status] ?? 'gray', $r->created_at, route('documents.requests.show', $r));
            }
        }

        if ($user->can('blotter.view')) {
            $parties = \App\Models\BlotterParty::with('blotter')->where('citizen_id', $citizen->id)->get()->filter(fn($p) => $p->blotter);
            $counts['blotter'] = $parties->unique('blotter_id')->count();
            $blotterTone = ['filed' => 'info', 'pending' => 'warning', 'ongoing' => 'warning', 'scheduled' => 'warning',
                            'settled' => 'success', 'referred' => 'gray', 'dismissed' => 'danger', 'closed' => 'gray'];
            foreach ($parties->unique('blotter_id')->take(50) as $p) {
                $b = $p->blotter;
                $add('blotter', 'mgc_alert_line', "Blotter {$b->blotter_no}", ucfirst($p->role) . ' · ' . $b->typeLabel(),
                    $b->statusLabel(), $blotterTone[$b->status] ?? 'gray', $b->filed_date ?? $b->created_at, route('blotters.show', $b));
            }
        }

        if ($user->can('events.view')) {
            $att  = $citizen->eventAttendances()->with('event')->orderByDesc('time_in')->limit(50)->get();
            $wins = $citizen->eventWins()->with('event')->orderByDesc('drawn_at')->limit(50)->get();
            $counts['events'] = $citizen->eventAttendances()->count() + $citizen->eventWins()->count();
            foreach ($att as $a) {
                $add('events', 'mgc_calendar_line', 'Attended ' . ($a->event?->title ?? 'an event'),
                    ['qr' => 'Checked in by QR scan', 'manual' => 'Checked in manually', 'bulk' => 'Added in bulk', 'kiosk' => 'Checked in at the kiosk'][$a->method] ?? null,
                    null, 'info', $a->time_in, $a->event ? route('events.show', $a->event) : null);
            }
            foreach ($wins as $w) {
                $add('events', 'mgc_trophy_line', 'Raffle winner · ' . ($w->event?->title ?? 'event'),
                    trim("Round #{$w->round}" . ($w->prize_label ? " · {$w->prize_label}" : '')),
                    $w->claimed_at ? 'Claimed' : 'Not claimed', $w->claimed_at ? 'success' : 'warning',
                    $w->drawn_at, $w->event ? route('events.winners.index', $w->event) : null);
            }
        }

        if ($user->can('health.view')) {
            $hq = \App\Models\HealthCheckup::with('medicines')->where('citizen_id', $citizen->id);
            $counts['health'] = (clone $hq)->count();
            foreach ($hq->orderByDesc('checked_at')->limit(50)->get() as $h) {
                $alerts = $h->alerts();
                $sub = collect([
                    $h->bloodPressure() ? 'BP ' . $h->bloodPressure() : null,
                    $h->weight_kg ? rtrim(rtrim(number_format($h->weight_kg, 1), '0'), '.') . ' kg' : null,
                    $h->complaint ? \Illuminate\Support\Str::limit($h->complaint, 60) : null,
                    $h->medicines->isNotEmpty() ? $h->medicines->count() . ' medicine' . ($h->medicines->count() > 1 ? 's' : '') . ' given' : null,
                ])->filter()->implode(' · ');
                $add('health', 'mgc_heartbeat_line', 'Health check-up', $sub ?: null,
                    $alerts ? $alerts[0][0] : 'Normal', $alerts ? $alerts[0][1] : 'success', $h->checked_at, route('health.show', $h));
            }
        }

        if ($user->can('ayuda.view')) {
            $aq = \App\Models\AyudaRecipient::with(['ayuda.items', 'citizen'])->concerning($citizen);
            $counts['ayuda'] = (clone $aq)->count();
            foreach ($aq->latest()->limit(50)->get() as $r) {
                $for = $r->household_id ? 'for household ' . $r->unitCode() : ($r->family_id ? 'for family ' . $r->unitCode() : null);
                $add('ayuda', 'mgc_gift_line', 'Ayuda · ' . ($r->ayuda?->name ?? ''),
                    collect([$r->ayuda?->givenLabel(), $for])->filter()->implode(' · '),
                    $r->claimed_at ? 'Claimed' : 'Not yet claimed', $r->claimed_at ? 'success' : 'warning',
                    $r->claimed_at ?? $r->created_at, route('ayuda.show', $r->ayuda_id));
            }
        }

        if ($user->can('education.view')) {
            $eq = \App\Models\EduApplication::with(['program', 'releases'])->where('citizen_id', $citizen->id);
            $counts['education'] = (clone $eq)->count();
            $eduTone = ['yellow' => 'warning', 'blue' => 'info', 'orange' => 'warning', 'green' => 'success', 'red' => 'danger', 'gray' => 'gray'];
            foreach ($eq->latest()->limit(50)->get() as $e) {
                $paid = $e->releases->sum('amount');
                $add('education', 'mgc_school_line', 'Education Assistance · ' . ($e->program?->name ?? 'program'),
                    trim($e->school_name . ' · ' . $e->levelLabel(true) . ($paid ? ' · ₱' . number_format($paid, 2) . ' released' : '')),
                    $e->statusLabel(), $eduTone[$e->statusTone()] ?? 'gray', $e->created_at, route('education.applications.show', $e));
            }
        }

        if ($user->can('attendance.view')) {
            $tq = \App\Models\AttendanceLog::with('attendance:id,name')->where('citizen_id', $citizen->id);
            $counts['attendance'] = (clone $tq)->count();
            foreach ($tq->orderByDesc('time_in')->limit(50)->get() as $t) {
                [$label] = $t->status_info;
                $times = 'In ' . $t->time_in->format('g:i A') . ($t->time_out ? ' · Out ' . $t->time_out->format($t->time_out->isSameDay($t->time_in) ? 'g:i A' : 'M d, g:i A') : '')
                    . ($t->status === \App\Models\AttendanceLog::CLOSED ? ' · ' . $t->hours_text : '') . ($t->isEdited() ? ' · edited' : '');
                $tone = ['open' => 'info', 'closed' => 'success', 'no_out' => 'warning', 'void' => 'gray'][$t->status] ?? 'gray';
                $add('attendance', 'mgc_time_line', ($t->attendance?->name ?? 'Attendance'), $times, $label, $tone, $t->time_in,
                    route('attendance.show', ['attendance' => $t->attendance_id, 'period' => 'custom', 'from' => $t->time_in->toDateString(), 'to' => $t->time_in->toDateString(), 'search' => $citizen->fname . ' ' . $citizen->lname]));
            }
        }

        $canRel   = $user->can('inventory_releases.view');
        $canRent  = $user->can('inventory_rentals.view');
        $canSched = $user->can('inventory_schedule.view');
        if ($canRel || $canRent || $canSched) {
            $releases = $canRel  ? $citizen->inventoryReleases()->with('items.item')->orderByDesc('created_at')->limit(50)->get() : collect();
            $rentals  = $canRent ? \App\Models\InventoryRental::with('items.item')->where('citizen_id', $citizen->id)->orderByDesc('created_at')->limit(50)->get() : collect();
            $counts['inventory'] = ($canRel ? $citizen->inventoryReleases()->count() : 0)
                + ($canRent ? \App\Models\InventoryRental::where('citizen_id', $citizen->id)->count() : 0);
            $itemList = fn($rows) => $rows->map(fn($i) => ($i->quantity ?? 1) . '× ' . ($i->item?->name ?? 'item'))->implode(', ');
            $relTone  = ['pending' => 'warning', 'approved' => 'info', 'released' => 'success', 'rejected' => 'danger'];
            foreach ($releases as $r) {
                $add('inventory', 'mgc_box_3_line', 'Received items', $itemList($r->items) ?: $r->purpose,
                    ucfirst($r->status), $relTone[$r->status] ?? 'gray', $r->released_at ?? $r->created_at, route('inventory.releases.show', $r));
            }
            $rentTone = ['scheduled' => 'info', 'out' => 'warning', 'returned' => 'success', 'cancelled' => 'gray'];
            foreach ($rentals as $r) {
                $overdue = $r->status === 'out' && $r->due_on && now()->gt($r->due_on);
                $add('inventory', 'mgc_box_3_line', 'Borrowed items', $itemList($r->items) . ($r->due_on ? ' · due ' . \Carbon\Carbon::parse($r->due_on)->format('M d, Y') : ''),
                    $overdue ? 'Overdue' : (\App\Models\InventoryRental::STATUSES[$r->status] ?? ucfirst($r->status)),
                    $overdue ? 'danger' : ($rentTone[$r->status] ?? 'gray'), $r->borrowed_on ?? $r->created_at, route('inventory.rentals.show', $r));
            }
            // Reservations on the Inventory → Schedule calendar (ambulance, hall…)
            $bookings = $canSched ? \App\Models\InventorySchedule::with('item:id,name')->where('citizen_id', $citizen->id)->orderByDesc('start_at')->limit(50)->get() : collect();
            $counts['inventory'] += $canSched ? \App\Models\InventorySchedule::where('citizen_id', $citizen->id)->count() : 0;
            $bookTone = ['reserved' => 'info', 'completed' => 'success', 'cancelled' => 'gray'];
            foreach ($bookings as $b) {
                $add('inventory', 'mgc_calendar_line', 'Reserved ' . ($b->quantity > 1 ? "{$b->quantity}× " : '') . ($b->item?->name ?? 'item'),
                    $b->start_at->format('M d, Y g:i A') . ' – ' . $b->end_at->format($b->start_at->isSameDay($b->end_at) ? 'g:i A' : 'M d, Y g:i A') . ($b->purpose ? " · {$b->purpose}" : ''),
                    \App\Models\InventorySchedule::STATUSES[$b->status] ?? ucfirst($b->status), $bookTone[$b->status] ?? 'gray', $b->created_at, route('inventory.schedule.index'));
            }
        }

        // The citizen record itself: ID cards, holds, and changes to the record.
        $ids   = $citizen->citizenIds()->orderByDesc('created_at')->get();
        $holds = $citizen->holds()->orderByDesc('placed_at')->get();
        $logs  = $user->can('activity_logs.view')
            ? \App\Models\ActivityLog::with('user')->where('subject_type', 'citizen')->where('subject_id', $citizen->id)
                ->whereNotIn('action', ['hold_placed', 'hold_lifted'])
                // Time In / Time Out entries are listed under Attendance instead.
                ->where(fn ($q) => $q->whereNull('properties')->orWhereRaw("JSON_EXTRACT(properties, '$.attendance_log_id') IS NULL"))
                ->orderByDesc('created_at')->limit(30)->get()
            : collect();
        $counts['records'] = $ids->count() + $holds->count() + $logs->count();
        foreach ($ids as $i) {
            $add('records', 'mgc_IDcard_line', 'Barangay ID issued', $i->valid_until ? 'Valid until ' . $i->valid_until->format('M d, Y') : null,
                $i->valid_until && $i->valid_until->isPast() ? 'Expired' : 'Valid', $i->valid_until && $i->valid_until->isPast() ? 'gray' : 'success', $i->created_at);
        }
        foreach ($holds as $h) {
            $add('records', 'mgc_lock_line', 'Placed on hold', $h->reason, $h->lifted_at ? 'Lifted' : 'Active', $h->lifted_at ? 'gray' : 'danger', $h->placed_at);
        }
        foreach ($logs as $l) {
            $add('records', 'mgc_history_line', $l->description ?: ucfirst(str_replace('_', ' ', $l->action)),
                $l->user ? 'by ' . $l->user->name : null, null, 'gray', $l->created_at);
        }

        $household = $citizen->family?->household;
        $latestId  = $ids->first();

        return response()->json([
            'found'   => true,
            'citizen' => [
                'id'         => $citizen->id,
                'name'       => $citizen->full_name,
                'code'       => \App\Models\Setting::instance()->formatCitizenId($citizen->id),
                'photo'      => $citizen->profile_url,
                'age'        => $citizen->age,
                'gender'     => match ((int) $citizen->gender) { 1 => 'Male', 2 => 'Female', default => null },
                'address'    => $citizen->full_address,
                'contact'    => $citizen->contact,
                'voter'      => (bool) $citizen->voters,
                'pwd'        => (bool) $citizen->is_pwd,
                'senior'     => ($citizen->age ?? 0) >= 60,
                'solo'       => (bool) $citizen->is_soloparents,
                'archived'   => !$citizen->is_active,
                'hold'       => $citizen->activeHold?->reason,
                'household'  => $household ? ($household->formatted_id ?? ('#' . $household->id)) . ($citizen->is_household_head ? ' · Head' : '') : null,
                'id_valid'   => $latestId?->valid_until?->format('M d, Y'),
                // Optional income classification of the citizen's family
                'income'     => \App\Support\IncomeClass::visibleTo($user) && $citizen->family
                    ? \App\Support\IncomeClass::describe($citizen->family) : null,
                // Ended tags too, marked so the panel can show "Expired" / "Renew soon" (date on hover).
                'tags'       => $citizen->allTags->sortBy('name')->map(function ($t) {
                    $end = $t->pivot->expires_at ? \Carbon\Carbon::parse($t->pivot->expires_at)->startOfDay() : null;
                    return [
                        'name'      => $t->name,
                        'color'     => $t->color,
                        'until_fmt' => $end?->format('M d, Y'),
                        'days_left' => $end ? (int) now()->startOfDay()->diffInDays($end, false) : null,
                        'ended'     => $end ? $end->lt(now()->startOfDay()) : false,
                    ];
                })->values(),
            ],
            'counts'  => $counts,
            'items'   => $items->sortByDesc('sort')->values(),
            'links'   => [
                'profile' => route('citizens.show', $citizen),
                'request' => $user->can('documents.create') ? route('documents.requests.create', ['citizen' => $citizen->id]) : null,
            ],
        ]);
    }

    // Also used for walk-ins on the document request page, so they're looked up
    // explicitly (route-model binding would hide them).
    public function quickHistory($citizen)
    {
        $citizen = Citizen::withWalkins()->findOrFail((int) $citizen);
        $requests = $citizen->documentRequests()
            ->with('documentType')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(fn($r) => [
                'id'     => $r->id,
                'type'   => $r->documentType?->name ?? '—',
                'status' => $r->status,
                'color'  => $r->status_color,
                'label'  => $r->status_label,
                'date'   => $r->created_at?->format('M d, Y') ?? '—',
            ]);

        $blotters = \App\Models\Blotter::whereHas('parties', fn($q) => $q->where('citizen_id', $citizen->id))
            ->orderByDesc('filed_date')
            ->limit(5)
            ->get()
            ->map(fn($b) => [
                'id'     => $b->id,
                'no'     => $b->blotter_no,
                'type'   => $b->typeLabel(),
                'status' => $b->status,
                'color'  => $b->statusColor(),
                'label'  => $b->statusLabel(),
                'date'   => $b->filed_date?->format('M d, Y') ?? '—',
            ]);

        return response()->json(compact('requests', 'blotters'));
    }

    public function demographics()
    {
        $total  = Citizen::where('is_active', 1)->count();
        $male   = Citizen::where('is_active', 1)->where('gender', 1)->count();
        $female = Citizen::where('is_active', 1)->where('gender', 0)->count();
        $voters = Citizen::where('is_active', 1)->where('voters', 1)->count();

        // Age groups
        $ageGroup = fn(int $min, int $max) => Citizen::where('is_active', 1)
            ->whereRaw('TIMESTAMPDIFF(YEAR, bday, CURDATE()) >= ?', [$min])
            ->whereRaw('TIMESTAMPDIFF(YEAR, bday, CURDATE()) <= ?', [$max])
            ->count();
        $children = $ageGroup(0, 12);
        $youth    = $ageGroup(13, 17);
        $adult    = $ageGroup(18, 59);
        $senior   = $ageGroup(60, 120);

        // Civil status
        $civilRows   = Citizen::where('is_active', 1)->with('civilStatus')
            ->selectRaw('civil_status, COUNT(*) as cnt')->groupBy('civil_status')->get();
        $civilLabels = $civilRows->map(fn($r) => optional($r->civilStatus)->description ?? 'Unknown')->values()->toArray();
        $civilValues = $civilRows->pluck('cnt')->toArray();

        // Voters by age
        $voterAge  = fn(int $min, int $max) => Citizen::where('is_active', 1)->where('voters', 1)
            ->whereRaw('TIMESTAMPDIFF(YEAR, bday, CURDATE()) >= ?', [$min])
            ->whereRaw('TIMESTAMPDIFF(YEAR, bday, CURDATE()) <= ?', [$max])
            ->count();
        $childrenV = $voterAge(0, 12);
        $youthV    = $voterAge(13, 17);
        $adultV    = $voterAge(18, 59);
        $seniorV   = $voterAge(60, 120);

        // Voters by zone
        $voterZoneRows  = Citizen::where('is_active', 1)->where('voters', 1)->with('addressZone')
            ->selectRaw('address, COUNT(*) as cnt')->groupBy('address')->orderByDesc('cnt')->get();
        $voterZoneLabels = $voterZoneRows->map(fn($r) => optional($r->addressZone)->description ?? 'No Zone')->values()->toArray();
        $voterZoneValues = $voterZoneRows->pluck('cnt')->toArray();

        // ── Household & Family ─────────────────────────────────────────────
        $totalHouseholds = \App\Models\Household::count();
        $totalFamilies   = \App\Models\Family::count();
        $assigned        = Citizen::where('is_active', 1)->whereNotNull('familyId')->count();
        $unassigned      = $total - $assigned;
        $avgSize         = $totalHouseholds > 0 ? round($assigned / $totalHouseholds, 1) : 0;

        // Members per zone
        $zoneMemberRows   = Citizen::where('is_active', 1)->whereNotNull('familyId')->with('addressZone')
            ->selectRaw('address, COUNT(*) as cnt')->groupBy('address')->orderByDesc('cnt')->get();
        $zoneMemberLabels = $zoneMemberRows->map(fn($r) => optional($r->addressZone)->description ?? 'No Zone')->values()->toArray();
        $zoneMemberValues = $zoneMemberRows->pluck('cnt')->toArray();

        // ── Special Sectors ────────────────────────────────────────────────
        $pwd        = Citizen::where('is_active', 1)->where('is_pwd', 1)->count();
        $soloParents = Citizen::where('is_active', 1)->where('is_soloparents', 1)->count();

        // Sectors by zone
        $allZones = Address::where('is_active', true)->ordered()->get();
        $sectorsZoneLabels = $allZones->pluck('description')->toArray();
        $sectorsPwd = $sectorsSolo = $sectorsSenior = [];
        foreach ($allZones as $zone) {
            $base = Citizen::where('is_active', 1)->where('address', $zone->id);
            $sectorsPwd[]    = (clone $base)->where('is_pwd', 1)->count();
            $sectorsSolo[]   = (clone $base)->where('is_soloparents', 1)->count();
            $sectorsSenior[] = (clone $base)->whereRaw('TIMESTAMPDIFF(YEAR, bday, CURDATE()) >= 60')->count();
        }

        // ── Compile ────────────────────────────────────────────────────────
        $stats = compact('total', 'male', 'female', 'voters');

        $hh = [
            'total_households' => $totalHouseholds,
            'total_families'   => $totalFamilies,
            'avg_household_size' => $avgSize,
            'unassigned'       => $unassigned,
        ];

        $sectors = [
            'pwd'         => $pwd,
            'solo_parents' => $soloParents,
            'senior'      => $senior,
        ];

        $charts = [
            'gender'       => ['male' => $male, 'female' => $female],
            'age'          => ['children' => $children, 'youth' => $youth, 'adult' => $adult, 'senior' => $senior],
            'civil'        => ['labels' => $civilLabels, 'values' => $civilValues],
            'voter_split'  => ['voters' => $voters, 'non_voters' => $total - $voters],
            'voter_age'    => [
                'children_voters'     => $childrenV,  'children_non_voters' => $children - $childrenV,
                'youth_voters'        => $youthV,     'youth_non_voters'    => $youth - $youthV,
                'adult_voters'        => $adultV,     'adult_non_voters'    => $adult - $adultV,
                'senior_voters'       => $seniorV,    'senior_non_voters'   => $senior - $seniorV,
            ],
            'voter_zone'   => ['labels' => $voterZoneLabels, 'values' => $voterZoneValues],
            'zone_members' => ['labels' => $zoneMemberLabels, 'values' => $zoneMemberValues],
            'sectors_zone' => [
                'labels'      => $sectorsZoneLabels,
                'pwd'         => $sectorsPwd,
                'solo_parents' => $sectorsSolo,
                'senior'      => $sectorsSenior,
            ],
        ];

        // Optional income classification: families in active households, grouped by class.
        $income = null;
        if (\App\Support\IncomeClass::visibleTo(auth()->user())) {
            $bands   = \App\Support\IncomeClass::BANDS;
            $fam     = array_fill_keys(array_keys($bands), 0);
            $people  = array_fill_keys(array_keys($bands), 0);
            $byZone  = [];
            $unassessed = 0;
            $waitingThreshold = 0;
            $rows = Family::with('household.address')->withCount('allMembers')
                ->whereHas('household', fn($q) => $q->where('is_active', 1))
                ->get(['id', 'householdId', 'citizenId', 'monthly_income', 'income_class']);
            foreach ($rows as $f) {
                $key = \App\Support\IncomeClass::keyFor($f->monthly_income, $f->income_class, (int) $f->all_members_count);
                if (!$key) {
                    $f->monthly_income !== null ? $waitingThreshold++ : $unassessed++;
                    continue;
                }
                $fam[$key]++;
                $people[$key] += (int) $f->all_members_count;
                $zone = $f->household?->address?->description ?? 'No zone';
                $byZone[$zone] = ($byZone[$zone] ?? array_fill_keys(array_keys($bands), 0));
                $byZone[$zone][$key]++;
            }
            ksort($byZone);
            $assessed = array_sum($fam);
            $income = [
                'labels'     => array_column($bands, 'label'),
                'keys'       => array_keys($bands),
                'families'   => array_values($fam),
                'people'     => array_values($people),
                'by_zone'    => $byZone,
                'total'      => $rows->count(),
                'assessed'   => $assessed,
                'unassessed' => $unassessed,
                'waiting'    => $waitingThreshold,      // amounts entered but no threshold set yet
                'poor_pct'   => $assessed ? round($fam['poor'] / $assessed * 100, 1) : null,
                'threshold'  => \App\Support\IncomeClass::threshold(),
            ];
        }

        return view('citizens.demographics', compact('stats', 'hh', 'sectors', 'charts', 'income'));
    }

    public function createMinor()
    {
        return view('citizens.create_minor', [
            'addresses'       => Address::where('is_active', true)->ordered()->get(),
            'approvalStatuses'=> ApprovalStatus::orderBy('id')->get(),
            'relations'       => Relation::orderBy('description')->get(),
        ]);
    }

    public function storeMinor(Request $request)
    {
        $rules = [
            'parent_id'       => 'required|exists:eb_citizen,id',
            'fname'           => 'required|max:250',
            'lname'           => 'required|max:250',
            'mname'           => 'nullable|max:250',
            'suffix'          => 'nullable|max:50',
            'gender'          => 'required|in:0,1',
            'bday'            => 'required|date|before:today',
            'bplace'          => 'required|max:250',
            'citizenship'     => 'required|max:250',
            'address'         => ['required', 'exists:eb_address,id', \App\Support\ZoneAccess::rule()],
            'relation_id'     => 'required|exists:eb_relation,id',
            'approval_status' => (auth()->user()->can('citizens.approve') ? 'required' : 'nullable') . '|exists:eb_approval_status,id',
            'is_pwd'          => 'required|in:0,1',
            'note'            => 'nullable|max:1000',
            'profile'         => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ];

        $messages = [
            'bday.before' => 'Birthday must be a past date.',
        ];

        $rules = \App\Support\CitizenFieldRules::apply($rules, 'minor') + \App\Support\CitizenCustomFields::rules('minor');
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), $rules, $messages, \App\Support\CitizenFieldRules::attributes() + \App\Support\CitizenCustomFields::attributes('minor'));

        if ($validator->fails()) {
            return response()->json([
                'ok'     => false,
                'errors' => $validator->errors()->toArray(),
            ], 422);
        }

        // Age check
        $age = \Carbon\Carbon::parse($request->bday)->age;
        if ($age >= 18) {
            return response()->json([
                'ok'     => false,
                'errors' => ['bday' => ['This person is 18 or older. Use the regular citizen registration form.']],
            ], 422);
        }

        // Parent must have a family
        $parent = Citizen::with('family.household')->findOrFail($request->parent_id);
        if (!$parent->familyId || !$parent->family) {
            return response()->json([
                'ok'      => false,
                'message' => 'The selected parent has no household or family assignment. Please assign the parent to a household first.',
            ], 422);
        }

        // Duplicate check across ALL records (archived, walk-ins, other zones).
        $dup = \App\Support\CitizenDuplicates::check($request->fname, $request->lname, $request->bday, null, $request->mname);
        if ($dup['block']) {
            return response()->json(['ok' => false, 'errors' => ['fname' => [$dup['block']]]], 422);
        }
        if ($dup['similar']->isNotEmpty() && !$request->boolean('confirm_duplicate')) {
            return response()->json([
                'ok'     => false,
                'errors' => ['confirm_duplicate' => ['This may be someone already recorded. Check the possible matches, then tick "This is a different person" to save.']],
            ], 422);
        }

        $qrcode = md5(\Illuminate\Support\Str::random(12) . date('Y-m-d H:i:s'));

        $profilePath = null;
        if ($request->hasFile('profile')) {
            $file     = $request->file('profile');
            $filename = $qrcode . '.' . $file->getClientOriginalExtension();
            $file->storeAs('public/citizen', $filename);
            $profilePath = 'public/citizen/' . $filename;
        }

        $household = $parent->family->household;

        $citizen = Citizen::create([
            'custom_fields'     => \App\Support\CitizenCustomFields::values($request, 'minor'),
            'fname'             => $request->fname,
            'mname'             => $request->mname,
            'lname'             => $request->lname,
            'suffix'            => $request->suffix,
            'gender'            => $request->gender,
            'civil_status'      => \App\Models\CivilStatus::where('description', 'like', '%single%')->value('id') ?? 1,
            'bday'              => $request->bday,
            'bplace'            => $request->bplace,
            'citizenship'       => $request->citizenship,
            'address'           => $household->addressId ?? $request->address,
            'no'                => $household->no,
            'street'            => $household->phaseStreet,
            'blk'               => $household->blk,
            'lot'               => $household->lot,
            'phase'             => null,
            'complete_address'  => $household->completeAdress,
            'year_stay'         => \Carbon\Carbon::parse($request->bday)->format('Y-m') . '-01',
            'stay_since_birth'  => true,                 // a minor has lived here since birth
            'owner_status'      => 0,
            'voters'            => 0,
            'pricinct_no'       => null,
            'is_soloparents'    => 0,
            'is_pwd'            => $request->is_pwd,
            'is_id_release'     => 0,
            'is_verify'         => 0,
            'approval_status'   => $this->approvalFor($request),
            'is_active'         => 1,
            'ic_fullname'       => $parent->fname . ' ' . $parent->lname,
            'ic_relationship'   => 'Parent',
            'ic_contact'        => $parent->contact,
            'note'              => $request->note,
            'profile'           => $profilePath,
            'qrcode'            => $qrcode,
            'date_created'      => now(),
            'date_last_updated' => now(),
        ]);

        $citizen->update([
            'familyId'          => $parent->familyId,
            'isHead'            => 0,
            'relationId'        => $request->relation_id,
            'date_last_updated' => now(),
        ]);

        ActivityLog::record(
            'created', 'citizen', $citizen->id,
            "{$citizen->lname}, {$citizen->fname} was registered as a minor under {$parent->lname}, {$parent->fname}",
            ['citizen_id' => \App\Models\Setting::instance()->formatCitizenId($citizen->id), 'parent_id' => $parent->id]
        );

        Household::syncCitizenOwnership($citizen->fresh());   // Owner Status follows the household

        return response()->json([
            'ok'       => true,
            'redirect' => route('citizens.show', $citizen->id),
            'message'  => 'Minor registered successfully and linked to parent\'s household.',
        ]);
    }

    public function parentSearch(Request $request)
    {
        $q = trim($request->get('q', ''));

        if (strlen($q) < 2) {
            return response()->json([]);
        }

        return response()->json(
            Citizen::with(['family.household.address', 'addressZone'])
                ->where('is_active', 1)
                ->searchName($q)
                ->orderBy('lname')->orderBy('fname')
                ->limit(12)
                ->get()
                ->map(function ($c) {
                    $family    = $c->family;
                    $household = $family?->household;
                    $hasFamily = $family && $household;

                    $address = '';
                    if ($household) {
                        $parts = [];
                        if ($household->blk)           $parts[] = Address::partText('blk', $household->blk);
                        if ($household->lot)           $parts[] = Address::partText('lot', $household->lot);
                        if ($household->phaseStreet)   $parts[] = Address::phaseText($household->phaseStreet);
                        if ($household->no)            $parts[] = $household->no;
                        if ($household->address)       $parts[] = $household->address->description ?? '';
                        $address = implode(', ', array_filter($parts));
                    }

                    return [
                        'id'         => $c->id,
                        'name'       => trim("{$c->lname}, {$c->fname}" . ($c->mname ? " {$c->mname}" : '')),
                        'age'        => $c->age,
                        'profile'    => $c->profile_url,
                        'zone'       => $c->addressZone?->description ?? '',
                        'has_family' => $hasFamily,
                        'family_id'  => $family?->id,
                        'address'    => $address,
                        'address_id' => $household?->addressId,
                        'hh_no'      => $household ? 'HH-' . str_pad($household->id, 5, '0', STR_PAD_LEFT) : null,
                        'blk'        => $household?->blk,
                        'lot'        => $household?->lot,
                        'phase_street' => $household?->phaseStreet,
                        'no'         => $household?->no,
                        'complete_address' => $household?->completeAdress,
                        'is_subd'    => $household?->address?->is_subd ?? 0,
                    ];
                })
        );
    }

    /**
     * Approval status to save. Only staff with citizens.approve choose it; for
     * everyone else a new record starts as Pending (1) and an edit keeps the
     * current status.
     */
    private function approvalFor(Request $request, ?Citizen $existing = null): int
    {
        if ($request->user()->can('citizens.approve')) {
            return (int) $request->approval_status;
        }
        return (int) ($existing?->approval_status ?? 1);
    }

    public function search(Request $request)
    {
        $q = trim($request->get('q', ''));

        if (strlen($q) < 2) {
            return response()->json([]);
        }

        return response()->json(
            $this->mapCitizens(
                Citizen::with(['activeHold', 'addressZone'])
                    ->where('is_active', 1)
                    ->searchName($q)
                    ->orderBy('lname')->orderBy('fname')
                    ->limit(10)
                    ->get($this->citizenPickerColumns())
            )
        );
    }

    /**
     * Most-recently-updated citizens, for pre-populating a picker before search.
     */
    public function recent(Request $request)
    {
        $limit = min((int) $request->get('limit', 5), 20);

        return response()->json(
            $this->mapCitizens(
                Citizen::with(['activeHold', 'addressZone'])
                    ->where('is_active', 1)
                    ->orderByDesc('date_last_updated')
                    ->orderByDesc('id')   // stable tie-break when timestamps are equal
                    ->limit($limit)
                    ->get($this->citizenPickerColumns())
            )
        );
    }

    protected function citizenPickerColumns(): array
    {
        // Address parts + zone id are needed for full_address (most records keep
        // their address only in these parts, not in complete_address).
        return ['id', 'fname', 'mname', 'lname', 'suffix', 'contact', 'complete_address', 'qrcode', 'profile', 'voters', 'is_pwd', 'is_soloparents', 'bday', 'date_last_updated',
                'address', 'blk', 'lot', 'phase', 'street', 'no'];
    }

    protected function mapCitizens($citizens)
    {
        return $citizens->map(fn($c) => [
            'id'      => $c->id,
            'name'    => $c->full_name,
            'contact' => $c->contact ?? '',
            'address' => $c->full_address,
            'qrcode'  => $c->qrcode ?? '',
            'profile' => $c->profile_url,
            'voter'   => (bool) $c->voters,
            'pwd'     => (bool) $c->is_pwd,
            'solo'    => (bool) $c->is_soloparents,
            'senior'  => $c->age !== null && $c->age >= 60,
            // Reason text when on hold (blocks document issuance), else null.
            'hold'    => $c->activeHold?->reason,
        ]);
    }
}
