<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeavePlanPeriod extends Model
{
    protected $table = 'leave_plan_periods';

    protected $fillable = [
        'year', 'title', 'opens_at', 'closes_at', 'status', 'description', 'created_by',
    ];

    protected $casts = [
        'opens_at'  => 'date',
        'closes_at' => 'date',
    ];

    public function requests()
    {
        return $this->hasMany(LeavePlanRequest::class, 'period_id');
    }

    public function isOpen(): bool
    {
        return $this->status === 'open'
            && now()->between($this->opens_at, $this->closes_at->endOfDay());
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'open')
            ->whereDate('opens_at', '<=', now())
            ->whereDate('closes_at', '>=', now());
    }
}
