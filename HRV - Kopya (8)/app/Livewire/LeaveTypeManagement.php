<?php

namespace App\Livewire;

use App\Models\LeaveType;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;

class LeaveTypeManagement extends Component
{
    use WithPagination;

    // --- Sort Properties ---
    public $sortField = 'created_at';
    public $sortDirection = 'desc';

    // --- Filter Properties ---
    public $search = '';
    public $filterModule = '';
    public $filterUnit = '';
    public $filterStatus = '';

    // --- Modal Properties ---
    public $modalOpen = false;
    public $deleteModalOpen = false;
    public $editMode = false;
    public $leave_type_id;

    // --- Form Properties ---
    public $name = '';
    public $code = '';
    public $unit = 'day';
    public $day_type = 'business_day';
    public $color = '#4A6CF7';
    public $icon = 'ti-calendar';
    public $used_in_annual_leave = false;
    public $module = 'leave';
    public $is_active = true;

    // --- Delete Modal ---
    public $deleteId = null;

    // --- İkon listesi (Tabler Icons) ---
    public $iconList = [
        'ti-calendar'        => '📅 Takvim',
        'ti-calendar-event'  => '📅 Takvim Etkinlik',
        'ti-calendar-check'  => '✅ Onaylı Takvim',
        'ti-calendar-minus'  => '➖ İzin Düş',
        'ti-calendar-off'    => '🚫 İzin Kapalı',
        'ti-beach'           => '🏖️ Plaj',
        'ti-plane'           => '✈️ Uçak',
        'ti-heart'           => '❤️ Kalp',
        'ti-ambulance'       => '🏥 Hastane',
        'ti-stethoscope'     => '🩺 Stetoskop',
        'ti-mood-kid'        => '👶 Bebek',
        'ti-mood-sick'       => '🤒 Hasta',
        'ti-home'            => '🏠 Ev',
        'ti-user'            => '👤 Kullanıcı',
        'ti-briefcase'       => '💼 Çalışma',
        'ti-school'          => '🎓 Okul',
        'ti-book'            => '📚 Kitap',
        'ti-flag'            => '🏳️ Bayrak',
        'ti-award'           => '🏆 Ödül',
        'ti-coffee'          => '☕ Kahve',
    ];

    // --- Renk listesi ---
    public $colorList = [
        '#4A6CF7' => 'Mavi',
        '#28A745' => 'Yeşil',
        '#FF6B0D' => 'Turuncu',
        '#DC3545' => 'Kırmızı',
        '#6F42C1' => 'Mor',
        '#20C997' => 'Teal',
        '#FFC107' => 'Sarı',
        '#FD7E14' => 'Koyu Turuncu',
        '#E83E8C' => 'Pembe',
        '#17A2B8' => 'Cyan',
        '#6C757D' => 'Gri',
        '#343A40' => 'Siyah',
    ];

    protected function rules(): array
    {
        return [
            'name'                  => 'required|string|max:100',
            'code'                  => 'required|string|max:50|unique:leave_types,code',
            'unit'                  => 'required|in:day,hour',
            'day_type'              => 'required|in:business_day,calendar_day',
            'color'                 => 'nullable|string|max:20',
            'icon'                  => 'nullable|string|max:50',
            'used_in_annual_leave'  => 'boolean',
            'module'                => 'required|in:leave,attendance',
            'is_active'             => 'boolean',
        ];
    }

    protected $messages = [
        'name.required'                   => 'İzin türü adı zorunludur.',
        'code.required'                   => 'İzin türü kodu zorunludur.',
        'code.unique'                     => 'Bu kod zaten kullanımda.',
        'unit.required'                   => 'İzin tipi (günlük/saatlik) seçimi zorunludur.',
        'module.required'                 => 'Modül seçimi zorunludur.',
    ];

    public function render()
    {
        $query = LeaveType::query();

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                  ->orWhere('code', 'like', "%{$this->search}%");
            });
        }

        if ($this->filterModule) {
            $query->where('module', $this->filterModule);
        }

        if ($this->filterUnit) {
            $query->where('unit', $this->filterUnit);
        }

        if ($this->filterStatus !== '') {
            $query->where('is_active', $this->filterStatus === 'active');
        }

        $query->orderBy($this->sortField, $this->sortDirection);

        $leaveTypes = $query->paginate(10);

        return view('livewire.leave-type-management', [
            'leaveTypes' => $leaveTypes,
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
            'total'  => LeaveType::count(),
            'active' => LeaveType::where('is_active', true)->count(),
            'daily'  => LeaveType::where('unit', 'day')->count(),
            'hourly' => LeaveType::where('unit', 'hour')->count(),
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
            'leave_type_id', 'name', 'code', 'unit', 'day_type',
            'color', 'icon',
            'used_in_annual_leave', 'module', 'is_active',
        ]);
        $this->unit = 'day';
        $this->day_type = 'business_day';
        $this->color = '#4A6CF7';
        $this->icon = 'ti-calendar';
        $this->used_in_annual_leave = false;
        $this->module = 'leave';
        $this->is_active = true;
        $this->editMode = false;
    }

    public function save()
    {
        $rules = $this->rules();

        if ($this->editMode) {
            $rules['code'] = 'required|string|max:50|unique:leave_types,code,' . $this->leave_type_id . ',leave_type_id';
        }

        $validated = $this->validate($rules);

        $data = [
            'name'                  => $validated['name'],
            'code'                  => $validated['code'],
            'unit'                  => $validated['unit'],
            'day_type'              => $validated['day_type'],
            'color'                 => $validated['color'],
            'icon'                  => $validated['icon'],
            'used_in_annual_leave'  => (bool) $validated['used_in_annual_leave'],
            'module'                => $validated['module'],
            'is_active'             => (bool) $validated['is_active'],
        ];

        if ($this->editMode) {
            $leaveType = LeaveType::find($this->leave_type_id);
            $leaveType->update($data);
            $message = 'İzin türü güncellendi.';
        } else {
            $leaveType = LeaveType::create($data);
            $message = 'İzin türü eklendi.';
        }

        // ══════════════════════════════════════
        // TEK YILLIK İZİN KURALI
        // Yıllık izin işaretlendiyse diğerlerini kapat
        // ══════════════════════════════════════
        if ($data['used_in_annual_leave']) {
            LeaveType::where('leave_type_id', '!=', $leaveType->leave_type_id)
                ->where('used_in_annual_leave', 1)
                ->update(['used_in_annual_leave' => 0]);
        }

        session()->flash('message', $message);

        $this->modalOpen = false;
        $this->resetForm();
    }

    public function editLeaveType($id)
    {
        $leaveType = LeaveType::find($id);
        if (!$leaveType) return;

        $this->leave_type_id       = $leaveType->leave_type_id;
        $this->name                 = $leaveType->name;
        $this->code                 = $leaveType->code;
        $this->unit                 = $leaveType->unit;
        $this->day_type             = $leaveType->day_type;
        $this->color                = $leaveType->color ?? '#4A6CF7';
        $this->icon                 = $leaveType->icon ?? 'ti-calendar';
        $this->used_in_annual_leave = (bool) $leaveType->used_in_annual_leave;
        $this->module               = $leaveType->module;
        $this->is_active            = (bool) $leaveType->is_active;

        $this->editMode = true;
        $this->modalOpen = true;
    }

    public function confirmDelete($id)
    {
        $leaveType = LeaveType::find($id);
        if (!$leaveType) return;

        if ($leaveType->leaves()->exists()) {
            session()->flash('message', 'Bu izin türüne bağlı izin kayıtları bulunduğu için silinemez.');
            return;
        }

        $this->deleteId = $id;
        $this->deleteModalOpen = true;
    }

    public function deleteLeaveType()
    {
        $leaveType = LeaveType::find($this->deleteId);
        if ($leaveType) {
            $leaveType->delete();
        }

        $this->deleteId = null;
        $this->deleteModalOpen = false;
        session()->flash('message', 'İzin türü silindi.');
    }

    public function toggleActive($id)
    {
        $leaveType = LeaveType::find($id);
        if ($leaveType) {
            $leaveType->is_active = !$leaveType->is_active;
            $leaveType->save();
        }
    }

    public function updatingSearch()        { $this->resetPage(); }
    public function updatingFilterModule()  { $this->resetPage(); }
    public function updatingFilterUnit()    { $this->resetPage(); }
    public function updatingFilterStatus()  { $this->resetPage(); }
}
