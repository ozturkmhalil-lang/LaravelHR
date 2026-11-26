<?php

namespace App\Livewire;

use App\Models\Holiday;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;

class HolidayManagement extends Component
{
    use WithPagination;

    // --- Sort ---
    public $sortField = 'date';
    public $sortDirection = 'asc';

    // --- Filter ---
    public $search = '';
    public $filterType = '';
    public $filterYear = '';
    public $filterStatus = '';

    // --- Modal ---
    public $modalOpen = false;
    public $deleteModalOpen = false;
    public $editMode = false;
    public $holiday_id;

    // --- Form ---
    public $name = '';
    public $date = '';
    public $type = 'national';
    public $is_recurring = false;
    public $year = '';
    public $description = '';
    public $is_active = true;

    // --- Delete ---
    public $deleteId = null;

    // --- Tür listesi ---
    public $typeList = [
        'national'  => 'Resmi Tatil',
        'religious' => 'Dini Bayram',
        'company'   => 'Şirket Tatili',
    ];

    protected function rules(): array
    {
        return [
            'name'         => 'required|string|max:100',
            'date'         => 'required|date',
            'type'         => 'required|in:national,religious,company',
            'is_recurring' => 'boolean',
            'year'         => 'nullable|integer|min:2020|max:2100',
            'description'  => 'nullable|string|max:500',
            'is_active'    => 'boolean',
        ];
    }

    protected $messages = [
        'name.required' => 'Tatil adı zorunludur.',
        'date.required' => 'Tarih zorunludur.',
        'date.date'     => 'Geçerli bir tarih giriniz.',
        'type.required' => 'Tatil türü seçimi zorunludur.',
    ];

    public function render()
    {
        $query = Holiday::query();

        if ($this->search) {
            $query->where('name', 'like', "%{$this->search}%");
        }

        if ($this->filterType) {
            $query->where('type', $this->filterType);
        }

        if ($this->filterYear) {
            $query->where(function ($q) {
                $q->where('year', $this->filterYear)
                  ->orWhere(function ($q2) {
                      $q2->where('is_recurring', true)
                         ->whereYear('date', $this->filterYear);
                  });
              });
        }

        if ($this->filterStatus !== '') {
            $query->where('is_active', $this->filterStatus === 'active');
        }

        $query->orderBy($this->sortField, $this->sortDirection);

        $holidays = $query->paginate(15);

        return view('livewire.holiday-management', [
            'holidays' => $holidays,
            'years'    => range(date('Y') - 1, date('Y') + 5),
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
            'total'      => Holiday::count(),
            'recurring'  => Holiday::where('is_recurring', true)->count(),
            'yearly'     => Holiday::where('is_recurring', false)->count(),
            'thisYear'   => Holiday::whereYear('date', date('Y'))
                            ->orWhere(function ($q) {
                                $q->where('is_recurring', true)
                                  ->where('is_active', true);
                            })->count(),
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
            'holiday_id', 'name', 'date', 'type',
            'is_recurring', 'year', 'description', 'is_active',
        ]);
        $this->type = 'national';
        $this->is_recurring = false;
        $this->is_active = true;
        $this->editMode = false;
    }

    public function save()
    {
        $validated = $this->validate();

        $data = [
            'name'         => $validated['name'],
            'date'         => $validated['date'],
            'type'         => $validated['type'],
            'is_recurring' => $validated['is_recurring'],
            'year' => $validated['is_recurring'] ? null : (!empty($validated['year']) ? (int) $validated['year'] : date('Y', strtotime($validated['date']))),
            'description'  => $validated['description'],
            'is_active'    => $validated['is_active'],
        ];

        if ($this->editMode) {
            $holiday = Holiday::find($this->holiday_id);
            $holiday->update($data);
            session()->flash('message', 'Tatil günü güncellendi.');
        } else {
            Holiday::create($data);
            session()->flash('message', 'Tatil günü eklendi.');
        }

        $this->modalOpen = false;
        $this->resetForm();
    }

    public function editHoliday($id)
    {
        $holiday = Holiday::find($id);
        if (!$holiday) return;

        $this->holiday_id    = $holiday->id;
        $this->name           = $holiday->name;
        $this->date           = $holiday->date->format('Y-m-d');
        $this->type           = $holiday->type;
        $this->is_recurring   = (bool) $holiday->is_recurring;
        $this->year           = $holiday->year;
        $this->description    = $holiday->description;
        $this->is_active      = (bool) $holiday->is_active;

        $this->editMode = true;
        $this->modalOpen = true;
    }

    public function confirmDelete($id)
    {
        $this->deleteId = $id;
        $this->deleteModalOpen = true;
    }

    public function deleteHoliday()
    {
        Holiday::find($this->deleteId)?->delete();
        $this->deleteId = null;
        $this->deleteModalOpen = false;
        session()->flash('message', 'Tatil günü silindi.');
    }

    public function toggleActive($id)
    {
        $holiday = Holiday::find($id);
        if ($holiday) {
            $holiday->is_active = !$holiday->is_active;
            $holiday->save();
        }
    }

    public function updatingSearch()      { $this->resetPage(); }
    public function updatingFilterType()   { $this->resetPage(); }
    public function updatingFilterYear()   { $this->resetPage(); }
    public function updatingFilterStatus() { $this->resetPage(); }
}
