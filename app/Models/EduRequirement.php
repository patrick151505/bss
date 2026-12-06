<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One item on an Education Assistance program's checklist. */
class EduRequirement extends Model
{
    protected $table = 'eb_edu_requirements';

    protected $fillable = ['program_id', 'name', 'is_required', 'sort_order'];

    protected $casts = ['is_required' => 'boolean'];

    /** Suggested checklist for a new program. */
    const DEFAULTS = [
        ['Certificate of Enrollment / Registration', true],
        ['Latest report card or grades', true],
        ['Certificate of Indigency', true],
        ['School ID or any valid ID', true],
        ['2x2 ID picture', false],
    ];

    public function program()
    {
        return $this->belongsTo(EduProgram::class, 'program_id');
    }
}
