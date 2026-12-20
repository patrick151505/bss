@extends('layouts.vertical', ['title' => 'Citizen Profile', 'sub_title' => 'Citizen Management', 'mode' => $mode ?? '', 'demo' => $demo ?? ''])

@section('content')

@php
    $setting   = \App\Models\Setting::instance();
    $idFormat  = $setting->formatCitizenId($citizen->id);
    $age       = $citizen->bday ? $citizen->bday->age : null;
    $isSenior  = $age >= 60;

    // House / street / zone, then barangay, municipality and province (Settings).
    $zone = $citizen->addressZone;
    $fullAddress = collect([$citizen->full_address, $setting->locality()])->filter()->implode(', ');

    $approvalColor = match($citizen->approval_status) {
        1 => 'bg-success/15 text-success',
        2 => 'bg-warning/15 text-warning',
        3 => 'bg-danger/15 text-danger',
        default => 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-300',
    };
@endphp

@if(session('success'))
<div class="mb-4 p-4 rounded-lg bg-success/10 border border-success/30 flex items-center gap-3">
    <i class="mgc_check_circle_line text-success text-xl"></i>
    <p class="text-sm font-medium text-success">{{ session('success') }}</p>
</div>
@endif

@if(session('error'))
<div class="mb-4 p-4 rounded-lg bg-danger/10 border border-danger/30 flex items-center gap-3">
    <i class="mgc_alert_line text-danger text-xl"></i>
    <p class="text-sm font-medium text-danger">{{ session('error') }}</p>
</div>
@endif

@error('reason')
<div class="mb-4 p-4 rounded-lg bg-danger/10 border border-danger/30 flex items-center gap-3">
    <i class="mgc_alert_line text-danger text-xl"></i>
    <p class="text-sm font-medium text-danger">{{ $message }}</p>
</div>
@enderror

{{-- Hold banner — while on hold the citizen cannot be issued documents --}}
@if($hold = $citizen->activeHold)
<div class="mb-4 p-4 rounded-lg bg-danger/10 border border-danger/40 flex flex-wrap items-start gap-3">
    <i class="mgc_lock_line text-danger text-2xl mt-0.5 shrink-0"></i>
    <div class="flex-1 min-w-0">
        <p class="text-sm font-bold text-danger">On Hold — cannot be issued documents</p>
        <p class="text-sm text-gray-800 dark:text-gray-200 mt-1 whitespace-pre-line">{{ $hold->reason }}</p>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
            Placed by {{ $hold->placedBy->name ?? 'Unknown' }} · {{ $hold->placed_at->format('M d, Y g:i A') }}
        </p>
    </div>
    @can('citizens.hold')
    <button type="button" data-fc-type="modal" data-fc-target="lift-hold-modal"
        class="btn btn-sm bg-success/25 text-success hover:bg-success hover:text-white shrink-0">
        <i class="mgc_unlock_line me-1"></i> Lift Hold
    </button>
    @endcan
</div>
@endif

<div class="grid grid-cols-12 gap-6">

    {{-- ── Left Column ── --}}
    <div class="col-span-12 lg:col-span-8 flex flex-col gap-6">

        {{-- Personal Information --}}
        <div class="card">
            <div class="card-header">
                <div class="flex justify-between items-center">
                    <h5 class="card-title"><i class="mgc_user_3_line me-2 text-primary"></i>Personal Information</h5>
                </div>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4">

                    <div>
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">First Name</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $citizen->fname }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">Middle Name</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $citizen->mname ?: '—' }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">Last Name</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $citizen->lname }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">Suffix</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $citizen->suffix ?: '—' }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">Gender</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">
                            @if($citizen->gender == 1)
                                <span class="inline-flex items-center gap-1 text-blue-600"><i class="mgc_male_line"></i> Male</span>
                            @else
                                <span class="inline-flex items-center gap-1 text-pink-500"><i class="mgc_female_line"></i> Female</span>
                            @endif
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">Civil Status</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $citizen->civilStatus->description ?? '—' }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">Birthday</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">
                            {{ $citizen->bday ? $citizen->bday->format('F j, Y') : '—' }}
                            @if($age !== null)
                                <span class="text-gray-400 text-xs">({{ $age }} yrs old)</span>
                            @endif
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">Place of Birth</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $citizen->bplace ?: '—' }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">Citizenship</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $citizen->citizenship ?: '—' }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">Occupation</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $citizen->occupation ?: '—' }}</p>
                    </div>

                </div>
            </div>
        </div>

        {{-- Address & Residency --}}
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="mgc_home_3_line me-2 text-primary"></i>Address & Residency</h5>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4">

                    <div class="md:col-span-2">
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">Complete Address</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $fullAddress ?: '—' }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">Zone / Area</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $citizen->addressZone->description ?? '—' }}</p>
                    </div>

                    @if($zone && $zone->is_subd == 1)
                    <div>
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">Blk / Lot / Phase</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">
                            {{ \App\Models\Address::partText('blk', $citizen->blk) }}
                            {{ \App\Models\Address::partText('lot', $citizen->lot) }}
                            {{ \App\Models\Address::phaseText($citizen->phase, 'Phase') }}
                        </p>
                    </div>
                    @else
                    <div>
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">House No. / Street</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">
                            {{ trim(($citizen->no ?? '') . ' ' . ($citizen->street ?? '')) ?: '—' }}
                        </p>
                    </div>
                    @endif

                    <div>
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">Year / Month of Stay</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">
                            {{ $citizen->year_stay ? $citizen->year_stay->format('F Y') : '—' }}
                            @if($citizen->stay_since_birth)<span class="text-gray-400 text-xs">(since birth)</span>@endif
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">Owner Status</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">
                            {{ $citizen->owner_status ? 'Owner' : 'Renter / Others' }}
                        </p>
                    </div>

                    @if(!$citizen->owner_status)
                    <div>
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">House Owner</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $citizen->house_owner_name ?: '—' }}</p>
                    </div>
                    @endif

                </div>
            </div>
        </div>

        {{-- Contact Information --}}
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="mgc_phone_line me-2 text-primary"></i>Contact Information</h5>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4">

                    <div>
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">Contact No.</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">
                            @if($citizen->contact)
                                <i class="mgc_phone_line me-1 text-gray-400"></i>{{ $citizen->contact }}
                            @else
                                —
                            @endif
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">Email Address</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">
                            @if($citizen->email)
                                <i class="mgc_mail_line me-1 text-gray-400"></i>{{ $citizen->email }}
                            @else
                                —
                            @endif
                        </p>
                    </div>

                </div>
            </div>
        </div>

        {{-- In Case of Emergency --}}
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="mgc_alert_line me-2 text-danger"></i>In Case of Emergency</h5>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4">

                    <div>
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">Full Name</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $citizen->ic_fullname ?: '—' }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">Relationship</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $citizen->ic_relationship ?: '—' }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">Contact No.</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $citizen->ic_contact ?: '—' }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">Email</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $citizen->ic_email ?: '—' }}</p>
                    </div>

                    <div class="md:col-span-2">
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">Address</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $citizen->ic_address ?: '—' }}</p>
                    </div>

                </div>
            </div>
        </div>

        {{-- Additional Information (Settings → Citizen Fields → Additional fields) --}}
        @php $customInfo = \App\Support\CitizenCustomFields::forDisplay($citizen); @endphp
        @if($customInfo)
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="mgc_list_check_line me-2 text-primary"></i>Additional Information</h5>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4">
                    @foreach($customInfo as $label => $value)
                    <div>
                        <p class="text-xs text-gray-400 uppercase font-medium mb-0.5">{{ $label }}</p>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200 whitespace-pre-line">{{ $value !== '' ? $value : '—' }}</p>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

        {{-- Tags --}}
        <div class="card">
            <div class="card-header flex items-center justify-between">
                <h5 class="card-title"><i class="mgc_tag_line me-2 text-primary"></i>Tags</h5>
                @can('citizens.tag')
                <button onclick="openTagModal()" class="btn btn-sm bg-primary/10 text-primary flex items-center gap-1.5">
                    <i class="mgc_edit_line"></i> Manage Tags
                </button>
                @endcan
            </div>
            <div class="p-5">
                {{-- Filled by renderCitizenTags(): each tag with its end date, ended ones with Renew / Remove --}}
                <div id="citizen-tags" class="flex flex-wrap gap-2 min-h-[32px]">
                    @forelse($citizen->allTags as $tag)
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold text-white"
                          style="background:{{ $tag->color }}">{{ $tag->name }}</span>
                    @empty
                    <span class="text-sm text-gray-400" id="no-tags-msg">No tags assigned yet.</span>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Tag assign modal --}}
        <div id="tag-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 backdrop-blur-sm p-4">
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl w-full max-w-md">
                <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 dark:border-gray-700">
                    <h6 class="font-semibold text-gray-800 dark:text-gray-100 flex items-center gap-2">
                        <i class="mgc_tag_line text-primary"></i> Assign Tags
                    </h6>
                    <button onclick="closeTagModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <i class="mgc_close_line text-xl"></i>
                    </button>
                </div>
                <div class="p-5 flex flex-col gap-4">
                    <div class="relative">
                        <input type="text" id="tag-search" placeholder="Search tags…"
                               oninput="filterTags()"
                               class="form-input ps-9 w-full">
                        <i class="mgc_search_line absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    </div>
                    <div id="tag-checklist" class="flex flex-col gap-1 max-h-64 overflow-y-auto">
                        <p class="text-sm text-gray-400 text-center py-4">Loading…</p>
                    </div>
                    <div class="flex items-center justify-between pt-2 border-t border-gray-100 dark:border-gray-700">
                        <a href="{{ route('tags.index') }}" target="_blank"
                           class="text-xs text-primary hover:underline flex items-center gap-1">
                            <i class="mgc_external_link_line"></i> Manage tags
                        </a>
                        <div class="flex gap-2">
                            <button onclick="closeTagModal()" class="btn btn-sm border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300">
                                Cancel
                            </button>
                            <button onclick="saveTags()" class="btn btn-sm bg-primary text-white">
                                <i class="mgc_save_line mr-1"></i> Save
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Pets --}}
        @can('pets.view')
        @php $citizenPets = $citizen->pets()->with('category')->orderByRaw("status = 'active' DESC")->orderBy('name')->get(); @endphp
        <div class="card">
            <div class="card-header flex items-center justify-between">
                <h5 class="card-title"><i class="mgc_bone_line me-2 text-primary"></i>Pets
                    @if($citizenPets->isNotEmpty())<span class="text-xs text-gray-400 font-normal ms-1">{{ $citizenPets->count() }}</span>@endif
                </h5>
                @can('pets.create')
                <a href="{{ route('pets.create', ['citizen' => $citizen->id]) }}" class="btn btn-sm bg-primary/10 text-primary flex items-center gap-1.5">
                    <i class="mgc_add_line"></i> Add pet
                </a>
                @endcan
            </div>
            <div class="p-5">
                @if($citizenPets->isEmpty())
                <p class="text-sm text-gray-400">No pets recorded.</p>
                @else
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                    @foreach($citizenPets as $p)
                    @php $pv = $p->vaccineCurrent(); @endphp
                    <a href="{{ route('pets.show', $p) }}" class="group rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden hover:border-primary/40 hover:shadow-sm transition">
                        <div class="relative bg-gray-100 dark:bg-gray-700" style="aspect-ratio:1/1">
                            @if($p->photo_url)
                            <img src="{{ $p->photo_url }}" alt="{{ $p->name }}" loading="lazy" class="absolute inset-0 w-full h-full object-cover {{ $p->status === 'deceased' ? 'grayscale' : '' }}">
                            @else
                            <div class="absolute inset-0 flex items-center justify-center text-gray-300 dark:text-gray-500"><i class="{{ \App\Models\PetCategory::iconFor($p->category?->name) }} text-4xl"></i></div>
                            @endif
                        </div>
                        <div class="p-2">
                            <p class="text-sm font-medium text-gray-800 dark:text-gray-100 truncate group-hover:text-primary">{{ $p->name }}</p>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400 truncate">
                                {{ $p->category?->name ?? 'Pet' }}@if($p->status !== 'active') · {{ \App\Models\Pet::STATUSES[$p->status][0] ?? '' }}@endif
                            </p>
                            @if($p->status === 'active')
                            <p class="text-[11px] {{ $pv === true ? 'text-success' : ($pv === false ? 'text-danger' : 'text-gray-400') }}">
                                {{ $pv === true ? 'Anti-rabies OK' : ($pv === false ? 'Anti-rabies due' : 'No anti-rabies record') }}
                            </p>
                            @endif
                        </div>
                    </a>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
        @endcan

        {{-- Notes --}}
        @if($citizen->note)
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="mgc_document_line me-2 text-primary"></i>Notes</h5>
            </div>
            <div class="p-6">
                <p class="text-sm text-gray-700 dark:text-gray-300 whitespace-pre-line">{{ $citizen->note }}</p>
            </div>
        </div>
        @endif

        {{-- ── Citizen History / Profiling ── --}}
        @php
            $blotterInvolvement = \App\Models\BlotterParty::with('blotter')
                ->where('citizen_id', $citizen->id)
                ->orderByDesc('created_at')
                ->get();

            $profileTabs = [
                ['id' => 'tab-events',    'label' => 'Events',    'icon' => 'mgc_calendar_line',    'count' => $eventAttendances->count(),   'color' => 'primary'],
                ['id' => 'tab-wins',      'label' => 'Raffle',    'icon' => 'mgc_gift_line',         'count' => $eventWins->count(),          'color' => 'warning'],
                ['id' => 'tab-inventory', 'label' => 'Releases',  'icon' => 'mgc_box_line',          'count' => $inventoryReleases->count(),  'color' => 'success'],
                ['id' => 'tab-docs',      'label' => 'Documents', 'icon' => 'mgc_file_line',         'count' => $documentRequests->count(),   'color' => 'info'],
                ['id' => 'tab-blotters',  'label' => 'Blotters',  'icon' => 'mgc_shield_line',       'count' => $blotterInvolvement->count(), 'color' => 'danger'],
            ];

            // Health check-ups: only for users who may see health records.
            $healthCheckups = auth()->user()->can('health.view')
                ? \App\Models\HealthCheckup::with('medicines')->where('citizen_id', $citizen->id)->orderByDesc('checked_at')->get()
                : null;
            if ($healthCheckups !== null) {
                $profileTabs[] = ['id' => 'tab-health', 'label' => 'Health', 'icon' => 'mgc_heartbeat_line', 'count' => $healthCheckups->count(), 'color' => 'success'];
            }
            // Education Assistance: only for users who may see it.
            $eduApps = auth()->user()->can('education.view')
                ? \App\Models\EduApplication::with(['program', 'releases'])->where('citizen_id', $citizen->id)->latest()->get()
                : null;
            if ($eduApps !== null) {
                $profileTabs[] = ['id' => 'tab-education', 'label' => 'Education', 'icon' => 'mgc_school_line', 'count' => $eduApps->count(), 'color' => 'info'];
            }
            // Attendance (Time In / Time Out at the kiosk): only for users who may see it.
            $attLogs = auth()->user()->can('attendance.view')
                ? \App\Models\AttendanceLog::with(['attendance:id,name', 'editor:id,name'])->where('citizen_id', $citizen->id)->orderByDesc('time_in')->limit(100)->get()
                : null;
            if ($attLogs !== null) {
                $attMonthMin = (int) \App\Models\AttendanceLog::where('citizen_id', $citizen->id)->where('status', \App\Models\AttendanceLog::CLOSED)
                    ->whereBetween('time_in', [now()->startOfMonth(), now()->endOfMonth()])->sum('minutes');
                $profileTabs[] = ['id' => 'tab-attendance', 'label' => 'Attendance', 'icon' => 'mgc_time_line', 'count' => $attLogs->count(), 'color' => 'primary'];
            }
            // Ayuda given to this citizen, or to their family / household.
            $ayudaRows = auth()->user()->can('ayuda.view')
                ? \App\Models\AyudaRecipient::with(['ayuda.items', 'citizen', 'claimedBy'])->concerning($citizen)->latest()->get()
                : null;
            if ($ayudaRows !== null) {
                $profileTabs[] = ['id' => 'tab-ayuda', 'label' => 'Ayuda', 'icon' => 'mgc_gift_line', 'count' => $ayudaRows->count(), 'color' => 'warning'];
            }
            // Activity log: only for users who may see the Activity Logs.
            if ($activity !== null) {
                $profileTabs[] = ['id' => 'tab-activity', 'label' => 'Activity', 'icon' => 'mgc_history_line', 'count' => $activity->count(), 'color' => 'primary'];
            }
        @endphp

        <div class="card">
            {{-- Tab header --}}
            <div class="border-b border-gray-200 dark:border-gray-700 px-5 pt-4">
                <div class="flex items-center gap-1 mb-0 overflow-x-auto">
                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-200 me-3 shrink-0">History</p>
                    @foreach($profileTabs as $tab)
                    <button type="button"
                        data-profile-tab="{{ $tab['id'] }}"
                        class="profile-tab-btn shrink-0 flex items-center gap-1.5 px-3 py-2 text-xs font-medium border-b-2 transition-colors
                            {{ $loop->first ? 'border-primary text-primary' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300' }}">
                        <i class="{{ $tab['icon'] }}"></i>
                        {{ $tab['label'] }}
                        @if($tab['count'] > 0)
                            <span class="inline-flex items-center justify-center min-w-[18px] h-[18px] px-1 rounded-full text-[10px] font-bold
                                bg-{{ $tab['color'] }}/15 text-{{ $tab['color'] }}">{{ $tab['count'] }}</span>
                        @endif
                    </button>
                    @endforeach
                </div>
            </div>

            {{-- ── Tab: Events Attended ── --}}
            <div id="tab-events" class="profile-tab-panel">
                @if($eventAttendances->isEmpty())
                    <div class="flex flex-col items-center gap-2 py-12 text-gray-400">
                        <i class="mgc_calendar_line text-4xl"></i>
                        <p class="text-sm">No event attendance on record.</p>
                    </div>
                @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Event</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Date</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Check-in</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Method</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($eventAttendances as $ea)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                <td class="px-4 py-3 font-medium text-gray-800 dark:text-gray-100">
                                    {{ $ea->event?->title ?? '—' }}
                                    @if($ea->event?->category)
                                        <span class="block text-[10px] text-gray-400">{{ ucfirst($ea->event->category) }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-500 whitespace-nowrap">
                                    {{ $ea->event?->event_date?->format('M d, Y') ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-gray-500 whitespace-nowrap">
                                    {{ $ea->time_in?->format('h:i A') ?? '—' }}
                                </td>
                                <td class="px-4 py-3">
                                    @php $method = $ea->method ?? 'manual'; @endphp
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium
                                        {{ $method === 'qr' ? 'bg-primary/10 text-primary' : ($method === 'kiosk' ? 'bg-info/10 text-info' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300') }}">
                                        <i class="{{ $method === 'qr' ? 'mgc_qrcode_line' : ($method === 'kiosk' ? 'mgc_computer_line' : 'mgc_edit_line') }}"></i>
                                        {{ strtoupper($method) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @if($ea->event)
                                    <a href="{{ route('events.show', $ea->event) }}"
                                       class="p-1.5 rounded text-gray-400 hover:text-primary hover:bg-primary/10 transition-colors inline-flex">
                                        <i class="mgc_eye_line text-sm"></i>
                                    </a>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>

            {{-- ── Tab: Raffle Wins ── --}}
            <div id="tab-wins" class="profile-tab-panel hidden">
                @if($eventWins->isEmpty())
                    <div class="flex flex-col items-center gap-2 py-12 text-gray-400">
                        <i class="mgc_gift_line text-4xl"></i>
                        <p class="text-sm">No raffle wins on record.</p>
                    </div>
                @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Event</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Round</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Prize</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Drawn At</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($eventWins as $win)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                <td class="px-4 py-3 font-medium text-gray-800 dark:text-gray-100">
                                    {{ $win->event?->title ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-gray-500">
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-warning/10 text-warning text-xs font-bold">
                                        {{ $win->round }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-medium text-gray-700 dark:text-gray-200">
                                    {{ $win->prize_label ?: '—' }}
                                </td>
                                <td class="px-4 py-3 text-gray-500 whitespace-nowrap">
                                    {{ $win->drawn_at?->format('M d, Y h:i A') ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @if($win->event)
                                    <a href="{{ route('events.show', $win->event) }}"
                                       class="p-1.5 rounded text-gray-400 hover:text-primary hover:bg-primary/10 transition-colors inline-flex">
                                        <i class="mgc_eye_line text-sm"></i>
                                    </a>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>

            {{-- ── Tab: Inventory Releases ── --}}
            <div id="tab-inventory" class="profile-tab-panel hidden">
                @if($inventoryReleases->isEmpty())
                    <div class="flex flex-col items-center gap-2 py-12 text-gray-400">
                        <i class="mgc_box_line text-4xl"></i>
                        <p class="text-sm">No inventory releases on record.</p>
                    </div>
                @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Purpose</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Items</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Released</th>
                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Status</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($inventoryReleases as $release)
                            @php
                                $releaseStatusColor = match($release->status) {
                                    'released' => 'bg-success/10 text-success',
                                    'approved' => 'bg-info/10 text-info',
                                    'rejected' => 'bg-danger/10 text-danger',
                                    default    => 'bg-warning/10 text-warning',
                                };
                            @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-200">
                                    {{ $release->purpose ?: '—' }}
                                </td>
                                <td class="px-4 py-3">
                                    @foreach($release->items->take(3) as $ri)
                                        <span class="inline-block text-[10px] bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 rounded px-1.5 py-0.5 me-0.5 mb-0.5">
                                            {{ $ri->item?->name ?? '?' }} ×{{ $ri->quantity }}
                                        </span>
                                    @endforeach
                                    @if($release->items->count() > 3)
                                        <span class="text-[10px] text-gray-400">+{{ $release->items->count() - 3 }} more</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-500 whitespace-nowrap">
                                    {{ $release->released_at?->format('M d, Y') ?? ($release->created_at?->format('M d, Y') ?? '—') }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $releaseStatusColor }}">
                                        {{ ucfirst($release->status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('inventory.releases.show', $release) }}"
                                       class="p-1.5 rounded text-gray-400 hover:text-primary hover:bg-primary/10 transition-colors inline-flex">
                                        <i class="mgc_eye_line text-sm"></i>
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>

            {{-- ── Tab: Document Requests ── --}}
            <div id="tab-docs" class="profile-tab-panel hidden">
                @if($documentRequests->isEmpty())
                    <div class="flex flex-col items-center gap-2 py-12 text-gray-400">
                        <i class="mgc_file_line text-4xl"></i>
                        <p class="text-sm">No document requests on record.</p>
                    </div>
                @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Document</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Requested</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Released</th>
                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Fee</th>
                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Status</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($documentRequests as $dr)
                            @php
                                $drStatusColor = match($dr->status) {
                                    'released' => 'bg-success/10 text-success',
                                    'approved' => 'bg-info/10 text-info',
                                    'rejected' => 'bg-danger/10 text-danger',
                                    default    => 'bg-warning/10 text-warning',
                                };
                            @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                <td class="px-4 py-3 font-medium text-gray-800 dark:text-gray-100">
                                    {{ $dr->documentType?->name ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-gray-500 whitespace-nowrap">
                                    {{ $dr->created_at?->format('M d, Y') ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-gray-500 whitespace-nowrap">
                                    {{ $dr->released_at?->format('M d, Y') ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if($dr->fee > 0)
                                        <span class="{{ $dr->fee_paid ? 'text-success' : 'text-warning' }} text-xs font-semibold">
                                            ₱{{ number_format($dr->fee, 2) }}
                                            @if($dr->fee_paid) <i class="mgc_check_line text-[10px]"></i> @endif
                                        </span>
                                    @else
                                        <span class="text-xs text-gray-400">Free</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $drStatusColor }}">
                                        {{ ucfirst($dr->status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('documents.requests.show', $dr) }}"
                                       class="p-1.5 rounded text-gray-400 hover:text-primary hover:bg-primary/10 transition-colors inline-flex">
                                        <i class="mgc_eye_line text-sm"></i>
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>

            {{-- ── Tab: Blotter Involvement ── --}}
            <div id="tab-blotters" class="profile-tab-panel hidden">
                @if($blotterInvolvement->isEmpty())
                    <div class="flex flex-col items-center gap-2 py-12 text-gray-400">
                        <i class="mgc_shield_line text-4xl"></i>
                        <p class="text-sm">No blotter records on file.</p>
                    </div>
                @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Blotter No.</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Role</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Nature / Type</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Date Filed</th>
                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Status</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($blotterInvolvement as $bp)
                            @if($bp->blotter)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                <td class="px-4 py-3 font-mono font-semibold text-gray-800 dark:text-gray-100">
                                    {{ $bp->blotter->blotter_no }}
                                </td>
                                <td class="px-4 py-3">
                                    @if($bp->role === 'complainant')
                                    <span class="inline-flex items-center gap-1 py-0.5 px-2 rounded-full text-[10px] font-medium bg-success/10 text-success">
                                        <span class="w-1.5 h-1.5 rounded-full bg-success inline-block"></span> Complainant
                                    </span>
                                    @else
                                    <span class="inline-flex items-center gap-1 py-0.5 px-2 rounded-full text-[10px] font-medium bg-danger/10 text-danger">
                                        <span class="w-1.5 h-1.5 rounded-full bg-danger inline-block"></span> Respondent
                                    </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $bp->blotter->typeLabel() }}</td>
                                <td class="px-4 py-3 text-gray-500 whitespace-nowrap">{{ $bp->blotter->filed_date->format('M d, Y') }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-medium {{ $bp->blotter->statusColor() }}">
                                        {{ $bp->blotter->statusLabel() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('blotters.show', $bp->blotter) }}"
                                       class="p-1.5 rounded text-gray-400 hover:text-primary hover:bg-primary/10 transition-colors inline-flex">
                                        <i class="mgc_eye_line text-sm"></i>
                                    </a>
                                </td>
                            </tr>
                            @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>

            {{-- ── Tab: Health check-ups ── --}}
            @if($healthCheckups !== null)
            <div id="tab-health" class="profile-tab-panel hidden">
                @can('health.create')
                <div class="flex justify-end px-4 pt-4">
                    <a href="{{ route('health.create', ['citizen' => $citizen->id]) }}" class="btn btn-sm bg-success/25 text-success hover:bg-success hover:text-white">
                        <i class="mgc_add_line me-1"></i>New check-up
                    </a>
                </div>
                @endcan
                @if($healthCheckups->isEmpty())
                    <div class="flex flex-col items-center gap-2 py-12 text-gray-400">
                        <i class="mgc_heartbeat_line text-4xl"></i>
                        <p class="text-sm">No check-ups on record.</p>
                    </div>
                @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Date</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">BP</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Weight</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Complaint</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Medicines</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($healthCheckups as $hc)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300 whitespace-nowrap">{{ $hc->checked_at->format('M d, Y') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if($hc->bloodPressure())
                                    @php $f = $hc->bpFlag(); @endphp
                                    <span class="font-medium {{ $f[1] === 'danger' ? 'text-danger' : ($f[1] === 'warning' ? 'text-warning' : 'text-gray-800 dark:text-gray-100') }}">{{ $hc->bloodPressure() }}</span>
                                    @else<span class="text-gray-400">—</span>@endif
                                </td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300 whitespace-nowrap">{{ $hc->weight_kg ? $hc->weight_kg . ' kg' : '—' }}</td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300 max-w-[220px] truncate" title="{{ $hc->complaint }}">{{ $hc->complaint ?: '—' }}</td>
                                <td class="px-4 py-3 text-gray-500 dark:text-gray-400 text-xs">{{ $hc->medicines->map(fn($m) => $m->quantity . '× ' . $m->name)->implode(', ') ?: '—' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('health.show', $hc) }}" class="p-1.5 rounded text-gray-400 hover:text-primary hover:bg-primary/10 transition-colors inline-flex">
                                        <i class="mgc_eye_line text-sm"></i>
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
            @endif

            {{-- ── Tab: Ayuda ── --}}
            @if($ayudaRows !== null)
            <div id="tab-ayuda" class="profile-tab-panel hidden">
                @if($ayudaRows->isEmpty())
                    <div class="flex flex-col items-center gap-2 py-12 text-gray-400">
                        <i class="mgc_gift_line text-4xl"></i>
                        <p class="text-sm">No ayuda on record.</p>
                    </div>
                @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Ayuda</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Given</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">For</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Claimed</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($ayudaRows as $ar)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                <td class="px-4 py-3">
                                    <a href="{{ route('ayuda.show', $ar->ayuda_id) }}" class="text-gray-800 dark:text-gray-100 hover:text-primary">{{ $ar->ayuda?->name }}</a>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $ar->ayuda?->distribution_date?->format('M d, Y') }}</p>
                                </td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $ar->ayuda?->givenLabel() }}</td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300 text-xs">
                                    {{ $ar->household_id ? 'Household ' . $ar->unitCode() : ($ar->family_id ? 'Family ' . $ar->unitCode() : 'Self') }}
                                    @if(($ar->household_id || $ar->family_id) && $ar->citizen_id !== $citizen->id)<span class="block text-gray-500">Head: {{ $ar->receiverName() }}</span>@endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($ar->claimed_at)
                                    @include('partials.dot-pill', ['label' => 'Claimed', 'tone' => 'green'])
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $ar->claimed_at->format('M d, Y') }}{{ $ar->claimedBy ? ' by ' . $ar->claimedBy->full_name : '' }}</p>
                                    @else
                                    @include('partials.dot-pill', ['label' => 'Not yet', 'tone' => 'yellow'])
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
            @endif

            {{-- ── Tab: Education Assistance ── --}}
            @if($eduApps !== null)
            <div id="tab-education" class="profile-tab-panel hidden">
                @can('education.create')
                <div class="flex justify-end px-4 pt-4">
                    <a href="{{ route('education.applications.create', ['citizen' => $citizen->id]) }}" class="btn btn-sm bg-info/25 text-info hover:bg-info hover:text-white">
                        <i class="mgc_add_line me-1"></i>Add to a program
                    </a>
                </div>
                @endcan
                @if($eduApps->isEmpty())
                    <div class="flex flex-col items-center gap-2 py-12 text-gray-400">
                        <i class="mgc_school_line text-4xl"></i>
                        <p class="text-sm">No educational assistance on record.</p>
                    </div>
                @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Program</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">School</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Status</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Released</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($eduApps as $ea)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                <td class="px-4 py-3">
                                    <p class="text-gray-800 dark:text-gray-100">{{ $ea->program?->name }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $ea->program?->period() }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="text-gray-700 dark:text-gray-300">{{ $ea->school_name }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $ea->levelLabel(true) }}{{ $ea->year_level ? ' · ' . $ea->year_level : '' }} · {{ $ea->locationLabel() }}</p>
                                </td>
                                <td class="px-4 py-3">@include('partials.dot-pill', ['label' => $ea->statusLabel(), 'tone' => $ea->statusTone()])</td>
                                <td class="px-4 py-3 text-right text-gray-800 dark:text-gray-100 whitespace-nowrap">{{ $ea->releases->isNotEmpty() ? '₱' . number_format($ea->releases->sum('amount'), 2) : '—' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('education.applications.show', $ea) }}" class="p-1.5 rounded text-gray-400 hover:text-primary hover:bg-primary/10 transition-colors inline-flex">
                                        <i class="mgc_eye_line text-sm"></i>
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
            @endif

            {{-- ── Tab: Attendance (Time In / Time Out at the kiosk) ── --}}
            @if($attLogs !== null)
            <div id="tab-attendance" class="profile-tab-panel hidden">
                @if($attLogs->isEmpty())
                    <div class="flex flex-col items-center gap-2 py-12 text-gray-400">
                        <i class="mgc_time_line text-4xl"></i>
                        <p class="text-sm">No Time In / Time Out on record.</p>
                    </div>
                @else
                <div class="flex justify-between items-center gap-3 px-4 pt-4 flex-wrap">
                    <p class="text-sm text-gray-600 dark:text-gray-300">This month: <b class="text-gray-800 dark:text-gray-100">{{ \App\Models\AttendanceLog::formatMinutes($attMonthMin) }}</b></p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Date</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Attendance</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Time In</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Time Out</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Hours</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($attLogs as $al)
                            @php [$alLabel, $alPill, $alDot] = $al->status_info; @endphp
                            <tr class="{{ $al->status === 'void' ? 'opacity-60' : '' }}">
                                <td class="px-4 py-3 whitespace-nowrap text-gray-800 dark:text-gray-100">{{ $al->time_in->format('M d, Y') }}</td>
                                <td class="px-4 py-3"><a href="{{ route('attendance.show', ['attendance' => $al->attendance_id, 'search' => $citizen->fname . ' ' . $citizen->lname, 'period' => 'whole']) }}" class="text-gray-700 dark:text-gray-300 hover:text-primary">{{ $al->attendance?->name }}</a></td>
                                <td class="px-4 py-3 whitespace-nowrap text-gray-800 dark:text-gray-100">{{ $al->time_in->format('g:i A') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-gray-800 dark:text-gray-100">{{ $al->time_out ? ($al->time_out->isSameDay($al->time_in) ? $al->time_out->format('g:i A') : $al->time_out->format('M d, g:i A')) : '—' }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap text-gray-800 dark:text-gray-100">{{ $al->status === 'closed' ? $al->hours_text : '—' }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-full text-xs font-medium whitespace-nowrap {{ $alPill }}"><span class="w-1.5 h-1.5 inline-block {{ $alDot }} rounded-full"></span>{{ $alLabel }}</span>
                                    @if($al->isEdited())<span class="text-xs text-warning ms-1 cursor-help" title="Edited by {{ $al->editor?->name ?? '—' }}: {{ $al->edit_reason }}"><i class="mgc_edit_line"></i></span>@endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
            @endif

            {{-- ── Tab: Activity log (everything recorded about this citizen) ── --}}
            @if($activity !== null)
            @php
                $actColors = [
                    'created' => 'bg-success/15 text-success', 'registered' => 'bg-success/15 text-success',
                    'updated' => 'bg-info/15 text-info', 'income_updated' => 'bg-info/15 text-info',
                    'deleted' => 'bg-danger/15 text-danger', 'archived' => 'bg-danger/15 text-danger', 'voided' => 'bg-danger/15 text-danger',
                    'restored' => 'bg-primary/15 text-primary', 'released' => 'bg-primary/15 text-primary', 'approved' => 'bg-success/15 text-success',
                    'hold' => 'bg-warning/15 text-warning', 'hold_placed' => 'bg-warning/15 text-warning', 'hold_lifted' => 'bg-success/15 text-success',
                ];
                $areaOf = function ($log) {
                    if (!empty($log->properties['attendance_log_id'])) {
                        return ['Attendance', 'mgc_time_line', auth()->user()->can('attendance.view') ? route('attendance.index') : null];
                    }
                    return match (strtolower($log->subject_type)) {
                        'citizen'          => ['Profile', 'mgc_user_3_line', null],
                        'citizen_id'       => ['Barangay ID', 'mgc_idcard_line', null],
                        'document_request' => ['Document', 'mgc_file_line', \Illuminate\Support\Facades\Route::has('documents.requests.show') ? route('documents.requests.show', $log->subject_id) : null],
                        'healthcheckup'    => ['Health', 'mgc_heartbeat_line', route('health.show', $log->subject_id)],
                        'edu_application'  => ['Education', 'mgc_school_line', route('education.applications.show', $log->subject_id)],
                        'blotter'          => ['Blotter', 'mgc_shield_line', route('blotters.show', $log->subject_id)],
                        default            => [\Illuminate\Support\Str::headline($log->subject_type), 'mgc_history_line', null],
                    };
                };
                $fieldName = fn($k) => \App\Support\CitizenChanges::label($k);
                $val = fn($v) => is_array($v) ? implode(', ', array_map(fn($x) => is_scalar($x) ? $x : json_encode($x), $v)) : (string) ($v ?? '—');
                $activityByDay = $activity->groupBy(fn($l) => $l->created_at->format('Y-m-d'));
            @endphp
            <div id="tab-activity" class="profile-tab-panel hidden">
                @if($activity->isEmpty())
                    <div class="flex flex-col items-center gap-2 py-12 text-gray-400">
                        <i class="mgc_history_line text-4xl"></i>
                        <p class="text-sm">No activity recorded for this citizen yet.</p>
                    </div>
                @else
                <div class="p-4 space-y-5">
                    @foreach($activityByDay as $dayKey => $logs)
                    @php $d = \Carbon\Carbon::parse($dayKey); @endphp
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-400 mb-2">
                            {{ $d->isToday() ? 'Today' : ($d->isYesterday() ? 'Yesterday' : $d->format('l, M d, Y')) }}
                        </p>
                        <ol class="relative border-s border-gray-200 dark:border-gray-700 ms-2 space-y-3">
                            @foreach($logs as $log)
                            @php
                                [$area, $icon, $link] = $areaOf($log);
                                $props   = is_array($log->properties) ? $log->properties : [];
                                $changed = isset($props['changed']) && is_array($props['changed']) ? $props['changed'] : [];
                                $extra   = collect($props)->except(['changed', 'details', 'module'])->filter(fn($v) => is_scalar($v) && $v !== '');
                            @endphp
                            <li class="ms-5">
                                <span style="inset-inline-start:-9px" class="absolute mt-1 w-[18px] h-[18px] rounded-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 flex items-center justify-center">
                                    <i class="{{ $icon }} text-[10px] text-gray-500 dark:text-gray-400"></i>
                                </span>
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold uppercase {{ $actColors[$log->action] ?? 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' }}">{{ str_replace('_', ' ', $log->action) }}</span>
                                    <span class="text-[11px] text-gray-400">{{ $area }}</span>
                                    <span class="text-[11px] text-gray-400 ms-auto whitespace-nowrap" title="{{ $log->created_at->format('M d, Y g:i A') }}">
                                        {{ $log->created_at->format('g:i A') }} · {{ $log->user?->name ?? 'System' }}
                                    </span>
                                </div>
                                <p class="text-sm text-gray-700 dark:text-gray-200 mt-0.5">
                                    {{ $log->description }}
                                    @if($link)<a href="{{ $link }}" class="text-xs text-primary hover:underline ms-1">Open</a>@endif
                                </p>
                                @if($changed)
                                <ul class="mt-1.5 text-xs space-y-0.5">
                                    @foreach($changed as $field => $ch)
                                    <li class="text-gray-500 dark:text-gray-400">
                                        <span class="font-medium text-gray-600 dark:text-gray-300">{{ $fieldName($field) }}:</span>
                                        @if(is_array($ch) && array_key_exists('from', $ch))
                                            <span class="line-through decoration-danger/60">{{ $val($ch['from']) }}</span>
                                            <i class="mgc_arrow_right_line align-middle"></i>
                                            <span class="text-gray-700 dark:text-gray-200">{{ $val($ch['to'] ?? null) }}</span>
                                        @else
                                            {{ $val($ch) }}
                                        @endif
                                    </li>
                                    @endforeach
                                </ul>
                                @elseif($extra->isNotEmpty())
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    {{ $extra->map(fn($v, $k) => $fieldName($k) . ': ' . $v)->implode(' · ') }}
                                </p>
                                @endif
                            </li>
                            @endforeach
                        </ol>
                    </div>
                    @endforeach
                    @if($activity->count() >= 200)
                    <p class="text-xs text-gray-400 text-center">Showing the latest 200 entries.</p>
                    @endif
                    <div class="text-center">
                        <a href="{{ route('activity-logs.index', ['subject_type' => 'citizen', 'subject_id' => $citizen->id]) }}" class="text-xs text-primary hover:underline">Open in Activity Logs →</a>
                    </div>
                </div>
                @endif
            </div>
            @endif

        </div>{{-- end profiling card --}}

    </div>

    {{-- ── Right Column ── --}}
    <div class="col-span-12 lg:col-span-4 flex flex-col gap-6">

        {{-- Profile Card --}}
        <div class="card">
            <div class="p-6 flex flex-col items-center text-center gap-3">

                <div class="relative">
                    @if($citizen->profile)
                        <img src="{{ $citizen->profile_url }}"
                            class="w-24 h-24 rounded-full object-cover border-4 shadow {{ $citizen->activeHold ? 'border-danger' : 'border-white dark:border-gray-700' }}"
                            alt="{{ $citizen->fname }}">
                    @else
                        <div class="w-24 h-24 rounded-full flex items-center justify-center shadow font-bold text-2xl {{ $citizen->activeHold ? 'bg-danger/15 text-danger ring-4 ring-danger' : 'bg-primary/20 text-primary' }}">
                            {{ strtoupper(substr($citizen->fname, 0, 1)) }}{{ strtoupper(substr($citizen->lname, 0, 1)) }}
                        </div>
                    @endif
                    @if($citizen->activeHold)
                        <span class="absolute bottom-0 end-0 w-8 h-8 rounded-full bg-danger text-white flex items-center justify-center ring-4 ring-white dark:ring-gray-800"
                              title="On hold — cannot be issued documents">
                            <i class="mgc_lock_fill text-base leading-none"></i>
                        </span>
                    @endif
                </div>

                <div>
                    <h5 class="text-base font-semibold text-gray-800 dark:text-gray-200">
                        {{ $citizen->lname }}, {{ $citizen->fname }}
                        @if($citizen->mname) {{ mb_substr($citizen->mname, 0, 1) }}. @endif
                        @if($citizen->suffix) {{ $citizen->suffix }} @endif
                    </h5>
                    <p class="text-xs text-gray-400 mt-0.5">{{ $idFormat }}</p>
                </div>

                <span class="text-xs font-medium rounded-md px-3 py-1 {{ $approvalColor }}">
                    {{ $citizen->approvalStatus->description ?? 'Unknown' }}
                </span>

                <div class="flex flex-wrap justify-center gap-1.5">
                    @if($citizen->is_pwd)
                        <span class="text-xs font-medium bg-purple-100 text-purple-700 dark:bg-purple-900/40 dark:text-purple-300 rounded px-2 py-0.5">PWD</span>
                    @endif
                    @if($citizen->voters)
                        <span class="text-xs font-medium bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300 rounded px-2 py-0.5">
                            Voter {{ $citizen->pricinct_no ? '· '.$citizen->pricinct_no : '' }}
                        </span>
                    @endif
                    @if($citizen->is_soloparents)
                        <span class="text-xs font-medium bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300 rounded px-2 py-0.5">Solo Parent</span>
                    @endif
                    @if($isSenior)
                        <span class="text-xs font-medium bg-yellow-100 text-yellow-700 dark:bg-yellow-900/40 dark:text-yellow-300 rounded px-2 py-0.5">Senior Citizen</span>
                    @endif
                    @if(!$citizen->is_active)
                        <span class="text-xs font-medium bg-red-100 text-red-600 rounded px-2 py-0.5">Inactive</span>
                    @endif
                    @if($citizen->activeHold)
                        <span class="inline-flex items-center gap-1 text-xs font-semibold bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300 rounded px-2 py-0.5">
                            <i class="mgc_lock_line"></i> On Hold
                        </span>
                    @endif
                </div>

                <button type="button" data-fc-type="modal" data-fc-target="pdf-export-modal"
                    class="btn bg-danger/25 text-danger hover:bg-danger hover:text-white text-sm w-full mt-1"
                    title="Choose what to include, then download this profile as a PDF">
                    <i class="mgc_pdf_line me-1"></i> Export PDF
                </button>

                <div class="flex gap-2 w-full">
                    @can('citizens.edit')
                    <a href="{{ route('citizens.edit', $citizen->id) }}"
                        class="btn bg-primary text-white flex-1 text-sm">
                        <i class="mgc_edit_line me-1"></i> Edit
                    </a>
                    @endcan
                    @can('citizens.hold')
                        @if($citizen->activeHold)
                            <button type="button" data-fc-type="modal" data-fc-target="lift-hold-modal"
                                class="btn bg-success/25 text-success hover:bg-success hover:text-white text-sm px-3"
                                title="Lift hold">
                                <i class="mgc_unlock_line"></i>
                            </button>
                        @else
                            <button type="button" data-fc-type="modal" data-fc-target="place-hold-modal"
                                class="btn bg-danger/25 text-danger hover:bg-danger hover:text-white text-sm px-3"
                                title="Place on hold (blocks document issuance)">
                                <i class="mgc_lock_line"></i>
                            </button>
                        @endif
                    @endcan
                    <a href="{{ route('citizens.index') }}"
                        class="btn border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300 text-sm px-3">
                        <i class="mgc_arrow_left_line"></i>
                    </a>
                </div>
            </div>
        </div>

        {{-- Hold History — only once a hold has ever been placed --}}
        @if($citizen->holds->isNotEmpty())
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="mgc_lock_line me-2 text-danger"></i>Hold History</h5>
            </div>
            <div class="p-4 space-y-3">
                @foreach($citizen->holds as $h)
                <div class="p-3 rounded-lg border {{ $h->isActive() ? 'border-danger/40 bg-danger/5' : 'border-gray-200 dark:border-gray-700' }}">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        @if($h->isActive())
                            <span class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300">
                                <span class="w-1.5 h-1.5 inline-block bg-red-500 rounded-full"></span>Active
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                                <span class="w-1.5 h-1.5 inline-block bg-gray-400 rounded-full"></span>Lifted
                            </span>
                        @endif
                        <span class="text-xs text-gray-400">{{ $h->placed_at->format('M d, Y') }}</span>
                    </div>
                    <p class="text-sm text-gray-800 dark:text-gray-200 whitespace-pre-line">{{ $h->reason }}</p>
                    <p class="text-xs text-gray-400 mt-1">Placed by {{ $h->placedBy->name ?? 'Unknown' }} · {{ $h->placed_at->format('M d, Y g:i A') }}</p>
                    @if($h->blotter)
                        <a href="{{ route('blotters.show', $h->blotter_id) }}" class="inline-flex items-center gap-1 text-xs text-primary hover:underline mt-0.5">
                            <i class="mgc_gavel_line"></i> From blotter case {{ $h->blotter->blotter_no }}
                        </a>
                    @endif
                    @unless($h->isActive())
                        <p class="text-xs text-gray-400">Lifted by {{ $h->liftedBy->name ?? 'Unknown' }} · {{ $h->lifted_at->format('M d, Y g:i A') }}</p>
                        @if($h->lift_note)
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 italic">“{{ $h->lift_note }}”</p>
                        @endif
                    @endunless
                </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- Household Card --}}
        @php
            $hhRoleLabel = match((int)$citizen->isHead) {
                2 => 'Head of Household',
                1 => 'Head of Family',
                default => 'Family Member',
            };
            $hhColor = match((int)$citizen->isHead) {
                2 => 'success',
                1 => 'primary',
                default => 'warning',
            };
            $hhIcon = match((int)$citizen->isHead) {
                2 => 'mgc_home_3_fill',
                1 => 'mgc_group_2_fill',
                default => 'mgc_user_3_fill',
            };
        @endphp
        <div class="card border border-{{ $currentHousehold ? $hhColor : 'gray-200 dark:border-gray-700' }}/30">
            <div class="flex items-center justify-between px-5 py-3 border-b border-gray-100 dark:border-gray-700">
                <div class="flex items-center gap-2">
                    <i class="mgc_home_3_line text-{{ $currentHousehold ? $hhColor : 'gray-400' }}"></i>
                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">Household</p>
                </div>
                @if($currentHousehold)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-{{ $hhColor }}/10 text-{{ $hhColor }}">
                        <i class="{{ $hhIcon }} text-xs"></i>
                        {{ $hhRoleLabel }}
                        @if($citizen->isHead == 0 && $citizen->relation)
                            · {{ $citizen->relation->description }}
                        @endif
                    </span>
                @endif
            </div>

            @if($currentHousehold)
                {{-- Household header info --}}
                <div class="px-5 pt-4 pb-3 flex items-start gap-3">
                    <span class="w-10 h-10 rounded-xl bg-success/10 flex items-center justify-center shrink-0">
                        <i class="mgc_home_3_fill text-success text-lg"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-gray-800 dark:text-gray-100 leading-snug">{{ $currentHousehold->full_address }}</p>
                        <p class="text-xs text-gray-400 mt-0.5">{{ $currentHousehold->formatted_id }}</p>
                        @if($currentHousehold->householdHead)
                            <p class="text-xs text-gray-500 mt-1">
                                <span class="text-gray-400">Household Head:</span>
                                <span class="font-medium text-gray-700 dark:text-gray-200">{{ $currentHousehold->householdHead->full_name }}</span>
                            </p>
                        @endif
                    </div>
                    <span class="text-xs text-gray-400 shrink-0 mt-0.5">{{ $currentHousehold->families->count() }} {{ Str::plural('family', $currentHousehold->families->count()) }}</span>
                </div>

                {{-- All families in the household --}}
                @foreach($currentHousehold->families as $family)
                    @php
                        $isCitizenFamily = $currentFamily && $family->id === $currentFamily->id;
                    @endphp
                    <div class="mx-4 mb-3 rounded-xl border-2 {{ $isCitizenFamily ? 'border-'.$hhColor.'/50 bg-'.$hhColor.'/5' : 'border-gray-100 dark:border-gray-700' }}">
                        {{-- Family header --}}
                        <div class="flex items-center justify-between px-3 py-2 border-b border-gray-100 dark:border-gray-700/60">
                            <div class="flex items-center gap-1.5">
                                <i class="mgc_group_2_line text-gray-400 text-sm"></i>
                                <p class="text-xs font-semibold text-gray-600 dark:text-gray-300">{{ $family->formatted_id }}</p>
                            </div>
                            @if($isCitizenFamily)
                                <span class="text-xs font-bold text-{{ $hhColor }} bg-{{ $hhColor }}/10 px-2 py-0.5 rounded-full">Your Family</span>
                            @endif
                        </div>

                        {{-- Family head --}}
                        @if($family->head)
                        @php $fh = $family->head; $fhIsMe = $fh->id === $citizen->id; @endphp
                        <div class="flex items-center gap-2 px-3 py-2 {{ $family->members->count() ? 'border-b border-gray-100 dark:border-gray-700/60' : '' }}">
                            @if($fh->profile)
                                <img src="{{ $fh->profile_photo }}" alt="{{ $fh->full_name }}"
                                    class="w-7 h-7 rounded-full object-cover shrink-0 ring-2 ring-{{ $fhIsMe ? $hhColor : 'primary' }}/30">
                            @else
                                <div class="w-7 h-7 rounded-full {{ $fhIsMe ? 'bg-'.$hhColor.'/20 text-'.$hhColor : 'bg-primary/10 text-primary' }} flex items-center justify-center shrink-0 text-xs font-bold">
                                    {{ strtoupper(substr($fh->fname,0,1)) }}{{ strtoupper(substr($fh->lname,0,1)) }}
                                </div>
                            @endif
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-semibold text-gray-800 dark:text-gray-100 truncate">
                                    {{ $fh->full_name }}
                                    @if($fhIsMe)<span class="text-{{ $hhColor }}">(You)</span>@endif
                                </p>
                                <p class="text-xs text-gray-400">Family Head</p>
                            </div>
                            <i class="mgc_crown_line text-xs text-primary shrink-0"></i>
                        </div>
                        @endif

                        {{-- Members (indented under family head) --}}
                        @foreach($family->members as $member)
                        @php $mIsMe = $member->id === $citizen->id; @endphp
                        <div class="flex items-start gap-0 {{ !$loop->last ? 'border-b border-gray-100 dark:border-gray-700/40' : '' }}">
                            {{-- Tree indent --}}
                            <div class="flex flex-col items-center w-8 shrink-0 self-stretch">
                                <div class="w-px flex-1 bg-gray-200 dark:bg-gray-700 ml-4"></div>
                                <div class="w-3 h-px bg-gray-200 dark:bg-gray-700 ml-4 mt-3.5"></div>
                                @if(!$loop->last)
                                <div class="w-px flex-1 bg-gray-200 dark:bg-gray-700 ml-4"></div>
                                @else
                                <div class="flex-1"></div>
                                @endif
                            </div>
                            {{-- Member row --}}
                            <div class="flex items-center gap-2 pr-3 py-2 flex-1 min-w-0">
                                @if($member->profile)
                                    <img src="{{ $member->profile_photo }}" alt="{{ $member->full_name }}"
                                        class="w-6 h-6 rounded-full object-cover shrink-0 ring-2 ring-{{ $mIsMe ? $hhColor : 'warning' }}/40">
                                @else
                                    <div class="w-6 h-6 rounded-full {{ $mIsMe ? 'bg-'.$hhColor.'/20 text-'.$hhColor : 'bg-warning/10 text-warning' }} flex items-center justify-center shrink-0 text-[10px] font-bold">
                                        {{ strtoupper(substr($member->fname,0,1)) }}{{ strtoupper(substr($member->lname,0,1)) }}
                                    </div>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-semibold text-gray-800 dark:text-gray-100 truncate">
                                        {{ $member->full_name }}
                                        @if($mIsMe)<span class="text-{{ $hhColor }}">(You)</span>@endif
                                    </p>
                                    <p class="text-[10px] text-gray-400">{{ $member->relation?->description ?? 'Member' }}</p>
                                </div>
                            </div>
                        </div>
                        @endforeach

                        @if(!$family->head && !$family->members->count())
                        <p class="text-xs text-gray-400 px-3 py-2">No members.</p>
                        @endif
                    </div>
                @endforeach

                <div class="px-5 pb-4">
                    <a href="{{ route('households.index') }}" class="text-xs text-primary hover:underline">View all households</a>
                </div>

            @else
                <div class="px-5 py-8 text-center">
                    <i class="mgc_home_3_line text-3xl text-gray-200 dark:text-gray-700 mb-2 block"></i>
                    <p class="text-xs text-gray-400">Not assigned to any household.</p>
                    @can('citizens.edit')
                    <a href="{{ route('citizens.edit', $citizen->id) }}"
                        class="text-xs text-primary hover:underline mt-1 inline-block">Assign via Edit</a>
                    @endcan
                </div>
            @endif
        </div>

        {{-- QR Code --}}
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="mgc_qrcode_line me-2 text-primary"></i>QR Code</h5>
            </div>
            <div class="p-6 flex flex-col items-center gap-3">
                <div class="p-3 bg-white border border-gray-200 dark:border-gray-600 rounded-lg inline-block">
                    <canvas id="citizen-qrcode" data-value="{{ $citizen->qrcode }}"></canvas>
                </div>
                <p class="text-xs text-gray-400 text-center break-all">{{ $citizen->qrcode }}</p>
            </div>
        </div>

        {{-- Record Info --}}
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="mgc_information_line me-2 text-primary"></i>Record Info</h5>
            </div>
            <div class="p-5 flex flex-col divide-y divide-gray-100 dark:divide-gray-700">

                <div class="flex justify-between items-center py-2.5 text-sm">
                    <span class="text-gray-400">Registered</span>
                    <span class="text-gray-700 dark:text-gray-300 font-medium">
                        {{ $citizen->date_created ? $citizen->date_created->format('M d, Y') : '—' }}
                    </span>
                </div>

                <div class="flex justify-between items-center py-2.5 text-sm">
                    <span class="text-gray-400">Last Updated</span>
                    <span class="text-gray-700 dark:text-gray-300 font-medium">
                        {{ $citizen->date_last_updated ? $citizen->date_last_updated->format('M d, Y') : '—' }}
                    </span>
                </div>

                <div class="flex justify-between items-center py-2.5 text-sm">
                    <span class="text-gray-400">Date Approved</span>
                    <span class="text-gray-700 dark:text-gray-300 font-medium">
                        {{ $citizen->date_approved ? $citizen->date_approved->format('M d, Y') : '—' }}
                    </span>
                </div>

                @if($citizen->approvedBy)
                <div class="flex justify-between items-center py-2.5 text-sm">
                    <span class="text-gray-400">Approved By</span>
                    <span class="text-gray-700 dark:text-gray-300 font-medium">{{ $citizen->approvedBy->name }}</span>
                </div>
                @endif

                <div class="flex justify-between items-center py-2.5 text-sm">
                    <span class="text-gray-400">ID Release</span>
                    <span class="{{ $citizen->is_id_release ? 'text-success' : 'text-gray-400' }} font-medium">
                        {{ $citizen->is_id_release ? 'Released' : 'Not Released' }}
                    </span>
                </div>

                <div class="flex justify-between items-center py-2.5 text-sm">
                    <span class="text-gray-400">Verified</span>
                    @if($citizen->needsReverify())
                    <span class="text-end">
                        <span class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                            <span class="w-1.5 h-1.5 inline-block bg-yellow-400 rounded-full"></span>Expired — re-verify
                        </span>
                        <span class="block text-xs text-gray-400 mt-0.5" title="Checked against the COMELEC list on the next document request">
                            since {{ $citizen->verificationExpiresAt()->format('M d, Y') }}
                        </span>
                    </span>
                    @else
                    <span class="text-end">
                        <span class="{{ $citizen->is_verify ? 'text-success' : 'text-gray-400' }} font-medium">
                            {{ $citizen->is_verify ? 'Verified' : 'Unverified' }}
                        </span>
                        @if($citizen->is_verify && $citizen->verificationExpiresAt())
                        <span class="block text-xs text-gray-400">until {{ $citizen->verificationExpiresAt()->format('M d, Y') }}</span>
                        @endif
                    </span>
                    @endif
                </div>

            </div>
        </div>

    </div>

</div>
@can('citizens.hold')
{{-- Place Hold modal --}}
{{-- Export PDF: tick which cards go into the PDF --}}
@php
    $pdfSections = collect(\App\Http\Controllers\CitizenController::PDF_SECTIONS)
        ->reject(fn ($label, $key) => ($key === 'custom' && ! \App\Support\CitizenCustomFields::forDisplay($citizen))
            || ($key === 'tags' && $citizen->allTags->isEmpty())
            || ($key === 'notes' && ! $citizen->note));
@endphp
<div id="pdf-export-modal" class="fc-modal hidden w-full h-full fixed top-0 start-0 z-50">
    <div class="fc-modal-open:opacity-100 fc-modal-open:duration-500 opacity-0 transition-all sm:max-w-md sm:w-full m-3 sm:mx-auto">
        <form id="pdf-export-form" method="GET" action="{{ route('citizens.pdf', $citizen->id) }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-lg">
            <div class="flex justify-between items-center py-3 px-4 border-b dark:border-gray-700">
                <h3 class="font-bold text-gray-800 dark:text-white"><i class="mgc_pdf_line me-1 text-danger"></i> Export PDF</h3>
                <button type="button" data-fc-dismiss="modal"><i class="mgc_close_line text-xl text-gray-500 dark:text-gray-400"></i></button>
            </div>
            <div class="p-4">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-sm text-gray-600 dark:text-gray-300">Show in the PDF:</p>
                    <div class="flex gap-3 text-xs">
                        <button type="button" class="text-primary hover:underline" onclick="pdfTickAll(true)">All</button>
                        <button type="button" class="text-primary hover:underline" onclick="pdfTickAll(false)">None</button>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                    @foreach($pdfSections as $key => $label)
                    <label class="flex items-center gap-2 px-3 py-2 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700/40 cursor-pointer">
                        <input type="checkbox" name="sections[]" value="{{ $key }}" checked class="pdf-section form-checkbox rounded text-primary">
                        <span class="text-sm text-gray-800 dark:text-gray-200">{{ $label }}</span>
                    </label>
                    @endforeach
                </div>
                <p class="text-xs text-gray-400 mt-3">The letterhead, name and citizen ID are always included. Your choice is remembered on this computer.</p>
            </div>
            <div class="flex justify-end gap-2 py-3 px-4 border-t dark:border-gray-700">
                <button type="button" data-fc-dismiss="modal" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white">Cancel</button>
                <button type="submit" id="pdf-export-btn" class="btn bg-danger text-white"><i class="mgc_download_2_line me-1"></i> Download PDF</button>
            </div>
        </form>
    </div>
</div>

<div id="place-hold-modal" class="fc-modal hidden w-full h-full fixed top-0 start-0 z-50">
    <div class="fc-modal-open:opacity-100 fc-modal-open:duration-500 opacity-0 transition-all sm:max-w-lg sm:w-full m-3 sm:mx-auto">
        <form method="POST" action="{{ route('citizens.hold.store', $citizen->id) }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-lg">
            @csrf
            <div class="flex justify-between items-center py-3 px-4 border-b dark:border-gray-700">
                <h3 class="font-bold text-gray-800 dark:text-white"><i class="mgc_lock_line me-1 text-danger"></i> Place Citizen on Hold</h3>
                <button type="button" data-fc-dismiss="modal"><i class="mgc_close_line text-xl text-gray-500 dark:text-gray-400"></i></button>
            </div>
            <div class="p-4 space-y-3">
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    While on hold, <strong>{{ $citizen->fname }} {{ $citizen->lname }}</strong> cannot be issued any document.
                    Staff who select this citizen will see the reason below.
                </p>
                <div>
                    <label for="hold-reason" class="text-sm font-medium text-gray-700 dark:text-gray-200 block mb-1.5">Reason <span class="text-danger">*</span></label>
                    <textarea id="hold-reason" name="reason" rows="4" required maxlength="1000"
                        class="form-input w-full" placeholder="e.g. Unsettled blotter case #2026-014 — must appear before the Lupon first.">{{ old('reason') }}</textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 py-3 px-4 border-t dark:border-gray-700">
                <button type="button" data-fc-dismiss="modal" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white">Cancel</button>
                <button type="submit" class="btn bg-danger text-white"><i class="mgc_lock_line me-1"></i> Place Hold</button>
            </div>
        </form>
    </div>
</div>

{{-- Lift Hold modal --}}
@if($citizen->activeHold)
<div id="lift-hold-modal" class="fc-modal hidden w-full h-full fixed top-0 start-0 z-50">
    <div class="fc-modal-open:opacity-100 fc-modal-open:duration-500 opacity-0 transition-all sm:max-w-lg sm:w-full m-3 sm:mx-auto">
        <form method="POST" action="{{ route('citizens.hold.destroy', $citizen->id) }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-lg">
            @csrf
            @method('DELETE')
            <div class="flex justify-between items-center py-3 px-4 border-b dark:border-gray-700">
                <h3 class="font-bold text-gray-800 dark:text-white"><i class="mgc_unlock_line me-1 text-success"></i> Lift Hold</h3>
                <button type="button" data-fc-dismiss="modal"><i class="mgc_close_line text-xl text-gray-500 dark:text-gray-400"></i></button>
            </div>
            <div class="p-4 space-y-3">
                <div class="p-3 rounded-lg bg-danger/5 border border-danger/30">
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-0.5">Current hold reason</p>
                    <p class="text-sm text-gray-800 dark:text-gray-200 whitespace-pre-line">{{ $citizen->activeHold->reason }}</p>
                </div>
                <div>
                    <label for="lift-note" class="text-sm font-medium text-gray-700 dark:text-gray-200 block mb-1.5">Note <span class="text-xs font-normal text-gray-400">(optional)</span></label>
                    <textarea id="lift-note" name="lift_note" rows="3" maxlength="1000"
                        class="form-input w-full" placeholder="e.g. Case settled on Oct 26, 2026."></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 py-3 px-4 border-t dark:border-gray-700">
                <button type="button" data-fc-dismiss="modal" class="btn bg-dark/25 text-slate-900 dark:text-slate-200 hover:bg-dark hover:text-white">Cancel</button>
                <button type="submit" class="btn bg-success text-white"><i class="mgc_unlock_line me-1"></i> Lift Hold</button>
            </div>
        </form>
    </div>
</div>
@endif
@endcan

@endsection

@section('script')
@vite(['resources/js/citizens/show.js'])
<script>
(function () {
    const btns   = document.querySelectorAll('.profile-tab-btn');
    const panels = document.querySelectorAll('.profile-tab-panel');

    btns.forEach(btn => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.profileTab;

            btns.forEach(b => {
                b.classList.remove('border-primary', 'text-primary');
                b.classList.add('border-transparent', 'text-gray-500');
            });
            btn.classList.add('border-primary', 'text-primary');
            btn.classList.remove('border-transparent', 'text-gray-500');

            panels.forEach(p => p.classList.toggle('hidden', p.id !== target));
        });
    });
})();
</script>

<script>
// ── Export PDF checklist (choice remembered per computer) ─────────────
(function () {
    const KEY  = 'citizenPdfSections';
    const form = document.getElementById('pdf-export-form');
    if (!form) return;
    const boxes = () => [...form.querySelectorAll('.pdf-section')];
    const sync  = () => { document.getElementById('pdf-export-btn').disabled = !boxes().some(b => b.checked); };
    try {
        const off = JSON.parse(localStorage.getItem(KEY) || '[]');
        boxes().forEach(b => { b.checked = !off.includes(b.value); });
    } catch (e) {}
    sync();
    form.addEventListener('change', sync);
    window.pdfTickAll = (on) => { boxes().forEach(b => { b.checked = on; }); sync(); };
    form.addEventListener('submit', () => {
        // Remember what was left out, so a section added later is ticked by default.
        localStorage.setItem(KEY, JSON.stringify(boxes().filter(b => !b.checked).map(b => b.value)));
        setTimeout(() => form.querySelector('[data-fc-dismiss]')?.click(), 300);
    });
})();
</script>

<script>
// ── Tags ─────────────────────────────────────────────────────────────
const TAG_ALL_URL   = '{{ route('tags.all') }}';
const TAG_SYNC_URL  = '{{ route('citizens.tags.sync', $citizen->id) }}';
const TAG_ENDED_URL = '{{ url('citizens/' . $citizen->id . '/tags') }}';   // + /{tag}/ended
const CSRF          = '{{ csrf_token() }}';
const CAN_TAG       = @json(auth()->user()->can('citizens.tag'));
const tagEsc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

// The citizen's tags (ended ones included) with their end dates.
let citizenTags     = @json(\App\Http\Controllers\TagController::forProfile($citizen));
let allTags         = [];
// Ticked in Manage Tags: every tag the citizen has, ended ones too (so saving keeps them).
let selectedTagIds  = new Set(citizenTags.map(t => t.id));
// tag id => end date typed in Manage Tags
let tagDates        = Object.fromEntries(citizenTags.filter(t => t.until).map(t => [t.id, t.until]));

function openTagModal() {
    document.getElementById('tag-modal').classList.replace('hidden', 'flex');
    document.getElementById('tag-search').value = '';

    if (allTags.length === 0) {
        fetch(TAG_ALL_URL)
            .then(r => r.json())
            .then(tags => { allTags = tags; renderChecklist(''); });
    } else {
        renderChecklist('');
    }
}

function closeTagModal() {
    document.getElementById('tag-modal').classList.replace('flex', 'hidden');
}

function filterTags() {
    renderChecklist(document.getElementById('tag-search').value.trim().toLowerCase());
}

function renderChecklist(q) {
    const list    = document.getElementById('tag-checklist');
    const filtered = allTags.filter(t => !q || t.name.toLowerCase().includes(q));

    if (!filtered.length) {
        list.innerHTML = '<p class="text-sm text-gray-400 text-center py-4">No tags found.</p>';
        return;
    }

    list.innerHTML = filtered.map(t => {
        const on = selectedTagIds.has(t.id);
        // A tag that ends: its end date, shown while ticked (clicking the date must not untick it).
        const date = t.expires ? `
            <div class="tag-date mt-1 flex items-center gap-2 ${on ? '' : 'hidden'}" onclick="if (event.target.tagName !== 'INPUT') event.preventDefault();">
                <span class="text-xs text-gray-500 dark:text-gray-400">Ends on</span>
                <input type="date" value="${tagEsc(tagDates[t.id] || t.default_expires_at)}" onchange="tagDates[${t.id}] = this.value"
                       class="form-input py-1 text-xs w-40">
            </div>` : '';
        return `
        <label class="flex items-start gap-3 px-2 py-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700/50 cursor-pointer">
            <input type="checkbox" value="${t.id}" ${on ? 'checked' : ''}
                   onchange="toggleTag(${t.id}, this.checked, this)"
                   class="mt-0.5 rounded border-gray-300 text-primary focus:ring-primary">
            <div class="flex flex-col gap-0.5 min-w-0">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold text-white w-fit"
                      style="background:${tagEsc(t.color)}">${tagEsc(t.name)}</span>
                ${t.expire_label ? `<span class="text-[11px] text-gray-400"><i class="mgc_time_line"></i> Lasts ${tagEsc(t.expire_label)}</span>` : ''}
                ${t.description ? `<span class="text-xs text-gray-400 leading-snug">${tagEsc(t.description)}</span>` : ''}
                ${date}
            </div>
        </label>`;
    }).join('');
}

function toggleTag(id, checked, el) {
    if (checked) selectedTagIds.add(id);
    else selectedTagIds.delete(id);
    el?.closest('label').querySelector('.tag-date')?.classList.toggle('hidden', !checked);
}

function saveTags() {
    fetch(TAG_SYNC_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: JSON.stringify({
            tag_ids: [...selectedTagIds],
            expires: Object.fromEntries([...selectedTagIds].filter(id => tagDates[id]).map(id => [id, tagDates[id]])),
        }),
    })
    .then(r => r.json())
    .then(data => {
        if (!data.ok) { Swal.fire({ icon: 'error', title: 'Not saved', text: data.message || 'Please check the end dates.' }); return; }
        closeTagModal();
        renderCitizenTags(data.tags);
        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Tags saved', showConfirmButton: false, timer: 2200 });
        flashTags();
    });
}

// Each tag as a chip. Hover shows the date. Ended: "Expired" on the chip (faded) with
// Renew or remove. Ending within 30 days: amber ring and "Renew soon".
function renderCitizenTags(tags) {
    citizenTags = tags;
    selectedTagIds = new Set(tags.map(t => t.id));
    tagDates = Object.fromEntries(tags.filter(t => t.until).map(t => [t.id, t.until]));
    const el = document.getElementById('citizen-tags');
    if (!tags.length) {
        el.innerHTML = '<span class="text-sm text-gray-400" id="no-tags-msg">No tags assigned yet.</span>';
        return;
    }
    el.innerHTML = tags.map(t => {
        const soon = t.until && !t.ended && t.days_left <= 30;
        let title = '', extra = '', ring = '';
        if (t.ended) {
            title = `Expired on ${t.until_fmt}`;
            extra = `<span class="ms-1.5 px-1.5 py-0.5 rounded-full bg-white text-danger text-[10px] font-bold uppercase tracking-wide">Expired</span>`;
        } else if (soon) {
            title = `Ends on ${t.until_fmt} (${t.days_left === 0 ? 'today' : t.days_left + ' day' + (t.days_left === 1 ? '' : 's') + ' left'}). Needs renewal.`;
            extra = `<span class="ms-1.5 px-1.5 py-0.5 rounded-full bg-white text-warning text-[10px] font-bold uppercase tracking-wide"><i class="mgc_alert_line"></i> Renew soon</span>`;
            ring  = 'box-shadow:0 0 0 2px #fff,0 0 0 4px #E2A907;';
        } else if (t.until) {
            title = `Until ${t.until_fmt}`;
            extra = `<i class="mgc_time_line ms-1 opacity-80"></i>`;
        }
        const chip = `<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold text-white cursor-default ${t.ended ? 'opacity-60' : ''}"
               style="background:${tagEsc(t.color)};${ring}" ${title ? `title="${tagEsc(title)}"` : ''}>${tagEsc(t.name)}${extra}</span>`;
        const action = t.ended && CAN_TAG
            ? ` <button type="button" onclick="endedTagAsk(${t.id})" class="text-[11px] text-primary hover:underline">Renew or remove</button>`
            : '';
        return `<span class="inline-flex items-center gap-1.5">${chip}${action}</span>`;
    }).join('');
}
renderCitizenTags(citizenTags);

// ── Ended tags: ask to remove or renew each time the page opens (Skip asks again next visit) ──
function endedTagAsk(id, next = null) {
    const t = citizenTags.find(x => x.id === id);
    if (!t) { next?.(); return; }
    Swal.fire({
        icon: 'warning',
        title: `"${tagEsc(t.name)}" has ended`,
        html: `This tag ended on <b>${tagEsc(t.until_fmt)}</b>, so it no longer counts for discounts, ayuda, events or filters.<br><br>`
            + `Remove it, or renew it if it still applies.`,
        showDenyButton: true,
        showCancelButton: true,
        confirmButtonText: '<i class="mgc_delete_line"></i> Remove tag',
        denyButtonText: '<i class="mgc_refresh_1_line"></i> Renew',
        cancelButtonText: 'Skip for now',
        reverseButtons: true,
        didOpen: () => {
            document.querySelector('.swal2-confirm').style.setProperty('background-color', '#fa5c7c', 'important');
            document.querySelector('.swal2-deny').style.setProperty('background-color', '#727cf5', 'important');
            document.querySelector('.swal2-cancel').style.setProperty('background-color', '#6c757d', 'important');
        },
    }).then(r => {
        if (r.isConfirmed) endedTagDo(t, 'remove', null, next);
        else if (r.isDenied) {
            Swal.fire({
                title: `Renew "${tagEsc(t.name)}"`,
                html: 'Until when does it apply?',
                input: 'date',
                inputValue: t.renew_to,
                inputAttributes: { min: new Date().toISOString().slice(0, 10) },
                showCancelButton: true,
                confirmButtonText: 'Renew',
                reverseButtons: true,
                inputValidator: v => !v ? 'Choose the new end date.' : null,
                didOpen: () => {
                    document.querySelector('.swal2-confirm').style.setProperty('background-color', '#727cf5', 'important');
                    document.querySelector('.swal2-cancel').style.setProperty('background-color', '#6c757d', 'important');
                },
            }).then(r2 => { if (r2.isConfirmed) endedTagDo(t, 'renew', r2.value, next); else endedTagAsk(id, next); });
        }
        // Skip for now: go on to the next ended tag; this one is asked again next time the page opens.
        else next?.();
    });
}
// Briefly highlight the tags box after saving, so the change is easy to spot.
function flashTags() {
    const el = document.getElementById('citizen-tags');
    if (!el) return;
    el.style.transition = 'background-color .3s';
    el.style.backgroundColor = 'rgba(10, 207, 151, .15)';
    el.style.borderRadius = '.5rem';
    setTimeout(() => { el.style.backgroundColor = ''; }, 1500);
}

function endedTagDo(t, action, date, next) {
    fetch(`${TAG_ENDED_URL}/${t.id}/ended`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: JSON.stringify({ action, expires_at: date }),
    })
    .then(r => r.json().then(d => ({ ok: r.ok, d })))
    .then(({ ok, d }) => {
        if (!ok) { Swal.fire({ icon: 'error', title: 'Not saved', text: d.message || 'Please try again.' }); return; }
        renderCitizenTags(d.tags);
        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: d.message, showConfirmButton: false, timer: 2200 })
            .then(() => next?.());
    });
}
// On every visit: one pop-up per ended tag, in turn, for staff who can manage tags.
if (CAN_TAG) {
    const ended = citizenTags.filter(t => t.ended).map(t => t.id);
    const askFrom = i => { if (i < ended.length) endedTagAsk(ended[i], () => askFrom(i + 1)); };
    // SweetAlert loads from a CDN at the end of the page: wait for the page to finish
    // loading and for Swal to exist, or the pop-up silently never shows on a slow connection.
    const startAsk = (tries = 0) => {
        if (window.Swal) return askFrom(0);
        if (tries < 50) setTimeout(() => startAsk(tries + 1), 200);
    };
    if (ended.length) {
        if (document.readyState === 'complete') setTimeout(startAsk, 300);
        else window.addEventListener('load', () => setTimeout(startAsk, 300));
    }
}

// Close modal on backdrop click
document.getElementById('tag-modal').addEventListener('click', function(e) {
    if (e.target === this) closeTagModal();
});
</script>
@endsection
