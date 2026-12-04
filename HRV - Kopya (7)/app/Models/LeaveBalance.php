<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $balance_id
 * @property int $employee_id
 * @property int $leave_type_id
 * @property int $year
 * @property float $total_balance
 * @property float $used_balance
 * @property float $remaining_balance
 * @property bool $allow_advance
 * @property int $max_advance_days
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @property-read \App\Models\Employee|null $employee
 * @property-read \App\Models\LeaveType|null $leaveType
 */
class LeaveBalance extends Model
{
    protected $table = 'leave_balances';

    protected $primaryKey = 'balance_id';

    public $incrementing = true;

    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'year',
        'carried_over_days',   // yeni
        'entitlement_days',    // yeni
        'used_balance',
        'allow_advance',
        'max_advance_days',
        'carry_over_applied',
    ];

    protected $casts = [
        'year'              => 'integer',
        'carried_over_days' => 'float',
        'entitlement_days'  => 'float',
        'total_balance'     => 'float',
        'used_balance'      => 'float',
        'remaining_balance' => 'float',
        'allow_advance'     => 'boolean',
        'max_advance_days'  => 'integer',
        'carry_over_applied' => 'boolean',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'id');
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id', 'leave_type_id');
    }

    /**
     * Bakiye düş
     */
    public function deduct(float $amount): void
    {
        $this->used_balance += $amount;
        $this->save();   // remaining_balance DB'de otomatik
    }

    /**
     * Bakiye iade
     */
    public function refund(float $amount): void
    {
        $this->used_balance = max(0, $this->used_balance - $amount);
        $this->save();
    }
}
