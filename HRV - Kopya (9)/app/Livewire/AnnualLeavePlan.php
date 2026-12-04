<?php

namespace App\Livewire;

use App\Models\Employee;
use App\Models\Leave;
use App\Models\LeaveType;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;
use Carbon\Carbon;
use App\Models\LeavePlanPeriod;

class AnnualLeavePlan extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';
    public $noActivePeriod = false;
    public $year;
    public $filterDepartment = '';
    public $onlyWithPlan = true;   // varsayılan: sadece plan girenler
    public $filterLeaveType = '';
    public $filterStatus = 'approved';   // approved | pending | all
    public $search = '';
    public $perPage = 25;


    public function mount(): void {
        $today = now()->toDateString();

        $hasActive = LeavePlanPeriod::where('status', 'open')
            ->whereDate('opens_at', '<=', $today)
            ->whereDate('closes_at', '>=', $today)
            ->exists();

        if (!$hasActive) {
            $this->noActivePeriod = true;
            return;
        }
        $this->year = (int) request()->query('year', now()->year);
    }

    public function updatedOnlyWithPlan(): void
    {
        $this->resetPage();
    }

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

    /**
     * Filtrelenmiş çalışan sorgusu
     */
    private function employeeQuery()
    {
        $query = Employee::query()
            ->select('id', 'first_name', 'sur_name', 'employee_id', 'main_department_id', 'photo')
            ->where('is_active', 'active');

        if ($this->search) {
            $query->searchByName($this->search);
        }


        if ($this->filterDepartment) {
            $query->where('main_department_id', $this->filterDepartment);
        }

        // ══ SADECE PLAN GİRENLER ══
        if ($this->onlyWithPlan) {
            $periodId = LeavePlanPeriod::where('status', 'open')->value('id');

            if ($periodId) {
                $query->whereIn('id', function ($q) use ($periodId) {
                    $q->select('employee_id')
                    ->from('leave_plan_requests')
                    ->where('period_id', $periodId);
                });
            } else {
                // Aktif dönem yoksa kimse gösterme
                $query->whereRaw('1 = 0');
            }
        }

        return $query->orderBy('first_name')->orderBy('sur_name');
    }

    /**
     * Sayfalanmış çalışanlar
     */
    #[Computed]
    public function employeesPaginated()
    {
        return $this->employeeQuery()->paginate($this->perPage);
    }

    /**
     * Çalışanlar + aylık izin matrisi (sadece aktif sayfa)
     */
    #[Computed]
    public function rows()
    {
        $yearStart = Carbon::create($this->year, 1, 1)->startOfDay();
        $yearEnd   = Carbon::create($this->year, 12, 31)->endOfDay();

        $employees = collect($this->employeesPaginated->items());

        if ($employees->isEmpty()) {
            return collect();
        }

        $leaveQuery = Leave::with('leaveType')
            ->whereIn('employee_id', $employees->pluck('id'))
            ->where(function ($q) use ($yearStart, $yearEnd) {
                $q->whereBetween('start_date', [$yearStart, $yearEnd])
                  ->orWhereBetween('end_date', [$yearStart, $yearEnd])
                  ->orWhere(function ($q2) use ($yearStart, $yearEnd) {
                      $q2->where('start_date', '<=', $yearStart)
                         ->where('end_date', '>=', $yearEnd);
                  });
            });

        if ($this->filterStatus !== 'all') {
            $leaveQuery->where('status', $this->filterStatus);
        }

        if ($this->filterLeaveType) {
            $leaveQuery->where('leave_type_id', $this->filterLeaveType);
        }

        $leaves = $leaveQuery->get()->groupBy('employee_id');

        return $employees->map(function ($emp) use ($leaves) {
            $matrix = array_fill(1, 12, []);
            $total  = 0;

            foreach ($leaves->get($emp->id, collect()) as $leave) {
                $split = $this->splitByMonth($leave);

                foreach ($split as $month => $days) {
                    $matrix[$month][] = [
                        'id'     => $leave->leave_id,
                        'name'   => $leave->leaveType->name ?? 'İzin',
                        'color'  => $leave->leaveType->color ?? '#4A6CF7',
                        'days'   => $days,
                        'status' => $leave->status,
                        'start'  => $leave->start_date?->format('d.m.Y'),
                        'end'    => $leave->end_date?->format('d.m.Y'),
                    ];
                    $total += $days;
                }
            }

            return [
                'employee' => $emp,
                'matrix'   => $matrix,
                'total'    => $total,
            ];
        });
    }

    /**
     * İzni aylara böl
     */
    private function splitByMonth(Leave $leave): array
    {
        $start = Carbon::parse($leave->start_date);
        $end   = $leave->end_date ? Carbon::parse($leave->end_date) : $start->copy();

        $yearStart = Carbon::create($this->year, 1, 1)->startOfDay();
        $yearEnd   = Carbon::create($this->year, 12, 31)->endOfDay();

        if ($start->lt($yearStart)) $start = $yearStart->copy();
        if ($end->gt($yearEnd))     $end   = $yearEnd->copy();

        if ($start->gt($end)) {
            return [];
        }

        $result = [];

        while ($start <= $end) {
            $month = (int) $start->month;
            $result[$month] = ($result[$month] ?? 0) + 1;
            $start->addDay();
        }

        return $result;
    }

    #[Computed]
    public function summary()
    {
        $rows = $this->rows;

        return [
            'employees'     => $this->employeesPaginated->total(),
            'total_days'    => $rows->sum('total'),
            'avg_days'      => $rows->count() > 0 ? round($rows->sum('total') / $rows->count(), 1) : 0,
            'busiest_month' => $this->busiestMonth($rows),
        ];
    }

    private function busiestMonth($rows): string
    {
        $totals = array_fill(1, 12, 0);

        foreach ($rows as $row) {
            foreach ($row['matrix'] as $month => $items) {
                foreach ($items as $item) {
                    $totals[$month] += $item['days'];
                }
            }
        }

        $maxMonth = array_search(max($totals), $totals);

        return $this->months[$maxMonth] ?? '—';
    }

    public function updatingSearch()           { $this->resetPage(); }
    public function updatingFilterDepartment() { $this->resetPage(); }
    public function updatingFilterLeaveType()  { $this->resetPage(); }
    public function updatingFilterStatus()     { $this->resetPage(); }
    public function updatingYear()             { $this->resetPage(); }
    public function updatingPerPage()          { $this->resetPage(); }

    public function render()
    {

        if ($this->noActivePeriod) {
            return view('livewire.annual-leave-plan-empty');
        }
        return view('livewire.annual-leave-plan');
    }
}
