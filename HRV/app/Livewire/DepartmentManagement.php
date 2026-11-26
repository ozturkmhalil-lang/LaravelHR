<?php

namespace App\Livewire;

use App\Models\Department;
use App\Models\Employee;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;
use Illuminate\Support\Facades\Auth;

class DepartmentManagement extends Component
{
    use WithPagination;

    // --- Sort ---
    public $sortField = 'created_at';
    public $sortDirection = 'desc';

    // --- Filter ---
    public $search = '';
    public $filterStatus = '';

    // --- Modal ---
    public $modalOpen = false;
    public $deleteModalOpen = false;
    public $editMode = false;
    public $department_id;

    // --- Form ---
    public $name = '';
    public $code = '';
    public $description = '';
    public $is_active = true;

    // --- Delete ---
    public $deleteId = null;

    protected function rules(): array
    {
        return [
            'name'        => 'required|string|max:150',
            'code'        => 'required|string|max:50|unique:departments,code',
            'description' => 'nullable|string|max:2000',
            'is_active'   => 'boolean',
        ];
    }

    protected $messages = [
        'name.required' => 'Departman adı zorunludur.',
        'code.required' => 'Departman kodu zorunludur.',
        'code.unique'   => 'Bu kod zaten kullanımda.',
    ];

    public function render()
    {
        $query = Department::withCount('employees');

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                  ->orWhere('code', 'like', "%{$this->search}%");
            });
        }

        if ($this->filterStatus !== '') {
            $query->where('is_active', $this->filterStatus === 'active');
        }

        $query->orderBy($this->sortField, $this->sortDirection);

        return view('livewire.department-management', [
            'departments' => $query->paginate(10),
        ]);
    }

    public function sortByField($field)
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    #[Computed]
    public function totalStats()
    {
        return [
            'total'   => Department::count(),
            'active'  => Department::where('is_active', true)->count(),
            'passive' => Department::where('is_active', false)->count(),
        ];
    }

    public function openModal()
    {
        $this->resetForm();
        $this->editMode = false;
        $this->modalOpen = true;
    }

    public function closeModal()
    {
        $this->modalOpen = false;
        $this->resetForm();
        $this->resetValidation();
    }

    public function resetForm()
    {
        $this->reset([
            'department_id', 'name', 'code', 'description', 'is_active',
        ]);
        $this->is_active = true;
        $this->editMode = false;
    }

    private function getCurrentUserId()
    {
        return Auth::id() ?? (Employee::first()?->id);
    }

    public function save()
    {
        $rules = $this->rules();

        if ($this->editMode) {
            $rules['code'] = 'required|string|max:50|unique:departments,code,' . $this->department_id . ',department_id';
        }

        $validated = $this->validate($rules);

        foreach ($validated as $key => $value) {
            if ($value === '') {
                $validated[$key] = null;
            }
        }

        $userId = $this->getCurrentUserId();

        if ($this->editMode) {
            $dept = Department::find($this->department_id);

            if ((bool) $validated['is_active'] !== (bool) $dept->is_active) {
                if ($validated['is_active']) {
                    $validated['activated_at'] = now();
                    $validated['deactivated_at'] = null;
                } else {
                    $validated['deactivated_at'] = now();
                    $validated['activated_at'] = null;
                }
            }

            $validated['updated_by'] = $userId;
            $validated['version'] = ($dept->version ?? 1) + 1;

            $dept->update($validated);
            session()->flash('message', 'Departman güncellendi.');
        } else {
            $validated['created_by'] = $userId;
            $validated['updated_by'] = $userId;
            $validated['version'] = 1;
            $validated['activated_at'] = $validated['is_active'] ? now() : null;

            Department::create($validated);
            session()->flash('message', 'Departman eklendi.');
        }

        $this->modalOpen = false;
        $this->resetForm();
    }

    public function editDepartment($id)
    {
        $dept = Department::find($id);
        if (!$dept) return;

        $this->department_id = $dept->department_id;
        $this->name          = $dept->name;
        $this->code          = $dept->code;
        $this->description   = $dept->description;
        $this->is_active     = (bool) $dept->is_active;

        $this->editMode = true;
        $this->modalOpen = true;
    }

    public function confirmDelete($id)
    {
        $dept = Department::find($id);
        if (!$dept) return;

        if ($dept->employees()->exists()) {
            session()->flash('message', 'Bu departmana bağlı çalışanlar var, silinemez.');
            return;
        }

        $this->deleteId = $id;
        $this->deleteModalOpen = true;
    }

    public function deleteDepartment()
    {
        $dept = Department::find($this->deleteId);
        if ($dept) {
            $dept->deleted_by = $this->getCurrentUserId();
            $dept->save();
            $dept->delete();
        }

        $this->deleteId = null;
        $this->deleteModalOpen = false;
        session()->flash('message', 'Departman silindi.');
    }

    public function toggleActive($id)
    {
        $dept = Department::find($id);
        if ($dept) {
            $dept->is_active = !$dept->is_active;
            $dept->updated_by = $this->getCurrentUserId();
            $dept->version = ($dept->version ?? 1) + 1;

            if ($dept->is_active) {
                $dept->activated_at = now();
                $dept->deactivated_at = null;
            } else {
                $dept->deactivated_at = now();
                $dept->activated_at = null;
            }

            $dept->save();
        }
    }

    public function updatingSearch()       { $this->resetPage(); }
    public function updatingFilterStatus() { $this->resetPage(); }
}
