<?php

namespace App\Livewire;

use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeavePlanPeriod;
use App\Models\LeavePlanRequest;
use App\Mail\LeavePlanPeriodOpened;
use Livewire\Component;
use Livewire\Attributes\Computed;
use Illuminate\Support\Facades\Mail;
use App\Livewire\LeaveHub;

class LeavePlanPeriodManagement extends Component
{
    // --- Modal ---
    public $modalOpen = false;
    public $deleteModalOpen = false;
    public $editMode = false;
    public $period_id;

    // --- Form ---
    public $year = '';
    public $title = '';
    public $opens_at = '';
    public $closes_at = '';
    public $status = 'draft';
    public $description = '';

    // --- Delete ---
    public $deleteId = null;

    protected function rules(): array
    {
        return [
            'year'        => 'required|integer|min:2020|max:2100',
            'title'       => 'required|string|max:150',
            'opens_at'    => 'required|date',
            'closes_at'   => 'required|date|after_or_equal:opens_at',
            'status'      => 'required|in:draft,open,closed',
            'description' => 'nullable|string|max:1000',
        ];
    }

    protected $messages = [
        'year.required'            => 'Yıl zorunludur.',
        'year.integer'             => 'Yıl sayısal olmalıdır.',
        'title.required'           => 'Dönem adı zorunludur.',
        'opens_at.required'        => 'Başlangıç tarihi zorunludur.',
        'closes_at.required'       => 'Bitiş tarihi zorunludur.',
        'closes_at.after_or_equal' => 'Bitiş tarihi başlangıçtan önce olamaz.',
    ];

    public function mount()
    {
        // varsayılan yok
    }

    // ══════════════════════════════════════
    // COMPUTED
    // ══════════════════════════════════════

    #[Computed]
    public function periods()
    {
        return LeavePlanPeriod::orderByDesc('year')->get();
    }

    /**
     * Bakiyesi eşiği aşan çalışanlar — plan yapması gerekenler
     */
    #[Computed]
    public function mustPlanEmployees()
    {
        $threshold = 1;   // gün — parametrik yapılabilir

        return LeaveBalance::with('employee')
            ->where('year', now()->year)
            ->where('remaining_balance', '>=', $threshold)
            ->get()
            ->pluck('employee')
            ->filter()
            ->unique('id')
            ->values();
    }

    /**
     * Her dönem için talep sayıları
     */
    #[Computed]
    public function periodStats()
    {
        $stats = [];

        foreach ($this->periods as $period) {
            $stats[$period->id] = [
                'total'     => LeavePlanRequest::where('period_id', $period->id)->count(),
                'pending'   => LeavePlanRequest::where('period_id', $period->id)->where('status', 'pending')->count(),
                'approved'  => LeavePlanRequest::where('period_id', $period->id)->where('status', 'approved')->count(),
                'rejected'  => LeavePlanRequest::where('period_id', $period->id)->where('status', 'rejected')->count(),
                'employees' => LeavePlanRequest::where('period_id', $period->id)->distinct('employee_id')->count('employee_id'),
            ];
        }

        return $stats;
    }

    // ══════════════════════════════════════
    // CRUD
    // ══════════════════════════════════════

    public function openModal($id = null)
    {
        $this->resetForm();

        if ($id) {
            $period = LeavePlanPeriod::find($id);
            if (!$period) return;

            $this->period_id   = $period->id;
            $this->year        = $period->year;
            $this->title       = $period->title;
            $this->opens_at    = $period->opens_at?->format('Y-m-d');
            $this->closes_at   = $period->closes_at?->format('Y-m-d');
            $this->status      = $period->status;
            $this->description = $period->description;

            $this->editMode = true;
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
        $this->reset([
            'period_id', 'year', 'title', 'opens_at', 'closes_at',
            'status', 'description',
        ]);

        $this->year      = now()->addYear()->year;
        $this->title     = now()->addYear()->year . ' Yılı İzin Planı';
        $this->opens_at  = now()->format('Y-m-d');
        $this->closes_at = now()->addDays(30)->format('Y-m-d');
        $this->status    = 'draft';
        $this->editMode  = false;
    }

    public function save()
    {
        $rules = $this->rules();

        if ($this->editMode) {
            $rules['year'] = 'required|integer|min:2020|max:2100|unique:leave_plan_periods,year,' . $this->period_id . ',id';
        } else {
            $rules['year'] = 'required|integer|min:2020|max:2100|unique:leave_plan_periods,year';
        }

        $validated = $this->validate($rules);

        $data = [
            'year'        => $validated['year'],
            'title'       => $validated['title'],
            'opens_at'    => $validated['opens_at'],
            'closes_at'   => $validated['closes_at'],
            'status'      => $validated['status'],
            'description' => $validated['description'] ?: null,
        ];

        if ($this->editMode) {
            LeavePlanPeriod::find($this->period_id)->update($data);
            session()->flash('message', 'Plan dönemi güncellendi.');
        } else {
            $data['created_by'] = auth()->id();
            LeavePlanPeriod::create($data);
            session()->flash('message', 'Plan dönemi oluşturuldu.');
        }

        $this->dispatch('plan-period-changed');
        $this->closeModal();
    }

    // ══════════════════════════════════════
    // DÖNEM AÇ / KAPAT
    // ══════════════════════════════════════

    public function openPeriod($id)
    {
        $period = LeavePlanPeriod::find($id);
        if (!$period) return;

        $period->update(['status' => 'open']);
        $period->save();

        $this->dispatch('plan-period-changed');   // ← ekle
        session()->flash('message', 'Plan dönemi açıldı.');

        // Tüm aktif çalışanlara mail
        $employees = Employee::where('is_active', 'active')
            ->whereNotNull('email')
            ->get();

        foreach ($employees as $emp) {
            Mail::to($emp->email)->queue(new LeavePlanPeriodOpened($period));
        }

        session()->flash('message', 'Dönem açıldı ve ' . $employees->count() . ' çalışana bildirim gönderildi.');
    }

    public function closePeriod($id): void
    {
        $period = LeavePlanPeriod::find($id);
        if (!$period) return;

        $period->status = 'closed';
        $period->save();

        // ══ EVENT ══
        $this->dispatch('plan-period-changed')->to(LeaveHub::class);

        session()->flash('message', 'Plan dönemi kapatıldı.');
    }


    public function reopenPeriod($id)
    {
        $period = LeavePlanPeriod::find($id);
        if (!$period) return;

        $period->update(['status' => 'open']);

        $this->dispatch('plan-period-changed')->to(LeaveHub::class);   // ← ekle

        session()->flash('message', 'Dönem yeniden açıldı.');
    }

    // ══════════════════════════════════════
    // SİLME
    // ══════════════════════════════════════

    public function confirmDelete($id)
    {
        $period = LeavePlanPeriod::find($id);
        if (!$period) return;

        if ($period->requests()->exists()) {
            session()->flash('error', 'Bu döneme ait plan talepleri var, silinemez. Önce talepleri silin.');
            return;
        }

        $this->deleteId = $id;
        $this->deleteModalOpen = true;
    }

    public function cancelDelete()
    {
        $this->deleteModalOpen = false;
        $this->deleteId = null;
    }

    public function deletePeriod()
    {
        LeavePlanPeriod::find($this->deleteId)?->delete();

        $this->deleteModalOpen = false;
        $this->deleteId = null;

        $this->dispatch('plan-period-changed')->to(LeaveHub::class);   // ← ekle

        session()->flash('message', 'Plan dönemi silindi.');
    }

    public function render()
    {
        return view('livewire.leave-plan-period-management');
    }
}
