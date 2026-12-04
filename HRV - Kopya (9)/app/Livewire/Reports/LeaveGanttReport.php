<?php

namespace App\Livewire\Reports;

use App\Models\Employee;
use App\Models\Leave;
use App\Models\LeaveType;
use App\Models\LeaveBalance;
use App\Services\WorkingDayService;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;
use Carbon\Carbon;

class LeaveGanttReport extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $year;
    public $filterMonth = '';
    public $filterDepartment = '';
    public $filterLeaveType = '';
    public $filterStatus = 'approved';
    public $search = '';
    public $perPage = 25;
    public $zoom = 'month';
    public $onlyWithLeaves = true;

    public function mount()
    {
        $this->year = (int) request()->query('year', now()->year);
    }

    // ══════════════════════════════════════
    // BAKİYE ÖZETİ
    // ══════════════════════════════════════

    /**
     * Çalışan bazlı bakiye özeti
     *   total     → seçili yıl ve öncesi hakediş − önceki yıl kullanımları
     *   used      → seçili yılda kullanılan
     *   remaining → total − used
     */
    #[Computed]
    public function balanceSummary()
    {
        $employees = collect($this->employeesPaginated->items());

        if ($employees->isEmpty()) {
            return collect();
        }

        // Yıllık izin hesabına dahil tek tür
        $annualTypeId = LeaveType::where('used_in_annual_leave', 1)->value('leave_type_id');

        if (!$annualTypeId) {
            return collect();
        }

        $ids = $employees->pluck('id')->all();

        // Seçili yıl ve öncesi: toplam hakediş + toplam kullanım
        $totals = LeaveBalance::whereIn('employee_id', $ids)
            ->where('leave_type_id', $annualTypeId)
            ->where('year', '<=', $this->year)
            ->selectRaw('employee_id, SUM(entitlement_days) as entitlement, SUM(used_balance) as used')
            ->groupBy('employee_id')
            ->get()
            ->keyBy('employee_id');

        // Seçili yılda kullanılan
        $usedThisYear = LeaveBalance::whereIn('employee_id', $ids)
            ->where('leave_type_id', $annualTypeId)
            ->where('year', $this->year)
            ->pluck('used_balance', 'employee_id');

        return $employees->mapWithKeys(function ($emp) use ($totals, $usedThisYear) {
            $row = $totals[$emp->id] ?? null;

            $entitlement = (float) ($row->entitlement ?? 0);
            $usedTotal   = (float) ($row->used ?? 0);
            $thisYear    = (float) ($usedThisYear[$emp->id] ?? 0);

            $usedBefore = $usedTotal - $thisYear;
            $opening    = $entitlement - $usedBefore;
            $remaining  = $opening - $thisYear;

            return [$emp->id => [
                'total'     => round($opening, 1),
                'used'      => round($thisYear, 1),
                'remaining' => round($remaining, 1),
            ]];
        });
    }

    // ══════════════════════════════════════
    // BAR OLUŞTURMA (ay sınırlarında böler)
    // ══════════════════════════════════════

    /**
     * Bir izni ay sınırlarında bölerek bar dizisi üretir.
     * Kasım sonu → Aralık başı geçişlerinde her ay kendi gün sayısını gösterir.
     */
    private function buildBarsForLeave(Leave $leave, Employee $employee, Carbon $rangeStart, Carbon $rangeEnd): array
    {
        $leaveStart = Carbon::parse($leave->start_date);
        $leaveEnd   = $leave->end_date ? Carbon::parse($leave->end_date) : $leaveStart->copy();

        $visStart = $leaveStart->copy()->max($rangeStart);
        $visEnd   = $leaveEnd->copy()->min($rangeEnd);

        if ($visStart->gt($visEnd)) {
            return [];
        }

        $bars    = [];
        $cursor  = $visStart->copy();
        $isFirst = true;

        while ($cursor->lte($visEnd)) {
            $monthEnd = $cursor->copy()->endOfMonth();
            $segEnd   = $monthEnd->lt($visEnd) ? $monthEnd->copy() : $visEnd->copy();

            $offset = (int) round($rangeStart->diffInDays($cursor));
            $length = (int) round($cursor->diffInDays($segEnd)) + 1;

            // Bu segmentteki iş günü sayısı
            $segDays = WorkingDayService::countForLeaveType(
                $employee,
                $leave->leaveType,
                $cursor->copy(),
                $segEnd->copy()
            );

            $bars[] = [
                'id'       => $leave->leave_id . '-' . $cursor->format('Ym'),
                'name'     => $leave->leaveType->name ?? 'İzin',
                'color'    => $leave->leaveType->color ?? '#4A6CF7',
                'status'   => $leave->status,
                'left'     => $offset * $this->dayWidth,
                'width'    => max($length * $this->dayWidth, 3),
                'start'    => $cursor->format('d.m.Y'),
                'end'      => $segEnd->format('d.m.Y'),
                'days'     => $length,
                'duration' => $segDays,
                'unit'     => $leave->leaveType->unit ?? 'day',
                'is_first' => $isFirst,
                'is_last'  => $segEnd->equalTo($visEnd),
            ];

            $isFirst = false;
            $cursor  = $segEnd->copy()->addDay();
        }

        return $bars;
    }

    // ══════════════════════════════════════
    // YARDIMCI COMPUTED'LAR
    // ══════════════════════════════════════

    #[Computed]
    public function years()
    {
        return range(now()->year - 2, now()->year + 1);
    }

    #[Computed]
    public function months()
    {
        return [
            1  => 'Ocak',
            2  => 'Şubat',
            3  => 'Mart',
            4  => 'Nisan',
            5  => 'Mayıs',
            6  => 'Haziran',
            7  => 'Temmuz',
            8  => 'Ağustos',
            9  => 'Eylül',
            10 => 'Ekim',
            11 => 'Kasım',
            12 => 'Aralık',
        ];
    }

    #[Computed]
    public function leaveTypes()
    {
        return LeaveType::where('is_active', true)->orderBy('name')->get();
    }

    #[Computed]
    public function departments()
    {
        return Employee::whereNotNull('main_department_id')
            ->where('main_department_id', '!=', '')
            ->distinct()
            ->orderBy('main_department_id')
            ->pluck('main_department_id');
    }

    #[Computed]
    public function rangeStart(): Carbon
    {
        if ($this->zoom === 'day' && $this->filterMonth) {
            return Carbon::create($this->year, (int) $this->filterMonth, 1)->startOfDay();
        }

        return Carbon::create($this->year, 1, 1)->startOfDay();
    }

    #[Computed]
    public function rangeEnd(): Carbon
    {
        if ($this->zoom === 'day' && $this->filterMonth) {
            return Carbon::create($this->year, (int) $this->filterMonth, 1)->endOfMonth()->startOfDay();
        }

        return Carbon::create($this->year, 12, 31)->startOfDay();
    }

    #[Computed]
    public function daysInYear()
    {
        return (int) round($this->rangeStart->diffInDays($this->rangeEnd)) + 1;
    }

    #[Computed]
    public function dayWidth()
    {
        return match ($this->zoom) {
            'day'   => 22,
            'week'  => 6,
            default => 4,
        };
    }

    #[Computed]
    public function timelineWidth()
    {
        return $this->daysInYear * $this->dayWidth;
    }

    #[Computed]
    public function dayHeaders()
    {
        $headers = [];
        $start   = $this->rangeStart;
        $days    = $this->daysInYear;

        for ($d = 0; $d < $days; $d++) {
            $date = $start->copy()->addDays($d);

            $headers[] = [
                'day'       => $date->day,
                'weekday'   => $date->dayOfWeekIso,
                'month'     => $date->month,
                'isWeekend' => $date->isWeekend(),
                'left'      => $d * $this->dayWidth,
            ];
        }

        return $headers;
    }

    #[Computed]
    public function monthHeaders()
    {
        $headers = [];
        $start   = $this->rangeStart;
        $end     = $this->rangeEnd;

        $months = ($this->zoom === 'day' && $this->filterMonth)
            ? [(int) $this->filterMonth]
            : range(1, 12);

        foreach ($months as $m) {
            $monthStart = Carbon::create($this->year, $m, 1)->startOfDay();
            $monthEnd   = $monthStart->copy()->endOfMonth()->startOfDay();

            if ($monthEnd->lt($start) || $monthStart->gt($end)) {
                continue;
            }

            $visibleStart = $monthStart->lt($start) ? $start->copy() : $monthStart->copy();
            $visibleEnd   = $monthEnd->gt($end) ? $end->copy() : $monthEnd->copy();

            $offset = (int) round($start->diffInDays($visibleStart));
            $days   = (int) round($visibleStart->diffInDays($visibleEnd)) + 1;

            $headers[] = [
                'name'  => $monthStart->translatedFormat('M'),
                'full'  => $monthStart->translatedFormat('F'),
                'left'  => $offset * $this->dayWidth,
                'width' => $days * $this->dayWidth,
            ];
        }

        return $headers;
    }

    #[Computed]
    public function weekHeaders()
    {
        $headers = [];
        $start   = $this->rangeStart;
        $end     = $this->rangeEnd;

        $cursor = $start->copy()->startOfWeek(Carbon::MONDAY);
        $weekNo = 1;

        while ($weekNo <= 54) {
            $weekStart = $cursor->copy()->max($start);
            $weekEnd   = $cursor->copy()->endOfWeek(Carbon::SUNDAY);

            if ($weekStart->gt($end)) break;

            $visibleEnd = $weekEnd->gt($end) ? $end->copy() : $weekEnd->copy();

            $offset = (int) round($start->diffInDays($weekStart));
            $days   = (int) round($weekStart->diffInDays($visibleEnd)) + 1;

            $headers[] = [
                'name'  => 'H' . $weekNo,
                'left'  => $offset * $this->dayWidth,
                'width' => $days * $this->dayWidth,
            ];

            $cursor->addWeek();
            $weekNo++;
        }

        return $headers;
    }

    // ══════════════════════════════════════
    // ÇALIŞAN SORGUSU
    // ══════════════════════════════════════

    private function employeeQuery()
    {
        $query = Employee::query()
            ->select('id', 'first_name', 'sur_name', 'employee_id', 'main_department_id', 'photo', 'shift_id')
            ->with('shift')
            ->where(function ($q) {
                $q->where('is_active', 'active')
                  ->orWhereNull('is_active');
            });

        if ($this->search) {
            $query->searchByName($this->search);
        }

        if ($this->filterDepartment) {
            $query->where('main_department_id', $this->filterDepartment);
        }

        // ── Sadece izni olan çalışanlar ──
        if ($this->onlyWithLeaves) {
            $rangeStart = $this->rangeStart->format('Y-m-d');
            $rangeEnd   = $this->rangeEnd->format('Y-m-d');

            $leaveQuery = Leave::query()
                ->select('employee_id')
                ->whereDate('start_date', '<=', $rangeEnd)
                ->where(function ($q) use ($rangeStart) {
                    $q->whereDate('end_date', '>=', $rangeStart)
                      ->orWhere(function ($q2) use ($rangeStart) {
                          $q2->whereNull('end_date')
                             ->whereDate('start_date', '>=', $rangeStart);
                      });
                });

            if ($this->filterStatus !== 'all') {
                $leaveQuery->where('status', $this->filterStatus);
            }

            if ($this->filterLeaveType) {
                $leaveQuery->where('leave_type_id', $this->filterLeaveType);
            }

            $query->whereIn('id', $leaveQuery);
        }

        return $query->orderBy('first_name')->orderBy('sur_name');
    }

    #[Computed]
    public function employeesPaginated()
    {
        return $this->employeeQuery()->paginate($this->perPage);
    }

    // ══════════════════════════════════════
    // SATIRLAR
    // ══════════════════════════════════════

    #[Computed]
    public function rows()
    {
        $rangeStart = $this->rangeStart;
        $rangeEnd   = $this->rangeEnd;

        $employees = collect($this->employeesPaginated->items());

        if ($employees->isEmpty()) {
            return collect();
        }

        $leaveQuery = Leave::with('leaveType')
            ->whereIn('employee_id', $employees->pluck('id'))
            ->where(function ($q) use ($rangeStart, $rangeEnd) {
                $q->whereDate('start_date', '<=', $rangeEnd->format('Y-m-d'))
                  ->where(function ($q2) use ($rangeStart) {
                      $q2->whereDate('end_date', '>=', $rangeStart->format('Y-m-d'))
                         ->orWhere(function ($q3) use ($rangeStart) {
                             $q3->whereNull('end_date')
                                ->whereDate('start_date', '>=', $rangeStart->format('Y-m-d'));
                         });
                  });
            });

        if ($this->filterStatus !== 'all') {
            $leaveQuery->where('status', $this->filterStatus);
        }

        if ($this->filterLeaveType) {
            $leaveQuery->where('leave_type_id', $this->filterLeaveType);
        }

        $leaves = $leaveQuery->get()->groupBy('employee_id');

        return $employees->map(function ($emp) use ($leaves, $rangeStart, $rangeEnd) {
            $bars      = [];
            $totalDays = 0;

            foreach ($leaves->get($emp->id, collect()) as $leave) {
                foreach ($this->buildBarsForLeave($leave, $emp, $rangeStart, $rangeEnd) as $bar) {
                    $bars[] = $bar;
                    $totalDays += $bar['days'];
                }
            }

            return [
                'employee'  => $emp,
                'bars'      => $bars,
                'totalDays' => $totalDays,
            ];
        });
    }

    #[Computed]
    public function summary()
    {
        $rows = $this->rows;

        return [
            'employees'  => $this->employeesPaginated->total(),
            'total_days' => $rows->sum('totalDays'),
            'avg_days'   => $rows->count() > 0 ? round($rows->sum('totalDays') / $rows->count(), 1) : 0,
        ];
    }

    // ══════════════════════════════════════
    // OLAYLAR
    // ══════════════════════════════════════

    public function updatedZoom()
    {
        $currentPage = $this->paginators['page'] ?? 1;

        if ($this->zoom === 'day') {
            $this->perPage = 10;

            if (!$this->filterMonth) {
                $this->filterMonth = (int) now()->month;
            }
        } else {
            $this->filterMonth = '';
        }

        $total    = $this->employeeQuery()->count();
        $lastPage = max(1, (int) ceil($total / $this->perPage));

        $this->gotoPage(min((int) $currentPage, $lastPage));
    }

    public function updatingSearch()           { $this->resetPage(); }
    public function updatingOnlyWithLeaves()   { $this->resetPage(); }
    public function updatingFilterMonth()      { $this->resetPage(); }
    public function updatingFilterDepartment() { $this->resetPage(); }
    public function updatingFilterLeaveType()  { $this->resetPage(); }
    public function updatingFilterStatus()     { $this->resetPage(); }
    public function updatingYear()             { $this->resetPage(); }
    public function updatingPerPage()          { $this->resetPage(); }

    // ══════════════════════════════════════
    // EXPORT
    // ══════════════════════════════════════

    public function exportExcel()
    {
        $rows     = $this->rows;
        $filename = 'izin-gantt-' . $this->year . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($out, [
                'Çalışan', 'Çalışan No', 'Departman',
                'İzin Türü', 'Başlangıç', 'Bitiş', 'Gün', 'Durum',
            ], ';');

            foreach ($rows as $row) {
                foreach ($row['bars'] as $bar) {
                    fputcsv($out, [
                        $row['employee']->first_name . ' ' . $row['employee']->sur_name,
                        $row['employee']->employee_id,
                        $row['employee']->main_department_id ?? '',
                        $bar['name'],
                        $bar['start'],
                        $bar['end'] ?? $bar['start'],
                        $bar['duration'],
                        $bar['status'] === 'approved' ? 'Onaylı' : 'Bekliyor',
                    ], ';');
                }
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf()
    {
        $query = http_build_query([
            'year'       => $this->year,
            'month'      => $this->filterMonth,
            'department' => $this->filterDepartment,
            'leave_type' => $this->filterLeaveType,
            'status'     => $this->filterStatus,
            'zoom'       => $this->zoom,
        ]);

        return redirect()->to(url('reports/leave-gantt/print') . '?' . $query);
    }

    public function render()
    {
        return view('livewire.reports.leave-gantt-report');
    }
}
