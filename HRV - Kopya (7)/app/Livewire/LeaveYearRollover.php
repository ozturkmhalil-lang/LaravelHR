<?php

namespace App\Livewire;

use App\Models\LeaveBalance;
use App\Models\LeaveType;
use Livewire\Component;
use Livewire\Attributes\Computed;
use Illuminate\Support\Facades\DB;
use App\Models\Leave;
use App\Models\LeaveRolloverLog;

class LeaveYearRollover extends Component
{
    public $fromYear;
    public $toYear;
    public $leaveTypeId = '';
    public $confirmChecked = false;
    public $confirmPassword = '';
    public $preview = [];
    public $previewed = false;
    public $confirmModalOpen = false;

    public function confirmRollover(): void
    {
        if (!$this->previewed || empty($this->preview)) {
            session()->flash('error', 'Önce önizleme yapmalısınız.');
            return;
        }
        $this->confirmChecked  = false;
        $this->confirmPassword = '';
        $this->confirmModalOpen = true;
    }

    public function cancelRollover(): void
    {
        $this->confirmModalOpen = false;
        $this->confirmChecked   = false;
        $this->confirmPassword  = '';
        $this->resetValidation('confirmPassword');
    }

    public function mount(): void
    {
        $this->fromYear = date('Y') - 1;
        $this->toYear   = date('Y');
    }

    #[Computed]
    public function leaveTypes()
    {
        return LeaveType::where('is_active', true)
            ->where('used_in_annual_leave', 1)
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function pendingLeaves()
    {
        return Leave::with(['employee', 'leaveType'])
            ->whereYear('start_date', $this->fromYear)
            ->where('status', 'pending')
            ->orderBy('start_date')
            ->get();
    }

    public function updatedFromYear(): void    { $this->resetPreview(); }
    public function updatedToYear(): void      { $this->resetPreview(); }
    public function updatedLeaveTypeId(): void { $this->resetPreview(); }

    public function resetPreview(): void
    {
        $this->preview = [];
        $this->previewed = false;
    }

    public function previewRollover(): void
    {

        $this->validate([
        'fromYear' => 'required|integer|min:2020|max:2100',
        'toYear'   => 'required|integer|min:2021|max:2101|gt:fromYear',
        ], [
            'fromYear.required' => 'Kaynak yıl zorunludur.',
            'toYear.required'   => 'Hedef yıl zorunludur.',
            'toYear.gt'         => 'Hedef yıl, kaynak yıldan büyük olmalıdır.',
        ]);

        if ((int) $this->toYear > (int) date('Y')) {
            $this->addError('toYear', 'Gelecek yıla devir yapılamaz. Hedef yıl en fazla ' . date('Y') . ' olabilir.');
            return;
        }

        // Kaynak yıl bitmiş olmalı
        if ((int) $this->fromYear >= (int) date('Y')) {
            $this->addError('fromYear', 'Kaynak yıl henüz bitmedi. Devir, yıl kapandıktan sonra yapılmalıdır.');
            return;
        }

        $pendingCount = Leave::whereYear('start_date', $this->fromYear)
        ->where('status', 'pending')
        ->count();

        if ($pendingCount > 0) {
            $this->addError('fromYear',
                $this->fromYear . ' yılında ' . $pendingCount . ' adet bekleyen izin talebi var. '
                . 'Devirden önce bunları onaylayın veya reddedin.');
            return;
        }

        $rows = LeaveBalance::with(['employee', 'leaveType'])
            ->where('year', $this->fromYear)
            ->when($this->leaveTypeId, fn($q) => $q->where('leave_type_id', $this->leaveTypeId))
            ->get()
            ->map(function ($b) {
                $existing = LeaveBalance::where('employee_id', $b->employee_id)
                    ->where('leave_type_id', $b->leave_type_id)
                    ->where('year', $this->toYear)
                    ->first();

                if ($existing) {
                    $status = $existing->carry_over_applied ? 'applied' : 'update';
                } else {
                    $status = 'create';
                }

                return [
                    'balance_id'    => $b->balance_id,
                    'employee_id'   => $b->employee_id,
                    'leave_type_id' => $b->leave_type_id,
                    'employee'      => trim(($b->employee->first_name ?? '') . ' ' . ($b->employee->sur_name ?? '')),
                    'employee_no'   => $b->employee->employee_id ?? '',
                    'leave_type'    => $b->leaveType->name ?? '',
                    'remaining'     => (float) $b->remaining_balance,
                    'carry'         => (float) $b->remaining_balance,
                    'status'        => $status,
                ];
            })
            ->toArray();

        $this->preview = $rows;
        $this->previewed = true;
    }

    public function applyRollover(): void
    {

        $this->confirmModalOpen = false;
        $this->confirmChecked = false;

        // ══ ŞİFRE DOĞRULAMA ══
        $this->validate([
            'confirmPassword' => 'required|string',
        ], [
            'confirmPassword.required' => 'Devam etmek için şifrenizi girin.',
        ]);

        $user = auth()->user();

        if (!$user || !$user->password || !\Hash::check($this->confirmPassword, $user->password)) {
            $this->addError('confirmPassword', 'Şifre hatalı.');
            return;
        }

        // Şifreyi temizle (hafızada kalmasın)
        $this->confirmPassword = '';

        $this->confirmModalOpen = false;
        $this->confirmChecked = false;

        if (!$this->previewed || empty($this->preview)) {
            session()->flash('error', 'Önce önizleme yapmalısınız.');
            return;
        }


            if (!$this->previewed || empty($this->preview)) {
                session()->flash('error', 'Önce önizleme yapmalısınız.');
                return;
            }

        if (!$this->previewed || empty($this->preview)) {
            session()->flash('error', 'Önce önizleme yapmalısınız.');
            return;
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use (&$created, &$updated, &$skipped) {
            foreach ($this->preview as $row) {
                if ($row['status'] === 'applied') {
                    $skipped++;
                    continue;
                }

                $existing = LeaveBalance::where('employee_id', $row['employee_id'])
                    ->where('leave_type_id', $row['leave_type_id'])
                    ->where('year', $this->toYear)
                    ->first();

                if ($existing) {
                    // UPSERT: otomatik oluşmuş satıra devri tamamla
                    $existing->carried_over_days  = $row['carry'];
                    $existing->carry_over_applied = true;
                    $existing->save();
                    $updated++;
                    continue;
                }

                $old = LeaveBalance::find($row['balance_id']);

                LeaveBalance::create([
                    'employee_id'        => $row['employee_id'],
                    'leave_type_id'      => $row['leave_type_id'],
                    'year'               => $this->toYear,
                    'carried_over_days'  => $row['carry'],
                    'entitlement_days'   => 0,
                    'used_balance'       => 0,
                    'allow_advance'      => $old->allow_advance ?? false,
                    'max_advance_days'   => $old->max_advance_days ?? 0,
                    'carry_over_applied' => true,
                ]);

                $created++;
            }
        });

        LeaveRolloverLog::create([
            'from_year'     => $this->fromYear,
            'to_year'       => $this->toYear,
            'user_id'       => auth()->id(),
            'created_count' => $created,
            'updated_count' => $updated,
            'skipped_count' => $skipped,
            'details'       => $this->preview,
        ]);

        $this->resetPreview();

        session()->flash('message', "Devir tamamlandı: {$created} oluşturuldu, {$updated} güncellendi, {$skipped} atlandı.");
    }

    public function render()
    {
        return view('livewire.leave-year-rollover');
    }
}
