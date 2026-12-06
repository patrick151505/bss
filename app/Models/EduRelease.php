<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Assistance handed to a beneficiary (amount, date, who received it). */
class EduRelease extends Model
{
    protected $table = 'eb_edu_releases';

    protected $fillable = ['application_id', 'amount', 'released_on', 'received_by', 'reference', 'remarks', 'created_by'];

    protected $casts = [
        'amount'      => 'decimal:2',
        'released_on' => 'date',
    ];

    public function application()
    {
        return $this->belongsTo(EduApplication::class, 'application_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
