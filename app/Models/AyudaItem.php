<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One Inventory item given in an ayuda, with the quantity each recipient gets. */
class AyudaItem extends Model
{
    protected $table = 'eb_ayuda_items';

    protected $fillable = ['ayuda_id', 'item_id', 'quantity', 'name', 'unit', 'sort_order'];

    protected $casts = ['quantity' => 'integer'];

    public function ayuda()
    {
        return $this->belongsTo(Ayuda::class, 'ayuda_id');
    }

    public function item()
    {
        return $this->belongsTo(InventoryItem::class, 'item_id');
    }

    /** "5 kg Rice" */
    public function label(): string
    {
        return trim($this->quantity . ' ' . ($this->unit ? $this->unit . ' ' : '') . $this->name);
    }
}
