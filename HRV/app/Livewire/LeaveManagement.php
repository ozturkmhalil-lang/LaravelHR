<?php

namespace App\Livewire;

use App\Models\Leave;
use App\Models\LeaveType;
use App\Models\LeaveBalance;
use App\Models\Employee;
use App\Services\LeaveBalanceService;
use App\Services\WorkingDayService;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;
use Carbon\Carbon;
use Livewire\WithFileUploads;

class LeaveManagement extends Component
{
    use WithPagination;
    use WithFileUploads;

    protected $paginationTheme = 'bootstrap';

    // --- Sort ---
    public $sortField = 'created_at';
    public $sortDirection = 'desc';

    // --- Filtreler ---
    public $search = '';
    public $filterLeaveType = '';
    public $filterStatus = '';
    public $filterApprovedBy = '';

    // --- Modal ---
    public $modalOpen = false;
    public $deleteModalOpen = false;
    public $editMode = false;
    public $viewMode = false;
    public $leave_id;
    public $selectedUnit = 'day';

    // --- Form ---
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
    public $halfDay = false;

    // --- Silme ---
    public $deleteId = null;

    // ── Avans onay modalı ──
    public $advanceModalOpen = false;
    public $advanceInfo = [];
    public $advanceAgreed = false;
    public $pendingLeaveId = null;
    public $pendingStatus = null;
    public $document;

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
                'remaining' => $balance ? $balance->remaining_balance : 0,
                'total'     => $balance ? $balance->total_balance : 0,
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
        $this->employee_id  = auth()->id();
        $this->editMode     = false;
        $this->viewMode     = false;
        $this->selectedUnit = 'day';
        $this->modalOpen    = true;
    }

    public function editLeave($id)
    {
        $leave = Leave::find($id);
        if (!$leave) return;

        $this->resetForm();
        $this->viewMode     = in_array($leave->status, ['approved', 'rejected']);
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
        $this->halfDay       = ((float) $leave->duration === 0.5);

        $this->editMode  = true;
        $this->modalOpen = true;

        $this->calculateDuration();
    }

    public function save()
    {
        // ══ KONTROLLER ══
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

        $this->calculateDuration();
        $this->validate();

        $type = LeaveType::find($this->leave_type_id);

        if ($type) {
            // 1. Min. talep süresi
            if ($type->min_request_days && (float) $this->duration < (float) $type->min_request_days) {
                $this->addError('duration',
                    'Bu izin türünde en az ' . $type->min_request_days . ' gün talep edilebilir.');
                return;
            }

            // 2. Önceden bildirim
            if ((int) $type->advance_notice_days > 0) {
                $minStart = now()->addDays((int) $type->advance_notice_days)->startOfDay();

                if (Carbon::parse($this->start_date)->lt($minStart)) {
                    $this->addError('start_date',
                        'Bu izin türü en az ' . $type->advance_notice_days . ' gün önceden talep edilmelidir.');
                    return;
                }
            }

            // 3. Geriye dönük talep
            if (!$type->allows_backdated
                && Carbon::parse($this->start_date)->lt(now()->startOfDay())) {
                $this->addError('start_date',
                    'Bu izin türünde geriye dönük talep yapılamaz.');
                return;
            }

            // ══ BELGE ZORUNLULUĞU ══
            if ($type && $type->requires_document) {
                $this->validate([
                    'document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
                ], [
                    'document.required' => 'Bu izin türü için belge yüklemek zorunludur.',
                    'document.mimes'    => 'Belge PDF, JPG veya PNG olmalıdır.',
                    'document.max'      => 'Belge en fazla 5 MB olabilir.',
                ]);
            }

        }

        // ══ ÇAKIŞMA KONTROLÜ ══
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

        // ══ KAYIT ══
        $employee = Employee::find($this->employee_id);

        $data = [
            'employee_id'   => (int) $this->employee_id,
            'company_id'    => $this->company_id ?: $employee?->company_main_id,
            'leave_type_id' => (int) $this->leave_type_id,
            'start_date'    => $newStart,
            'end_date'      => $this->selectedUnit === 'hour' ? $newStart : ($this->end_date ?: $newStart),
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
            $leave = Leave::create($data);
            $message = 'İzin talebi oluşturuldu.';
        }

        if ($this->document) {
            $path = $this->document->store('leave-documents', 'public');
            $leave->document_path = $path;
            $leave->save();
        }

        // ══════════════════════════════════════
        // OTOMATİK ONAY (A)
        // ══════════════════════════════════════
        $type = $leave->leaveType;

        if ($type) {
            $shouldAutoApprove = !$type->requires_approval
                || ($type->auto_approve_after_days !== null
                    && (int) $type->auto_approve_after_days === 0);

            if ($shouldAutoApprove) {
                $this->autoApproveLeave($leave, $type);
            }
        }

        $this->modalOpen = false;
        $this->resetForm();
        $this->resetValidation();

        session()->flash('message', $message);
    }

    /**
     * Otomatik onay — bakiye kontrolü ile
     */
    private function autoApproveLeave(Leave $leave, LeaveType $type): void
    {
        $check = LeaveBalanceService::check(
            $leave->leave_type_id,
            $leave->employee_id,
            $leave->start_date->format('Y-m-d'),
            (float) $leave->duration,
            $leave->leave_id
        );

        if (!$check['ok']) {
            session()->flash('warning',
                'Talep otomatik onaylanamadı: ' . $check['message']
                . ' Manuel onaya yönlendirildi.');
            return;
        }

        $leave->status      = 'approved';
        $leave->approved_at = now();
        $leave->approved_by = null;
        $leave->save();

        $this->deductBalance($leave);
    }

    // ══════════════════════════════════════
    // DURUM DEĞİŞTİRME
    // ══════════════════════════════════════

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

    public function closeModal()
    {
        $this->modalOpen = false;
        $this->resetForm();
        $this->resetValidation();
    }

    public function closeAdvanceModal()
    {
        $this->advanceModalOpen = false;
        $this->advanceInfo      = [];
        $this->advanceAgreed    = false;
        $this->pendingLeaveId   = null;
        $this->pendingStatus    = null;
    }

    public function confirmAdvance()
    {
        if (!$this->pendingLeaveId) {
            return;
        }

        $leave = Leave::find($this->pendingLeaveId);
        if (!$leave) {
            $this->closeAdvanceModal();
            return;
        }

        // Avans onayını kaydet
        $leave->advance_approved    = true;
        $leave->advance_approved_at = now();
        $leave->advance_approved_by = auth()->id();
        $leave->save();

        $this->closeAdvanceModal();

        session()->flash('message', 'Avans onayı verildi. İzin talebi onaylanabilir.');
    }

    public function deleteLeave()
    {
        if (!$this->deleteId) {
            return;
        }

        $leave = Leave::find($this->deleteId);
        if (!$leave) {
            $this->deleteModalOpen = false;
            $this->deleteId = null;
            return;
        }

        if (in_array($leave->status, ['approved', 'rejected'])) {
            session()->flash('error', 'Onaylanmış veya reddedilmiş izinler silinemez.');
            $this->deleteModalOpen = false;
            $this->deleteId = null;
            return;
        }

        $leave->delete();

        $this->deleteModalOpen = false;
        $this->deleteId = null;

        session()->flash('message', 'İzin talebi silindi.');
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
            $leave->approved_by      = null;
            $leave->approved_at      = null;
            $leave->rejection_reason = $this->reason ?: null;
        }

        $leave->save();

        if ($status === 'approved') {
            $this->deductBalance($leave);
        }
    }

    // ══════════════════════════════════════
    // BAKİYE İŞLEMLERİ
    // ══════════════════════════════════════

    private function deductBalance(Leave $leave): void
    {
        $year = Carbon::parse($leave->start_date)->year;

        $balance = LeaveBalance::firstOrCreate(
            [
                'employee_id'   => $leave->employee_id,
                'leave_type_id' => $leave->leave_type_id,
                'year'          => $year,
            ],
            ['entitlement_days' => 0, 'used_balance' => 0]
        );

        $balance->used_balance = round((float) $balance->used_balance + (float) $leave->duration, 2);
        $balance->save();
    }

    private function refundBalance(Leave $leave): void
    {
        $year = Carbon::parse($leave->start_date)->year;

        $balance = LeaveBalance::where('employee_id', $leave->employee_id)
            ->where('leave_type_id', $leave->leave_type_id)
            ->where('year', $year)
            ->first();

        if (!$balance) return;

        $balance->used_balance = max(0, round((float) $balance->used_balance - (float) $leave->duration, 2));
        $balance->save();
    }

    // ══════════════════════════════════════
    // SÜRE HESABI
    // ══════════════════════════════════════

    public function calculateDuration()
    {
        $this->duration = 0;

        if (!$this->leave_type_id) {
            return;
        }

        $leaveType = LeaveType::find($this->leave_type_id);

        if (!$leaveType) {
            return;
        }

        // Saatlik
        if ($leaveType->unit === 'hour') {
            if (!$this->start_time || !$this->end_time) {
                return;
            }

            $startDate = $this->start_date ?: now()->toDateString();
            $endDate   = $this->end_date ?: $startDate;

            $s = Carbon::parse($startDate . ' ' . $this->start_time);
            $e = Carbon::parse($endDate . ' ' . $this->end_time);

            if ($e->lessThan($s)) {
                $e->addDay();
            }

            $this->duration = round(abs($s->diffInMinutes($e)) / 60, 2);
            return;
        }

        // Günlük
        if (!$this->start_date) {
            return;
        }

        $start = Carbon::parse($this->start_date);
        $end   = $this->end_date ? Carbon::parse($this->end_date) : $start->copy();

        $employee = $this->employee_id ? Employee::with('shift')->find($this->employee_id) : null;

        $this->duration = WorkingDayService::countForLeaveType($employee, $leaveType, $start, $end);

        // Yarım gün
        if ($this->halfDay
            && $start->equalTo($end)
            && ($leaveType->allows_half_day ?? false)) {
            $this->duration = 0.5;
        }
    }

    public function updatedHalfDay(): void
    {
        $this->calculateDuration();
    }

    public function updatedStartDate(): void
    {
        $this->halfDay = false;
        $this->calculateDuration();
    }

    public function updatedEndDate(): void
    {
        $this->halfDay = false;
        $this->calculateDuration();
    }

    public function updatedLeaveTypeId(): void
    {
        $type = LeaveType::find($this->leave_type_id);
        $this->selectedUnit = $type?->unit ?? 'day';
        $this->halfDay      = false;
        $this->calculateDuration();
    }

    public function updatedEmployeeId(): void
    {
        $this->calculateDuration();
    }

    // ══════════════════════════════════════
    // SİLME
    // ══════════════════════════════════════

    public function cancelDelete()
    {
        $this->deleteModalOpen = false;
        $this->deleteId = null;
    }

    public function delete()
    {
        if (!$this->deleteId) return;

        $leave = Leave::find($this->deleteId);
        if (!$leave) return;

        if ($leave->status === 'approved') {
            $this->refundBalance($leave);
        }

        $leave->delete();

        $this->deleteModalOpen = false;
        $this->deleteId = null;

        session()->flash('message', 'İzin talebi silindi.');
    }

    // ══════════════════════════════════════
    // FORM SIFIRLAMA
    // ══════════════════════════════════════

    public function resetForm()
    {
        $this->reset([
            'leave_id', 'company_id', 'leave_type_id',
            'start_date', 'end_date', 'start_time', 'end_time',
            'duration', 'location', 'reason', 'halfDay','document',
        ]);

        $this->employee_id  = auth()->id();
        $this->status       = 'pending';
        $this->selectedUnit = 'day';
        $this->duration     = 0;
        $this->halfDay      = false;
    }
}
