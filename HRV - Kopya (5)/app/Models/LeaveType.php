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
        'name',
        'code',
        'description',
        'unit',
        'day_type',                 // ← eklendi
        'default_balance',
        'color',
        'icon',
        'used_in_annual_leave',     // ← bu da eksikti
        'module',                   // ← bu da eksikti
        'is_active',
    ];
    protected $casts = [
        'is_active'        => 'boolean',
        'default_balance'  => 'float',
    ];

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
