<?php

namespace App\Livewire;

use App\Models\SubDepartment;
use App\Models\Department;
use App\Models\Employee;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;
use Illuminate\Support\Facades\Auth;

class SubDepartmentManagement extends Component
{
    use WithPagination;

    // --- Sort ---
    public $sortField = 'created_at';
    public $sortDirection = 'desc';

    // --- Filter ---
    public $search = '';
    public $filterStatus = '';
    public $filterDepartment = '';

    // --- Modal ---
    public $modalOpen = false;
    public $deleteModalOpen = false;
    public $editMode = false;
    public $sub_department_id;

    // --- Form ---
    public $department_id = '';
    public $name = '';
    public $code = '';
    public $description = '';
    public $is_active = true;

    // --- Delete ---
    public $deleteId = null;

    protected function rules(): array
    {
        return [
            'department_id' => 'required|exists:departments,department_id',
            'name'          => 'required|string|max:150',
            'code'          => 'required|string|max:50|unique:sub_departments,code',
            'description'   => 'nullable|string|max:2000',
            'is_active'     => 'boolean',
        ];
    }

    protected $messages = [
        'department_id.required' => 'Ana departman seçimi zorunludur.',
        'department_id.exists'   => 'Seçilen ana departman geçersiz.',
        'name.required'          => 'Alt departman adı zorunludur.',
        'code.required'          => 'Alt departman kodu zorunludur.',
        'code.unique'            => 'Bu kod zaten kullanımda.',
    ];

    public function render()
    {
        $query = SubDepartment::with('department')->withCount('employees');

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                  ->orWhere('code', 'like', "%{$this->search}%");
            });
        }

        if ($this->filterStatus !== '') {
            $query->where('is_active', $this->filterStatus === 'active');
        }

        if ($this->filterDepartment) {
            $query->where('department_id', $this->filterDepartment);
        }

        $query->orderBy($this->sortField, $this->sortDirection);

        return view('livewire.sub-department-management', [
            'subDepartments' => $query->paginate(10),
            'departments'    => Department::where('is_active', true)->orderBy('name')->get(),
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
            'total'   => SubDepartment::count(),
            'active'  => SubDepartment::where('is_active', true)->count(),
            'passive' => SubDepartment::where('is_active', false)->count(),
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
            'sub_department_id', 'department_id', 'name', 'code', 'description', 'is_active',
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
            $rules['code'] = 'required|string|max:50|unique:sub_departments,code,' . $this->sub_department_id . ',sub_department_id';
        }

        $validated = $this->validate($rules);

        foreach ($validated as $key => $value) {
            if ($value === '') {
                $validated[$key] = null;
            }
        }

        $userId = $this->getCurrentUserId();

        if ($this->editMode) {
            $sub = SubDepartment::find($this->sub_department_id);

            if ((bool) $validated['is_active'] !== (bool) $sub->is_active) {
                if ($validated['is_active']) {
                    $validated['activated_at'] = now();
                    $validated['deactivated_at'] = null;
                } else {
                    $validated['deactivated_at'] = now();
                    $validated['activated_at'] = null;
                }
            }

            $validated['updated_by'] = $userId;
            $validated['version'] = ($sub->version ?? 1) + 1;

            $sub->update($validated);
            session()->flash('message', 'Alt departman güncellendi.');
        } else {
            $validated['created_by'] = $userId;
            $validated['updated_by'] = $userId;
            $validated['version'] = 1;
            $validated['activated_at'] = $validated['is_active'] ? now() : null;

            SubDepartment::create($validated);
            session()->flash('message', 'Alt departman eklendi.');
        }

        $this->modalOpen = false;
        $this->resetForm();
    }

    public function editSubDepartment($id)
    {
        $sub = SubDepartment::find($id);
        if (!$sub) return;

        $this->sub_department_id = $sub->sub_department_id;
        $this->department_id     = $sub->department_id;
        $this->name              = $sub->name;
        $this->code              = $sub->code;
        $this->description       = $sub->description;
        $this->is_active         = (bool) $sub->is_active;

        $this->editMode = true;
        $this->modalOpen = true;
    }

    public function confirmDelete($id)
    {
        $sub = SubDepartment::find($id);
        if (!$sub) return;

        if ($sub->employees()->exists()) {
            session()->flash('message', 'Bu alt departmana bağlı çalışanlar var, silinemez.');
            return;
        }

        $this->deleteId = $id;
        $this->deleteModalOpen = true;
    }

    public function deleteSubDepartment()
    {
        $sub = SubDepartment::find($this->deleteId);
        if ($sub) {
            $sub->deleted_by = $this->getCurrentUserId();
            $sub->save();
            $sub->delete();
        }

        $this->deleteId = null;
        $this->deleteModalOpen = false;
        session()->flash('message', 'Alt departman silindi.');
    }

    public function toggleActive($id)
    {
        $sub = SubDepartment::find($id);
        if ($sub) {
            $sub->is_active = !$sub->is_active;
            $sub->updated_by = $this->getCurrentUserId();
            $sub->version = ($sub->version ?? 1) + 1;

            if ($sub->is_active) {
                $sub->activated_at = now();
                $sub->deactivated_at = null;
            } else {
                $sub->deactivated_at = now();
                $sub->activated_at = null;
            }

            $sub->save();
        }
    }

    public function updatingSearch()           { $this->resetPage(); }
    public function updatingFilterStatus()     { $this->resetPage(); }
    public function updatingFilterDepartment() { $this->resetPage(); }
}
