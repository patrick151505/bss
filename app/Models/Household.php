<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Household extends Model
{
    protected $table = 'eb_household';
    public $timestamps = false;

    protected $fillable = [
        'addressId', 'blk', 'lot', 'phaseStreet', 'no',
        'internal', 'completeAdress', 'citizenHeadId',
        'is_active', 'archived_at', 'archived_by',
        'ownership', 'owner_name', 'owner_contact',
        'user_id', 'date_created', 'date_lastupdated',
    ];

    protected $casts = [
        'date_created'     => 'datetime',
        'date_lastupdated' => 'datetime',
        'archived_at'      => 'datetime',
        'is_active'        => 'boolean',
        'blk'              => 'integer',
        'lot'              => 'integer',
        'addressId'        => 'integer',
        'citizenHeadId'    => 'integer',
        'user_id'          => 'integer',
        'archived_by'      => 'integer',
    ];

    // Active households only — the default view everywhere in the module.
    public function scopeActive($query)
    {
        return $query->where('is_active', 1);
    }

    public function address()
    {
        return $this->belongsTo(Address::class, 'addressId');
    }

    public function householdHead()
    {
        return $this->belongsTo(Citizen::class, 'citizenHeadId');
    }

    public function families()
    {
        return $this->hasMany(Family::class, 'householdId');
    }

    public function getFamilyCountAttribute(): int
    {
        return $this->families()->count();
    }

    public function getMemberCountAttribute(): int
    {
        return Citizen::whereIn('familyId', $this->families()->pluck('id'))->count();
    }

    const OWNERSHIP = ['owned' => 'Owned', 'rented' => 'Rented'];

    /** Ownership filter: owned | rented | unset (not recorded yet); anything else = all. */
    public function scopeOwnership($q, ?string $value)
    {
        return match ($value) {
            'owned', 'rented' => $q->where('ownership', $value),
            'unset'           => $q->whereNull('ownership'),
            default           => $q,
        };
    }

    /** "Owned", "Rented (owner: Maria Santos, 0917…)" or "Not set". */
    public function ownershipText(): string
    {
        if ($this->ownership === 'rented') {
            $who = trim(implode(', ', array_filter([$this->owner_name, $this->owner_contact])));
            return 'Rented' . ($who !== '' ? " (owner: {$who})" : '');
        }
        return self::OWNERSHIP[$this->ownership] ?? 'Not set';
    }

    /** A citizen's Owner Status / House owner for this household's ownership ([] when not set). */
    public function citizenOwnershipValues(): array
    {
        return match ($this->ownership) {
            'owned'  => ['owner_status' => 1, 'house_owner_name' => null],
            'rented' => ['owner_status' => 0, 'house_owner_name' => $this->owner_name],
            default  => [],
        };
    }

    /**
     * A citizen's Owner Status always follows their household: copy this household's
     * ownership to everyone in its families. Nothing changes while ownership is not set.
     */
    public function syncResidentsOwnership(): int
    {
        $vals = $this->citizenOwnershipValues();
        if (! $vals) return 0;
        return Citizen::withoutGlobalScopes()
            ->whereIn('familyId', Family::where('householdId', $this->id)->pluck('id'))
            ->update($vals);
    }

    /** Make one citizen's Owner Status match the household they are in (if any, and if set). */
    public static function syncCitizenOwnership(?Citizen $c): void
    {
        if (! $c || ! $c->familyId) return;
        $hh = static::withoutGlobalScopes()->whereKey(Family::whereKey($c->familyId)->value('householdId'))->first();
        $vals = $hh?->citizenOwnershipValues();
        if ($vals) Citizen::withoutGlobalScopes()->whereKey($c->id)->update($vals);
    }

    /** Ownership for a household made from a citizen's own "Owner / Renter" answer. */
    public static function ownershipFromCitizen(Citizen $c): array
    {
        if ((string) $c->owner_status === '1') return ['ownership' => 'owned', 'owner_name' => null];
        // "Renter / Others" with an owner named = rented; without a name we cannot tell (e.g. living with relatives).
        if ((string) $c->owner_status === '0' && filled($c->house_owner_name)) return ['ownership' => 'rented', 'owner_name' => $c->house_owner_name];
        return [];
    }

    public function getFormattedIdAttribute(): string
    {
        return 'HH-' . str_pad($this->id, 5, '0', STR_PAD_LEFT);
    }

    public function getFullAddressAttribute(): string
    {
        $addr = $this->address?->description ?? '';

        if ($this->blk && $this->lot) {
            $parts = [];
            if ($this->blk) $parts[] = 'Blk ' . $this->blk;
            if ($this->lot) $parts[] = 'Lot ' . $this->lot;
            if ($this->phaseStreet) $parts[] = $this->phaseStreet;
            $parts[] = $addr;
            return implode(' ', $parts);
        }

        if ($this->no) {
            return trim($this->no . ' ' . $this->phaseStreet . ' ' . $addr);
        }

        return $this->completeAdress ?? $addr;
    }

    /**
     * Another household (active or archived) at the same address, or null.
     * Same zone + Unit / Interior + Blk / Lot / Phase-Street, House no. / Street or
     * complete address. Capitals and extra spaces are ignored. Households sharing an
     * address must differ in Unit / Interior.
     *
     * @param array $a addressId, internal, blk, lot, phaseStreet, no, completeAdress
     */
    public static function findSameAddress(array $a, ?int $ignoreId = null): ?self
    {
        $norm = fn ($v) => mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) ($v ?? ''))));
        $key  = fn ($h) => implode('|', array_map($norm, [
            $h['internal'] ?? null, $h['blk'] ?? null, $h['lot'] ?? null,
            $h['phaseStreet'] ?? null, $h['no'] ?? null, $h['completeAdress'] ?? null,
        ]));
        $want = $key($a);
        if (trim($want, '|') === '' || empty($a['addressId'])) {
            return null;   // nothing to compare (no address details at all)
        }

        return static::withoutGlobalScopes()
            ->with('householdHead:id,fname,mname,lname,suffix')
            ->where('addressId', $a['addressId'])
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->get()
            ->first(fn ($h) => $key($h->getAttributes()) === $want);
    }

    /** The message shown when an address is already taken by $existing. */
    public static function sameAddressMessage(self $existing): string
    {
        $head = $existing->householdHead?->full_name;
        return "This address is already used by household {$existing->formatted_id}"
            . ($head ? " (head: {$head})" : '')
            . ($existing->archived_at ? ', which is archived' : '') . '. '
            . 'If a different household lives at the same address, enter a Unit / Interior (e.g. Unit 2F, Bahay sa likod) so they can be told apart. '
            . "If they live in the same house, add this person as a family in {$existing->formatted_id} instead.";
    }

    protected static function booted(): void
    {
        // Zone-limited accounts only see their zones (Settings → Users).
        static::addGlobalScope(\App\Support\ZoneAccess::SCOPE, \App\Support\ZoneAccess::byZoneColumn('addressId'));
    }
}
