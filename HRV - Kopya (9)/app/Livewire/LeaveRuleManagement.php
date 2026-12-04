<?php

namespace App\Livewire;

use App\Models\LeaveRule;
use App\Models\Employee;
use App\Models\LeaveBalance;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;

class LeaveRuleManagement extends Component
{
    use WithPagination;

    // --- Modal ---
    public $modalOpen = false;
    public $deleteModalOpen = false;
    public $editMode = false;
    public $rule_id;

    // --- Çalışanlara Ata ---
    public $assignModalOpen = false;
    public $assignRuleId = '';
    public $assignSearch = '';
    public $assignDepartment = '';
    public $assignEmployeeIds = [];
    public $assignSelectAll = false;
    public $assignPage = 1;
    public $assignPerPage = 20;

    // --- Form ---
    public $code = '';
    public $name = '';
    public $description = '';
    public $is_active = true;
    public $sort_order = 0;
    public $is_default = false;

    // --- Seçili kural ---
    public $selectedRuleId = null;

    // --- Silme ---
    public $deleteId = null;

    // ══════════════════════════════════════
    // ÇALIŞANLARA ATA
    // ══════════════════════════════════════

    public function openAssignModal(): void
    {
        $this->assignRuleId      = '';
        $this->assignSearch      = '';
        $this->assignDepartment  = '';
        $this->assignEmployeeIds = [];
        $this->assignSelectAll   = false;
        $this->assignPage        = 1;
        $this->resetPage('assignPage');
        $this->assignModalOpen   = true;
    }

    public function closeAssignModal(): void
    {
        $this->assignModalOpen   = false;
        $this->assignEmployeeIds = [];
        $this->assignSelectAll   = false;
        $this->resetValidation();
    }

    public function toggleAssignEmployee($id): void
    {
        $id  = (int) $id;
        $ids = array_map('intval', $this->assignEmployeeIds);

        if (in_array($id, $ids, true)) {
            $this->assignEmployeeIds = array_values(array_diff($ids, [$id]));
        } else {
            $ids[] = $id;
            $this->assignEmployeeIds = array_values(array_unique($ids));
        }

        $this->assignSelectAll = false;
    }

    public function toggleSelectAll(): void
    {
        $this->assignSelectAll = !$this->assignSelectAll;

        if ($this->assignSelectAll) {
            $this->assignEmployeeIds = $this->assignableEmployeeIds();
        } else {
            $this->assignEmployeeIds = [];
        }
    }

    public function applyAssignment(): void
    {
        if (!$this->assignRuleId) {
            $this->addError('assignRuleId', 'Kural seçimi zorunludur.');
            return;
        }

        if (empty($this->assignEmployeeIds)) {
            $this->addError('assignEmployeeIds', 'En az bir çalışan seçmelisiniz.');
            return;
        }

        $assigned = 0;
        $changed  = 0;

        foreach ($this->assignEmployeeIds as $empId) {
            $emp = Employee::find($empId);
            if (!$emp) continue;

            $oldRuleId = $emp->leave_rule_id;

            $emp->leave_rule_id = $this->assignRuleId;
            $emp->save();

            if ($oldRuleId && (int) $oldRuleId !== (int) $this->assignRuleId) {
                $changed++;
            } else {
                $assigned++;
            }
        }

        $this->closeAssignModal();

        $msg = "{$assigned} çalışana kural atandı.";
        if ($changed > 0) {
            $msg .= " {$changed} çalışanın kuralı değiştirildi.";
        }

        session()->flash('message', $msg);
    }

    public function updatedAssignSearch(): void
    {
        $this->assignEmployeeIds = [];
        $this->assignSelectAll   = false;
        $this->resetPage('assignPage');
    }

    public function updatedAssignDepartment(): void
    {
        $this->assignEmployeeIds = [];
        $this->assignSelectAll   = false;
        $this->resetPage('assignPage');
    }

    private function assignableEmployeeIds(): array
    {
        $query = Employee::where('is_active', 'active')
            ->when($this->assignDepartment,
                fn($q, $d) => $q->where('main_department_id', $d));

        $term = trim($this->assignSearch);

        if (mb_strlen($term) >= 2) {
            $query->searchByName($term);
        }

        return $query->pluck('id')->map(fn($id) => (int) $id)->toArray();
    }

    #[Computed]
    public function assignEmployees()
    {
        $query = Employee::with('leaveRule')
            ->where('is_active', 'active')
            ->when($this->assignDepartment,
                fn($q, $d) => $q->where('main_department_id', $d));

        $term = trim($this->assignSearch);

        if (mb_strlen($term) >= 2) {
            $query->searchByName($term);
        }

        return $query
            ->orderBy('first_name')
            ->orderBy('sur_name')
            ->paginate($this->assignPerPage, ['*'], 'assignPage');
    }

    #[Computed]
    public function assignDepartments()
    {
        return Employee::whereNotNull('main_department_id')
            ->where('main_department_id', '!=', '')
            ->distinct()
            ->orderBy('main_department_id')
            ->pluck('main_department_id');
    }

    // ══════════════════════════════════════
    // KURAL CRUD
    // ══════════════════════════════════════

    protected function rules(): array
    {
        $rules = [
            'code'        => 'required|string|max:50|unique:leave_rules,code',
            'name'        => 'required|string|max:150',
            'description' => 'nullable|string|max:1000',
            'is_active'   => 'boolean',
            'sort_order'  => 'nullable|integer|min:0',
            'is_default'  => 'boolean',
        ];

        if ($this->editMode) {
            $rules['code'] = 'required|string|max:50|unique:leave_rules,code,' . $this->rule_id;
        }

        return $rules;
    }

    protected $messages = [
        'code.required' => 'Kural kodu zorunludur.',
        'code.unique'   => 'Bu kod zaten kullanımda.',
        'name.required' => 'Kural adı zorunludur.',
    ];

    #[Computed]
    public function rules_list()
    {
        return LeaveRule::withCount('leaveTypes')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function selectedRule()
    {
        return $this->selectedRuleId
            ? LeaveRule::find($this->selectedRuleId)
            : null;
    }

    #[Computed]
    public function currentDefaultRuleId(): ?int
    {
        return LeaveRule::where('is_default', 1)->value('id');
    }

    #[Computed]
    public function anyEmployeeAssigned(): bool
    {
        return Employee::whereNotNull('leave_rule_id')->exists();
    }

    #[Computed]
    public function defaultRuleImpact(): array
    {
        if (!$this->rule_id) {
            return ['unassigned' => 0, 'can_remove' => true];
        }

        $unassigned = Employee::whereNull('leave_rule_id')->count();

        $hasBalances = LeaveBalance::whereIn('employee_id',
            Employee::whereNull('leave_rule_id')->pluck('id')
        )->exists();

        return [
            'unassigned' => $unassigned,
            'can_remove' => !$hasBalances,
        ];
    }

    public function selectRule($id): void
    {
        $this->selectedRuleId = ($this->selectedRuleId === $id) ? null : $id;
    }

    public function openModal($id = null): void
    {
        $this->resetForm();

        if ($id) {
            $rule = LeaveRule::find($id);
            if (!$rule) return;

            $this->rule_id     = $rule->id;
            $this->code        = $rule->code;
            $this->name        = $rule->name;
            $this->description = $rule->description;
            $this->is_active   = $rule->is_active;
            $this->sort_order  = $rule->sort_order;
            $this->is_default  = (bool) ($rule->is_default ?? false);

            $this->editMode = true;
        }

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
            'rule_id', 'code', 'name', 'description',
            'is_active', 'sort_order', 'is_default',
        ]);
        $this->is_active  = true;
        $this->sort_order = 0;
        $this->is_default = false;
        $this->editMode   = false;
    }

    public function save(): void
    {
        $validated = $this->validate();

        $data = [
            'code'        => strtoupper($validated['code']),
            'name'        => $validated['name'],
            'description' => $validated['description'] ?: null,
            'is_active'   => (bool) $validated['is_active'],
            'sort_order'  => (int) ($validated['sort_order'] ?? 0),
            'is_default'  => (bool) $validated['is_default'],
        ];

        // ══════════════════════════════════════
        // KONTROLLER — KAYITTAN ÖNCE
        // ══════════════════════════════════════

        if ($data['is_default']) {
            // 1. Başka genel kural var mı?
            $existing = LeaveRule::where('is_default', 1)
                ->where('id', '!=', $this->rule_id ?? 0)
                ->first();

            if ($existing) {
                $this->addError('is_default',
                    'Zaten "' . $existing->name . '" genel kural olarak tanımlı. '
                    . 'Önce onu kaldırmanız gerekir.');
                return;
            }

            // 2. Çalışanlara atama yapılmış mı?
            $currentDefaultId  = LeaveRule::where('is_default', 1)->value('id');
            $isBecomingDefault = (int) $currentDefaultId !== (int) ($this->rule_id ?? 0);

            if ($isBecomingDefault && Employee::whereNotNull('leave_rule_id')->exists()) {
                $this->addError('is_default',
                    'Çalışanlara kural atanmış olduğu için genel kural değiştirilemez.');
                return;
            }
        }

        // ══════════════════════════════════════
        // KAYIT
        // ══════════════════════════════════════

        if ($this->editMode) {
            LeaveRule::find($this->rule_id)->update($data);
            session()->flash('message', 'Kural güncellendi.');
        } else {
            $data['created_by'] = auth()->id();
            LeaveRule::create($data);
            session()->flash('message', 'Kural oluşturuldu.');
        }

        $this->closeModal();
    }

    public function toggleActive($id): void
    {
        $rule = LeaveRule::find($id);
        if (!$rule) return;

        $rule->is_active = !$rule->is_active;
        $rule->save();

        session()->flash('message', $rule->is_active ? 'Kural aktifleştirildi.' : 'Kural pasife alındı.');
    }

    public function confirmDelete($id): void
    {
        $rule = LeaveRule::find($id);
        if (!$rule) return;

        if ($rule->leaveTypes()->exists()) {
            session()->flash('error',
                'Bu kuralın içinde izin türleri var. Silmek için önce izin türlerini başka bir kurala taşıyın veya silin.');
            return;
        }

        $this->deleteId = $id;
        $this->deleteModalOpen = true;
    }

    public function cancelDelete(): void
    {
        $this->deleteModalOpen = false;
        $this->deleteId = null;
    }

    public function deleteRule(): void
    {
        $rule = LeaveRule::find($this->deleteId);
        if (!$rule) return;

        if ($rule->leaveTypes()->exists()) {
            session()->flash('error', 'Kural silinemedi: içinde izin türleri var.');
            $this->deleteModalOpen = false;
            $this->deleteId = null;
            return;
        }

        $rule->delete();

        if ($this->selectedRuleId === $this->deleteId) {
            $this->selectedRuleId = null;
        }

        $this->deleteModalOpen = false;
        $this->deleteId = null;

        session()->flash('message', 'Kural silindi.');
    }

    public function render()
    {
        return view('livewire.leave-rule-management');
    }
}
