<?php

namespace App\Livewire;

use App\Models\ChecklistItem;
use App\Models\ChecklistList;
use App\Models\Employee;
use App\Models\EmployeeChecklistItem;
use Livewire\Component;
use Livewire\Attributes\Computed;
use Illuminate\Support\Facades\Auth;

class MultiChecklistManagement extends Component
{
    public const MAX_EMPLOYEES = 12;   // aynı anda gösterilecek maksimum çalışan

    public $type = '';

    /** Seçili çalışan ID'leri */
    public $employeeIds = [];

    /** [checklist_item_id][employee_id] => bool */
    public $matrix = [];

    /** [checklist_item_id][employee_id] => 'Y-m-d' */
    public $dates = [];

    /** Çalışan seçim modalı */
    public $employeeModalOpen = false;
    public $employeeSearch = '';
    public $tempSelected = [];

    // ── Modal filtreleri ──
    public $filterStatus = '';          // '', 'active', 'inactive'
    public $filterDepartment = '';
    public $filterHiredFrom = '';
    public $filterHiredTo = '';
    public $filterTerminatedFrom = '';
    public $filterTerminatedTo = '';

    public function mount()
    {
        $type = request()->query('type', '');
        $validCodes = $this->lists->pluck('code')->toArray();

        if ($type && in_array($type, $validCodes)) {
            $this->type = $type;
        } else {
            $this->type = $this->lists->first()?->code ?? '';
        }

        $ids = request()->query('employees', '');
        if ($ids !== '') {
            $this->employeeIds = array_values(array_filter(array_map('intval', explode(',', $ids))));
            $this->loadMatrix();
        }
    }

    public function switchType($type)
    {
        if (!$this->lists->pluck('code')->contains($type)) return;

        $this->type = $type;
        $this->loadMatrix();
    }

    /**
     * Aktif kontrol listeleri (sekmeler için)
     */
    #[Computed]
    public function lists()
    {
        return ChecklistList::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function title()
    {
        return $this->lists->firstWhere('code', $this->type)?->name ?? 'Kontrol Listesi';
    }

    #[Computed]
    public function items()
    {
        return ChecklistItem::where('is_active', true)
            ->where('type', $this->type)
            ->orderBy('sort_order')
            ->orderBy('checklist_item_id')
            ->get();
    }

    /**
     * Seçili çalışanlar (sıralı)
     */
    #[Computed]
    public function employees()
    {
        if (empty($this->employeeIds)) {
            return collect();
        }

        return Employee::whereIn('id', $this->employeeIds)
            ->orderBy('first_name')
            ->orderBy('sur_name')
            ->get();
    }

    /**
     * Modal filtrelerinde kullanılacak görev yerleri
     */
    #[Computed]
    public function departments()
    {
        return Employee::query()
            ->whereNotNull('main_department_id')
            ->where('main_department_id', '!=', '')
            ->distinct()
            ->orderBy('main_department_id')
            ->pluck('main_department_id');
    }

    /**
     * Modal arama sonuçları (filtreli)
     */
    #[Computed]
    public function searchResults()
    {
        $term = trim($this->employeeSearch);

        $query = Employee::query()
            ->select('id', 'first_name', 'sur_name', 'employee_id', 'main_department_id', 'hired_on', 'termination_date', 'is_active');

        // Durum (varsayılan: tümü — işten ayrılanlar da görünür)
        if ($this->filterStatus !== '') {
            $query->where('is_active', $this->filterStatus);
        }

        // Ad / soyad / çalışan no
        if (mb_strlen($term) >= 2) {
            $term = preg_replace('/\s+/', ' ', $term);

            $query->where(function ($q) use ($term) {
                $q->whereRaw("CONCAT(first_name, ' ', sur_name) LIKE ?", ["%{$term}%"])
                  ->orWhereRaw("CONCAT(sur_name, ' ', first_name) LIKE ?", ["%{$term}%"])
                  ->orWhere('employee_id', 'like', "%{$term}%");
            });
        }

        // Görev yeri
        if ($this->filterDepartment) {
            $query->where('main_department_id', $this->filterDepartment);
        }

        // İşe giriş tarihi aralığı
        if ($this->filterHiredFrom) {
            $query->whereDate('hired_on', '>=', $this->filterHiredFrom);
        }
        if ($this->filterHiredTo) {
            $query->whereDate('hired_on', '<=', $this->filterHiredTo);
        }

        // İşten çıkış tarihi aralığı
        if ($this->filterTerminatedFrom) {
            $query->whereDate('termination_date', '>=', $this->filterTerminatedFrom);
        }
        if ($this->filterTerminatedTo) {
            $query->whereDate('termination_date', '<=', $this->filterTerminatedTo);
        }

        return $query->orderBy('first_name')->orderBy('sur_name')->limit(50)->get();
    }

    /**
     * Çalışan bazlı doluluk
     */
    #[Computed]
    public function progress()
    {
        $total = $this->items->count();
        $result = [];

        foreach ($this->employees as $emp) {
            $done = 0;
            foreach ($this->items as $item) {
                if (!empty($this->matrix[$item->checklist_item_id][$emp->id])) {
                    $done++;
                }
            }

            $result[$emp->id] = [
                'done'    => $done,
                'total'   => $total,
                'percent' => $total > 0 ? round(($done / $total) * 100) : 0,
            ];
        }

        return $result;
    }

    // ── Çalışan seçim modalı ──

    public function openEmployeeModal()
    {
        $this->tempSelected = $this->employeeIds;
        $this->resetFilters();
        $this->employeeModalOpen = true;
    }

    public function closeEmployeeModal()
    {
        $this->employeeModalOpen = false;
        $this->resetFilters();
        $this->tempSelected = [];
    }

    public function resetFilters()
    {
        $this->filterStatus         = '';
        $this->filterDepartment     = '';
        $this->filterHiredFrom      = '';
        $this->filterHiredTo        = '';
        $this->filterTerminatedFrom = '';
        $this->filterTerminatedTo   = '';
        $this->employeeSearch       = '';
    }

    public function toggleTempEmployee($id)
    {
        $id = (int) $id;

        if (in_array($id, $this->tempSelected)) {
            $this->tempSelected = array_values(array_diff($this->tempSelected, [$id]));
        } else {
            if (count($this->tempSelected) >= self::MAX_EMPLOYEES) {
                session()->flash('message', 'Aynı anda en fazla ' . self::MAX_EMPLOYEES . ' çalışan seçebilirsiniz.');
                return;
            }
            $this->tempSelected[] = $id;
        }
    }

    public function applyEmployees()
    {
        $this->employeeIds = array_values($this->tempSelected);
        $this->employeeModalOpen = false;
        $this->resetFilters();
        $this->tempSelected = [];

        $this->loadMatrix();
    }

    public function clearEmployees()
    {
        $this->employeeIds = [];
        $this->matrix = [];
        $this->dates = [];
    }

    // ── Matris ──

    public function loadMatrix()
    {
        $this->matrix = [];
        $this->dates = [];

        if (empty($this->employeeIds)) {
            return;
        }

        $existing = EmployeeChecklistItem::whereIn('employee_id', $this->employeeIds)
            ->get();

        foreach ($this->items as $item) {
            foreach ($this->employeeIds as $empId) {
                $this->matrix[$item->checklist_item_id][$empId] = false;
                $this->dates[$item->checklist_item_id][$empId] = null;
            }
        }

        foreach ($existing as $row) {
            if (!isset($this->matrix[$row->checklist_item_id][$row->employee_id])) {
                continue;
            }

            $this->matrix[$row->checklist_item_id][$row->employee_id] = (bool) $row->is_received;
            $this->dates[$row->checklist_item_id][$row->employee_id] = $row->received_date?->toDateString();
        }
    }

    public function toggleCell($itemId, $employeeId)
    {
        $itemId     = (int) $itemId;
        $employeeId = (int) $employeeId;

        if (!isset($this->matrix[$itemId][$employeeId])) {
            return;
        }

        $current = (bool) $this->matrix[$itemId][$employeeId];
        $this->matrix[$itemId][$employeeId] = !$current;

        if (!$current && empty($this->dates[$itemId][$employeeId])) {
            $this->dates[$itemId][$employeeId] = now()->format('Y-m-d');
        }

        if ($current) {
            $this->dates[$itemId][$employeeId] = null;
        }
    }

    public function save()
    {
        if (empty($this->employeeIds)) {
            session()->flash('message', 'Lütfen en az bir çalışan seçin.');
            return;
        }

        $userId = Auth::id() ?? (Employee::first()?->id);
        $saved  = 0;

        foreach ($this->matrix as $itemId => $employeeRows) {
            foreach ($employeeRows as $empId => $isReceived) {
                $date = $this->dates[$itemId][$empId] ?? null;

                if (!$isReceived && !$date) {
                    EmployeeChecklistItem::where('employee_id', $empId)
                        ->where('checklist_item_id', $itemId)
                        ->delete();
                    continue;
                }

                EmployeeChecklistItem::updateOrCreate(
                    [
                        'employee_id'       => $empId,
                        'checklist_item_id' => $itemId,
                    ],
                    [
                        'is_received'   => (bool) $isReceived,
                        'received_date' => $date ?: null,
                        'checked_by'    => $userId,
                        'checked_at'    => now(),
                    ]
                );

                $saved++;
            }
        }

        session()->flash('message', 'Kaydedildi (' . $saved . ' kayıt).');
    }

    public function render()
    {
        return view('livewire.multi-checklist-management');
    }
}
