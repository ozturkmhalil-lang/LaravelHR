<?php

namespace App\Livewire;

use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Models\Employee;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;

class LeaveBalanceManagement extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    // --- Filter Properties ---
    public $search = '';
    public $filterLeaveType = '';
    public $filterYear = '';
    public $filterDepartment = '';

    // --- Sort Properties ---
    public $sortField = 'year';
    public $sortDirection = 'desc';

    // --- Modal Properties ---
    public $modalOpen = false;
    public $deleteModalOpen = false;
    public $editMode = false;
    public $balance_id;

    // --- Form Properties ---
    public $employee_id = '';
    public $leave_type_id = '';
    public $year = '';
    public $total_balance = '';
    public $used_balance = 0;
    public $remaining_balance = 0;

    // --- Avans İzin (kişi bazlı) ---
    public $allow_advance = false;
    public $max_advance_days = 0;

    // --- Bulk Assign Properties ---
    public $bulkModalOpen = false;
    public $bulkLeaveTypeId = '';
    public $bulkYear = '';
    public $bulkTotalBalance = '';
    public $bulkEmployeeIds = [];
    public $bulkSelectAll = false;
    public $bulkSearch = '';
    public $bulkPage = 1;
    public $bulkPerPage = 15;
    public $bulkFilterDepartment = '';

    // --- Delete Modal ---
    public $deleteId = null;

    protected function rules(): array
    {
        return [
            'employee_id'      => 'required|exists:employees,id',
            'leave_type_id'    => 'required|exists:leave_types,leave_type_id',
            'year'             => 'required|integer|min:2020|max:2100',
            'total_balance'    => 'required|numeric|min:0',
            'used_balance'     => 'nullable|numeric|min:0',
            'allow_advance'    => 'boolean',
            'max_advance_days' => 'nullable|integer|min:0|max:365',
        ];
    }

    protected function messages()
    {
        return [
            'employee_id.required'    => 'Çalışan seçimi zorunludur.',
            'leave_type_id.required'  => 'İzin türü seçimi zorunludur.',
            'year.required'           => 'Yıl zorunludur.',
            'year.integer'            => 'Yıl geçerli bir sayı olmalıdır.',
            'total_balance.required'  => 'Toplam bakiye zorunludur.',
            'total_balance.numeric'   => 'Toplam bakiye sayısal olmalıdır.',
            'total_balance.min'       => 'Toplam bakiye 0 veya daha büyük olmalıdır.',
        ];
    }

    /**
     * Kişi bazlı avans izni aç/kapat
     */
    public function toggleAdvance($id): void
    {
        $balance = LeaveBalance::find($id);
        if (!$balance) return;

        $balance->allow_advance = !$balance->allow_advance;
        $balance->save();
    }

    public function render()
    {
        $query = LeaveBalance::with(['employee', 'leaveType']);

        if ($this->search) {
            $query->whereHas('employee', function ($q) {
                $q->where('first_name', 'like', "%{$this->search}%")
                  ->orWhere('sur_name', 'like', "%{$this->search}%")
                  ->orWhere('identity_no', 'like', "%{$this->search}%");
            });
        }

        if ($this->filterLeaveType) {
            $query->where('leave_type_id', $this->filterLeaveType);
        }

        if ($this->filterYear) {
            $query->where('year', $this->filterYear);
        }

        if ($this->filterDepartment) {
            $query->whereHas('employee', function ($q) {
                $q->where('main_department_id', $this->filterDepartment);
            });
        }

        $query->orderBy($this->sortField, $this->sortDirection);

        $balances = $query->paginate(25);

        return view('livewire.leave-balance-management', [
            'balances'    => $balances,
            'leaveTypes'  => LeaveType::where('is_active', true)->orderBy('name')->get(),
            'years'       => range(date('Y') - 3, date('Y') + 1),
            'departments' => Employee::whereNotNull('main_department_id')
                ->where('main_department_id', '!=', '')
                ->distinct()
                ->orderBy('main_department_id')
                ->pluck('main_department_id'),
        ]);
    }

    #[Computed]
    public function employees()
    {
        return Employee::orderBy('first_name')->orderBy('sur_name')->get();
    }

    #[Computed]
    public function totalAssigned(): float
    {
        return LeaveBalance::when($this->filterLeaveType, fn($q) => $q->where('leave_type_id', $this->filterLeaveType))
            ->when($this->filterYear, fn($q) => $q->where('year', $this->filterYear))
            ->sum('total_balance');
    }

    #[Computed]
    public function totalUsed(): float
    {
        return LeaveBalance::when($this->filterLeaveType, fn($q) => $q->where('leave_type_id', $this->filterLeaveType))
            ->when($this->filterYear, fn($q) => $q->where('year', $this->filterYear))
            ->sum('used_balance');
    }

    #[Computed]
    public function totalRemaining(): float
    {
        return LeaveBalance::when($this->filterLeaveType, fn($q) => $q->where('leave_type_id', $this->filterLeaveType))
            ->when($this->filterYear, fn($q) => $q->where('year', $this->filterYear))
            ->sum('remaining_balance');
    }

    public function sortByField($field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function openModal(): void
    {
        $this->resetForm();
        $this->editMode = false;
        $this->modalOpen = true;
    }

    public function closeModal(): void
    {
        $this->modalOpen = false;
        $this->resetForm();
        $this->resetValidation();
    }

    public function resetForm(): void
    {
        $this->reset([
            'balance_id', 'employee_id', 'leave_type_id', 'year',
            'total_balance', 'used_balance', 'remaining_balance',
            'allow_advance', 'max_advance_days',
        ]);
        $this->year = date('Y');
        $this->used_balance = 0;
        $this->allow_advance = false;
        $this->max_advance_days = 0;
    }

    public function store(): void
    {
        $validated = $this->validate();

        $exists = LeaveBalance::where('employee_id', $validated['employee_id'])
            ->where('leave_type_id', $validated['leave_type_id'])
            ->where('year', $validated['year'])
            ->exists();

        if ($exists) {
            $this->addError('employee_id', 'Bu çalışan için bu izin türü ve yıl kombinasyonu zaten mevcut.');
            return;
        }

        $validated['used_balance'] = $validated['used_balance'] ?? 0;
        $validated['remaining_balance'] = $validated['total_balance'] - $validated['used_balance'];
        $validated['allow_advance'] = (bool) $this->allow_advance;
        $validated['max_advance_days'] = $this->allow_advance ? (int) ($this->max_advance_days ?: 0) : 0;

        LeaveBalance::create($validated);

        $this->closeModal();
        session()->flash('message', 'İzin bakiyesi başarıyla eklendi.');
    }

    public function edit($id): void
    {
        $balance = LeaveBalance::findOrFail($id);
        $this->balance_id = $id;
        $this->employee_id = $balance->employee_id;
        $this->leave_type_id = $balance->leave_type_id;
        $this->year = $balance->year;
        $this->total_balance = $balance->total_balance;
        $this->used_balance = $balance->used_balance;
        $this->remaining_balance = $balance->remaining_balance;
        $this->allow_advance = (bool) ($balance->allow_advance ?? false);
        $this->max_advance_days = (int) ($balance->max_advance_days ?? 0);
        $this->editMode = true;
        $this->modalOpen = true;
    }

    public function update(): void
    {
        $validated = $this->validate();
        $validated['remaining_balance'] = $validated['total_balance'] - ($validated['used_balance'] ?? 0);
        $validated['allow_advance'] = (bool) $this->allow_advance;
        $validated['max_advance_days'] = $this->allow_advance ? (int) ($this->max_advance_days ?: 0) : 0;

        $balance = LeaveBalance::findOrFail($this->balance_id);
        $balance->update($validated);

        $this->closeModal();
        session()->flash('message', 'İzin bakiyesi başarıyla güncellendi.');
    }
    public function confirmDelete($id): void
    {
        $this->deleteId = $id;
        $this->deleteModalOpen = true;
    }

    public function cancelDelete(): void
    {
        $this->deleteModalOpen = false;
        $this->deleteId = null;
    }

    public function delete(): void
    {
        LeaveBalance::findOrFail($this->deleteId)->delete();
        $this->deleteModalOpen = false;
        $this->deleteId = null;
        session()->flash('message', 'İzin bakiyesi silindi.');
    }

    // ══════════════════════════════════════
    // TOPLU ATAMA
    // ══════════════════════════════════════

    public function openBulkModal(): void
    {
        $this->reset([
            'bulkLeaveTypeId', 'bulkYear', 'bulkTotalBalance',
            'bulkEmployeeIds', 'bulkSelectAll', 'bulkSearch',
            'bulkPage', 'bulkFilterDepartment',
        ]);
        $this->bulkYear = date('Y');
        $this->bulkModalOpen = true;
    }

    public function closeBulkModal(): void
    {
        $this->bulkModalOpen = false;
        $this->reset([
            'bulkLeaveTypeId', 'bulkYear', 'bulkTotalBalance',
            'bulkEmployeeIds', 'bulkSelectAll', 'bulkSearch',
            'bulkPage', 'bulkFilterDepartment',
        ]);
        $this->resetValidation();
    }

    public function updatedBulkSearch(): void
    {
        $this->bulkPage = 1;
    }

    public function updatedBulkFilterDepartment(): void
    {
        $this->bulkPage = 1;
    }

    public function updatedBulkPerPage(): void
    {
        $this->bulkPage = 1;
    }

    public function getBulkEmployeesQuery()
    {
        $query = Employee::where('is_active', 'active');

        if ($this->bulkSearch) {
            $query->where(function ($q) {
                $q->where('first_name', 'like', "%{$this->bulkSearch}%")
                  ->orWhere('sur_name', 'like', "%{$this->bulkSearch}%")
                  ->orWhere('identity_no', 'like', "%{$this->bulkSearch}%");
            });
        }

        if ($this->bulkFilterDepartment) {
            $query->where('main_department_id', $this->bulkFilterDepartment);
        }

        return $query->orderBy('first_name')->orderBy('sur_name');
    }

    public function getBulkEmployees()
    {
        return $this->getBulkEmployeesQuery()->get();
    }

    public function getBulkEmployeesPaginated()
    {
        $total    = $this->getBulkEmployeesQuery()->count();
        $lastPage = max(1, (int) ceil($total / $this->bulkPerPage));

        $currentPage = max(1, min((int) $this->bulkPage, $lastPage));

        $items = $this->getBulkEmployeesQuery()
            ->skip(($currentPage - 1) * $this->bulkPerPage)
            ->take($this->bulkPerPage)
            ->get();

        return [
            'items'    => $items,
            'total'    => $total,
            'lastPage' => $lastPage,
            'page'     => $currentPage,
        ];
    }

    public function bulkGoToPage($page): void
    {
        $total    = $this->getBulkEmployeesQuery()->count();
        $lastPage = max(1, (int) ceil($total / $this->bulkPerPage));

        $this->bulkPage = max(1, min((int) $page, $lastPage));
    }

    public function bulkNextPage(): void
    {
        $this->bulkGoToPage($this->bulkPage + 1);
    }

    public function bulkPrevPage(): void
    {
        $this->bulkGoToPage($this->bulkPage - 1);
    }

    public function updatedBulkSelectAll($value): void
    {
        if ($value) {
            $this->bulkEmployeeIds = $this->getBulkEmployeesQuery()
                ->pluck('id')
                ->map(fn($id) => (string) $id)
                ->toArray();
        } else {
            $this->bulkEmployeeIds = [];
        }
    }

    public function updatedBulkEmployeeIds(): void
    {
        $totalEmployees = $this->getBulkEmployeesQuery()->count();
        $this->bulkSelectAll = count($this->bulkEmployeeIds) === $totalEmployees && $totalEmployees > 0;
    }

    public function toggleBulkEmployee($id): void
    {
        $id  = (string) $id;
        $ids = array_map('strval', $this->bulkEmployeeIds);

        if (in_array($id, $ids, true)) {
            $this->bulkEmployeeIds = array_values(array_filter($ids, fn($v) => $v !== $id));
        } else {
            $this->bulkEmployeeIds = array_merge($ids, [$id]);
        }

        $this->updatedBulkEmployeeIds();
    }

    public function bulkAssign(): void
    {
        $this->validate([
            'bulkLeaveTypeId'  => 'required|exists:leave_types,leave_type_id',
            'bulkYear'         => 'required|integer|min:2020|max:2100',
            'bulkTotalBalance' => 'required|numeric|min:0',
            'bulkEmployeeIds'  => 'required|array|min:1',
        ], [
            'bulkLeaveTypeId.required'  => 'İzin türü seçimi zorunludur.',
            'bulkYear.required'         => 'Yıl zorunludur.',
            'bulkTotalBalance.required' => 'Toplam bakiye zorunludur.',
            'bulkTotalBalance.numeric'  => 'Toplam bakiye sayısal olmalıdır.',
            'bulkEmployeeIds.required'  => 'En az bir çalışan seçmelisiniz.',
            'bulkEmployeeIds.min'       => 'En az bir çalışan seçmelisiniz.',
        ]);

        $balanceValue = $this->bulkTotalBalance;
        $created = 0;
        $skipped = 0;

        foreach ($this->bulkEmployeeIds as $employeeId) {
            $exists = LeaveBalance::where('employee_id', $employeeId)
                ->where('leave_type_id', $this->bulkLeaveTypeId)
                ->where('year', $this->bulkYear)
                ->exists();

            if ($exists) {
                $skipped++;
                continue;
            }

            LeaveBalance::create([
                'employee_id'       => $employeeId,
                'leave_type_id'     => $this->bulkLeaveTypeId,
                'year'              => $this->bulkYear,
                'total_balance'     => $balanceValue,
                'used_balance'      => 0,
                'remaining_balance' => $balanceValue,
                'allow_advance'     => false,
                'max_advance_days'  => 0,
            ]);
            $created++;
        }

        $this->closeBulkModal();

        session()->flash('message', "Toplu atama tamamlandı: {$created} çalışan eklendi, {$skipped} çalışan zaten mevcut olduğundan atlandı.");
    }

    public function updatedTotalBalance($value): void
    {
        $this->remaining_balance = ($value ?? 0) - ($this->used_balance ?? 0);
    }

    public function updatedUsedBalance($value): void
    {
        $this->remaining_balance = ($this->total_balance ?? 0) - ($value ?? 0);
    }
}
