<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveBalance extends Model
{
    protected $table = 'leave_balances';

    protected $primaryKey = 'balance_id';

    public $incrementing = true;

    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'year',
        'total_balance',
        'used_balance',
        'remaining_balance',
    ];

    protected $casts = [
        'total_balance' => 'decimal:2',
        'used_balance' => 'decimal:2',
        'remaining_balance' => 'decimal:2',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'id');
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id', 'leave_type_id');
    }

    public function deduct(float $amount): void
    {
        $this->used_balance += $amount;
        $this->remaining_balance = $this->total_balance - $this->used_balance;
        $this->save();
    }

    public function refund(float $amount): void
    {
        $this->used_balance = max(0, $this->used_balance - $amount);
        $this->remaining_balance = $this->total_balance - $this->used_balance;
        $this->save();
    }
}
