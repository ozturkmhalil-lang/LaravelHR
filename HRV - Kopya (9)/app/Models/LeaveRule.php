<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveRule extends Model
{
    protected $table = 'leave_rules';

    protected $fillable = [
        'code',
        'name',
        'description',
        'is_active',
        'sort_order',
        'created_by',
        'is_default',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
        'is_default' => 'boolean',
    ];

    public function leaveTypes(): HasMany
    {
        return $this->hasMany(LeaveType::class, 'rule_id', 'id');
    }

    public function creator()
    {
        return $this->belongsTo(Employee::class, 'created_by', 'id');
    }
}
