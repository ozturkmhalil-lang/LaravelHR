<?php

namespace App\Livewire;

use App\Models\JobTitle;
use App\Models\Department;
use App\Models\Employee;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;
use Illuminate\Support\Facades\Auth;

class JobTitleManagement extends Component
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
    public $job_title_id;

    // --- Form: Genel ---
    public $name = '';
    public $code = '';
    public $department_id = '';
    public $cadre_level = '';
    public $org_order = '';

    // --- Form: Organizasyon ---
    public $first_manager_id = '';
    public $hierarchical_manager_id = '';
    public $deputy_id = '';
    public $team_size = '';
    public $budget_responsibility = '';
    public $decision_level = '';

    // --- Form: Görev Tanımı ---
    public $job_description = '';
    public $main_duties = '';
    public $authorities = '';

    // --- Form: Nitelikler ---
    public $education_level = '';
    public $experience_years = '';
    public $foreign_language = '';
    public $job_requirements = '';
    public $certificates = '';

    // --- Form: Yetkinlikler ---
    public $core_competencies = '';
    public $technical_competencies = '';
    public $leadership_competencies = '';
    public $digital_competencies = '';

    // --- Form: İlişkiler ---
    public $internal_relations = '';
    public $external_relations = '';

    // --- Form: Çalışma Koşulları ---
    public $work_type = '';
    public $working_hours = '';
    public $travel_requirement = '';
    public $location = '';
    public $emergency_role = '';

    // --- Form: İK ---
    public $salary_band = '';
    public $performance_criteria = '';
    public $backup_plan = '';
    public $career_path = '';
    public $promotion_criteria = '';
    public $training_requirement = '';
    public $orientation_period = '';

    // --- Form: Risk & Uyumluluk ---
    public $isg_responsibility = '';
    public $confidentiality_level = '';
    public $ethical_rules = '';

    // --- Form: Değişiklik Bilgileri ---
    public $last_change_reason = '';

    // --- Form: Durum ---
    public $is_active = true;

    // --- Delete ---
    public $deleteId = null;

    protected function rules(): array
    {
        return [
            'name'                    => 'required|string|max:150',
            'code'                    => 'required|string|max:50|unique:job_titles,code',
            'department_id'           => 'nullable|exists:departments,department_id',
            'cadre_level'             => 'nullable|string|max:100',
            'org_order'               => 'nullable|integer|min:0',
            'first_manager_id'        => 'nullable|exists:employees,id',
            'hierarchical_manager_id' => 'nullable|exists:employees,id',
            'deputy_id'               => 'nullable|exists:employees,id',
            'team_size'               => 'nullable|integer|min:0',
            'budget_responsibility'   => 'nullable|string|max:100',
            'decision_level'          => 'nullable|string|max:50',
            'job_description'         => 'nullable|string|max:5000',
            'main_duties'             => 'nullable|string|max:5000',
            'authorities'             => 'nullable|string|max:5000',
            'education_level'         => 'nullable|string|max:100',
            'experience_years'        => 'nullable|integer|min:0|max:60',
            'foreign_language'        => 'nullable|string|max:100',
            'job_requirements'        => 'nullable|string|max:5000',
            'certificates'            => 'nullable|string|max:5000',
            'core_competencies'       => 'nullable|string|max:5000',
            'technical_competencies'  => 'nullable|string|max:5000',
            'leadership_competencies' => 'nullable|string|max:5000',
            'digital_competencies'    => 'nullable|string|max:5000',
            'internal_relations'      => 'nullable|string|max:5000',
            'external_relations'      => 'nullable|string|max:5000',
            'work_type'               => 'nullable|string|max:50',
            'working_hours'           => 'nullable|string|max:100',
            'travel_requirement'      => 'nullable|string|max:50',
            'location'                => 'nullable|string|max:100',
            'emergency_role'          => 'nullable|string|max:100',
            'salary_band'             => 'nullable|string|max:100',
            'performance_criteria'    => 'nullable|string|max:5000',
            'backup_plan'             => 'nullable|string|max:150',
            'career_path'             => 'nullable|string|max:150',
            'promotion_criteria'      => 'nullable|string|max:5000',
            'training_requirement'    => 'nullable|string|max:100',
            'orientation_period'      => 'nullable|string|max:50',
            'isg_responsibility'      => 'nullable|string|max:50',
            'confidentiality_level'   => 'nullable|string|max:50',
            'ethical_rules'           => 'nullable|string|max:5000',
            'last_change_reason'      => 'nullable|string|max:500',
            'is_active'               => 'boolean',
        ];
    }

    protected $messages = [
        'name.required' => 'Görev adı zorunludur.',
        'code.required' => 'Görev kodu zorunludur.',
        'code.unique'   => 'Bu kod zaten kullanımda.',
        'department_id.exists' => 'Seçilen departman geçersiz.',
    ];

    public function render()
    {
        $query = JobTitle::with('departmentRelation');

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                ->orWhere('code', 'like', "%{$this->search}%")
                ->orWhereHas('departmentRelation', function ($qq) {
                    $qq->where('name', 'like', "%{$this->search}%");
                });
            });
        }

        if ($this->filterStatus !== '') {
            $query->where('is_active', $this->filterStatus === 'active');
        }

        $query->orderBy($this->sortField, $this->sortDirection);

        return view('livewire.job-title-management', [
            'jobTitles'   => $query->paginate(10),
            'employees'   => Employee::where('is_active', 'active')->orderBy('first_name')->get(),
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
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
            'total'   => JobTitle::count(),
            'active'  => JobTitle::where('is_active', true)->count(),
            'passive' => JobTitle::where('is_active', false)->count(),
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
            'job_title_id', 'name', 'code', 'department_id',
            'cadre_level', 'org_order',
            'first_manager_id', 'hierarchical_manager_id', 'deputy_id',
            'team_size', 'budget_responsibility', 'decision_level',
            'job_description', 'main_duties', 'authorities',
            'education_level', 'experience_years', 'foreign_language',
            'job_requirements', 'certificates',
            'core_competencies', 'technical_competencies',
            'leadership_competencies', 'digital_competencies',
            'internal_relations', 'external_relations',
            'work_type', 'working_hours', 'travel_requirement',
            'location', 'emergency_role',
            'salary_band', 'performance_criteria', 'backup_plan',
            'career_path', 'promotion_criteria',
            'training_requirement', 'orientation_period',
            'isg_responsibility', 'confidentiality_level', 'ethical_rules',
            'last_change_reason',
            'is_active',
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
            $rules['code'] = 'required|string|max:50|unique:job_titles,code,' . $this->job_title_id . ',job_title_id';
        }

        $validated = $this->validate($rules);

        // Boş string'leri null yap
        foreach ($validated as $key => $value) {
            if ($value === '') {
                $validated[$key] = null;
            }
        }

        $userId = $this->getCurrentUserId();

        if ($this->editMode) {
            $jobTitle = JobTitle::find($this->job_title_id);

            // Aktiflik değişirse activated_at / deactivated_at set et
            if ((bool) $validated['is_active'] !== (bool) $jobTitle->is_active) {
                if ($validated['is_active']) {
                    $validated['activated_at'] = now();
                    $validated['deactivated_at'] = null;
                } else {
                    $validated['deactivated_at'] = now();
                    $validated['activated_at'] = null;
                }
            }

            $validated['updated_by'] = $userId;
            $validated['version'] = ($jobTitle->version ?? 1) + 1;

            $jobTitle->update($validated);
            session()->flash('message', 'Görev tanımı güncellendi.');
        } else {
            $validated['created_by'] = $userId;
            $validated['updated_by'] = $userId;
            $validated['version'] = 1;
            $validated['activated_at'] = $validated['is_active'] ? now() : null;

            JobTitle::create($validated);
            session()->flash('message', 'Görev tanımı eklendi.');
        }

        $this->modalOpen = false;
        $this->resetForm();
    }

    public function editJobTitle($id)
    {
        $jt = JobTitle::find($id);
        if (!$jt) return;

        foreach ($jt->getAttributes() as $key => $value) {
            if (property_exists($this, $key)) {
                $this->{$key} = $value;
            }
        }

        $this->job_title_id = $jt->job_title_id;
        $this->is_active = (bool) $jt->is_active;

        $this->editMode = true;
        $this->modalOpen = true;
    }

    public function confirmDelete($id)
    {
        $jt = JobTitle::find($id);
        if (!$jt) return;

        if ($jt->employees()->exists()) {
            session()->flash('message', 'Bu göreve bağlı çalışanlar bulunduğu için silinemez.');
            return;
        }

        $this->deleteId = $id;
        $this->deleteModalOpen = true;
    }

    public function deleteJobTitle()
    {
        $jt = JobTitle::find($this->deleteId);
        if ($jt) {
            $jt->deleted_by = $this->getCurrentUserId();
            $jt->save();
            $jt->delete();
        }

        $this->deleteId = null;
        $this->deleteModalOpen = false;
        session()->flash('message', 'Görev tanımı silindi.');
    }

    public function toggleActive($id)
    {
        $jt = JobTitle::find($id);
        if ($jt) {
            $jt->is_active = !$jt->is_active;
            $jt->updated_by = $this->getCurrentUserId();
            $jt->version = ($jt->version ?? 1) + 1;

            if ($jt->is_active) {
                $jt->activated_at = now();
                $jt->deactivated_at = null;
            } else {
                $jt->deactivated_at = now();
                $jt->activated_at = null;
            }

            $jt->save();
        }
    }

    public function updatingSearch()       { $this->resetPage(); }
    public function updatingFilterStatus() { $this->resetPage(); }
}
