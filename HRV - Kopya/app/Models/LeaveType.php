<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveType extends Model
{
    protected $table = 'leave_types';

    protected $primaryKey = 'leave_type_id';

    public $incrementing = true;

    protected $fillable = [
        'name',
        'code',
        'unit',
        'default_balance',
        'color',
        'icon',
        'is_active',
        'day_type',
        'used_in_annual_leave',
        'module',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'default_balance' => 'decimal:2',
        'used_in_annual_leave' => 'boolean',
    ];

    public function leaves(): HasMany
    {
        return $this->hasMany(Leave::class, 'leave_type_id', 'leave_type_id');
    }

    public function balances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class, 'leave_type_id', 'leave_type_id');
    }
}
