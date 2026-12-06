<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One ayuda (aid distribution): what is given (cash and/or goods), who gets it
 * (per citizen, per family or per household) and the rules that decide who
 * qualifies. The recipient list is a snapshot made from the rules.
 */
class Ayuda extends Model
{
    use SoftDeletes;

    protected $table = 'eb_ayuda';

    protected $fillable = [
        'name', 'description', 'distribution_date', 'aid_type', 'amount', 'goods', 'unit', 'claim_by', 'rules', 'status',
        'list_generated_at', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'distribution_date' => 'date',
        'amount'            => 'decimal:2',
        'rules'             => 'array',
        'list_generated_at' => 'datetime',
    ];

    const UNITS = [
        'citizen'   => 'Per citizen',
        'family'    => 'Per family',
        'household' => 'Per household',
    ];

    /** Singular noun for counts: "120 households". */
    const UNIT_NOUNS = ['citizen' => ['person', 'people'], 'family' => ['family', 'families'], 'household' => ['household', 'households']];

    /** What is given. Goods come from Inventory and are deducted per claim. */
    const AID_TYPES = [
        'cash'  => 'Cash',
        'goods' => 'Goods from Inventory',
        'both'  => 'Cash + goods',
    ];

    const CLAIM_BY = [
        'any'  => 'Any member can claim for the head',
        'head' => 'Only the head can claim',
    ];

    /** status => [label, tone] */
    const STATUSES = [
        'draft'  => ['Draft',        'gray'],
        'open'   => ['Distributing', 'green'],
        'closed' => ['Closed',       'blue'],
    ];

    // ── Relations ──────────────────────────────────────────────────────────
    public function recipients()
    {
        return $this->hasMany(AyudaRecipient::class, 'ayuda_id');
    }

    /** Inventory items given to each recipient. */
    public function items()
    {
        return $this->hasMany(AyudaItem::class, 'ayuda_id')->orderBy('sort_order')->orderBy('id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ── Helpers ────────────────────────────────────────────────────────────
    public function statusLabel(): string
    {
        return self::STATUSES[$this->status][0] ?? ucfirst((string) $this->status);
    }

    public function statusTone(): string
    {
        return self::STATUSES[$this->status][1] ?? 'gray';
    }

    public function unitLabel(): string
    {
        return self::UNITS[$this->unit] ?? $this->unit;
    }

    /** "1 household" / "12 households" */
    public function unitCount(int $n): string
    {
        [$one, $many] = self::UNIT_NOUNS[$this->unit] ?? ['recipient', 'recipients'];
        return number_format($n) . ' ' . ($n === 1 ? $one : $many);
    }

    public function isGroup(): bool
    {
        return in_array($this->unit, ['family', 'household'], true);
    }

    public function givesCash(): bool
    {
        return in_array($this->aid_type, ['cash', 'both'], true) && (float) $this->amount > 0;
    }

    public function givesGoods(): bool
    {
        return in_array($this->aid_type, ['goods', 'both'], true);
    }

    /** What each recipient gets: "₱1,000.00 + 5 kg Rice, 6 pcs Sardines". */
    public function givenLabel(): string
    {
        $goods = $this->givesGoods() && $this->items->isNotEmpty()
            ? $this->items->map->label()->implode(', ')
            : $this->goods;   // older ayuda typed as text
        return collect([
            $this->givesCash() ? '₱' . number_format((float) $this->amount, 2) : null,
            $goods,
        ])->filter()->implode(' + ') ?: '—';
    }

    /** The rules in plain words, e.g. ["Senior citizen (60+) or PWD", "Zone 1, Zone 2"]. */
    public function rulesSummary(): array
    {
        return \App\Support\AyudaRules::describe($this->rules ?? []);
    }
}
