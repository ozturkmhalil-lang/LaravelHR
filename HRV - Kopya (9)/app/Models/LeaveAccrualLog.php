<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveAccrualLog extends Model
{
    protected $table = 'leave_accrual_logs';

    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'leave_rule_id',
        'year',
        'period_start',
        'days',
        'trigger',
        'created_by',
    ];

    protected $casts = [
        'year'         => 'integer',
        'period_start' => 'date',
        'days'         => 'float',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'id');
    }

    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id', 'leave_type_id');
    }
}
