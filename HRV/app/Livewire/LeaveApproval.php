<?php

namespace App\Livewire;

use App\Models\Leave;
use App\Models\LeaveType;
use App\Models\LeaveBalance;
use App\Services\LeaveBalanceService;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;
use Carbon\Carbon;

class LeaveApproval extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    // --- Sort ---
    public $sortField = 'created_at';
    public $sortDirection = 'desc';

    // --- Filter ---
    public $search = '';
    public $filterStatus = '';
    public $filterLeaveType = '';

    // --- Detail Modal ---
    public $modalOpen = false;
    public $viewLeave = null;

    // --- Confirm Modal ---
    public $confirmModalOpen = false;
    public $confirmAction = null;
    public $confirmLeaveId = null;
    public $confirmLeaveName = '';
    public $rejectionReason = '';

    protected $listeners = ['refresh' => '$refresh'];

    public function mount(): void
    {
        $this->autoApproveExpired();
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

        if ($this->filterStatus) {
            $query->where('status', $this->filterStatus);
        }

        if ($this->filterLeaveType) {
            $query->where('leave_type_id', $this->filterLeaveType);
        }

        $query->orderBy($this->sortField, $this->sortDirection);

        return view('livewire.leave-approval', [
            'leaves' => $query->paginate(10),
        ]);
    }

    /**
     * Süresi dolan bekleyen talepleri otomatik onayla
     */
    private function autoApproveExpired(): void
    {
        $expired = Leave::where('status', 'pending')
            ->whereHas('leaveType', function ($q) {
                $q->where('requires_approval', true)
                  ->whereNotNull('auto_approve_after_days')
                  ->where('auto_approve_after_days', '>', 0);
            })
            ->get()
            ->filter(function ($leave) {
                $days = (int) $leave->leaveType->auto_approve_after_days;

                return $leave->created_at->copy()->addDays($days)->isPast();
            });

        foreach ($expired as $leave) {
            $check = LeaveBalanceService::check(
                $leave->leave_type_id,
                $leave->employee_id,
                $leave->start_date->format('Y-m-d'),
                (float) $leave->duration,
                $leave->leave_id
            );

            if (!$check['ok']) {
                continue;   // bakiye yetersiz → manuel onaya bırak
            }

            $leave->status      = 'approved';
            $leave->approved_at = now();
            $leave->approved_by = null;   // sistem onayı
            $leave->save();

            $this->deductBalance($leave);
        }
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
    public function leaveTypes()
    {
        return LeaveType::where('is_active', true)->get();
    }

    #[Computed]
    public function stats()
    {
        return [
            'total'    => Leave::count(),
            'pending'  => Leave::where('status', 'pending')->count(),
            'approved' => Leave::where('status', 'approved')->count(),
            'rejected' => Leave::where('status', 'rejected')->count(),
        ];
    }

    public function viewLeaveDetail($id)
    {
        $this->viewLeave = Leave::with(['employee', 'leaveType', 'approver'])->find($id);
        $this->modalOpen = true;
    }

    public function closeModal()
    {
        $this->modalOpen = false;
        $this->viewLeave = null;
    }

    /**
     * Onay butonu — önce bakiye kontrolü
     */
    public function confirmApprove($id)
    {
        $this->modalOpen = false;

        $leave = Leave::with('employee')->find($id);
        if (!$leave) return;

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

        $this->confirmLeaveName = trim(
            ($leave->employee->first_name ?? '') . ' ' . ($leave->employee->sur_name ?? '')
        );

        if ($check['requires_approval'] && !$leave->advance_approved) {
            session()->flash('error', 'Bu izin bakiyeyi eksiye düşürüyor ancak çalışan avans onayı vermemiş.');
            return;
        }

        $this->confirmAction    = 'approve';
        $this->confirmLeaveId   = $id;
        $this->rejectionReason  = '';
        $this->confirmModalOpen = true;
    }

    public function confirmReject($id)
    {
        $this->modalOpen = false;

        $leave = Leave::with('employee')->find($id);
        if (!$leave) return;

        $this->confirmAction    = 'reject';
        $this->confirmLeaveId   = $id;
        $this->confirmLeaveName = ($leave->employee->first_name ?? '') . ' ' . ($leave->employee->sur_name ?? '');
        $this->rejectionReason  = '';
        $this->confirmModalOpen = true;
    }

    protected function rules(): array
    {
        return [
            'rejectionReason' => 'required_if:confirmAction,reject|string|max:1000',
        ];
    }

    protected $messages = [
        'rejectionReason.required_if' => 'Ret sebebini yazmak zorunludur.',
    ];

    public function executeConfirm()
    {
        if (!$this->confirmLeaveId || !$this->confirmAction) return;

        if ($this->confirmAction === 'reject') {
            $this->validate();
        }

        if ($this->confirmAction === 'approve') {
            $this->doApprove($this->confirmLeaveId);
        } else {
            $this->doReject($this->confirmLeaveId, $this->rejectionReason);
        }

        $this->confirmModalOpen = false;
        $this->confirmAction    = null;
        $this->confirmLeaveId   = null;
        $this->confirmLeaveName = '';
        $this->rejectionReason  = '';
    }

    public function closeConfirmModal()
    {
        $this->confirmModalOpen = false;
        $this->confirmAction    = null;
        $this->confirmLeaveId   = null;
        $this->confirmLeaveName = '';
        $this->rejectionReason  = '';
        $this->resetValidation();
    }

    // ── Onay / Ret ──

    private function doApprove($id)
    {
        $leave = Leave::find($id);
        if (!$leave) return;

        if ($leave->status === 'approved') {
            session()->flash('error', 'Bu izin zaten onaylı.');
            return;
        }

        $leave->status           = 'approved';
        $leave->approved_by      = auth()->id();
        $leave->approved_at      = now();
        $leave->rejection_reason = null;
        $leave->save();

        $this->deductBalance($leave);

        session()->flash('message', 'İzin onaylandı.');
    }

    private function doReject($id, $reason = null)
    {
        $leave = Leave::find($id);
        if (!$leave) return;

        if ($leave->status === 'approved') {
            $this->refundBalance($leave);
        }

        $leave->status           = 'rejected';
        $leave->approved_by      = auth()->id();
        $leave->approved_at      = now();
        $leave->rejection_reason = $reason;
        $leave->save();

        session()->flash('message', 'İzin reddedildi.');
    }

    // ══════════════════════════════════════
    // BAKİYE İŞLEMLERİ (generated column uyumlu)
    // ══════════════════════════════════════

    private function deductBalance(Leave $leave): void
    {
        $balance = LeaveBalance::firstOrCreate(
            [
                'employee_id'   => $leave->employee_id,
                'leave_type_id' => $leave->leave_type_id,
                'year'          => Carbon::parse($leave->start_date)->year,
            ],
            [
                'entitlement_days' => 0,
                'used_balance'     => 0,
            ]
        );

        $balance->used_balance = round(
            (float) $balance->used_balance + (float) $leave->duration, 2
        );
        $balance->save();
    }

    private function refundBalance(Leave $leave): void
    {
        $balance = LeaveBalance::where('employee_id', $leave->employee_id)
            ->where('leave_type_id', $leave->leave_type_id)
            ->where('year', Carbon::parse($leave->start_date)->year)
            ->first();

        if (!$balance) return;

        $balance->used_balance = max(
            0,
            round((float) $balance->used_balance - (float) $leave->duration, 2)
        );
        $balance->save();
    }

    public function updatingSearch()          { $this->resetPage(); }
    public function updatingFilterStatus()    { $this->resetPage(); }
    public function updatingFilterLeaveType() { $this->resetPage(); }
}
