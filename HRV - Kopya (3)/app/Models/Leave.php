<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class Leave extends Model
{
    protected $table = 'leaves';

    protected $primaryKey = 'leave_id';

    public $incrementing = true;

    protected $fillable = [
        'employee_id',
        'company_id',
        'leave_type_id',
        'start_date',
        'end_date',
        'start_time',
        'end_time',
        'duration',
        'location',
        'reason',
        'status',
        'approved_by',
        'approved_at',
        'rejection_reason',   // ← eklendi
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
        'approved_at' => 'datetime',
        'duration' => 'float',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'id');
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id', 'leave_type_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'approved_by', 'id');
    }
}
