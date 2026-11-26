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
    public $employeeSearch = '';        // modal içindeki çalışan arama kutusu
    public $filterLeaveType = '';
    public $filterYear = '';
    public $filterDepartment = '';

    // --- Sort Properties ---
    public $sortField = 'year';
    public $sortDirection = 'desc';

    // Sıralanabilir kolonlar (keyfi kolon adı ile orderBy açığını kapatır)
    protected array $sortable = [
        'employee_id', 'year', 'total_balance', 'used_balance', 'remaining_balance',
    ];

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

    // ══════════════════════════════════════
    // ÇALIŞAN ARAMA (modal içi)
    // ══════════════════════════════════════

    /**
     * Seçili çalışan (AnnualLeaveLedgerReport ile aynı desen)
     */
    #[Computed]
    public function selectedEmployee()
    {
        return $this->employee_id ? Employee::find($this->employee_id) : null;
    }

    /**
     * Arama sonuçları — en az 2 karakter, ad + soyad birleşik arama
     */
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
        $this->employee_id = $id;
        $this->employeeSearch = '';
        $this->resetValidation('employee_id');
    }

    public function clearEmployee(): void
    {
        $this->employee_id = '';
        $this->employeeSearch = '';
    }

    /**
     * Eşleşen kelimeleri <mark> ile sarar. Blade'den $this->highlight(...) ile çağrılır.
     */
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
     * Ortak arama uygulayıcı: kelimeler AND, kolonlar OR, ad+soyad birleşik.
     */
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

    /**
     * Tablo + istatistik kartları için ortak filtre.
     */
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

    // Filtreler değişince sayfayı başa al
    public function updatedSearch(): void            { $this->resetPage(); }
    public function updatedFilterLeaveType(): void   { $this->resetPage(); }
    public function updatedFilterYear(): void        { $this->resetPage(); }
    public function updatedFilterDepartment(): void  { $this->resetPage(); }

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
            'total_balance', 'used_balance', 'remaining_balance',
            'allow_advance', 'max_advance_days', 'employeeSearch',
        ]);
        $this->year = date('Y');
        $this->used_balance = 0;
        $this->remaining_balance = 0;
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
        $this->employeeSearch = '';
        $this->editMode = true;
        $this->modalOpen = true;
    }

    public function update(): void
    {
        $validated = $this->validate();

        $validated['used_balance'] = $validated['used_balance'] ?? 0;
        $validated['remaining_balance'] = $validated['total_balance'] - $validated['used_balance'];
        $validated['allow_advance'] = (bool) $this->allow_advance;
        $validated['max_advance_days'] = $this->allow_advance ? (int) ($this->max_advance_days ?: 0) : 0;

        $balance = LeaveBalance::findOrFail($this->balance_id);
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
            'bulkLeaveTypeId', 'bulkYear', 'bulkTotalBalance',
            'bulkEmployeeIds', 'bulkSelectAll', 'bulkSearch',
            'bulkPage', 'bulkPerPage', 'bulkFilterDepartment',
        ]);
        $this->bulkYear = date('Y');
        $this->bulkPerPage = 15;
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

    public function updatedBulkSearch(): void           { $this->bulkPage = 1; }
    public function updatedBulkFilterDepartment(): void { $this->bulkPage = 1; }
    public function updatedBulkPerPage(): void          { $this->bulkPage = 1; }

    private function getBulkEmployeesQuery()
    {
        return Employee::query()
            ->when($this->bulkSearch, function ($q) {
                $this->applyTerm(
                    $q,
                    trim($this->bulkSearch),
                    ['first_name', 'sur_name', 'employee_id', 'identity_no']
                );
            })
            ->when($this->bulkFilterDepartment, function ($q) {
                $q->where('main_department_id', $this->bulkFilterDepartment);
            })
            ->orderBy('first_name')
            ->orderBy('sur_name');
    }

    /**
     * Toplu atama modalındaki sayfalanmış çalışan listesi.
     */
    public function getBulkEmployeesPaginated(): array
    {
        $total    = (clone $this->getBulkEmployeesQuery())->count();
        $perPage  = max(1, (int) $this->bulkPerPage);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page     = min(max(1, (int) $this->bulkPage), $lastPage);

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

        if (in_array($id, $this->bulkEmployeeIds, true)) {
            $this->bulkEmployeeIds = array_values(array_diff($this->bulkEmployeeIds, [$id]));
        } else {
            $this->bulkEmployeeIds[] = $id;
        }
    }

    /**
     * "Tümünü seç" — sadece mevcut filtreye uyan tüm çalışanları seçer (sayfa sınırı yok).
     */
    public function updatedBulkSelectAll($value): void
    {
        if ($value) {
            $this->bulkEmployeeIds = $this->getBulkEmployeesQuery()->pluck('id')->all();
        } else {
            $this->bulkEmployeeIds = [];
        }
    }

    public function bulkAssign(): void
    {
        $this->validate([
            'bulkLeaveTypeId'   => 'required|exists:leave_types,leave_type_id',
            'bulkYear'          => 'required|integer|min:2020|max:2100',
            'bulkTotalBalance'  => 'required|numeric|min:0',
            'bulkEmployeeIds'   => 'required|array|min:1',
        ], [
            'bulkLeaveTypeId.required'  => 'İzin türü seçimi zorunludur.',
            'bulkYear.required'         => 'Yıl zorunludur.',
            'bulkTotalBalance.required' => 'Toplam bakiye zorunludur.',
            'bulkEmployeeIds.required'  => 'En az bir çalışan seçmelisiniz.',
            'bulkEmployeeIds.min'       => 'En az bir çalışan seçmelisiniz.',
        ]);

        $created = 0;
        $skipped = 0;

        foreach ($this->bulkEmployeeIds as $empId) {
            $exists = LeaveBalance::where('employee_id', $empId)
                ->where('leave_type_id', $this->bulkLeaveTypeId)
                ->where('year', $this->bulkYear)
                ->exists();

            if ($exists) {
                $skipped++;
                continue;
            }

            LeaveBalance::create([
                'employee_id'       => $empId,
                'leave_type_id'     => $this->bulkLeaveTypeId,
                'year'              => $this->bulkYear,
                'total_balance'     => $this->bulkTotalBalance,
                'used_balance'      => 0,
                'remaining_balance' => $this->bulkTotalBalance,
                'allow_advance'     => false,
                'max_advance_days'  => 0,
            ]);

            $created++;
        }

        $this->closeBulkModal();

        session()->flash(
            'message',
            "{$created} çalışana bakiye tanımlandı." . ($skipped ? " {$skipped} kayıt zaten mevcut olduğu için atlandı." : '')
        );
    }
}
