<?php

namespace App\Services;

use App\Models\LeaveBalance;
use App\Models\LeaveType;
use Carbon\Carbon;

class LeaveBalanceService
{
    /**
     * İzin talebi bakiyeyi aşıyor mu?
     * Bakiye, cari yıl ve önceki tüm yılların toplamından hesaplanır.
     */
    public static function check(
        int $leaveTypeId,
        int $employeeId,
        string $startDate,
        float $duration,
        ?int $excludeLeaveId = null
    ): array {
        $type = LeaveType::find($leaveTypeId);

        if (!$type) {
            return [
                'ok' => false, 'requires_approval' => false,
                'remaining' => 0, 'duration' => $duration,
                'advance_days' => 0, 'max_advance' => 0,
                'message' => 'İzin türü bulunamadı.',
            ];
        }

        $year = Carbon::parse($startDate)->year;

        // ══════════════════════════════════════
        // BAKİYE SORGUSU (cari yıl ve öncesi)
        // ══════════════════════════════════════
        $balanceQuery = LeaveBalance::where('employee_id', $employeeId)
            ->where('leave_type_id', $leaveTypeId)
            ->where('year', '<=', $year);

        // Hiç bakiye kaydı yoksa engelle (sadece bakiyeden düşen türler)
        if ($type->used_in_annual_leave && !(clone $balanceQuery)->exists()) {
            return [
                'ok' => false, 'requires_approval' => false,
                'remaining' => 0, 'duration' => $duration,
                'advance_days' => 0, 'max_advance' => 0,
                'message' => $year . ' yılı için izin bakiyesi tanımlı değil. '
                           . 'Önce yıl açılışı yapılmalı veya bakiye atanmalıdır.',
            ];
        }

        // Kümülatif kalan
        $remaining = (float) (clone $balanceQuery)->sum('remaining_balance');

        // Avans ayarları cari yılın satırından okunur
        $balance = LeaveBalance::where('employee_id', $employeeId)
            ->where('leave_type_id', $leaveTypeId)
            ->where('year', $year)
            ->first();

        // Bakiye yeterli
        if ($remaining >= $duration) {
            return [
                'ok' => true, 'requires_approval' => false,
                'remaining' => $remaining, 'duration' => $duration,
                'advance_days' => 0, 'max_advance' => 0,
                'message' => '',
            ];
        }

        $advanceDays = round($duration - $remaining, 2);
        $unitLabel   = $type->unit === 'hour' ? 'saat' : 'gün';

        // ── Avans ayarı: kişi bazlı, yoksa tür varsayılanı ──
        $allowAdvance = $balance ? (bool) $balance->allow_advance : false;
        $maxAdvance   = $balance ? (float) $balance->max_advance_days : 0;

        if (!$allowAdvance && ($type->allow_advance ?? false)) {
            $allowAdvance = true;
            $maxAdvance   = (float) ($type->max_advance_days ?? 0);
        }

        // Avans kapalı → engelle
        if (!$allowAdvance) {
            return [
                'ok' => false, 'requires_approval' => false,
                'remaining' => $remaining, 'duration' => $duration,
                'advance_days' => $advanceDays, 'max_advance' => 0,
                'message' => 'Yetersiz izin bakiyesi. Kalan: ' . $remaining
                           . ' ' . $unitLabel . ', talep: ' . $duration . ' ' . $unitLabel
                           . '. Bu çalışan için avans izin tanımlı değil.',
            ];
        }

        // Limit aşıldı → engelle
        if ($advanceDays > $maxAdvance) {
            return [
                'ok' => false, 'requires_approval' => false,
                'remaining' => $remaining, 'duration' => $duration,
                'advance_days' => $advanceDays, 'max_advance' => $maxAdvance,
                'message' => 'Avans limiti aşıldı. Kalan: ' . $remaining
                           . ' ' . $unitLabel . ', talep: ' . $duration . ' ' . $unitLabel
                           . '. En fazla ' . $maxAdvance . ' ' . $unitLabel . ' avans verilebilir.',
            ];
        }

        // Avans onayı gerekiyor
        return [
            'ok' => true, 'requires_approval' => true,
            'remaining' => $remaining, 'duration' => $duration,
            'advance_days' => $advanceDays, 'max_advance' => $maxAdvance,
            'message' => 'Bu izin bakiyenizi ' . $advanceDays . ' ' . $unitLabel . ' eksiye düşürecek.',
        ];
    }

    /**
     * Onay metni
     */
    public static function advanceConsentText(float $advanceDays, float $maxAdvance, string $unitLabel = 'gün'): string
    {
        return 'Bu izin talebini onayladığımda, ' . $advanceDays . ' ' . $unitLabel . ' izin bakiyemi avans olarak kullanmış olacağım. '
             . 'Kalan bakiyem eksiye düşecek ve ileride hak edeceğim izinlerden düşülecektir. '
             . 'Avans limitim ' . $maxAdvance . ' ' . $unitLabel . 'dır. Bu durumu kabul ediyorum.';
    }
}
