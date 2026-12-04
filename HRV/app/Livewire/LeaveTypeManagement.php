<?php

namespace App\Livewire;

use App\Models\LeaveType;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;
use App\Models\LeaveTypeSeniorityRule;
use Carbon\Carbon;
use App\Models\LeaveBalance;
use App\Models\Leave;


class LeaveTypeManagement extends Component
{
    use WithPagination;

    // --- Sort Properties ---
    public $sortField = 'created_at';
    public $ruleId = null;
    public $sortDirection = 'desc';
    public $confirmRemoveAnnual = false;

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
    public $min_seniority_days = 0;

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

        // Modal sekmesi
    public $activeTab = 'general';


    // Hesaplama
    public $default_days = 0;
    public $age_rule_enabled = false;
    public $max_balance = null;
    public $allows_half_day = false;

    // Kıdem kuralları (dinamik satırlar)
    public $seniorityRules = [];

    // Tahakkuk
    public $accrual_period = 'yearly';
    public $accrual_timing = 'period_start';
    public $accrual_anchor = 'calendar_year';

    // Kurallar
    public $negative_days = null;
    public $negative_unlimited = false;
    public $requires_document = false;
    public $requires_substitute = false;
    public $min_request_days = null;
    public $advance_notice_days = 0;
    public $allows_backdated = false;
    public $requires_approval = true;
    public $auto_approve_after_days = null;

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
    public function mount($ruleId = null): void
    {
        $this->ruleId = $ruleId;
    }

    public function confirmRemoveAnnualType(): void
{
    $this->confirmRemoveAnnual = true;
}

    public function cancelRemoveAnnual(): void
    {
        $this->confirmRemoveAnnual = false;
    }

    protected function rules(): array
    {
        return [
            'name'                 => 'required|string|max:100',
            'code'                 => 'required|string|max:50|unique:leave_types,code',
            'unit'                 => 'required|in:day,hour',
            'day_type'             => 'required|in:business_day,calendar_day',
            'color'                => 'nullable|string|max:20',
            'icon'                 => 'nullable|string|max:50',
            'used_in_annual_leave' => 'boolean',
            'module'               => 'required|in:leave,attendance',
            'is_active'            => 'boolean',

            // Hesaplama
            'default_days'         => 'nullable|numeric|min:0',
            'age_rule_enabled'     => 'boolean',
            'max_balance'          => 'nullable|numeric|min:0',
            'allows_half_day'      => 'boolean',
            'min_seniority_days' => 'nullable|integer|min:0|max:3650',

            // Eksi bakiye
            'negative_days'        => 'nullable|numeric|min:0',
            'negative_unlimited'   => 'boolean',

            // Tahakkuk
            'accrual_period'       => 'required|in:daily,monthly,yearly',
            'accrual_timing'       => 'required|in:period_start,period_end',
            'accrual_anchor'       => 'required|in:hire_date,calendar_year',

            // Kurallar
            'requires_document'    => 'boolean',
            'requires_substitute'  => 'boolean',
            'min_request_days'     => 'nullable|numeric|min:0',
            'advance_notice_days'  => 'nullable|integer|min:0|max:365',
            'allows_backdated'     => 'boolean',
            'requires_approval'       => 'boolean',
            'auto_approve_after_days' => 'nullable|integer|min:0|max:365',
        ];
    }

    protected $messages = [
        'name.required'                   => 'İzin türü adı zorunludur.',
        'code.required'                   => 'İzin türü kodu zorunludur.',
        'code.unique'                     => 'Bu kod zaten kullanımda.',
        'unit.required'                   => 'İzin tipi (günlük/saatlik) seçimi zorunludur.',
        'module.required'                 => 'Modül seçimi zorunludur.',
    ];



    public function addSeniorityRule(): void
    {
        $this->seniorityRules[] = [
            'min_year' => '',
            'max_year' => '',
            'days'     => '',
        ];
    }

    public function removeSeniorityRule($index): void
    {
        unset($this->seniorityRules[$index]);
        $this->seniorityRules = array_values($this->seniorityRules);
    }

    private function syncSeniorityRules(int $leaveTypeId): void
    {
        LeaveTypeSeniorityRule::where('leave_type_id', $leaveTypeId)->delete();

        $order = 0;

        foreach ($this->seniorityRules as $row) {
            if (empty($row['min_year']) || empty($row['days'])) {
                continue;
            }

            LeaveTypeSeniorityRule::create([
                'leave_type_id' => $leaveTypeId,
                'min_year'      => (int) $row['min_year'],
                'max_year'      => ($row['max_year'] !== '' && $row['max_year'] !== null)
                                    ? (int) $row['max_year']
                                    : null,
                'days'          => (float) $row['days'],
                'sort_order'    => $order++,
            ]);
        }
    }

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

        if ($this->ruleId) {
            $query->where('rule_id', $this->ruleId);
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

    #[Computed]
    public function ruleName(): ?string
    {
        return $this->ruleId ? \App\Models\LeaveRule::find($this->ruleId)?->name : null;
    }

    #[Computed]
    public function accrualPreview(): array
    {
        // Örnek: 6 ay önce işe girmiş bir çalışan
        $hire = now()->subMonths(6)->startOfDay();

        $minDays  = (int) ($this->min_seniority_days ?? 0);
        $eligible = $hire->copy()->addDays($minDays);

        // İlk tahakkuk tarihi
        if ($this->accrual_anchor === 'hire_date') {
            $firstAccrual = $eligible->copy();
        } else {
            // Takvim başı: kapı açıldıktan sonraki ilk dönem başı
            $firstAccrual = $eligible->copy()->startOfYear();

            if ($firstAccrual->lt($eligible)) {
                $firstAccrual->addYear();
            }
        }

        // Sonraki tahakkuk
        $nextAccrual = match ($this->accrual_period) {
            'daily'   => $firstAccrual->copy()->addDay(),
            'monthly' => $firstAccrual->copy()->addMonth(),
            default   => $firstAccrual->copy()->addYear(),
        };

        return [
            'hire'          => $hire,
            'eligible'      => $eligible,
            'first_accrual' => $firstAccrual,
            'next_accrual'  => $nextAccrual,
            'days'          => $this->previewEntitlement($hire, $firstAccrual),
            'wait_days'     => (int) $hire->diffInDays($firstAccrual),
        ];
    }

    #[Computed]
    public function currentAnnualTypeId(): ?int
    {
        return LeaveType::where('used_in_annual_leave', 1)->value('leave_type_id');
    }

    #[Computed]
    public function annualTypeImpact(): array
    {
        if (!$this->leave_type_id) {
            return ['balances' => 0, 'leaves' => 0, 'can_remove' => true];
        }

        $balances = LeaveBalance::where('leave_type_id', $this->leave_type_id)->count();
        $leaves   = Leave::where('leave_type_id', $this->leave_type_id)->count();

        return [
            'balances'   => $balances,
            'leaves'     => $leaves,
            'can_remove' => ($balances === 0 && $leaves === 0),
        ];
    }


    public function removeAnnualType(): void
    {
        $impact = $this->annualTypeImpact;

        if (!$impact['can_remove']) {
            session()->flash('error',
                'Bu türde ' . $impact['balances'] . ' bakiye ve '
                . $impact['leaves'] . ' izin kaydı var. '
                . 'Yıllık izin tanımı kaldırılamaz.');
            $this->confirmRemoveAnnual = false;
            return;
        }

        $this->used_in_annual_leave = false;
        $this->confirmRemoveAnnual = false;

        session()->flash('message', 'Yıllık izin tanımı kaldırıldı.');
    }


    private function previewEntitlement(Carbon $hire, Carbon $accrualDate): float
    {
        $years = (int) $hire->diffInYears($accrualDate);

        // Kıdem kuralı varsa
        if (!empty($this->seniorityRules)) {
            foreach ($this->seniorityRules as $rule) {
                $min = (int) ($rule['min_year'] ?? 0);
                $maxRaw = $rule['max_year'] ?? null;
                $max = ($maxRaw !== '' && $maxRaw !== null) ? (int) $maxRaw : null;

                if ($years >= $min && ($max === null || $years <= $max)) {
                    return (float) ($rule['days'] ?? 0);
                }
            }

            return 0;
        }

        return (float) ($this->default_days ?? 0);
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

    public function resetForm(): void
    {
        $this->reset([
            'leave_type_id', 'name', 'code', 'unit', 'day_type',
            'color', 'icon', 'used_in_annual_leave', 'module', 'is_active',
            'default_days', 'age_rule_enabled', 'max_balance', 'allows_half_day',
            'negative_days', 'negative_unlimited',
            'accrual_period', 'accrual_timing', 'accrual_anchor',
            'requires_document', 'requires_substitute',
            'min_request_days', 'advance_notice_days', 'allows_backdated',
            'seniorityRules', 'activeTab','min_seniority_days','requires_approval', 'auto_approve_after_days',
        ]);

        $this->unit                = 'day';
        $this->day_type            = 'business_day';
        $this->color               = '#4A6CF7';
        $this->icon                = 'ti-calendar';
        $this->used_in_annual_leave = false;
        $this->module              = 'leave';
        $this->is_active           = true;

        $this->default_days        = 0;
        $this->age_rule_enabled    = false;
        $this->max_balance         = null;
        $this->allows_half_day     = false;

        $this->negative_days       = null;
        $this->negative_unlimited  = false;

        $this->accrual_period      = 'yearly';
        $this->accrual_timing      = 'period_start';
        $this->accrual_anchor      = 'calendar_year';

        $this->requires_document   = false;
        $this->requires_substitute = false;
        $this->min_request_days    = null;
        $this->advance_notice_days = 0;
        $this->allows_backdated    = false;

        $this->seniorityRules      = [];
        $this->activeTab           = 'general';
        $this->editMode            = false;

        $this->min_seniority_days = 0;
        $this->requires_approval = true;
        $this->auto_approve_after_days = null;
    }


    public function save()
    {
        $rules = $this->rules();

        if ($this->editMode) {
            $rules['code'] = 'required|string|max:50|unique:leave_types,code,' . $this->leave_type_id . ',leave_type_id';
        }

        $validated = $this->validate($rules);

        $data = [
            'name'                 => $validated['name'],
            'code'                 => $validated['code'],
            'unit'                 => $validated['unit'],
            'day_type'             => $validated['day_type'],
            'color'                => $validated['color'],
            'icon'                 => $validated['icon'],
            'used_in_annual_leave' => (bool) $validated['used_in_annual_leave'],
            'module'               => $validated['module'],
            'is_active'            => (bool) $validated['is_active'],

            // Hesaplama
            'default_days'         => $validated['default_days'] ?? 0,
            'age_rule_enabled'     => (bool) $validated['age_rule_enabled'],
            'max_balance'          => $validated['max_balance'] ?: null,
            'allows_half_day'      => (bool) $validated['allows_half_day'],

            // Eksi bakiye
            'negative_days'        => $validated['negative_unlimited']
                                        ? null
                                        : ($validated['negative_days'] ?: null),
            'negative_unlimited'   => (bool) $validated['negative_unlimited'],

            // Tahakkuk
            'accrual_period'       => $validated['accrual_period'],
            'accrual_timing'       => $validated['accrual_timing'],
            'accrual_anchor'       => $validated['accrual_anchor'],

            // Kurallar
            'requires_document'    => (bool) $validated['requires_document'],
            'requires_substitute'  => (bool) $validated['requires_substitute'],
            'min_request_days'     => $validated['min_request_days'] ?: null,
            'advance_notice_days'  => (int) ($validated['advance_notice_days'] ?? 0),
            'allows_backdated'     => (bool) $validated['allows_backdated'],
            'accrual_anchor'       => $validated['accrual_anchor'],
            'min_seniority_days'   => (int) ($validated['min_seniority_days'] ?? 0),
            'requires_approval'       => (bool) $validated['requires_approval'],
            'auto_approve_after_days' => $validated['requires_approval']
                                ? ($validated['auto_approve_after_days'] ?: null)
                                : null,
        ];

        if ($this->editMode) {
            $leaveType = LeaveType::find($this->leave_type_id);
            $leaveType->update($data);
            $message = 'İzin türü güncellendi.';
        } else {
            $data['rule_id'] = $this->ruleId;
            $leaveType = LeaveType::create($data);
            $message = 'İzin türü eklendi.';
        }

        // Kıdem kuralları
        $this->syncSeniorityRules($leaveType->leave_type_id);

        // Tek yıllık izin kuralı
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
        $leaveType = LeaveType::with('seniorityRules')->find($id);
        if (!$leaveType) return;

        $this->leave_type_id       = $leaveType->leave_type_id;
        $this->name                = $leaveType->name;
        $this->code                = $leaveType->code;
        $this->unit                = $leaveType->unit;
        $this->day_type            = $leaveType->day_type;
        $this->color               = $leaveType->color ?? '#4A6CF7';
        $this->icon                = $leaveType->icon ?? 'ti-calendar';
        $this->used_in_annual_leave = (bool) $leaveType->used_in_annual_leave;
        $this->module              = $leaveType->module;
        $this->is_active           = (bool) $leaveType->is_active;

        $this->default_days        = $leaveType->default_days;
        $this->age_rule_enabled    = (bool) $leaveType->age_rule_enabled;
        $this->max_balance         = $leaveType->max_balance;
        $this->allows_half_day     = (bool) $leaveType->allows_half_day;

        $this->negative_days       = $leaveType->negative_days;
        $this->negative_unlimited  = (bool) $leaveType->negative_unlimited;

        $this->accrual_period      = $leaveType->accrual_period;
        $this->accrual_timing      = $leaveType->accrual_timing;
        $this->accrual_anchor      = $leaveType->accrual_anchor;

        $this->requires_document   = (bool) $leaveType->requires_document;
        $this->requires_substitute = (bool) $leaveType->requires_substitute;
        $this->min_request_days    = $leaveType->min_request_days;
        $this->advance_notice_days = $leaveType->advance_notice_days;
        $this->allows_backdated    = (bool) $leaveType->allows_backdated;
        $this->accrual_anchor        = $leaveType->accrual_anchor;
        $this->min_seniority_days  = (int) ($leaveType->min_seniority_days ?? 0);
        $this->requires_approval       = (bool) ($leaveType->requires_approval ?? true);
        $this->auto_approve_after_days = $leaveType->auto_approve_after_days;

        $this->seniorityRules = $leaveType->seniorityRules->map(fn($r) => [
            'min_year' => $r->min_year,
            'max_year' => $r->max_year,
            'days'     => $r->days,
        ])->toArray();

        $this->activeTab = 'general';
        $this->editMode  = true;
        $this->modalOpen = true;
    }

    public function updatedUnit(): void
    {
        if ($this->unit === 'hour') {
            $this->seniorityRules   = [];
            $this->allows_half_day  = false;
            $this->age_rule_enabled = false;
            $this->day_type         = 'business_day';   // varsayılana dön
        }
    }

    public function updatedDefaultDays(): void
    {
        // Hakediş yoksa tahakkuk alanlarını varsayılana çek
        if ((float) $this->default_days <= 0 && empty($this->seniorityRules)) {
            $this->accrual_period = 'yearly';
            $this->accrual_timing = 'period_start';
            $this->accrual_anchor = 'calendar_year';
        }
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
