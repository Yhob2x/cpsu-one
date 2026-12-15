<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Display copy of what HRIS last reported; HRIS is the source and nothing here is edited by hand. */
#[Fillable([
    'employee_number', 'campus', 'office', 'employee_category',
    'employment_status', 'position_title', 'official_phone', 'photo_path',
])]
class EmployeeProfile extends Model
{
    public const CATEGORIES = ['faculty' => 'Faculty', 'non_teaching' => 'Non-Teaching Personnel'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
