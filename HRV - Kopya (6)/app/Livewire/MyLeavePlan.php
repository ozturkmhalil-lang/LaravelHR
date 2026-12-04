<?php

namespace App\Livewire;

use App\Models\Employee;
use App\Models\LeavePlanPeriod;
use App\Models\LeavePlanRequest;
use App\Models\LeaveType;
use Livewire\Component;
use Livewire\Attributes\Computed;
use Carbon\Carbon;

class MyLeavePlan extends Component
{
    public $periodId;
    public $leave_type_id = '';
    public $start_date;
    public $end_date;
    public $priority = 1;
    public $note = '';

    public $modalOpen = false;
    public $editId = null;

    protected function rules(): array
    {
        return [
            'leave_type_id' => 'required|exists:leave_types,leave_type_id',
            'start_date'    => 'required|date',
            'end_date'      => 'required|date|after_or_equal:start_date',
            'priority'      => 'required|integer|in:1,2,3',
            'note'          => 'nullable|string|max:500',
        ];
    }

    public function mount()
    {
        $period = LeavePlanPeriod::active()->first();

        if (!$period) {
            return;
        }

        $this->periodId = $period->id;
    }

    #[Computed]
    public function period()
    {
        return $this->periodId ? LeavePlanPeriod::find($this->periodId) : null;
    }

    #[Computed]
    public function employee()
    {
        // Kullanıcı girişi gelince: auth()->user()->employee
        return Employee::first();
    }

    #[Computed]
    public function leaveTypes()
    {
        return LeaveType::where('is_active', true)->orderBy('name')->get();
    }

    #[Computed]
    public function myPlans()
    {
        if (!$this->periodId || !$this->employee) {
            return collect();
        }

        return LeavePlanRequest::with('leaveType')
            ->where('period_id', $this->periodId)
            ->where('employee_id', $this->employee->id)
            ->orderBy('priority')
            ->get();
    }

    #[Computed]
    public function totalPlanned()
    {
        return $this->myPlans->where('status', '!=', 'rejected')->sum('duration');
    }

    #[Computed]
    public function remainingBalance()
    {
        if (!$this->employee) return 0;

        return \App\Models\LeaveBalance::where('employee_id', $this->employee->id)
            ->where('year', $this->period?->year ?? now()->year)
            ->sum('remaining_balance');
    }

    public function openModal($id = null)
    {
        $this->resetForm();

        if ($id) {
            $plan = LeavePlanRequest::where('employee_id', $this->employee->id)->find($id);
            if (!$plan || $plan->status !== 'pending') return;

            $this->editId        = $plan->id;
            $this->leave_type_id = $plan->leave_type_id;
            $this->start_date    = $plan->start_date->format('Y-m-d');
            $this->end_date      = $plan->end_date->format('Y-m-d');
            $this->priority      = $plan->priority;
            $this->note          = $plan->note;
        }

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
        $this->reset(['editId', 'leave_type_id', 'start_date', 'end_date', 'note']);
        $this->priority = 1;
    }

    public function save()
    {
        if (!$this->period || !$this->period->isOpen()) {
            session()->flash('error', 'Plan dönemi kapalı.');
            return;
        }

        $this->validate();

        $duration = $this->calculateDuration($this->start_date, $this->end_date);

        if ($duration <= 0) {
            $this->addError('start_date', 'Geçerli bir tarih aralığı seçin.');
            return;
        }

        // Aynı öncelikte başka plan var mı?
        $exists = LeavePlanRequest::where('period_id', $this->periodId)
            ->where('employee_id', $this->employee->id)
            ->where('priority', $this->priority)
            ->when($this->editId, fn($q) => $q->where('id', '!=', $this->editId))
            ->exists();

        if ($exists) {
            $this->addError('priority', 'Bu öncelik sırası zaten kullanılıyor.');
            return;
        }

        $data = [
            'period_id'     => $this->periodId,
            'employee_id'   => $this->employee->id,
            'leave_type_id' => $this->leave_type_id,
            'start_date'    => $this->start_date,
            'end_date'      => $this->end_date,
            'duration'      => $duration,
            'priority'      => $this->priority,
            'note'          => $this->note,
            'status'        => 'pending',
        ];

        if ($this->editId) {
            LeavePlanRequest::find($this->editId)->update($data);
            session()->flash('message', 'Plan güncellendi.');
        } else {
            LeavePlanRequest::create($data);
            session()->flash('message', 'Plan eklendi.');
        }

        $this->closeModal();
    }

    public function deletePlan($id)
    {
        $plan = LeavePlanRequest::where('employee_id', $this->employee->id)
            ->where('status', 'pending')
            ->find($id);

        if ($plan) {
            $plan->delete();
            session()->flash('message', 'Plan silindi.');
        }
    }

    private function calculateDuration($start, $end): float
    {
        $start = Carbon::parse($start);
        $end   = Carbon::parse($end);
        $days  = 0;

        while ($start <= $end) {
            if (!$start->isWeekend()) {
                $days++;
            }
            $start->addDay();
        }

        return $days;
    }

    public function render()
    {
        return view('livewire.my-leave-plan');
    }
}
