<?php

namespace App\Livewire;

use App\Models\ChecklistItem;
use App\Models\ChecklistList;
use App\Models\ChecklistReminder;
use App\Models\Employee;
use App\Models\EmployeeChecklistItem;
use App\Mail\ChecklistReminderMail;
use Livewire\Component;
use Livewire\Attributes\Computed;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

class EmployeeChecklistManagement extends Component
{
    /** Hatırlatma spam koruması */
    public const REMINDER_COOLDOWN_HOURS = 24;
    public const REMINDER_MAX_PER_WEEK   = 3;

    public $type = '';

    public $employeeId = '';
    public $employeeSearch = '';

    public $checklist = [];

    public $reminderModalOpen = false;

    public function mount()
    {
        $type = request()->query('type', '');

        // Geçerli liste kodları
        $validCodes = $this->lists->pluck('code')->toArray();

        if ($type && in_array($type, $validCodes)) {
            $this->type = $type;
        } else {
            $this->type = $this->lists->first()?->code ?? '';
        }

        $this->employeeId = request()->query('employee', '');

        if ($this->employeeId) {
            $this->loadChecklist();
        }
    }

    public function switchType($type)
    {
        if (!$this->lists->pluck('code')->contains($type)) return;

        $this->type = $type;
        $this->loadChecklist();
    }

    /**
     * Aktif kontrol listeleri (sekmeler için)
     */
    #[Computed]
    public function lists()
    {
        return ChecklistList::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function searchResults()
    {
        $term = trim($this->employeeSearch);

        if (mb_strlen($term) < 2) {
            return collect();
        }

        $term = preg_replace('/\s+/', ' ', $term);

        return Employee::query()
            ->select('id', 'first_name', 'sur_name', 'employee_id', 'main_department_id')
            ->where('is_active', 'active')
            ->where(function ($q) use ($term) {
                $q->whereRaw("CONCAT(first_name, ' ', sur_name) LIKE ?", ["%{$term}%"])
                  ->orWhereRaw("CONCAT(sur_name, ' ', first_name) LIKE ?", ["%{$term}%"])
                  ->orWhere('employee_id', 'like', "%{$term}%");
            })
            ->orderBy('first_name')
            ->orderBy('sur_name')
            ->limit(20)
            ->get();
    }

    public function selectEmployee($id)
    {
        $this->employeeId     = $id;
        $this->employeeSearch = '';
        $this->loadChecklist();
    }

    public function clearEmployee()
    {
        $this->employeeId     = '';
        $this->employeeSearch = '';
        $this->checklist      = [];
    }

    #[Computed]
    public function selectedEmployee()
    {
        return $this->employeeId ? Employee::find($this->employeeId) : null;
    }

    #[Computed]
    public function items()
    {
        return ChecklistItem::where('is_active', true)
            ->where('type', $this->type)
            ->orderBy('sort_order')
            ->orderBy('checklist_item_id')
            ->get();
    }

    #[Computed]
    public function title()
    {
        return $this->lists->firstWhere('code', $this->type)?->name ?? 'Kontrol Listesi';
    }

    #[Computed]
    public function progress()
    {
        $total = $this->items->count();
        $done  = collect($this->checklist)->where('is_received', true)->count();

        return [
            'total'   => $total,
            'done'    => $done,
            'missing' => $total - $done,
            'percent' => $total > 0 ? round(($done / $total) * 100) : 0,
        ];
    }

    public function loadChecklist()
    {
        $this->checklist = [];

        if (!$this->employeeId) {
            return;
        }

        $existing = EmployeeChecklistItem::where('employee_id', $this->employeeId)
            ->get()
            ->keyBy('checklist_item_id');

        foreach ($this->items as $item) {
            $row = $existing->get($item->checklist_item_id);

            $this->checklist[$item->checklist_item_id] = [
                'is_received'   => $row ? (bool) $row->is_received : false,
                'received_date' => $row?->received_date?->toDateString(),
                'note'          => $row->note ?? '',
            ];
        }
    }

    public function toggleReceived($itemId)
    {
        if (!isset($this->checklist[$itemId])) return;

        $current = (bool) ($this->checklist[$itemId]['is_received'] ?? false);
        $this->checklist[$itemId]['is_received'] = !$current;

        if (!$current && empty($this->checklist[$itemId]['received_date'])) {
            $this->checklist[$itemId]['received_date'] = now()->format('Y-m-d');
        }

        if ($current) {
            $this->checklist[$itemId]['received_date'] = null;
        }
    }

    public function reorder($ids)
    {
        if (!is_array($ids) || empty($ids)) return;

        foreach (array_values($ids) as $index => $id) {
            ChecklistItem::where('checklist_item_id', (int) $id)
                ->where('type', $this->type)
                ->update(['sort_order' => $index + 1]);
        }
    }

    // ── Hatırlatma ──

    #[Computed]
    public function missingItems()
    {
        $missingIds = collect($this->checklist)
            ->filter(fn($row) => !($row['is_received'] ?? false))
            ->keys();

        return $this->items->whereIn('checklist_item_id', $missingIds)->values();
    }

    #[Computed]
    public function reminderStatus()
    {
        $last = ChecklistReminder::where('employee_id', $this->employeeId)
            ->where('type', $this->type)
            ->latest('sent_at')
            ->first();

        $weekCount = ChecklistReminder::where('employee_id', $this->employeeId)
            ->where('type', $this->type)
            ->where('sent_at', '>=', now()->subDays(7))
            ->count();

        $canSend = true;
        $reason  = null;

        if ($this->missingItems->isEmpty()) {
            $canSend = false;
            $reason  = 'Eksik kalem yok — hatırlatma gönderilemez.';
        } elseif (!$this->selectedEmployee?->email) {
            $canSend = false;
            $reason  = 'Çalışanın e-posta adresi tanımlı değil.';
        } elseif ($last && $last->sent_at->gt(now()->subHours(self::REMINDER_COOLDOWN_HOURS))) {
            $canSend = false;
            $reason  = 'Son hatırlatma ' . $last->sent_at->diffForHumans()
                     . ' gönderildi. ' . $last->sent_at->copy()->addHours(self::REMINDER_COOLDOWN_HOURS)->diffForHumans()
                     . ' tekrar gönderilebilir.';
        } elseif ($weekCount >= self::REMINDER_MAX_PER_WEEK) {
            $canSend = false;
            $reason  = 'Haftalık hatırlatma limiti (' . self::REMINDER_MAX_PER_WEEK . ') doldu.';
        }

        return [
            'canSend'   => $canSend,
            'reason'    => $reason,
            'last'      => $last,
            'weekCount' => $weekCount,
        ];
    }

    public function openReminderModal()
    {
        $this->reminderModalOpen = true;
    }

    public function closeReminderModal()
    {
        $this->reminderModalOpen = false;
    }

    public function sendReminder()
    {
        $status = $this->reminderStatus;

        if (!$status['canSend']) {
            session()->flash('message', 'Hatırlatma gönderilemedi: ' . $status['reason']);
            $this->reminderModalOpen = false;
            return;
        }

        Mail::to($this->selectedEmployee->email)->send(
            new ChecklistReminderMail($this->selectedEmployee, $this->title, $this->missingItems)
        );

        ChecklistReminder::create([
            'employee_id'   => $this->employeeId,
            'type'          => $this->type,
            'missing_count' => $this->missingItems->count(),
            'sent_by'       => Auth::id(),
            'sent_at'       => now(),
        ]);

        $this->reminderModalOpen = false;
        session()->flash('message', 'Hatırlatma maili gönderildi (' . $this->missingItems->count() . ' eksik kalem).');
    }

    public function save()
    {
        if (!$this->employeeId) {
            session()->flash('message', 'Lütfen bir çalışan seçin.');
            return;
        }

        $userId = Auth::id() ?? (Employee::first()?->id);

        foreach ($this->checklist as $itemId => $data) {
            $isReceived = (bool) ($data['is_received'] ?? false);
            $date       = $data['received_date'] ?? null;
            $note       = $data['note'] ?? null;

            if (!$isReceived && !$date && !$note) {
                EmployeeChecklistItem::where('employee_id', $this->employeeId)
                    ->where('checklist_item_id', $itemId)
                    ->delete();
                continue;
            }

            EmployeeChecklistItem::updateOrCreate(
                [
                    'employee_id'       => $this->employeeId,
                    'checklist_item_id' => $itemId,
                ],
                [
                    'is_received'   => $isReceived,
                    'received_date' => $date ?: null,
                    'note'          => $note ?: null,
                    'checked_by'    => $userId,
                    'checked_at'    => now(),
                ]
            );
        }

        session()->flash('message', 'Kaydedildi.');
    }

    public function render()
    {
        return view('livewire.employee-checklist-management');
    }
}
