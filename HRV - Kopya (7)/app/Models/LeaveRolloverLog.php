<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRolloverLog extends Model
{
    protected $table = 'leave_rollover_logs';

    protected $fillable = [
        'from_year',
        'to_year',
        'user_id',
        'created_count',
        'updated_count',
        'skipped_count',
        'details',
    ];

    protected $casts = [
        'from_year'     => 'integer',
        'to_year'       => 'integer',
        'created_count' => 'integer',
        'updated_count' => 'integer',
        'skipped_count' => 'integer',
        'details'       => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'user_id', 'id');
    }
}
