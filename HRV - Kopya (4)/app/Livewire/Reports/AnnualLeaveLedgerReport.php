<?php

namespace App\Livewire\Reports;

use App\Models\Employee;
use App\Models\Leave;
use App\Models\LeaveType;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;
use Carbon\Carbon;

class AnnualLeaveLedgerReport extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $year;
    public $filterEmployee = '';     // ZORUNLU
    public $perPage = 50;

    public function mount()
    {
        $this->year = (int) request()->query('year', now()->year);
    }

    #[Computed]
    public function years()
    {
        return range(now()->year - 3, now()->year + 1);
    }

    #[Computed]
    public function employees()
    {
        return Employee::select('id', 'first_name', 'sur_name', 'employee_id')
            ->orderBy('first_name')
            ->orderBy('sur_name')
            ->get();
    }

    /**
     * Seçili çalışan
     */
    #[Computed]
    public function selectedEmployee()
    {
        return $this->filterEmployee ? Employee::find($this->filterEmployee) : null;
    }

    /**
     * Yıllık izin türü ID'si
     */
    #[Computed]
    public function annualLeaveTypeId()
    {
        return LeaveType::where('code', 'ANNUAL')
            ->orWhere('name', 'like', '%Yıllık%')
            ->value('leave_type_id');
    }

    /**
     * Sadece onaylı yıllık izinler — seçili çalışan
     */
    #[Computed]
    public function rows()
    {
        $annualTypeId = $this->annualLeaveTypeId;

        if (!$annualTypeId || !$this->filterEmployee) {
            return collect();
        }

        $leaves = Leave::with(['employee', 'leaveType'])
            ->where('status', 'approved')
            ->where('leave_type_id', $annualTypeId)
            ->where('employee_id', $this->filterEmployee)
            ->whereYear('start_date', $this->year)
            ->orderBy('start_date')
            ->get();

        return $leaves->map(function ($leave, $index) {
            $employee = $leave->employee;

            if (!$employee) {
                return null;
            }

            $hiredOn    = $employee->hired_on ? Carbon::parse($employee->hired_on) : null;
            $leaveStart = Carbon::parse($leave->start_date);

            // İzne hak kazandığı tarih — işe giriş yıl dönümü
            $entitlementDate = null;
            if ($hiredOn) {
                $entitlementDate = $hiredOn->copy()->addYears($leaveStart->year - $hiredOn->year);
            }

            // Kıdem — izin başlangıcına göre
            $seniority = null;
            if ($hiredOn) {
                $diff = $hiredOn->diff($leaveStart);
                $seniority = $diff->y . ' yıl ' . $diff->m . ' ay ' . $diff->d . ' gün';
            }

            return [
                'no'               => $index + 1,
                'employee'         => $employee,
                'hired_on'         => $hiredOn,
                'entitlement_date' => $entitlementDate,
                'seniority'        => $seniority,
                'start_date'       => $leaveStart,
                'end_date'         => $leave->end_date ? Carbon::parse($leave->end_date) : $leaveStart->copy(),
                'duration'         => (int) round((float) $leave->duration),
                'leave_id'         => $leave->leave_id,
            ];
        })->filter()->values();
    }

    #[Computed]
    public function summary()
    {
        $rows = $this->rows;

        return [
            'count'      => $rows->count(),
            'total_days' => (int) $rows->sum('duration'),
        ];
    }


     /**
     * Departman listesi (eski blade uyumluluğu için)
     */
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
     * Sayfalanmış satırlar
     */
    #[Computed]
    public function paginatedRows()
    {
        $rows  = $this->rows;
        $page  = $this->paginators['page'] ?? 1;
        $total = $rows->count();
        $last  = max(1, (int) ceil($total / $this->perPage));

        $page = min($page, $last);

        return [
            'items'    => $rows->slice(($page - 1) * $this->perPage, $this->perPage)->values(),
            'total'    => $total,
            'page'     => $page,
            'lastPage' => $last,
        ];
    }

    public function updatingFilterEmployee() { $this->resetPage(); }
    public function updatingYear()           { $this->resetPage(); }
    public function updatingPerPage()        { $this->resetPage(); }

    public function render()
    {
        return view('livewire.reports.annual-leave-ledger-report');
    }
}
