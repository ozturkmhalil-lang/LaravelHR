<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $code
 * @property string|null $start_time
 * @property string|null $end_time
 * @property string|null $lunch_start
 * @property string|null $lunch_end
 * @property int $lunch_minutes
 * @property string|null $break_start
 * @property string|null $break_end
 * @property int $break_minutes
 * @property float $daily_hours
 * @property float $weekly_hours
 * @property bool $is_night_shift
 * @property bool $is_flexible
 * @property int $flex_tolerance_minutes
 * @property string|null $description
 * @property bool $mon
 * @property bool $tue
 * @property bool $wed
 * @property bool $thu
 * @property bool $fri
 * @property bool $sat
 * @property bool $sun
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\Employee[] $employees
 * @property-read string $time_range
 * @property-read string|null $lunch_range
 * @property-read string|null $break_range
 */
class Shift extends Model
{
    protected $table = 'shifts';

    protected $fillable = [
        'name', 'code',
        'start_time', 'end_time',
        'lunch_start', 'lunch_end', 'lunch_minutes',
        'break_start', 'break_end', 'break_minutes',
        'daily_hours', 'weekly_hours',
        'is_night_shift', 'is_flexible', 'flex_tolerance_minutes',
        'description',
        'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun',
        'is_active',
    ];

    protected $casts = [
        'mon'                    => 'boolean',
        'tue'                    => 'boolean',
        'wed'                    => 'boolean',
        'thu'                    => 'boolean',
        'fri'                    => 'boolean',
        'sat'                    => 'boolean',
        'sun'                    => 'boolean',
        'is_active'              => 'boolean',
        'is_night_shift'         => 'boolean',
        'is_flexible'            => 'boolean',
        'lunch_minutes'          => 'integer',
        'break_minutes'          => 'integer',
        'flex_tolerance_minutes' => 'integer',
        'daily_hours'            => 'float',
        'weekly_hours'           => 'float',
    ];

    // ── İlişkiler ──

    public function employees()
    {
        return $this->hasMany(Employee::class, 'shift_id', 'id');
    }

    // ── Çalışma günü ──

    /**
     * Belirli bir gün çalışma günü mü?
     */
    public function isWorkingDay(Carbon $date): bool
    {
        $map = [
            1 => 'mon', 2 => 'tue', 3 => 'wed', 4 => 'thu',
            5 => 'fri', 6 => 'sat', 7 => 'sun',
        ];

        $field = $map[$date->dayOfWeekIso] ?? null;

        return $field ? (bool) $this->{$field} : false;
    }

    /**
     * Haftalık çalışma günü sayısı
     */
    public function workingDaysCount(): int
    {
        return collect(['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'])
            ->filter(fn($d) => (bool) $this->{$d})
            ->count();
    }

    /**
     * Çalışma günleri (kısa adlar)
     */
    public function workingDayLabels(): array
    {
        $map = [
            'mon' => 'Pzt', 'tue' => 'Sal', 'wed' => 'Çar', 'thu' => 'Per',
            'fri' => 'Cum', 'sat' => 'Cmt', 'sun' => 'Paz',
        ];

        $result = [];

        foreach ($map as $field => $label) {
            if ((bool) $this->{$field}) {
                $result[] = $label;
            }
        }

        return $result;
    }

    // ── Süre hesaplama ──

    /**
     * Toplam mola süresi (dakika)
     */
    public function totalBreakMinutes(): int
    {
        return (int) $this->lunch_minutes + (int) $this->break_minutes;
    }

    /**
     * Net çalışma süresi (dakika) — molalar düşülmüş
     */
    public function netMinutes(): int
    {
        if (!$this->start_time || !$this->end_time) {
            return 0;
        }

        $start = Carbon::parse($this->start_time);
        $end   = Carbon::parse($this->end_time);

        // Gece vardiyası — bitiş ertesi gün
        if ($end->lt($start)) {
            $end->addDay();
        }

        $total  = $start->diffInMinutes($end);
        $total -= $this->totalBreakMinutes();

        return max(0, (int) $total);
    }

    /**
     * Net çalışma süresi (saat)
     */
    public function netHours(): float
    {
        return round($this->netMinutes() / 60, 2);
    }

    /**
     * Brüt çalışma süresi (dakika) — molalar dahil
     */
    public function grossMinutes(): int
    {
        if (!$this->start_time || !$this->end_time) {
            return 0;
        }

        $start = Carbon::parse($this->start_time);
        $end   = Carbon::parse($this->end_time);

        if ($end->lt($start)) {
            $end->addDay();
        }

        return (int) $start->diffInMinutes($end);
    }

    /**
     * Haftalık net çalışma süresi (saat)
     */
    public function weeklyNetHours(): float
    {
        return round($this->netHours() * $this->workingDaysCount(), 2);
    }

    // ── Accessor'lar ──

    /**
     * Saat aralığı: 09:00 — 18:00
     */
    public function getTimeRangeAttribute(): string
    {
        if (!$this->start_time || !$this->end_time) {
            return '—';
        }

        return substr($this->start_time, 0, 5) . ' — ' . substr($this->end_time, 0, 5);
    }

    /**
     * Yemek molası aralığı
     */
    public function getLunchRangeAttribute(): ?string
    {
        if (!$this->lunch_start || !$this->lunch_end) {
            return null;
        }

        return substr($this->lunch_start, 0, 5) . ' — ' . substr($this->lunch_end, 0, 5);
    }

    /**
     * Ara mola aralığı
     */
    public function getBreakRangeAttribute(): ?string
    {
        if (!$this->break_start || !$this->break_end) {
            return null;
        }

        return substr($this->break_start, 0, 5) . ' — ' . substr($this->break_end, 0, 5);
    }

    /**
     * Çalışma günleri özeti: "Pzt, Sal, Çar, Per, Cum"
     */
    public function getWorkingDaysLabelAttribute(): string
    {
        $labels = $this->workingDayLabels();

        return count($labels) > 0 ? implode(', ', $labels) : '—';
    }

    // ── Scope'lar ──

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeNightShift($query)
    {
        return $query->where('is_night_shift', true);
    }
}
