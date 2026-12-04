<?php

namespace App\Livewire;

use App\Models\Leave;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Mail\LeaveDocumentReminder;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;

class HrLeaveManagement extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    // --- Filter ---
    public $search = '';
    public $filterLeaveType = '';
    public $filterDocument = '';   // '', 'pending', 'received'
    public $filterHr = '';         // '', 'pending', 'approved'
    public $filterStatus = '';     // '', 'approved', 'rejected'

    // --- Sort ---
    public $sortField = 'start_date';
    public $sortDirection = 'desc';

    // --- Modals ---
    public $confirmModalOpen = false;
    public $confirmActionType = '';    // 'receive', 'undo_receive', 'approve', 'undo_approve', 'remind', 'cancel'
    public $confirmLeaveId = null;
    public $confirmLeaveName = '';
    public $cancellationReason = '';

    // --- Bulk ---
    public $selected = [];
    public $selectAll = false;

    protected function rules(): array
    {
        return [
            'cancellationReason' => 'nullable|string|max:500',
        ];
    }

    public function render()
    {
        $query = Leave::with(['employee', 'leaveType', 'approver'])
            ->whereIn('status', ['approved', 'rejected']);   // Onaylanan + reddedilen izinler

        if ($this->search) {
            $query->whereHas('employee', function ($q) {
                $q->where('first_name', 'like', "%{$this->search}%")
                  ->orWhere('sur_name', 'like', "%{$this->search}%")
                  ->orWhere('identity_no', 'like', "%{$this->search}%");
            });
        }

        if ($this->filterLeaveType) {
            $query->where('leave_type_id', $this->filterLeaveType);
        }

        if ($this->filterDocument !== '') {
            $query->where('document_status', $this->filterDocument);
        }

        if ($this->filterHr !== '') {
            if ($this->filterHr === 'approved') {
                $query->whereNotNull('hr_approved_at');
            } else {
                $query->whereNull('hr_approved_at');
            }
        }

        if ($this->filterStatus !== '') {
            $query->where('status', $this->filterStatus);
        }

        $query->orderBy($this->sortField, $this->sortDirection);

        return view('livewire.hr-leave-management', [
            'leaves'     => $query->paginate(15),
            'leaveTypes' => LeaveType::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    #[Computed]
    public function stats()
    {
        $base = Leave::whereIn('status', ['approved', 'rejected']);

        return [
            'total'             => (clone $base)->count(),
            'document_pending'  => (clone $base)->where('status', 'approved')->where('document_status', 'pending')->count(),
            'document_received' => (clone $base)->where('status', 'approved')->where('document_status', 'received')->count(),
            'hr_approved'       => (clone $base)->whereNotNull('hr_approved_at')->count(),
            'rejected'          => Leave::where('status', 'rejected')->count(),
        ];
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

    // ── Onay Modalı ──

    public function confirmAction($action, $leaveId)
    {
        $leave = Leave::with('employee')->find($leaveId);
        if (!$leave) return;

        $this->confirmActionType  = $action;
        $this->confirmLeaveId     = $leaveId;
        $this->confirmLeaveName   = trim(($leave->employee->first_name ?? '') . ' ' . ($leave->employee->sur_name ?? ''));
        $this->cancellationReason = '';
        $this->resetValidation();
        $this->confirmModalOpen = true;
    }

    public function closeConfirmModal()
    {
        $this->confirmModalOpen   = false;
        $this->confirmActionType  = '';
        $this->confirmLeaveId     = null;
        $this->confirmLeaveName   = '';
        $this->cancellationReason = '';
        $this->resetValidation();
    }

    public function executeConfirm()
    {
        $leave = Leave::with('employee')->find($this->confirmLeaveId);
        if (!$leave) {
            $this->closeConfirmModal();
            return;
        }

        $userId = Auth::id() ?? (Employee::first()?->id);

        switch ($this->confirmActionType) {

            // ── Belge geldi olarak işaretle ──
            case 'receive':
                $leave->document_status      = 'received';
                $leave->document_received_at = now();
                $leave->save();
                session()->flash('message', $this->confirmLeaveName . ' için ıslak imzalı belge alındı olarak işaretlendi.');
                break;

            // ── Belge teslim alındı işaretini geri al ──
            case 'undo_receive':
                if ($leave->hr_approved_at) {
                    session()->flash('message', 'Hata: İK onayı verilmiş. Önce İK onayını geri almalısınız.');
                    $this->closeConfirmModal();
                    return;
                }
                $leave->document_status      = 'pending';
                $leave->document_received_at = null;
                $leave->save();
                session()->flash('message', $this->confirmLeaveName . ' için belge teslim alındı işareti geri alındı. Belge tekrar bekliyor durumunda.');
                break;

            // ── İK onayı ver (izni kilitle) ──
            case 'approve':
                // Reddedilen izinlerde belge aranmaz; onaylı izinlerde belge zorunlu
                if ($leave->status !== 'rejected' && $leave->document_status !== 'received') {
                    session()->flash('message', 'Hata: Belge teslim alınmadan İK onayı verilemez.');
                    $this->closeConfirmModal();
                    return;
                }
                $leave->hr_approved_at = now();
                $leave->hr_approved_by = $userId;
                $leave->save();
                session()->flash('message', $this->confirmLeaveName . ' izni İK tarafından onaylandı ve kilitlendi.');
                break;

            // ── Hatırlatma maili gönder ──
            case 'remind':
                if (!$leave->employee?->email) {
                    session()->flash('message', 'Hata: Çalışanın e-posta adresi yok, hatırlatma gönderilemedi.');
                    $this->closeConfirmModal();
                    return;
                }
                Mail::to($leave->employee->email)->send(new LeaveDocumentReminder($leave));
                $leave->reminder_sent_at = now();
                $leave->reminder_count   = ($leave->reminder_count ?? 0) + 1;
                $leave->save();
                session()->flash('message', $this->confirmLeaveName . ' için hatırlatma maili gönderildi.');
                break;

            // ── İK onayını geri al / kilidi aç ──
            case 'undo_approve':
                $leave->hr_approved_at = null;
                $leave->hr_approved_by = null;
                $leave->save();
                session()->flash('message', $this->confirmLeaveName . ' için kilit açıldı. İzin tekrar İK onayı bekliyor durumunda.');
                break;

            // ── Yönetici onayını / ret kararını iptal et → başlangıç durumuna dön ──
            case 'cancel':
                $leave->status                 = 'pending';
                $leave->approved_by            = null;
                $leave->approved_at            = null;
                $leave->rejection_reason       = null;
                $leave->document_status        = 'pending';
                $leave->document_received_at   = null;
                $leave->hr_approved_at         = null;
                $leave->hr_approved_by         = null;
                $leave->reminder_sent_at       = null;
                $leave->reminder_count         = 0;
                $leave->approval_cancelled_at  = now();
                $leave->approval_cancelled_by  = $userId;
                $leave->cancellation_reason    = $this->cancellationReason ?: null;
                $leave->save();

                session()->flash('message', $this->confirmLeaveName . ' izni ilk haline getirildi. İzin, çalışanın ilk talebine (beklemede) döndürüldü.');
                break;
        }

        $this->closeConfirmModal();
    }

    // ── Toplu seçim ──

    public function updatedSelectAll($value)
    {
        if ($value) {
            $this->selected = Leave::where('status', 'approved')
                ->where('document_status', 'pending')
                ->pluck('leave_id')
                ->map(fn($id) => (string) $id)
                ->toArray();
        } else {
            $this->selected = [];
        }
    }

    // ── Toplu hatırlatma ──

    public function sendBulkReminders()
    {
        if (empty($this->selected)) {
            session()->flash('message', 'Hatırlatma göndermek için en az bir kayıt seçin.');
            return;
        }

        $sent = 0;
        $skipped = 0;

        $leaves = Leave::with('employee')
            ->whereIn('leave_id', $this->selected)
            ->where('status', 'approved')
            ->where('document_status', 'pending')
            ->get();

        foreach ($leaves as $leave) {
            if (!$leave->employee?->email) {
                $skipped++;
                continue;
            }

            Mail::to($leave->employee->email)->send(new LeaveDocumentReminder($leave));
            $leave->reminder_sent_at = now();
            $leave->reminder_count   = ($leave->reminder_count ?? 0) + 1;
            $leave->save();
            $sent++;
        }

        $this->selected = [];
        $this->selectAll = false;

        session()->flash('message', "Toplu hatırlatma: {$sent} mail gönderildi, {$skipped} kayıt e-posta adresi olmadığı için atlandı.");
    }

    public function updatingSearch()           { $this->resetPage(); }
    public function updatingFilterLeaveType()  { $this->resetPage(); }
    public function updatingFilterDocument()   { $this->resetPage(); }
    public function updatingFilterHr()         { $this->resetPage(); }
    public function updatingFilterStatus()     { $this->resetPage(); }
}
