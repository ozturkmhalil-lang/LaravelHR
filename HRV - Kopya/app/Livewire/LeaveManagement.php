<?php

namespace App\Livewire;

use App\Models\Leave;
use App\Models\LeaveType;
use App\Models\LeaveBalance;
use App\Models\Employee;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;
use Carbon\Carbon;

class LeaveManagement extends Component
{
    use WithPagination;

    // --- Sort Properties ---
    public $sortField = 'created_at';
    public $sortDirection = 'desc';

    // --- Filter Properties ---
    public $search = '';
    public $filterLeaveType = '';
    public $filterStatus = '';
    public $filterApprovedBy = '';
    public $filterDateRange = '';

    // --- Modal Properties ---
    public $modalOpen = false;
    public $deleteModalOpen = false;
    public $editMode = false;
    public $leave_id;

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

    protected function rules(): array
    {
        return [
            'employee_id' => 'required|exists:employees,id',
            'leave_type_id' => 'required|exists:leave_types,leave_type_id',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i|after:start_time',
            'duration' => 'nullable|numeric|min:0',
            'location' => 'nullable|string|max:255',
            'reason' => 'nullable|string|max:1000',
            'status' => 'required|in:pending,approved,rejected',
        ];
    }

    protected $messages = [
        'employee_id.required' => 'Çalışan seçimi zorunludur.',
        'leave_type_id.required' => 'İzin türü seçimi zorunludur.',
        'start_date.required' => 'Başlangıç tarihi zorunludur.',
        'end_date.after_or_equal' => 'Bitiş tarihi başlangıç tarihinden önce olamaz.',
        'end_time.after' => 'Bitiş saati başlangıç saatinden sonra olmalıdır.',
    ];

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

        $leaves = $query->paginate(10);

        $leaves = $query->paginate(10);

        return view('livewire.leave-management', [
            'leaves' => $leaves,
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
                'name' => $type->name,
                'code' => $type->code,
                'color' => $type->color ?? 'primary',
                'icon' => $type->icon ?? 'ti-calendar-event',
                'used' => $used,
                'remaining' => $balance ? $balance->remaining_balance : $type->default_balance ?? 0,
                'total' => $balance ? $balance->total_balance : $type->default_balance ?? 0,
            ];
        }

        return $stats;
    }

    #[Computed]
    public function totalStats()
    {
        $totalLeaves = Leave::count();
        $totalRemaining = LeaveBalance::where('year', Carbon::now()->year)->sum('remaining_balance');

        return [
            'total' => $totalLeaves,
            'remaining' => $totalRemaining,
        ];
    }

    public function openModal()
    {
        $this->resetForm();
        $this->editMode = false;
        $this->modalOpen = true;
    }

    public function editLeave($id)
    {
        $leave = Leave::find($id);
        if (!$leave) return;

        $this->leave_id = $leave->leave_id;
        $this->employee_id = $leave->employee_id;
        $this->company_id = $leave->company_id;
        $this->leave_type_id = $leave->leave_type_id;
        $this->start_date = $leave->start_date?->format('Y-m-d');
        $this->end_date = $leave->end_date?->format('Y-m-d');
        $this->start_time = $leave->start_time?->format('H:i');
        $this->end_time = $leave->end_time?->format('H:i');
        $this->duration = $leave->duration;
        $this->location = $leave->location;
        $this->reason = $leave->reason;
        $this->status = $leave->status;

        $this->editMode = true;
        $this->modalOpen = true;
    }

    public function save()
    {
        $this->validate();
        $this->calculateDuration();

        $data = [
            'employee_id' => $this->employee_id,
            'company_id' => $this->company_id ?: null,
            'leave_type_id' => $this->leave_type_id,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date ?: null,
            'start_time' => $this->start_time ?: null,
            'end_time' => $this->end_time ?: null,
            'duration' => $this->duration,
            'location' => $this->location,
            'reason' => $this->reason,
            'status' => $this->status,
        ];

        if ($this->status === 'approved') {
            $data['approved_by'] = auth()->id();
            $data['approved_at'] = now();
        }

        if ($this->editMode) {
            $leave = Leave::find($this->leave_id);
            if ($leave && $leave->status === 'approved') {
                $this->refundBalance($leave);
            }
            $leave->update($data);
            if ($this->status === 'approved') {
                $this->deductBalance($leave->fresh());
            }
        } else {
            $leave = Leave::create($data);
            if ($this->status === 'approved') {
                $this->deductBalance($leave);
            }
        }

        $this->modalOpen = false;
        $this->resetForm();
        session()->flash('message', $this->editMode ? 'İzin güncellendi.' : 'İzin eklendi.');
    }

    public function changeStatus($id, $status)
    {
        $leave = Leave::find($id);
        if (!$leave) return;

        if ($leave->status === 'approved') {
            $this->refundBalance($leave);
        }

        $leave->status = $status;

        if ($status === 'approved') {
            $leave->approved_by = auth()->id();
            $leave->approved_at = now();
            $this->deductBalance($leave);
        } else {
            $leave->approved_by = null;
            $leave->approved_at = null;
        }

        $leave->save();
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
    }

    public function calculateDuration()
    {
        $type = LeaveType::find($this->leave_type_id);
        if (!$type) return;

        if ($type->unit === 'hour') {
            if ($this->start_time && $this->end_time) {
                $start = Carbon::parse($this->start_time);
                $end = Carbon::parse($this->end_time);
                $this->duration = round($end->diffInMinutes($start) / 60, 2);
            }
        } else {
            if ($this->start_date && $this->end_date) {
                $start = Carbon::parse($this->start_date);
                $end = Carbon::parse($this->end_date);
                $days = 0;
                while ($start <= $end) {
                    if (!$start->isWeekend()) $days++;
                    $start->addDay();
                }
                $this->duration = $days;
            } elseif ($this->start_date) {
                $this->duration = 1;
            }
        }
    }

    public function updatedLeaveTypeId()
    {
        $type = LeaveType::find($this->leave_type_id);
        if ($type && $type->unit === 'hour') {
            $this->end_date = null;
        } else {
            $this->start_time = null;
            $this->end_time = null;
        }
        $this->calculateDuration();
    }

    public function updatedStartDate() { $this->calculateDuration(); }
    public function updatedEndDate() { $this->calculateDuration(); }
    public function updatedStartTime() { $this->calculateDuration(); }
    public function updatedEndTime() { $this->calculateDuration(); }

    private function deductBalance(Leave $leave): void
    {
        $type = LeaveType::find($leave->leave_type_id);
        $balance = LeaveBalance::firstOrCreate(
            [
                'employee_id' => $leave->employee_id,
                'leave_type_id' => $leave->leave_type_id,
                'year' => Carbon::parse($leave->start_date)->year,
            ],
            [
                'total_balance' => $type->default_balance ?? 0,
                'used_balance' => 0,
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
        $this->status = 'pending';
        $this->editMode = false;
    }

    public function closeModal()
    {
        $this->modalOpen = false;
        $this->resetForm();
    }

    public function updatingSearch() { $this->resetPage(); }
    public function updatingFilterLeaveType() { $this->resetPage(); }
    public function updatingFilterStatus() { $this->resetPage(); }
}
