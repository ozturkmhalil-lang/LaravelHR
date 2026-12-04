<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $leave_type_id
 * @property string $name
 * @property string $code
 * @property string|null $description
 * @property string $unit
 * @property float|null $default_balance
 * @property string|null $color
 * @property string|null $icon
 * @property bool $is_active
 * @property bool $allow_advance
 * @property float $max_advance_days
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\Leave[] $leaves
 */
class LeaveType extends Model
{
    protected $table = 'leave_types';

    protected $primaryKey = 'leave_type_id';

    public $incrementing = true;

    protected $fillable = [
        'rule_id',
        'name',
        'code',
        'unit',
        'day_type',
        'default_days',
        'age_rule_enabled',
        'max_balance',
        'allows_half_day',
        'negative_days',
        'negative_unlimited',
        'accrual_period',
        'accrual_timing',
        'accrual_anchor',
        'requires_document',
        'requires_substitute',
        'min_request_days',
        'advance_notice_days',
        'allows_backdated',
        'used_in_annual_leave',
        'module',
        'color',
        'icon',
        'is_active',
        'min_seniority_days',
        'requires_approval',
        'auto_approve_after_days',
    ];

    protected $casts = [
        'is_active'            => 'boolean',
        'default_days'         => 'float',
        'age_rule_enabled'     => 'boolean',
        'max_balance'          => 'float',
        'allows_half_day'      => 'boolean',
        'negative_days'        => 'float',
        'negative_unlimited'   => 'boolean',
        'requires_document'    => 'boolean',
        'requires_substitute'  => 'boolean',
        'min_request_days'     => 'float',
        'advance_notice_days'  => 'integer',
        'allows_backdated'     => 'boolean',
        'used_in_annual_leave' => 'boolean',
        'min_seniority_days' => 'integer',
        'requires_approval'       => 'boolean',
        'auto_approve_after_days' => 'integer',
    ];

    public function seniorityRules()
    {
        return $this->hasMany(LeaveTypeSeniorityRule::class, 'leave_type_id', 'leave_type_id')
            ->orderBy('sort_order');
    }

    public function rule()
    {
        return $this->belongsTo(LeaveRule::class, 'rule_id', 'id');
    }
    public function leaves(): HasMany
    {
        return $this->hasMany(Leave::class, 'leave_type_id', 'leave_type_id');
    }

    /**
     * İkon sınıfını normalize eder: "ti-thermometer" → "ti ti-thermometer"
     */
    public function getIconClassAttribute(): string
    {
        $icon = $this->icon ?: 'ti-calendar-event';
        $icon = preg_replace('/^ti\s+/', '', $icon);

        return 'ti ' . $icon;
    }
}
