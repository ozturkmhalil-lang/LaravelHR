<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Shift;
use Carbon\Carbon;

class WorkingDayService
{
    /**
     * Çalışanın vardiyasına göre iş günü sayısı
     *
     * @param  Employee|null $employee  null ise varsayılan (hafta sonu hariç)
     */
    public static function countWorkingDays(
        ?Employee $employee,
        Carbon $start,
        Carbon $end
    ): float {
        $shift = $employee?->shift;

        // Vardiya yoksa varsayılan: Pzt-Cum
        if (!$shift) {
            $shift = Shift::where('code', 'STANDARD')->first();
        }

        // Tatil günleri (aralıkta)
        $holidays = Holiday::where('is_active', true)
            ->whereBetween('date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->pluck('date')
            ->map(fn($d) => Carbon::parse($d)->format('Y-m-d'))
            ->toArray();

        $days   = 0;
        $cursor = $start->copy()->startOfDay();
        $limit  = $end->copy()->startOfDay();

        while ($cursor <= $limit) {
            $isWorking = $shift
                ? $shift->isWorkingDay($cursor)
                : !$cursor->isWeekend();

            $isHoliday = in_array($cursor->format('Y-m-d'), $holidays, true);

            if ($isWorking && !$isHoliday) {
                $days++;
            }

            $cursor->addDay();
        }

        return (float) $days;
    }

    /**
     * Aralıktaki tatil günleri (vardiyaya göre)
     */
    public static function holidaysInRange(Carbon $start, Carbon $end): array
    {
        return Holiday::where('is_active', true)
            ->whereBetween('date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->get()
            ->map(fn($h) => [
                'date' => Carbon::parse($h->date)->format('Y-m-d'),
                'name' => $h->name ?? 'Tatil',
            ])
            ->toArray();
    }
}
