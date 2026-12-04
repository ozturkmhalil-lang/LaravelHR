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

    // --- Filtreler ---
    public $search = '';
    public $employeeSearch = '';
    public $employeeSelected = false;
    public $filterLeaveType = '';
    public $filterYear = '';
    public $filterDepartment = '';
    public $carried_over_days = 0;
    public $entitlement_days = 0;
    // --- Sıralama ---
    public $sortField = 'year';
    public $sortDirection = 'desc';
    // Toplu atama
    public $bulkEntitlementDays = '';
    protected array $sortable = [
        'employee_id', 'year',
        'carried_over_days', 'entitlement_days',
        'total_balance', 'used_balance', 'remaining_balance',
    ];

    // --- Modal ---
    public $modalOpen = false;
    public $deleteModalOpen = false;
    public $editMode = false;
    public $balance_id;

    // --- Form ---
    public $employee_id = '';
    public $leave_type_id = '';
    public $year = '';
    public $used_balance = 0;
    public $remaining_balance = 0;

    // --- Avans ---
    public $allow_advance = false;
    public $max_advance_days = 0;

    // --- Toplu atama ---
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

    // --- Silme ---
    public $deleteId = null;

    protected function rules(): array
    {
        return [
            'employee_id'        => 'required|exists:employees,id',
            'leave_type_id'      => 'required|exists:leave_types,leave_type_id',
            'year'               => 'required|integer|min:2020|max:2100',
            'carried_over_days'  => 'nullable|numeric|min:0',
            'entitlement_days'   => 'required|numeric|min:0',
            'allow_advance'      => 'boolean',
            'max_advance_days'   => 'nullable|integer|min:0|max:365',
        ];
    }

    protected function messages()
    {
        return [
            'carried_over_days.numeric' => 'Devir günü sayısal olmalıdır.',
            'carried_over_days.min'     => 'Devir günü 0 veya daha büyük olmalıdır.',
            'entitlement_days.required' => 'Yıllık hakediş zorunludur.',
            'entitlement_days.numeric'  => 'Yıllık hakediş sayısal olmalıdır.',
            'entitlement_days.min'      => 'Yıllık hakediş 0 veya daha büyük olmalıdır.',
        ];
    }

    // ══════════════════════════════════════
    // ÇALIŞAN ARAMA
    // ══════════════════════════════════════

    #[Computed]
    public function selectedEmployee()
    {
        return $this->employee_id ? Employee::find($this->employee_id) : null;
    }

    #[Computed]
    public function employeeResults()
    {
        $term = trim($this->employeeSearch);

        if (mb_strlen($term) < 2) {
            return collect();
        }

        return $this->applyTerm(
            Employee::query(),
            $term,
            ['first_name', 'sur_name', 'employee_id', 'identity_no']
        )
            ->orderBy('first_name')
            ->orderBy('sur_name')
            ->limit(25)
            ->get();
    }

    public function selectEmployee($id): void
    {
        $emp = Employee::find($id);
        if (!$emp) {
            return;
        }

        $this->employee_id = $id;
        $this->employeeSearch = trim($emp->first_name . ' ' . $emp->sur_name)
            . ' (' . $emp->employee_id . ')';
        $this->employeeSelected = true;

        $this->resetValidation('employee_id');
    }

    public function clearEmployee(): void
    {
        $this->employee_id = '';
        $this->employeeSearch = '';
        $this->employeeSelected = false;
    }

    public function highlight(?string $text, ?string $term): string
    {
        $text = (string) $text;
        $term = trim((string) $term);

        if ($term === '' || $text === '') {
            return e($text);
        }

        $words = array_filter(
            preg_split('/\s+/u', $term, -1, PREG_SPLIT_NO_EMPTY) ?: [],
            fn($w) => mb_strlen($w) >= 2
        );

        if (empty($words)) {
            return e($text);
        }

        $pattern = '/(' . implode('|', array_map(fn($w) => preg_quote($w, '/'), $words)) . ')/iu';

        return preg_replace($pattern, '<mark class="p-0 bg-warning-subtle">$1</mark>', e($text)) ?? e($text);
    }

        /**
     * Verilen yıl için devir bekleniyor mu?
     * Önceki yılda kalan bakiye var + bu yılda devir uygulanmamış → true
     */
    private function rolloverPendingForYear(int $year): bool
    {
        $prevYear = $year - 1;

        $hasPrevRemaining = LeaveBalance::where('year', $prevYear)
            ->where('remaining_balance', '>', 0)
            ->exists();

        if (!$hasPrevRemaining) {
            return false;   // devredilecek bir şey yok
        }

        $hasApplied = LeaveBalance::where('year', $year)
            ->where('carry_over_applied', true)
            ->exists();

        return !$hasApplied;
    }

    private function applyTerm($query, string $term, array $columns)
    {
        $term = trim($term);

        if ($term === '' || empty($columns)) {
            return $query;
        }

        $words = preg_split('/\s+/u', $term, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $query->where(function ($q) use ($words, $columns) {
            foreach ($words as $word) {
                $q->where(function ($q) use ($word, $columns) {
                    foreach ($columns as $column) {
                        $q->orWhere($column, 'like', "%{$word}%");
                    }

                    if (in_array('first_name', $columns, true) && in_array('sur_name', $columns, true)) {
                        $q->orWhereRaw(
                            "CONCAT_WS(' ', first_name, sur_name) LIKE ?",
                            ["%{$word}%"]
                        );
                    }
                });
            }
        });

        return $query;
    }

    // ══════════════════════════════════════
    // LİSTE + İSTATİSTİK
    // ══════════════════════════════════════

    private function filteredQuery()
    {
        $query = LeaveBalance::query();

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

        return $query;
    }

    public function render()
    {
        $balances = $this->filteredQuery()
            ->with(['employee', 'leaveType'])
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate(25);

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
    public function totalAssigned(): float
    {
        return (float) $this->filteredQuery()->sum('total_balance');
    }

    #[Computed]
    public function totalUsed(): float
    {
        return (float) $this->filteredQuery()->sum('used_balance');
    }

    #[Computed]
    public function totalRemaining(): float
    {
        return (float) $this->filteredQuery()->sum('remaining_balance');
    }

    #[Computed]
    public function carryOverLocked(): bool
    {
        if (!$this->balance_id) {
            return false;
        }

        return (bool) LeaveBalance::where('balance_id', $this->balance_id)
            ->value('carry_over_applied');
    }

    public function sortByField($field): void
    {
        if (!in_array($field, $this->sortable, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function updatedSearch(): void            { $this->resetPage(); }
    public function updatedFilterLeaveType(): void   { $this->resetPage(); }
    public function updatedFilterYear(): void        { $this->resetPage(); }
    public function updatedFilterDepartment(): void  { $this->resetPage(); }

    public function toggleAdvance($id): void
    {
        $balance = LeaveBalance::find($id);
        if (!$balance) return;

        $balance->allow_advance = !$balance->allow_advance;
        $balance->save();
    }

    // ══════════════════════════════════════
    // EKLEME / DÜZENLEME
    // ══════════════════════════════════════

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
                'carried_over_days', 'entitlement_days', 'used_balance',
                'allow_advance', 'max_advance_days', 'employeeSearch', 'employeeSelected',
            ]);
        $this->year = date('Y');
        $this->carried_over_days = 0;
        $this->entitlement_days = 0;
        $this->used_balance = 0;
        $this->allow_advance = false;
        $this->max_advance_days = 0;
    }

    public function store(): void
    {
        $validated = $this->validate();

        // ══ DEVİR KONTROLÜ ══
        if ($this->rolloverPendingForYear((int) $validated['year'])) {
            $this->addError(
                'year',
                ($validated['year'] - 1) . ' yılı devri yapılmadı. '
                . 'Önce "Yıl Geçişi" ekranından devri tamamlayın, sonra bakiye oluşturun.'
            );
            return;
        }

        $exists = LeaveBalance::where('employee_id', $validated['employee_id'])
            ->where('leave_type_id', $validated['leave_type_id'])
            ->where('year', $validated['year'])
            ->exists();

        if ($exists) {
            $this->addError('employee_id', 'Bu çalışan için bu izin türü ve yıl kombinasyonu zaten mevcut.');
            return;
        }

        // Kullanılan her zaman 0 ile başlar
        $validated['used_balance'] = 0;
        $validated['carried_over_days'] = $validated['carried_over_days'] ?? 0;
        $validated['allow_advance'] = (bool) $this->allow_advance;
        $validated['max_advance_days'] = $this->allow_advance ? (int) ($this->max_advance_days ?: 0) : 0;

        LeaveBalance::create($validated);
        $this->closeModal();
        session()->flash('message', 'İzin bakiyesi başarıyla eklendi.');
    }

    public function edit($id): void
    {
        $balance = LeaveBalance::findOrFail($id);

        $this->balance_id        = $id;
        $this->employee_id       = $balance->employee_id;
        $this->leave_type_id     = $balance->leave_type_id;
        $this->year              = $balance->year;
        $this->carried_over_days = $balance->carried_over_days;
        $this->entitlement_days  = $balance->entitlement_days;
        $this->used_balance      = $balance->used_balance;
        $this->allow_advance     = (bool) ($balance->allow_advance ?? false);
        $this->max_advance_days  = (int) ($balance->max_advance_days ?? 0);

        $this->employeeSearch = $balance->employee
            ? trim($balance->employee->first_name . ' ' . $balance->employee->sur_name)
              . ' (' . $balance->employee->employee_id . ')'
            : '';
        $this->employeeSelected = true;

        $this->editMode = true;
        $this->modalOpen = true;
    }

    public function update(): void
    {
        $validated = $this->validate();

        $balance = LeaveBalance::findOrFail($this->balance_id);

        // Devir uygulanmışsa elle değiştirilmesin
        if ($balance->carry_over_applied) {
            unset($validated['carried_over_days']);
        }

        // Kullanılan elle değiştirilemez
        $validated['used_balance'] = $balance->used_balance;
        $validated['allow_advance'] = (bool) $this->allow_advance;
        $validated['max_advance_days'] = $this->allow_advance ? (int) ($this->max_advance_days ?: 0) : 0;
        $balance->update($validated);

        $this->closeModal();
        session()->flash('message', 'İzin bakiyesi başarıyla güncellendi.');
    }

    // ══════════════════════════════════════
    // SİLME
    // ══════════════════════════════════════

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
        if (!$this->deleteId) {
            return;
        }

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
            'bulkLeaveTypeId', 'bulkYear', 'bulkEmployeeIds', 'bulkSelectAll', 'bulkSearch',
            'bulkPage', 'bulkPerPage', 'bulkFilterDepartment', 'bulkEntitlementDays',
        ]);
        $this->bulkYear = date('Y');
        $this->bulkPerPage = 15;
        $this->bulkModalOpen = true;
    }

    public function closeBulkModal(): void
    {
        $this->bulkModalOpen = false;
        $this->reset([
            'bulkLeaveTypeId', 'bulkYear', 'bulkEmployeeIds', 'bulkSelectAll', 'bulkSearch',
            'bulkPage', 'bulkPerPage', 'bulkFilterDepartment', 'bulkEntitlementDays',
        ]);
        $this->resetValidation();
    }

    private function getBulkEmployeesQuery()
    {
        $term = trim($this->bulkSearch);

        $query = Employee::query();

        if (mb_strlen($term) >= 2) {
            $this->applyTerm($query, $term, ['first_name', 'sur_name', 'employee_id', 'identity_no']);
        }

        return $query
            ->when($this->bulkFilterDepartment, fn($q) => $q->where('main_department_id', $this->bulkFilterDepartment))
            ->orderBy('first_name')
            ->orderBy('sur_name');
    }


    public function getBulkEmployeesPaginated(): array
    {
        $total = (clone $this->getBulkEmployeesQuery())->count();
        $perPage = max(1, (int) $this->bulkPerPage);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) $this->bulkPage), $lastPage);

        $employees = $this->getBulkEmployeesQuery()
            ->forPage($page, $perPage)
            ->get();

        return [
            'employees' => $employees,
            'total'     => $total,
            'page'      => $page,
            'lastPage'  => $lastPage,
            'perPage'   => $perPage,
        ];
    }

    public function bulkGoToPage($page): void
    {
        $this->bulkPage = max(1, (int) $page);
    }

    public function bulkNextPage(): void
    {
        $this->bulkPage = (int) $this->bulkPage + 1;
    }

    public function bulkPrevPage(): void
    {
        $this->bulkPage = max(1, (int) $this->bulkPage - 1);
    }

    public function toggleBulkEmployee($id): void
    {
        $id = (int) $id;
        $ids = array_map('intval', $this->bulkEmployeeIds);

        if (in_array($id, $ids, true)) {
            $this->bulkEmployeeIds = array_values(array_diff($ids, [$id]));
        } else {
            $ids[] = $id;
            $this->bulkEmployeeIds = array_values(array_unique($ids));
        }
    }

    public function updatedBulkSelectAll($value): void
    {
        if ($value) {
            $this->bulkEmployeeIds = $this->getBulkEmployeesQuery()
                ->pluck('id')
                ->map(fn($id) => (int) $id)
                ->all();
        } else {
            $this->bulkEmployeeIds = [];
        }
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

    public function bulkAssign(): void
    {
        $this->validate([
            'bulkLeaveTypeId'     => 'required|exists:leave_types,leave_type_id',
            'bulkYear'            => 'required|integer|min:2020|max:2100',
            'bulkEntitlementDays' => 'required|numeric|min:0',
            'bulkEmployeeIds'     => 'required|array|min:1',
        ], [
            'bulkLeaveTypeId.required'     => 'İzin türü seçimi zorunludur.',
            'bulkYear.required'            => 'Yıl zorunludur.',
            'bulkEntitlementDays.required' => 'Yıllık hakediş zorunludur.',
            'bulkEmployeeIds.required'     => 'En az bir çalışan seçmelisiniz.',
        ]);

        if ($this->rolloverPendingForYear((int) $this->bulkYear)) {
            $this->addError('bulkYear',
                ($this->bulkYear - 1) . ' yılı devri yapılmadı. Önce "Yıl Geçişi" ekranından devri tamamlayın.');
            return;
        }

        $created = 0;
        $updated = 0;

        foreach ($this->bulkEmployeeIds as $empId) {
            $existing = LeaveBalance::where('employee_id', $empId)
                ->where('leave_type_id', $this->bulkLeaveTypeId)
                ->where('year', $this->bulkYear)
                ->first();

            if ($existing) {
                // Devir korunur, sadece hakediş güncellenir
                $existing->entitlement_days = $this->bulkEntitlementDays;
                $existing->save();
                $updated++;
                continue;
            }

            LeaveBalance::create([
                'employee_id'       => $empId,
                'leave_type_id'     => $this->bulkLeaveTypeId,
                'year'              => $this->bulkYear,
                'carried_over_days' => 0,
                'entitlement_days'  => $this->bulkEntitlementDays,
                'used_balance'      => 0,
                'allow_advance'     => false,
                'max_advance_days'  => 0,
            ]);

            $created++;
        }

        $this->closeBulkModal();

        session()->flash('message',
            "{$created} yeni kayıt oluşturuldu, {$updated} kayıt güncellendi.");
    }


}
