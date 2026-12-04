<?php

namespace App\Livewire;

use App\Models\Leave;
use App\Models\LeaveType;
use App\Services\LeaveBalanceService;
use App\Models\LeaveBalance;
use App\Models\Employee;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;
use Carbon\Carbon;
use App\Models\Shift;
use App\Services\WorkingDayService;


class LeaveManagement extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    // --- Sort Properties ---
    public $sortField = 'created_at';
    public $sortDirection = 'desc';

    // --- Filter Properties ---
    public $search = '';
    public $filterLeaveType = '';
    public $filterStatus = '';
    public $filterApprovedBy = '';

    // --- Modal Properties ---
    public $modalOpen = false;
    public $deleteModalOpen = false;
    public $editMode = false;
    public $viewMode = false;
    public $leave_id;
    public $selectedUnit = 'day';

    // --- Form Properties ---
    public $employee_id = '';
    public $company_id = '';
    public $leave_type_id = '';
    public $start_date;
    public $end_date;
    public $start_time;
    public $end_time;
    public $duration = 0;
    public $location = '';
    public $reason = '';
    public $status = 'pending';

    // --- Delete Modal ---
    public $deleteId = null;

    // ── Avans izin onay modalı ──
    public $advanceModalOpen = false;
    public $advanceInfo = [];
    public $advanceAgreed = false;
    public $pendingLeaveId = null;
    public $pendingStatus = null;

    protected function rules(): array
    {
        $rules = [
            'employee_id'   => 'required|exists:employees,id',
            'leave_type_id' => 'required|exists:leave_types,leave_type_id',
            'start_date'    => 'required|date',
            'end_date'      => 'nullable|date|after_or_equal:start_date',
            'start_time'    => 'nullable|date_format:H:i',
            'end_time'      => 'nullable|date_format:H:i',
            'duration'      => 'nullable|numeric|min:0',
            'location'      => 'nullable|string|max:255',
            'reason'        => 'nullable|string|max:1000',
            'status'        => 'required|in:pending,approved,rejected',
        ];

        if ($this->selectedUnit === 'hour') {
            $rules['start_time'] = 'required|date_format:H:i';
            $rules['end_time']   = 'required|date_format:H:i';
        }

        return $rules;
    }

    protected $messages = [
        'employee_id.required'    => 'Çalışan seçimi zorunludur.',
        'leave_type_id.required'  => 'İzin türü seçimi zorunludur.',
        'start_date.required'     => 'Başlangıç tarihi zorunludur.',
        'end_date.after_or_equal' => 'Bitiş tarihi başlangıç tarihinden önce olamaz.',
        'start_time.required'     => 'Başlangıç saati zorunludur.',
        'end_time.required'       => 'Bitiş saati zorunludur.',
    ];

    public function mount(): void
    {
        $this->employee_id = auth()->id();
    }
    public function render()
    {
        $query = Leave::with(['employee', 'leaveType', 'approver']);

        if ($this->search) {
            $query->whereHas('employee', function ($q) {
                $q->where('first_name', 'like', "%{$this->search}%")
                  ->orWhere('sur_name', 'like', "%{$this->search}%");
            });
        }

        if ($this->filterLeaveType) {
            $query->where('leave_type_id', $this->filterLeaveType);
        }

        if ($this->filterStatus) {
            $query->where('status', $this->filterStatus);
        }

        if ($this->filterApprovedBy) {
            $query->where('approved_by', $this->filterApprovedBy);
        }

        $query->orderBy($this->sortField, $this->sortDirection);

        return view('livewire.leave-management', [
            'leaves' => $query->paginate(10),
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

    public function confirmDelete($id)
    {
        $leave = Leave::find($id);
        if (!$leave) return;

        if (in_array($leave->status, ['approved', 'rejected'])) {
            session()->flash('message', 'Onaylanmış veya reddedilmiş izinler silinemez.');
            return;
        }

        $this->deleteId = $id;
        $this->deleteModalOpen = true;
    }

    #[Computed]
    public function currentEmployee()
    {
        return auth()->user();
    }

    #[Computed]
    public function leaveTypes()
    {
        return LeaveType::where('is_active', true)->get();
    }

    #[Computed]
    public function employees()
    {
        return Employee::orderBy('first_name')->get();
    }

    #[Computed]
    public function leaveStats()
    {
        $employeeId = $this->employee_id ?: null;
        $year = Carbon::now()->year;

        $stats = [];
        foreach ($this->leaveTypes as $type) {
            $balance = LeaveBalance::where('employee_id', $employeeId)
                ->where('leave_type_id', $type->leave_type_id)
                ->where('year', $year)
                ->first();

            $used = Leave::where('leave_type_id', $type->leave_type_id)
                ->where('status', 'approved')
                ->when($employeeId, fn($q) => $q->where('employee_id', $employeeId))
                ->sum('duration');

            $stats[] = [
                'name'      => $type->name,
                'code'      => $type->code,
                'color'     => $type->color ?? 'primary',
                'icon'      => $type->icon ?? 'ti-calendar-event',
                'used'      => $used,
                'remaining' => $balance ? $balance->remaining_balance : ($type->default_balance ?? 0),
                'total'     => $balance ? $balance->total_balance : ($type->default_balance ?? 0),
            ];
        }

        return $stats;
    }

    #[Computed]
    public function totalStats()
    {
        return [
            'total'     => Leave::count(),
            'remaining' => LeaveBalance::where('year', Carbon::now()->year)->sum('remaining_balance'),
        ];
    }

    public function openModal()
    {
        $this->resetForm();
        $this->employee_id = auth()->id();
        $this->editMode = false;
        $this->viewMode = false;
        $this->selectedUnit = 'day';
        $this->modalOpen = true;
    }

    public function editLeave($id)
    {
        $leave = Leave::find($id);
        if (!$leave) return;

        $this->resetForm();
        $this->employee_id = auth()->id();
        $this->viewMode = in_array($leave->status, ['approved', 'rejected']);
        $this->selectedUnit = $leave->leaveType?->unit ?? 'day';

        $this->leave_id      = $leave->leave_id;
        $this->employee_id   = $leave->employee_id;
        $this->company_id    = $leave->company_id;
        $this->leave_type_id = $leave->leave_type_id;
        $this->start_date    = $leave->start_date?->format('Y-m-d');
        $this->end_date      = $leave->end_date?->format('Y-m-d');
        $this->start_time    = $leave->start_time ? Carbon::parse($leave->start_time)->format('H:i') : null;
        $this->end_time      = $leave->end_time ? Carbon::parse($leave->end_time)->format('H:i') : null;
        $this->duration      = $leave->duration;
        $this->location      = $leave->location;
        $this->reason        = $leave->reason;
        $this->status        = $leave->status;

        $this->editMode = true;
        $this->modalOpen = true;
        $this->calculateDuration();   // ← ekle
    }

    public function save()
    {
        if ($this->editMode && $this->leave_id) {
            $existing = Leave::find($this->leave_id);
            if ($existing && in_array($existing->status, ['approved', 'rejected'])) {
                session()->flash('error', 'Onaylı veya reddedilmiş izinlerde değişiklik yapılamaz.');
                return;
            }
        }

        if (!$this->editMode && $this->status !== 'pending') {
            session()->flash('error', 'Yeni izin eklenirken durum "Beklemede" dışında seçilemez.');
            return;
        }

        // ⚠️ Önce hesapla, sonra doğrula
        $this->calculateDuration();
        $this->validate();

        // ══════════════════════════════════════
        // 1. ÇAKIŞMA KONTROLÜ
        // ══════════════════════════════════════
        $newStart = Carbon::parse($this->start_date)->format('Y-m-d');
        $newEnd   = ($this->selectedUnit === 'hour' || empty($this->end_date))
                        ? $newStart
                        : Carbon::parse($this->end_date)->format('Y-m-d');

        $overlapQuery = Leave::where('employee_id', (int) $this->employee_id)
            ->whereIn('status', ['pending', 'approved'])
            ->when($this->editMode && $this->leave_id,
                fn($q) => $q->where('leave_id', '!=', $this->leave_id));

        if ($this->selectedUnit === 'hour' && $this->start_time && $this->end_time) {
            $overlap = $overlapQuery
                ->whereDate('start_date', $newStart)
                ->whereNotNull('start_time')
                ->whereNotNull('end_time')
                ->whereTime('start_time', '<', $this->end_time)
                ->whereTime('end_time', '>', $this->start_time)
                ->first();
        } else {
            $overlap = $overlapQuery
                ->whereDate('start_date', '<=', $newEnd)
                ->where(function ($q) use ($newStart) {
                    $q->whereDate('end_date', '>=', $newStart)
                    ->orWhere(function ($q2) use ($newStart) {
                        $q2->whereNull('end_date')
                            ->whereDate('start_date', '>=', $newStart);
                    });
                })
                ->first();
        }

        if ($overlap) {
            $this->addError('start_date',
                'Bu tarihlerde zaten bir izin talebi var (başlangıç: '
                . Carbon::parse($overlap->start_date)->format('d.m.Y') . ').');
            return;
        }

        // ══════════════════════════════════════
        // 2. KAYIT
        // ══════════════════════════════════════
        $employee = Employee::find($this->employee_id);

        $data = [
            'employee_id'   => (int) $this->employee_id,
            'company_id'    => $this->company_id ?: $employee?->company_main_id,
            'leave_type_id' => (int) $this->leave_type_id,
            'start_date'    => $newStart,
            'end_date'      => $this->selectedUnit === 'hour'
                                ? $newStart
                                : ($this->end_date ?: $newStart),
            'start_time'    => $this->selectedUnit === 'hour' ? $this->start_time : null,
            'end_time'      => $this->selectedUnit === 'hour' ? $this->end_time : null,
            'duration'      => (float) $this->duration,
            'location'      => $this->location ?: null,
            'reason'        => $this->reason ?: null,
            'status'        => $this->editMode ? $this->status : 'pending',
        ];

        if ($this->editMode && $this->leave_id) {
            $leave = Leave::findOrFail($this->leave_id);
            $leave->update($data);
            $message = 'İzin talebi güncellendi.';
        } else {
            Leave::create($data);
            $message = 'İzin talebi oluşturuldu.';
        }

        $this->modalOpen = false;
        $this->resetForm();
        $this->resetValidation();

        session()->flash('message', $message);
    }

    public function changeStatus($id, $status)
    {
        $leave = Leave::find($id);
        if (!$leave) return;

        if ($status === 'approved') {
            $check = LeaveBalanceService::check(
                $leave->leave_type_id,
                $leave->employee_id,
                $leave->start_date->format('Y-m-d'),
                (float) $leave->duration,
                $leave->leave_id
            );

            if (!$check['ok']) {
                session()->flash('error', $check['message']);
                return;
            }

            if ($check['requires_approval'] && !$leave->advance_approved) {
                session()->flash('error', 'Bu izin bakiyeyi eksiye düşürüyor ancak çalışan avans onayı vermemiş.');
                return;
            }
        }

        $this->applyStatusChange($leave, $status);

        session()->flash('message', $status === 'approved' ? 'İzin onaylandı.' : 'İzin reddedildi.');
    }

    private function applyStatusChange(Leave $leave, string $status, bool $advanceApproved = false, float $advanceDays = 0): void
    {
        if ($leave->status === 'approved') {
            $this->refundBalance($leave);
        }

        $leave->status = $status;

        if ($status === 'approved') {
            $leave->approved_by      = auth()->id();
            $leave->approved_at      = now();
            $leave->rejection_reason = null;

            if ($advanceApproved) {
                $leave->advance_approved    = true;
                $leave->advance_approved_at = now();
                $leave->advance_approved_by = auth()->id();
                $leave->advance_days        = $advanceDays;
            }
        } else {
            $leave->approved_by = null;
            $leave->approved_at = null;
        }

        $leave->save();

        if ($status === 'approved') {
            $this->deductBalance($leave);
        }
    }

    public function confirmAdvance()
    {
        if (!$this->advanceAgreed) {
            $this->addError('advanceAgreed', 'Devam etmek için onay kutusunu işaretlemelisiniz.');
            return;
        }

        $this->advanceModalOpen = false;

        $this->save();
    }

    public function closeAdvanceModal()
    {
        $this->advanceModalOpen = false;
        $this->advanceInfo      = [];
        $this->advanceAgreed    = false;
        $this->pendingLeaveId   = null;
        $this->pendingStatus    = null;
        $this->resetValidation('advanceAgreed');
    }

    public function deleteLeave()
    {
        $leave = Leave::find($this->deleteId);
        if ($leave) {
            if ($leave->status === 'approved') {
                $this->refundBalance($leave);
            }
            $leave->delete();
        }

        $this->deleteId = null;
        $this->deleteModalOpen = false;
        session()->flash('message', 'İzin silindi.');
    }

public function calculateDuration()
{
    // Varsayılan: hesaplanmadı
    $this->duration = 0;

    // İzin tipi seçilmemişse hesap yapma
    if (!$this->leave_type_id) {
        return;
    }

    $leaveType = LeaveType::find($this->leave_type_id);

    if (!$leaveType) {
        return;
    }

    // ── Saatlik izin ──
    if ($leaveType->unit === 'hour') {
            if (!$this->start_time || !$this->end_time) {
                return; // duration zaten 0
            }

            $startDate = $this->start_date ?: now()->toDateString();
            $endDate   = $this->end_date ?: $startDate;

            $s = Carbon::parse($startDate . ' ' . $this->start_time);
            $e = Carbon::parse($endDate . ' ' . $this->end_time);

            // Gece yarısını geçen izin (23:00 → 00:17)
            if ($e->lessThan($s)) {
                $e->addDay();
            }

            $this->duration = round(abs($s->diffInMinutes($e)) / 60, 2);

            return;
        }

        // ── Günlük izin ──
        if (!$this->start_date) {
            return;
        }

        $start = Carbon::parse($this->start_date);
        $end   = $this->end_date ? Carbon::parse($this->end_date) : $start->copy();

        $employee = $this->employee_id ? Employee::with('shift')->find($this->employee_id) : null;

        $this->duration = WorkingDayService::countForLeaveType($employee, $leaveType, $start, $end);
    }



    public function updatedLeaveTypeId(): void
    {
        $type = LeaveType::find($this->leave_type_id);
        $this->selectedUnit = $type?->unit ?? 'day';
        $this->calculateDuration();
    }

    public function updatedEmployeeId() { $this->calculateDuration(); }
    public function updatedStartDate()  { $this->calculateDuration(); }
    public function updatedEndDate()    { $this->calculateDuration(); }
    public function updatedStartTime()  { $this->calculateDuration(); }
    public function updatedEndTime()    { $this->calculateDuration(); }

    private function deductBalance(Leave $leave): void
    {
        $type = LeaveType::find($leave->leave_type_id);

        $balance = LeaveBalance::firstOrCreate(
            [
                'employee_id'   => $leave->employee_id,
                'leave_type_id' => $leave->leave_type_id,
                'year'          => Carbon::parse($leave->start_date)->year,
            ],
            [
                'total_balance'     => $type->default_balance ?? 0,
                'used_balance'      => 0,
                'remaining_balance' => $type->default_balance ?? 0,
            ]
        );

        $balance->deduct($leave->duration);
    }

    private function refundBalance(Leave $leave): void
    {
        $balance = LeaveBalance::where('employee_id', $leave->employee_id)
            ->where('leave_type_id', $leave->leave_type_id)
            ->where('year', Carbon::parse($leave->start_date)->year)
            ->first();

        if ($balance) {
            $balance->refund($leave->duration);
        }
    }

    public function resetForm()
    {
        $this->reset([
            'leave_id', 'employee_id', 'company_id', 'leave_type_id',
            'start_date', 'end_date', 'start_time', 'end_time',
            'duration', 'location', 'reason', 'status',
        ]);

        $this->status       = 'pending';
        $this->editMode     = false;
        $this->viewMode     = false;
        $this->selectedUnit = 'day';
        $this->duration     = 0;

        // Avans durumunu sıfırla
        $this->advanceModalOpen = false;
        $this->advanceInfo      = [];
        $this->advanceAgreed    = false;
        $this->pendingLeaveId   = null;
        $this->pendingStatus    = null;

        $this->resetValidation();

        $this->employee_id  = auth()->id();
        $this->duration     = 0;
        $this->selectedUnit = 'day';
    }

    public function closeModal()
    {
        $this->modalOpen = false;
        $this->resetForm();
    }

    public function updatingSearch()           { $this->resetPage(); }
    public function updatingFilterLeaveType()  { $this->resetPage(); }
    public function updatingFilterStatus()     { $this->resetPage(); }
    public function updatingFilterApprovedBy() { $this->resetPage(); }
}
