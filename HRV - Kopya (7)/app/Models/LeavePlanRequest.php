<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeavePlanRequest extends Model
{
    protected $table = 'leave_plan_requests';

    protected $fillable = [
        'period_id', 'employee_id', 'leave_type_id',
        'start_date', 'end_date', 'duration',
        'priority', 'note', 'status', 'rejection_reason',
        'reviewed_by', 'reviewed_at', 'leave_id',
    ];

    protected $casts = [
        'start_date'  => 'date',
        'end_date'    => 'date',
        'reviewed_at' => 'datetime',
        'duration'    => 'float',
    ];

    public function period()
    {
        return $this->belongsTo(LeavePlanPeriod::class, 'period_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'id');
    }

    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id', 'leave_type_id');
    }

    public function leave()
    {
        return $this->belongsTo(Leave::class, 'leave_id', 'leave_id');
    }
}
