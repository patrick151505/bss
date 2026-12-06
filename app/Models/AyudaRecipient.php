<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One unit on an ayuda's list (a citizen, family or household) and whether it has claimed. */
class AyudaRecipient extends Model
{
    protected $table = 'eb_ayuda_recipients';

    protected $fillable = [
        'ayuda_id', 'unit_key', 'stub_code', 'citizen_id', 'family_id', 'household_id', 'zone_id', 'qualified_by',
        'added_manually', 'claimed_at', 'claimed_by_citizen_id', 'claimed_with_stub', 'released_by', 'remarks',
    ];

    protected $casts = [
        'added_manually'    => 'boolean',
        'claimed_with_stub' => 'boolean',
        'claimed_at'     => 'datetime',
    ];

    public function ayuda()
    {
        return $this->belongsTo(Ayuda::class, 'ayuda_id')->withTrashed();
    }

    /** The receiver: the citizen, or the family / household head. */
    public function citizen()
    {
        return $this->belongsTo(Citizen::class, 'citizen_id')
            ->withoutGlobalScope('active')->withoutGlobalScope(\App\Support\ZoneAccess::SCOPE);
    }

    /** Who actually received it (may be another member). */
    public function claimedBy()
    {
        return $this->belongsTo(Citizen::class, 'claimed_by_citizen_id')
            ->withoutGlobalScope('active')->withoutGlobalScope(\App\Support\ZoneAccess::SCOPE);
    }

    public function releaser()
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    public function zone()
    {
        return $this->belongsTo(Address::class, 'zone_id')->withoutGlobalScope(\App\Support\ZoneAccess::SCOPE);
    }

    public function household()
    {
        return $this->belongsTo(Household::class, 'household_id')->withoutGlobalScope(\App\Support\ZoneAccess::SCOPE);
    }

    public function family()
    {
        return $this->belongsTo(Family::class, 'family_id');
    }

    protected static function booted(): void
    {
        // Zone-limited accounts only see recipients in their zones.
        static::addGlobalScope(\App\Support\ZoneAccess::SCOPE, \App\Support\ZoneAccess::byZoneColumn('zone_id'));

        // Every entry gets its own claim-stub code.
        static::creating(function (self $r) {
            $r->stub_code ??= self::newStubCode();
        });
    }

    /** Characters that can't be misread on paper (no 0/O, 1/I/L). */
    const STUB_ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    /** A new unique stub code, e.g. "AY-7K3M9QXT". */
    public static function newStubCode(): string
    {
        do {
            $code = 'AY-';
            for ($i = 0; $i < 8; $i++) $code .= self::STUB_ALPHABET[random_int(0, strlen(self::STUB_ALPHABET) - 1)];
        } while (\Illuminate\Support\Facades\DB::table('eb_ayuda_recipients')->where('stub_code', $code)->exists());
        return $code;
    }

    /** Does this look like a stub code (as typed or scanned)? */
    public static function looksLikeStub(string $term): bool
    {
        return (bool) preg_match('/^AY-?[' . self::STUB_ALPHABET . ']{8}$/i', trim($term));
    }

    /** Scanned or typed code in its stored form ("ay7k3m9qxt" → "AY-7K3M9QXT"). */
    public static function normalizeStub(string $term): string
    {
        $t = strtoupper(str_replace('-', '', trim($term)));
        return 'AY-' . substr($t, 2);
    }

    /**
     * Entries that concern this citizen: given to them, received by them, or given
     * to their family or household.
     */
    public function scopeConcerning($q, Citizen $c)
    {
        $householdId = $c->familyId ? \Illuminate\Support\Facades\DB::table('eb_family')->where('id', $c->familyId)->value('householdId') : null;
        return $q->where(function ($w) use ($c, $householdId) {
            $w->where('eb_ayuda_recipients.citizen_id', $c->id)
              ->orWhere('eb_ayuda_recipients.claimed_by_citizen_id', $c->id);
            if ($c->familyId) $w->orWhere('eb_ayuda_recipients.family_id', $c->familyId);
            if ($householdId) $w->orWhere('eb_ayuda_recipients.household_id', $householdId);
        })->whereIn('eb_ayuda_recipients.ayuda_id', Ayuda::select('id'));
    }

    public function isClaimed(): bool
    {
        return $this->claimed_at !== null;
    }

    public function receiverName(): string
    {
        return $this->citizen?->full_name ?? ('Citizen #' . $this->citizen_id);
    }

    /** "HH-00012" / "FM-00005" / null for a citizen. */
    public function unitCode(): ?string
    {
        if ($this->household_id) return 'HH-' . str_pad($this->household_id, 5, '0', STR_PAD_LEFT);
        if ($this->family_id) return 'FM-' . str_pad($this->family_id, 5, '0', STR_PAD_LEFT);
        return null;
    }
}
