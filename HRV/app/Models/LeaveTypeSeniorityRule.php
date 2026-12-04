<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveTypeSeniorityRule extends Model
{
    protected $table = 'leave_type_seniority_rules';

    protected $fillable = [
        'leave_type_id',
        'min_year',
        'max_year',
        'days',
        'sort_order',
    ];

    protected $casts = [
        'min_year'   => 'integer',
        'max_year'   => 'integer',
        'days'       => 'float',
        'sort_order' => 'integer',
    ];

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id', 'leave_type_id');
    }
}
