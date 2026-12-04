<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\LeaveAccrualLog;
use App\Models\LeaveBalance;
use App\Models\LeaveRule;
use App\Models\LeaveType;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LeaveAccrualService
{
    /**
     * Tahakkuk bekleyen çalışan + izin türü kombinasyonları
     *
     * @param  array  $filters  ['department' => ..., 'rule_id' => ..., 'leave_type_id' => ...]
     */

    public static function pendingList(array $filters = []): array
    {
        $employees = Employee::with(['leaveRule'])
            ->where('is_active', 'active')
            ->whereNotNull('hired_on')
            ->whereNull('termination_date')
            ->when($filters['department'] ?? null,
                fn($q, $d) => $q->where('main_department_id', $d))
            ->when($filters['rule_id'] ?? null, function ($q, $ruleId) {
                $isDefault = LeaveRule::where('id', $ruleId)->value('is_default');

                if ($isDefault) {
                    // Varsayılan kural → atanmamış çalışanlar da dahil
                    $q->where(function ($q) use ($ruleId) {
                        $q->where('leave_rule_id', $ruleId)
                          ->orWhereNull('leave_rule_id');
                    });
                } else {
                    $q->where('leave_rule_id', $ruleId);
                }
            })
            ->get();

        $defaultRule = LeaveRule::where('is_default', 1)->first();

        $rows = [];

        foreach ($employees as $emp) {
            $rule = $emp->leaveRule ?? $defaultRule;

            if (!$rule || !$rule->is_active) {
                continue;
            }

            foreach ($rule->leaveTypes as $type) {
                if (!$type->is_active) {
                    continue;
                }

                if (!empty($filters['leave_type_id'])
                    && (int) $filters['leave_type_id'] !== (int) $type->leave_type_id) {
                    continue;
                }

                $accrual = self::checkAccrual($emp, $type, $rule);

                if ($accrual) {
                    $rows[] = $accrual;
                }
            }
        }

        return $rows;
    }

    /**
     * Tek çalışan + tür için tahakkuk gerekiyor mu?
     */
    private static function checkAccrual(Employee $emp, LeaveType $type, LeaveRule $rule): ?array
    {
        // 1. Kıdem kapısı
        $seniorityDays = (int) $emp->hired_on->diffInDays(now());

        if ($seniorityDays < (int) $type->min_seniority_days) {
            return null;
        }

        // 2. Dönem başlangıcı
        $periodStart = self::periodStart($emp, $type);

        if (!$periodStart) {
            return null;
        }

        // 3. Dönem başladı mı?
        if (now()->lt($periodStart)) {
            return null;
        }

        // 4. Bu dönem için zaten tahakkuk edilmiş mi?
        $exists = LeaveAccrualLog::where('employee_id', $emp->id)
            ->where('leave_type_id', $type->leave_type_id)
            ->where('period_start', $periodStart->toDateString())
            ->exists();

        if ($exists) {
            return null;
        }

        // 5. Gün sayısı
        $days = self::entitlementFor($emp, $type, $periodStart);

        if ($days <= 0) {
            return null;
        }

        return [
            'employee'     => $emp,
            'leave_type'   => $type,
            'rule'         => $rule,
            'period_start' => $periodStart,
            'year'         => (int) $periodStart->year,
            'days'         => $days,
        ];
    }

    /**
     * Dönem başlangıç tarihi
     */
    private static function periodStart(Employee $emp, LeaveType $type): ?Carbon
    {
        $now = now();

        // Temel nokta
        if ($type->accrual_anchor === 'hire_date') {
            $years = (int) $emp->hired_on->diffInYears($now);
            $base  = $emp->hired_on->copy()->addYears($years);
        } else {
            $base = Carbon::create($now->year, 1, 1);
        }

        // Periyoda göre dönem başı
        $start = match ($type->accrual_period) {
            'daily'   => $now->copy()->startOfDay(),
            'monthly' => $now->copy()->startOfMonth(),
            default   => $base->copy(),
        };

        // Dönem sonu ise
        if ($type->accrual_timing === 'period_end') {
            $start = match ($type->accrual_period) {
                'daily'   => $start->copy()->endOfDay(),
                'monthly' => $start->copy()->endOfMonth(),
                default   => $start->copy()->addYear()->subDay(),
            };
        }

        return $start;
    }

    /**
     * Gün sayısı hesabı
     */
    private static function entitlementFor(Employee $emp, LeaveType $type, Carbon $periodStart): float
    {
        $years = (int) $emp->hired_on->diffInYears($periodStart);

        // Kıdem kuralı
        if ($type->seniorityRules()->exists()) {
            $matched = $type->seniorityRules->first(fn($r) =>
                $years >= $r->min_year
                && ($r->max_year === null || $years <= $r->max_year)
            );

            $days = $matched ? (float) $matched->days : 0;
        } else {
            $days = (float) $type->default_days;
        }

        // Yaş istisnası
        if ($type->age_rule_enabled && $emp->birth_date) {
            $age = $emp->birth_date->age;

            if ($age < 18 || $age >= 50) {
                $days = max($days, 20);
            }
        }

        // Periyot bölme
        if ($type->accrual_period === 'monthly') {
            $days = round($days / 12, 2);
        } elseif ($type->accrual_period === 'daily') {
            $days = round($days / 365, 2);
        }

        // Maks. bakiye
        if ($type->max_balance !== null) {
            $current = (float) LeaveBalance::where('employee_id', $emp->id)
                ->where('leave_type_id', $type->leave_type_id)
                ->sum('remaining_balance');

            $days = min($days, max(0, (float) $type->max_balance - $current));
        }

        return round($days, 2);
    }

    /**
     * Tahakkuku uygula
     */
    public static function accrue(array $rows, string $trigger = 'manual', ?int $userId = null): array
    {
        $created = 0;
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($rows, $trigger, $userId, &$created, &$updated, &$skipped) {
            foreach ($rows as $row) {
                $emp  = $row['employee'];
                $type = $row['leave_type'];
                $year = $row['year'];

                // Race condition koruması
                $exists = LeaveAccrualLog::where('employee_id', $emp->id)
                    ->where('leave_type_id', $type->leave_type_id)
                    ->where('period_start', $row['period_start']->toDateString())
                    ->exists();

                if ($exists) {
                    $skipped++;
                    continue;
                }

                // Bakiye satırı
                $balance = LeaveBalance::firstOrCreate(
                    [
                        'employee_id'   => $emp->id,
                        'leave_type_id' => $type->leave_type_id,
                        'year'          => $year,
                    ],
                    ['entitlement_days' => 0, 'used_balance' => 0]
                );

                $isNew = $balance->wasRecentlyCreated;

                $balance->entitlement_days = round(
                    (float) $balance->entitlement_days + (float) $row['days'], 2
                );
                $balance->save();

                // Log
                LeaveAccrualLog::create([
                    'employee_id'   => $emp->id,
                    'leave_type_id' => $type->leave_type_id,
                    'leave_rule_id' => $row['rule']->id,
                    'year'          => $year,
                    'period_start'  => $row['period_start']->toDateString(),
                    'days'          => $row['days'],
                    'trigger'       => $trigger,
                    'created_by'    => $userId,
                ]);

                $isNew ? $created++ : $updated++;
            }
        });

        // Cache temizle
        \Cache::forget('leave_accrual_pending_' . md5(json_encode([])));

        return compact('created', 'updated', 'skipped');
    }

    /**
     * Bekleyen tahakkuk sayısı (banner için)
     */

}
