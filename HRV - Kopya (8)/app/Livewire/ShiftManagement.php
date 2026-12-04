<?php

namespace App\Livewire;

use App\Models\Shift;
use Livewire\Component;

class ShiftManagement extends Component
{
    // --- Modal ---
    public $modalOpen = false;
    public $deleteModalOpen = false;
    public $editMode = false;
    public $shift_id;

    // --- Form: Temel ---
    public $name = '';
    public $code = '';
    public $description = '';
    public $is_active = true;

    // --- Form: Saatler ---
    public $start_time = '';
    public $end_time = '';

    // --- Form: Yemek molası ---
    public $lunch_start = '';
    public $lunch_end = '';
    public $lunch_minutes = 0;

    // --- Form: Ara mola ---
    public $break_start = '';
    public $break_end = '';
    public $break_minutes = 0;

    // --- Form: Gece / esnek ---
    public $is_night_shift = false;
    public $is_flexible = false;
    public $flex_tolerance_minutes = 0;

    // --- Form: Çalışma günleri ---
    public $mon = true;
    public $tue = true;
    public $wed = true;
    public $thu = true;
    public $fri = true;
    public $sat = false;
    public $sun = false;

    // --- Delete ---
    public $deleteId = null;

    protected function rules(): array
    {
        return [
            'name'                   => 'required|string|max:100',
            'code'                   => 'required|string|max:50|unique:shifts,code',
            'description'            => 'nullable|string|max:1000',

            'start_time'             => 'nullable|date_format:H:i',
            'end_time'               => 'nullable|date_format:H:i',

            'lunch_start'            => 'nullable|date_format:H:i',
            'lunch_end'              => 'nullable|date_format:H:i',
            'lunch_minutes'          => 'nullable|integer|min:0|max:480',

            'break_start'            => 'nullable|date_format:H:i',
            'break_end'              => 'nullable|date_format:H:i',
            'break_minutes'          => 'nullable|integer|min:0|max:480',

            'is_night_shift'         => 'boolean',
            'is_flexible'            => 'boolean',
            'flex_tolerance_minutes' => 'nullable|integer|min:0|max:240',

            'mon'                    => 'boolean',
            'tue'                    => 'boolean',
            'wed'                    => 'boolean',
            'thu'                    => 'boolean',
            'fri'                    => 'boolean',
            'sat'                    => 'boolean',
            'sun'                    => 'boolean',
            'is_active'              => 'boolean',
        ];
    }

    protected $messages = [
        'name.required'         => 'Vardiya adı zorunludur.',
        'code.required'         => 'Vardiya kodu zorunludur.',
        'code.unique'           => 'Bu kod zaten kullanımda.',
        'lunch_minutes.integer' => 'Yemek molası tam sayı olmalıdır.',
        'break_minutes.integer' => 'Ara mola tam sayı olmalıdır.',
    ];

    // ══════════════════════════════════════
    // MODAL
    // ══════════════════════════════════════

    public function openModal($id = null)
    {
        $this->resetForm();

        if ($id) {
            $shift = Shift::find($id);
            if (!$shift) return;

            $this->shift_id               = $shift->id;
            $this->name                   = $shift->name;
            $this->code                   = $shift->code;
            $this->description            = $shift->description;
            $this->is_active              = (bool) $shift->is_active;

            $this->start_time             = $shift->start_time ? substr($shift->start_time, 0, 5) : '';
            $this->end_time               = $shift->end_time ? substr($shift->end_time, 0, 5) : '';

            $this->lunch_start            = $shift->lunch_start ? substr($shift->lunch_start, 0, 5) : '';
            $this->lunch_end              = $shift->lunch_end ? substr($shift->lunch_end, 0, 5) : '';
            $this->lunch_minutes          = (int) $shift->lunch_minutes;

            $this->break_start            = $shift->break_start ? substr($shift->break_start, 0, 5) : '';
            $this->break_end              = $shift->break_end ? substr($shift->break_end, 0, 5) : '';
            $this->break_minutes          = (int) $shift->break_minutes;

            $this->is_night_shift         = (bool) $shift->is_night_shift;
            $this->is_flexible            = (bool) $shift->is_flexible;
            $this->flex_tolerance_minutes = (int) $shift->flex_tolerance_minutes;

            $this->mon = (bool) $shift->mon;
            $this->tue = (bool) $shift->tue;
            $this->wed = (bool) $shift->wed;
            $this->thu = (bool) $shift->thu;
            $this->fri = (bool) $shift->fri;
            $this->sat = (bool) $shift->sat;
            $this->sun = (bool) $shift->sun;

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
            'shift_id', 'name', 'code', 'description',
            'start_time', 'end_time',
            'lunch_start', 'lunch_end', 'lunch_minutes',
            'break_start', 'break_end', 'break_minutes',
            'is_night_shift', 'is_flexible', 'flex_tolerance_minutes',
            'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun',
            'is_active',
        ]);

        $this->mon = true;
        $this->tue = true;
        $this->wed = true;
        $this->thu = true;
        $this->fri = true;
        $this->sat = false;
        $this->sun = false;

        $this->lunch_minutes = 0;
        $this->break_minutes = 0;
        $this->is_active     = true;
        $this->editMode      = false;
    }

    // ══════════════════════════════════════
    // KAYDET
    // ══════════════════════════════════════

    public function save()
    {
        $rules = $this->rules();

        if ($this->editMode) {
            $rules['code'] = 'required|string|max:50|unique:shifts,code,' . $this->shift_id;
        }

        $validated = $this->validate($rules);

        // Molaların süresini otomatik hesapla
        $lunchMinutes = $this->calcMinutes($this->lunch_start, $this->lunch_end, $this->lunch_minutes);
        $breakMinutes = $this->calcMinutes($this->break_start, $this->break_end, $this->break_minutes);

        $data = [
            'name'                   => $validated['name'],
            'code'                   => $validated['code'],
            'description'            => $validated['description'] ?: null,

            'start_time'             => $this->start_time ?: null,
            'end_time'               => $this->end_time ?: null,

            'lunch_start'            => $this->lunch_start ?: null,
            'lunch_end'              => $this->lunch_end ?: null,
            'lunch_minutes'          => $lunchMinutes,

            'break_start'            => $this->break_start ?: null,
            'break_end'              => $this->break_end ?: null,
            'break_minutes'          => $breakMinutes,

            'is_night_shift'         => (bool) $this->is_night_shift,
            'is_flexible'            => (bool) $this->is_flexible,
            'flex_tolerance_minutes' => $this->is_flexible ? (int) $this->flex_tolerance_minutes : 0,

            'mon'                    => (bool) $this->mon,
            'tue'                    => (bool) $this->tue,
            'wed'                    => (bool) $this->wed,
            'thu'                    => (bool) $this->thu,
            'fri'                    => (bool) $this->fri,
            'sat'                    => (bool) $this->sat,
            'sun'                    => (bool) $this->sun,

            'is_active'              => (bool) $this->is_active,
        ];

        // Günlük / haftalık net saat hesapla
        $temp = new Shift($data);
        $data['daily_hours']  = $temp->netHours();
        $data['weekly_hours'] = $temp->weeklyNetHours();

        if ($this->editMode) {
            Shift::find($this->shift_id)->update($data);
            session()->flash('message', 'Vardiya güncellendi.');
        } else {
            Shift::create($data);
            session()->flash('message', 'Vardiya eklendi.');
        }

        $this->closeModal();
    }

    /**
     * Mola süresi — saat aralığı varsa hesapla, yoksa elle girilen değer
     */
    private function calcMinutes(?string $start, ?string $end, $manual): int
    {
        if ($start && $end) {
            $s = \Carbon\Carbon::parse($start);
            $e = \Carbon\Carbon::parse($end);

            if ($e->lt($s)) {
                $e->addDay();
            }

            return (int) $s->diffInMinutes($e);
        }

        return (int) ($manual ?: 0);
    }

    // ══════════════════════════════════════
    // SİLME
    // ══════════════════════════════════════

    public function confirmDelete($id)
    {
        $shift = Shift::find($id);
        if (!$shift) return;

        if ($shift->employees()->exists()) {
            session()->flash('error', 'Bu vardiyaya atanmış çalışanlar var, silinemez.');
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

    public function deleteShift()
    {
        Shift::find($this->deleteId)?->delete();

        $this->deleteModalOpen = false;
        $this->deleteId = null;

        session()->flash('message', 'Vardiya silindi.');
    }

    public function toggleActive($id)
    {
        $shift = Shift::find($id);
        if ($shift) {
            $shift->is_active = !$shift->is_active;
            $shift->save();
        }
    }

    public function render()
    {
        return view('livewire.shift-management', [
            'shifts' => Shift::orderBy('name')->get(),
        ]);
    }
}
