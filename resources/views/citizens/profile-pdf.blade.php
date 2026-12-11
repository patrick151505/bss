{{-- Citizen profile as PDF (dompdf: tables for layout, no flex / grid) --}}
@php
    $age   = $citizen->bday ? $citizen->bday->age : null;
    $dash  = fn ($v) => ($v === null || trim((string) $v) === '') ? '—' : $v;
    $fullName = trim(collect([$citizen->fname, $citizen->mname, $citizen->lname, $citizen->suffix])->filter()->implode(' '));
    $location = collect([$setting->municipality, $setting->province])->filter()->implode(', ');
    $zone  = $citizen->addressZone;
    $role  = match ((int) $citizen->isHead) {
        2 => 'Household Head',
        1 => 'Family Head',
        default => $family ? 'Family Member' . ($citizen->relation ? ' (' . $citizen->relation->description . ')' : '') : null,
    };
    $flags = collect([
        $citizen->voters ? 'Voter' . ($citizen->pricinct_no ? ' · Precinct ' . $citizen->pricinct_no : '') : null,
        $citizen->is_pwd ? 'PWD' : null,
        $citizen->is_soloparents ? 'Solo Parent' : null,
        $age !== null && $age >= 60 ? 'Senior Citizen' : null,
        ! $citizen->is_active ? 'Inactive' : null,
    ])->filter();
    $on = fn (string $k) => in_array($k, $show, true);
@endphp
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Citizen Profile – {{ $fullName }}</title>
<style>
    @page { margin: 14mm 14mm 18mm; }
    * { box-sizing: border-box; }
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9pt; color: #1f2937; margin: 0; }
    table { width: 100%; border-collapse: collapse; }
    .head td { text-align: center; vertical-align: middle; }
    .head img { width: 62px; height: 62px; }
    .head .rp { font-size: 8.5pt; color: #374151; }
    .head .brgy { font-size: 12.5pt; font-weight: bold; text-transform: uppercase; }
    h1 { text-align: center; font-size: 12pt; margin: 10px 0 2px; letter-spacing: 1px; text-transform: uppercase; }
    .printed { text-align: center; font-size: 7.5pt; color: #6b7280; margin-bottom: 10px; }
    .rule { border-top: 2px solid #1e3a8a; margin: 6px 0 10px; }

    .top td { vertical-align: top; }
    .photo { width: 1.5in; height: 1.5in; border: 1px solid #9ca3af; text-align: center; }
    .photo img { width: 1.5in; height: 1.5in; }
    .photo .none { padding-top: 0.6in; color: #9ca3af; font-size: 8pt; }
    .name { font-size: 15pt; font-weight: bold; color: #111827; }
    .idno { font-size: 9.5pt; color: #4b5563; margin-top: 2px; }
    .pill { display: inline-block; padding: 2px 8px; margin: 4px 4px 0 0; border-radius: 9px; font-size: 7.5pt; font-weight: bold; background: #e0e7ff; color: #3730a3; }
    .pill.green { background: #d1fae5; color: #065f46; }
    .pill.red { background: #fee2e2; color: #991b1b; }
    .hold { margin-top: 8px; padding: 6px 8px; border: 1px solid #fca5a5; background: #fef2f2; color: #991b1b; font-size: 8.5pt; }

    .sec { margin-top: 12px; padding: 4px 8px; background: #1e3a8a; color: #fff; font-weight: bold; font-size: 8.5pt; text-transform: uppercase; letter-spacing: .5px; }
    .kv td { border-bottom: 1px solid #e5e7eb; padding: 5px 6px; vertical-align: top; }
    .kv td.k { width: 18%; color: #6b7280; font-size: 7.5pt; text-transform: uppercase; }
    .kv td.v { width: 32%; font-weight: bold; }
    .kv td.v.wide { width: 82%; }
    .tag { display: inline-block; padding: 2px 8px; margin: 2px 4px 2px 0; border-radius: 9px; font-size: 7.5pt; color: #fff; }
    .note { padding: 6px; white-space: pre-line; }

    .foot { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 7pt; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 3px; }
</style>
</head>
<body>

<div class="foot">
    <table><tr>
        <td>Citizen Profile · {{ $idFormat }} · {{ $fullName }}</td>
        <td style="text-align:right">Generated {{ now()->format('M d, Y g:i A') }} by {{ auth()->user()->name }}</td>
    </tr></table>
</div>

{{-- Letterhead --}}
<table class="head"><tr>
    <td style="width:80px">@if($logo)<img src="{{ $logo }}">@endif</td>
    <td>
        <div class="rp">Republic of the Philippines</div>
        @if($location)<div class="rp">{{ $location }}</div>@endif
        <div class="brgy">{{ $setting->barangay_name ?: 'Barangay' }}</div>
    </td>
    <td style="width:80px">@if($munLogo)<img src="{{ $munLogo }}">@endif</td>
</tr></table>
<div class="rule"></div>
<h1>Citizen Profile</h1>
<div class="printed">As of {{ now()->format('F d, Y') }}</div>

{{-- Photo + name --}}
<table class="top"><tr>
    @if($on('photo'))
    <td style="width:1.7in">
        <div class="photo">
            @if($photo)<img src="{{ $photo }}">@else<div class="none">No photo</div>@endif
        </div>
    </td>
    @endif
    <td>
        <div class="name">{{ $fullName }}</div>
        <div class="idno">Citizen ID: <b>{{ $idFormat }}</b></div>
        <div class="idno">Status: <b>{{ $citizen->approvalStatus->description ?? '—' }}</b>@if($role) · {{ $role }}@endif</div>
        <div>
            @foreach($flags as $f)
                <span class="pill {{ $f === 'Inactive' ? 'red' : ($f === 'Senior Citizen' || str_starts_with($f, 'Voter') ? 'green' : '') }}">{{ $f }}</span>
            @endforeach
        </div>
        @if($citizen->activeHold)
            <div class="hold"><b>ON HOLD</b> — cannot be issued documents. {{ $citizen->activeHold->reason }}</div>
        @endif
    </td>
</tr></table>

{{-- Personal information --}}
@if($on('personal'))
<div class="sec">Personal Information</div>
<table class="kv">
    <tr><td class="k">First name</td><td class="v">{{ $dash($citizen->fname) }}</td><td class="k">Middle name</td><td class="v">{{ $dash($citizen->mname) }}</td></tr>
    <tr><td class="k">Last name</td><td class="v">{{ $dash($citizen->lname) }}</td><td class="k">Suffix</td><td class="v">{{ $dash($citizen->suffix) }}</td></tr>
    <tr><td class="k">Sex</td><td class="v">{{ $citizen->gender === null || $citizen->gender === '' ? '—' : ((int) $citizen->gender === 1 ? 'Male' : 'Female') }}</td><td class="k">Civil status</td><td class="v">{{ $citizen->civilStatus->description ?? '—' }}</td></tr>
    <tr><td class="k">Birthday</td><td class="v">{{ $citizen->bday ? $citizen->bday->format('F d, Y') : '—' }}@if($age !== null) ({{ $age }} yrs old)@endif</td><td class="k">Place of birth</td><td class="v">{{ $dash($citizen->bplace) }}</td></tr>
    <tr><td class="k">Citizenship</td><td class="v">{{ $dash($citizen->citizenship) }}</td><td class="k">Occupation</td><td class="v">{{ $dash($citizen->occupation) }}</td></tr>
</table>
@endif

{{-- Address --}}
@if($on('address'))
<div class="sec">Address &amp; Residency</div>
<table class="kv">
    <tr><td class="k">Complete address</td><td class="v wide" colspan="3">{{ $dash($fullAddress) }}</td></tr>
    <tr>
        <td class="k">Zone / Area</td><td class="v">{{ $zone->description ?? '—' }}</td>
        @if($zone && $zone->is_subd == 1)
            <td class="k">Blk / Lot / Phase</td><td class="v">{{ $dash(trim(\App\Models\Address::partText('blk', $citizen->blk) . ($citizen->lot ? ' ' . \App\Models\Address::partText('lot', $citizen->lot) : '') . ($citizen->phase ? ' ' . \App\Models\Address::phaseText($citizen->phase, 'Phase') : ''))) }}</td>
        @else
            <td class="k">House no. / Street</td><td class="v">{{ $dash(trim(($citizen->no ?? '') . ' ' . ($citizen->street ?? ''))) }}</td>
        @endif
    </tr>
    <tr>
        <td class="k">Resident since</td><td class="v">{{ $citizen->year_stay ? $citizen->year_stay->format('F Y') : '—' }}@if($citizen->stay_since_birth) (since birth)@endif</td>
        <td class="k">Owner status</td><td class="v">{{ $citizen->owner_status ? 'Owner' : 'Renter / Others' }}@if(! $citizen->owner_status && $citizen->house_owner_name) · Owner: {{ $citizen->house_owner_name }}@endif</td>
    </tr>
</table>
@endif

{{-- Household --}}
@if($on('household'))
<div class="sec">Household</div>
<table class="kv">
    @if($household)
    <tr><td class="k">Household no.</td><td class="v">{{ $household->formatted_id }}</td><td class="k">Family no.</td><td class="v">{{ $family->formatted_id }}</td></tr>
    <tr><td class="k">Household head</td><td class="v">{{ $household->householdHead->full_name ?? '—' }}</td><td class="k">Role</td><td class="v">{{ $dash($role) }}</td></tr>
    @else
    <tr><td class="v wide" colspan="4" style="font-weight:normal;color:#6b7280">Not assigned to a household.</td></tr>
    @endif
</table>
@endif

{{-- Contact --}}
@if($on('contact'))
<div class="sec">Contact Information</div>
<table class="kv">
    <tr><td class="k">Contact no.</td><td class="v">{{ $dash($citizen->contact) }}</td><td class="k">Email</td><td class="v">{{ $dash($citizen->email) }}</td></tr>
</table>
@endif

{{-- Emergency --}}
@if($on('emergency'))
<div class="sec">In Case of Emergency</div>
<table class="kv">
    <tr><td class="k">Full name</td><td class="v">{{ $dash($citizen->ic_fullname) }}</td><td class="k">Relationship</td><td class="v">{{ $dash($citizen->ic_relationship) }}</td></tr>
    <tr><td class="k">Contact no.</td><td class="v">{{ $dash($citizen->ic_contact) }}</td><td class="k">Email</td><td class="v">{{ $dash($citizen->ic_email) }}</td></tr>
    <tr><td class="k">Address</td><td class="v wide" colspan="3">{{ $dash($citizen->ic_address) }}</td></tr>
</table>
@endif

{{-- Additional information (Settings → Citizen Fields) --}}
@if($custom && $on('custom'))
<div class="sec">Additional Information</div>
<table class="kv">
    @foreach(collect($custom)->chunk(2, true) as $pair)
    <tr>
        @foreach($pair as $label => $value)
            <td class="k">{{ $label }}</td><td class="v" @if($loop->parent->last && $pair->count() === 1) colspan="3" @endif>{{ $dash($value) }}</td>
        @endforeach
    </tr>
    @endforeach
</table>
@endif

{{-- Tags --}}
@if($citizen->allTags->isNotEmpty() && $on('tags'))
<div class="sec">Tags</div>
<div style="padding:6px 0">
    @foreach($citizen->allTags as $tag)
        @php $tagEnd = $tag->pivot?->expires_at ? \Carbon\Carbon::parse($tag->pivot->expires_at) : null; @endphp
        <span class="tag" style="background:{{ $tag->color }};{{ $tagEnd && $tagEnd->lt(today()) ? 'opacity:.55' : '' }}">{{ $tag->name }}@if($tagEnd) ({{ $tagEnd->lt(today()) ? 'Expired ' : 'until ' }}{{ $tagEnd->format('M d, Y') }})@endif</span>
    @endforeach
</div>
@endif

{{-- Notes --}}
@if($citizen->note && $on('notes'))
<div class="sec">Notes</div>
<div class="note">{{ $citizen->note }}</div>
@endif

</body>
</html>
