<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $leave_id
 * @property int $employee_id
 * @property int|null $company_id
 * @property int $leave_type_id
 * @property \Illuminate\Support\Carbon $start_date
 * @property \Illuminate\Support\Carbon|null $end_date
 * @property \Illuminate\Support\Carbon|null $start_time
 * @property \Illuminate\Support\Carbon|null $end_time
 * @property float $duration
 * @property string|null $location
 * @property string|null $reason
 * @property string $status
 * @property bool $advance_approved
 * @property \Illuminate\Support\Carbon|null $advance_approved_at
 * @property int|null $advance_approved_by
 * @property float $advance_days
 * @property int|null $approved_by
 * @property \Illuminate\Support\Carbon|null $approved_at
 * @property string|null $rejection_reason
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @property-read \App\Models\Employee|null $employee
 * @property-read \App\Models\LeaveType|null $leaveType
 * @property-read \App\Models\Employee|null $approver
 * @property-read \App\Models\Employee|null $advanceApprover
 */
class Leave extends Model
{
    protected $table = 'leaves';

    protected $primaryKey = 'leave_id';

    public $incrementing = true;

    protected $fillable = [
        'employee_id',
        'company_id',
        'leave_type_id',
        'start_date',
        'end_date',
        'start_time',
        'end_time',
        'duration',
        'location',
        'reason',
        'status',
        'advance_approved',
        'advance_approved_at',
        'advance_approved_by',
        'advance_days',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'document_path',
    ];

    protected $casts = [
        'start_date'          => 'date',
        'end_date'            => 'date',
        'start_time'          => 'datetime:H:i',
        'end_time'            => 'datetime:H:i',
        'approved_at'         => 'datetime',
        'advance_approved'    => 'boolean',
        'advance_approved_at' => 'datetime',
        'advance_days'        => 'float',
        'duration'            => 'float',
    ];

    // ── İlişkiler ──

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'id');
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id', 'leave_type_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'approved_by', 'id');
    }

    public function advanceApprover(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'advance_approved_by', 'id');
    }

    // ── Çakışma kontrolü ──

    /**
     * Aynı çalışanın çakışan izin talebi var mı?
     *
     * Çakışma kuralı:
     *   yeni.start <= mevcut.end  VE  yeni.end >= mevcut.start
     */
    public static function findOverlap(
        int $employeeId,
        string $startDate,
        ?string $endDate = null,
        ?int $excludeLeaveId = null
    ): ?self {
        $endDate = $endDate ?: $startDate;

        $query = self::where('employee_id', $employeeId)
            ->whereIn('status', ['pending', 'approved'])
            ->whereDate('start_date', '<=', $endDate)
            ->whereRaw('COALESCE(end_date, start_date) >= ?', [$startDate]);

        if ($excludeLeaveId) {
            $query->where('leave_id', '!=', $excludeLeaveId);
        }

        return $query->orderBy('start_date')->first();
    }

    /**
     * Çakışma mesajı
     */
    public static function overlapMessage(self $overlap): string
    {
        $start = $overlap->start_date?->format('d.m.Y') ?? '—';
        $end   = $overlap->end_date?->format('d.m.Y') ?? $start;
        $type  = $overlap->leaveType->name ?? 'İzin';
        $state = $overlap->status === 'approved' ? 'onaylı' : 'bekleyen';

        return "Bu çalışanın {$start} — {$end} tarihleri arasında zaten {$state} bir {$type} kaydı var.";
    }

    // ── Süre hesaplama ──

    /**
     * İzin gün sayısını hesapla (haftasonları hariç)
     */
    public function calculateDuration(): float
    {
        if (!$this->start_date || !$this->end_date) {
            return 0;
        }

        $start = \Carbon\Carbon::parse($this->start_date);
        $end   = \Carbon\Carbon::parse($this->end_date);
        $days  = 0;

        while ($start <= $end) {
            if (!$start->isWeekend()) {
                $days++;
            }
            $start->addDay();
        }

        return $days;
    }

    /**
     * Saatlik izin süresini hesapla
     */
    public function calculateHourlyDuration(): float
    {
        if (!$this->start_time || !$this->end_time) {
            return 0;
        }

        $start = \Carbon\Carbon::parse($this->start_time);
        $end   = \Carbon\Carbon::parse($this->end_time);

        return round($start->diffInMinutes($end, true) / 60, 2);
    }
}
