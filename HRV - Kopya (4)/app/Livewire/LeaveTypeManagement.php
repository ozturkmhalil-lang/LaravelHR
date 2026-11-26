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
    public $leave_id = null;

    // --- Form Properties ---
    public $name = '';
    public $code = '';
    public $unit = 'day';
    public $day_type = 'business_day';
    public $default_balance = '';
    public $default_balance_minutes = 0;   // saatlik izinlerde dakika cinsinden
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
        'ti-medical'         => '🏥 Hastane',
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
        $rules = [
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

        // Günlük → tam sayı gün, Saatlik → tam sayı dakika
        if ($this->unit === 'hour') {
            $rules['default_balance_minutes'] = 'nullable|integer|min:0|max:1440';
        } else {
            $rules['default_balance'] = 'nullable|integer|min:0';
        }

        return $rules;
    }

    protected $messages = [
        'name.required'                   => 'İzin türü adı zorunludur.',
        'code.required'                   => 'İzin türü kodu zorunludur.',
        'code.unique'                     => 'Bu kod zaten kullanımda.',
        'unit.required'                   => 'İzin tipi (günlük/saatlik) seçimi zorunludur.',
        'module.required'                 => 'Modül seçimi zorunludur.',
        'default_balance.integer'         => 'Gün sayısı tam sayı olmalıdır.',
        'default_balance_minutes.integer' => 'Dakika tam sayı olmalıdır.',
        'default_balance_minutes.max'     => 'En fazla 1440 dakika (24 saat) olabilir.',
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
            'default_balance', 'default_balance_minutes', 'color', 'icon',
            'used_in_annual_leave', 'module', 'is_active',
        ]);
        $this->default_balance = '';
        $this->default_balance_minutes = 0;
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

        // Varsayılan bakiye: günlük → gün, saatlik → dakika/60
        if ($this->unit === 'hour') {
            $minutes = (int) ($this->default_balance_minutes ?: 0);
            $defaultBalance = $minutes > 0 ? round($minutes / 60, 2) : null;
        } else {
            $defaultBalance = $this->default_balance !== '' ? (int) $this->default_balance : null;
        }

        $data = [
            'name'                  => $validated['name'],
            'code'                  => $validated['code'],
            'unit'                  => $validated['unit'],
            'day_type'              => $validated['day_type'],
            'default_balance'       => $defaultBalance,
            'color'                 => $validated['color'],
            'icon'                  => $validated['icon'],
            'used_in_annual_leave'  => $validated['used_in_annual_leave'],
            'module'                => $validated['module'],
            'is_active'             => $validated['is_active'],
        ];

        if ($this->editMode) {
            $leaveType = LeaveType::find($this->leave_type_id);
            $leaveType->update($data);
            session()->flash('message', 'İzin türü güncellendi.');
        } else {
            LeaveType::create($data);
            session()->flash('message', 'İzin türü eklendi.');
        }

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
        $this->default_balance      = $leaveType->default_balance;
        $this->default_balance_minutes = $leaveType->unit === 'hour'
            ? (int) round(($leaveType->default_balance ?? 0) * 60)
            : 0;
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

    /**
     * Birim değişince bakiye alanlarını sıfırla
     */
    public function updatedUnit($value)
    {
        $this->default_balance = '';
        $this->default_balance_minutes = 0;
        $this->resetValidation(['default_balance', 'default_balance_minutes']);
    }

    public function updatingSearch()        { $this->resetPage(); }
    public function updatingFilterModule()  { $this->resetPage(); }
    public function updatingFilterUnit()    { $this->resetPage(); }
    public function updatingFilterStatus()  { $this->resetPage(); }
}
