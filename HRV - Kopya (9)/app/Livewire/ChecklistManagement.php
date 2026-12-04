<?php

namespace App\Livewire;

use App\Models\ChecklistItem;
use App\Models\ChecklistList;
use App\Models\Employee;
use App\Models\EmployeeChecklistItem;
use Livewire\Component;
use Livewire\Attributes\Computed;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ChecklistManagement extends Component
{
    /** Seçili liste */
    public $selectedListId = null;

    /** Pasif listeleri göster */
    public $showInactive = false;

    // ── Liste formu ──
    public $listModalOpen = false;
    public $listDeleteOpen = false;
    public $listEditMode = false;
    public $list_id;
    public $list_name = '';
    public $list_code = '';
    public $list_description = '';
    public $list_icon = 'ti ti-list-check';
    public $list_sort_order = 0;
    public $list_is_active = true;
    public $listDeleteId = null;

    // ── Liste silme engellendi ──
    public $listDeleteBlocked = false;
    public $listDeleteBlockReason = '';

    // ── Kalem formu ──
    public $itemModalOpen = false;
    public $itemDeleteOpen = false;
    public $itemEditMode = false;
    public $checklist_item_id;
    public $name = '';
    public $code = '';
    public $description = '';
    public $is_required = true;
    public $sort_order = 0;
    public $is_active = true;
    public $itemDeleteId = null;

    // ── Kalem silme engellendi ──
    public $itemDeleteBlocked = false;
    public $itemDeleteBlockReason = '';

    public function mount()
    {
        $this->selectedListId = ChecklistList::where('is_active', true)
            ->orderBy('sort_order')
            ->value('id');
    }

    #[Computed]
    public function lists()
    {
        $query = ChecklistList::orderBy('sort_order')->orderBy('name');

        if (!$this->showInactive) {
            $query->where('is_active', true);
        }

        return $query->get();
    }

    public function toggleShowInactive()
    {
        $this->showInactive = !$this->showInactive;
    }

    #[Computed]
    public function selectedList()
    {
        return $this->selectedListId ? ChecklistList::find($this->selectedListId) : null;
    }

    #[Computed]
    public function items()
    {
        if (!$this->selectedList) {
            return collect();
        }

        return ChecklistItem::where('type', $this->selectedList->code)
            ->orderBy('sort_order')
            ->orderBy('checklist_item_id')
            ->get();
    }

    public function selectList($id)
    {
        $this->selectedListId = $id;
    }

    /**
     * Seçilebilir ikonlar
     */
    public function iconOptions()
    {
        return [
            'ti ti-list-check',
            'ti ti-checklist',
            'ti ti-clipboard-list',
            'ti ti-clipboard-check',
            'ti ti-file-text',
            'ti ti-file-certificate',
            'ti ti-files',
            'ti ti-login',
            'ti ti-logout',
            'ti ti-user-plus',
            'ti ti-user-check',
            'ti ti-users',
            'ti ti-id-badge-2',
            'ti ti-briefcase',
            'ti ti-school',
            'ti ti-award',
            'ti ti-shield-check',
            'ti ti-building',
            'ti ti-calendar-event',
            'ti ti-clock',
            'ti ti-alert-triangle',
            'ti ti-star',
            'ti ti-heart',
            'ti ti-settings',
            'ti ti-book',
            'ti ti-notes',
            'ti ti-license',
            'ti ti-certificate',
        ];
    }

    // ══════════════════════════════════════
    // LİSTE CRUD
    // ══════════════════════════════════════

    public function openListModal()
    {
        $this->resetListForm();
        $this->listEditMode = false;
        $this->listModalOpen = true;
    }

    public function closeListModal()
    {
        $this->listModalOpen = false;
        $this->resetListForm();
        $this->resetValidation();
    }

    public function resetListForm()
    {
        $this->reset([
            'list_id', 'list_name', 'list_code', 'list_description',
            'list_icon', 'list_sort_order', 'list_is_active',
        ]);
        $this->list_icon       = 'ti ti-list-check';
        $this->list_sort_order = 0;
        $this->list_is_active  = true;
        $this->listEditMode    = false;
    }

    public function saveList()
    {
        $rules = [
            'list_name'        => 'required|string|max:150',
            'list_code'        => [
                'required', 'string', 'max:50',
                Rule::unique('checklist_lists', 'code')->whereNull('deleted_at'),
            ],
            'list_description' => 'nullable|string|max:1000',
            'list_icon'        => 'nullable|string|max:50',
            'list_sort_order'  => 'nullable|integer|min:0',
            'list_is_active'   => 'boolean',
        ];

        if ($this->listEditMode) {
            $rules['list_code'] = [
                'required', 'string', 'max:50',
                Rule::unique('checklist_lists', 'code')
                    ->whereNull('deleted_at')
                    ->ignore($this->list_id),
            ];
        }

        $validated = $this->validate($rules, [], [
            'list_name' => 'liste adı',
            'list_code' => 'liste kodu',
        ]);

        $data = [
            'name'        => $validated['list_name'],
            'code'        => $validated['list_code'],
            'description' => $validated['list_description'] ?: null,
            'icon'        => $validated['list_icon'] ?: 'ti ti-list-check',
            'sort_order'  => $validated['list_sort_order'] ?? 0,
            'is_active'   => (bool) $validated['list_is_active'],
        ];

        if ($this->listEditMode) {
            ChecklistList::find($this->list_id)->update($data);
            session()->flash('message', 'Liste güncellendi.');
        } else {
            $list = ChecklistList::create($data);
            $this->selectedListId = $list->id;
            session()->flash('message', 'Liste oluşturuldu.');
        }

        $this->listModalOpen = false;
        $this->resetListForm();
    }

    public function editList($id)
    {
        $list = ChecklistList::find($id);
        if (!$list) return;

        $this->list_id          = $list->id;
        $this->list_name        = $list->name;
        $this->list_code        = $list->code;
        $this->list_description = $list->description;
        $this->list_icon        = $list->icon;
        $this->list_sort_order  = $list->sort_order;
        $this->list_is_active   = (bool) $list->is_active;

        $this->listEditMode  = true;
        $this->listModalOpen = true;
    }

    /**
     * Liste silme öncesi kontrol
     */
    public function confirmDeleteList($id)
    {
        $list = ChecklistList::find($id);
        if (!$list) return;

        $itemIds = $list->itemsByType()->pluck('checklist_item_id');

        // 1. Çalışan verisi var mı?
        $hasEmployeeData = EmployeeChecklistItem::whereIn('checklist_item_id', $itemIds)->exists();

        if ($hasEmployeeData) {
            $this->listDeleteId          = $id;
            $this->listDeleteBlocked     = true;
            $this->listDeleteBlockReason = 'Bu liste çalışan kayıtlarında kullanılıyor. Silinirse geçmiş veriler kaybolur.';
            return;
        }

        // 2. Kalem var mı?
        if ($itemIds->isNotEmpty()) {
            $this->listDeleteId          = $id;
            $this->listDeleteBlocked     = true;
            $this->listDeleteBlockReason = 'Bu listede ' . $itemIds->count() . ' kalem var. Silmeden önce kalemleri silin veya listeyi pasif yapın.';
            return;
        }

        // 3. Boş liste — silinebilir
        $this->listDeleteId   = $id;
        $this->listDeleteOpen = true;
    }

    public function closeDeleteBlocked()
    {
        $this->listDeleteBlocked     = false;
        $this->listDeleteBlockReason = '';
        $this->listDeleteId          = null;
    }

    /**
     * Listeyi pasif yap (veriler korunur)
     */
    public function deactivateList()
    {
        $list = ChecklistList::find($this->listDeleteId);
        if ($list) {
            $list->is_active = false;
            $list->save();
        }

        $this->closeDeleteBlocked();
        session()->flash('message', 'Liste pasif yapıldı. Tüm veriler korundu.');
    }

    public function deleteList()
    {
        $list = ChecklistList::find($this->listDeleteId);
        if ($list) {
            $list->code = $list->code . '_del_' . time();
            $list->save();
            $list->delete();
        }

        if ($this->selectedListId == $this->listDeleteId) {
            $this->selectedListId = ChecklistList::where('is_active', true)
                ->orderBy('sort_order')
                ->value('id');
        }

        $this->listDeleteId = null;
        $this->listDeleteOpen = false;
        session()->flash('message', 'Liste silindi.');
    }

    public function toggleListActive($id)
    {
        $list = ChecklistList::find($id);
        if ($list) {
            $list->is_active = !$list->is_active;
            $list->save();
        }
    }

    // ══════════════════════════════════════
    // KALEM CRUD
    // ══════════════════════════════════════

    public function openItemModal()
    {
        if (!$this->selectedList) {
            session()->flash('message', 'Önce bir liste seçin.');
            return;
        }

        $this->resetItemForm();
        $this->itemEditMode = false;
        $this->itemModalOpen = true;
    }

    public function closeItemModal()
    {
        $this->itemModalOpen = false;
        $this->resetItemForm();
        $this->resetValidation();
    }

    public function resetItemForm()
    {
        $this->reset([
            'checklist_item_id', 'name', 'code', 'description',
            'is_required', 'sort_order', 'is_active',
        ]);
        $this->is_required = true;
        $this->is_active   = true;
        $this->sort_order  = 0;
        $this->itemEditMode = false;
    }

    private function getCurrentUserId()
    {
        return Auth::id() ?? (Employee::first()?->id);
    }

    public function saveItem()
    {
        if (!$this->selectedList) {
            session()->flash('message', 'Önce bir liste seçin.');
            return;
        }

        $rules = [
            'name'        => 'required|string|max:200',
            'code'        => [
                'required', 'string', 'max:50',
                Rule::unique('checklist_items', 'code')->whereNull('deleted_at'),
            ],
            'description' => 'nullable|string|max:2000',
            'is_required' => 'boolean',
            'sort_order'  => 'nullable|integer|min:0',
            'is_active'   => 'boolean',
        ];

        if ($this->itemEditMode) {
            $rules['code'] = [
                'required', 'string', 'max:50',
                Rule::unique('checklist_items', 'code')
                    ->whereNull('deleted_at')
                    ->ignore($this->checklist_item_id, 'checklist_item_id'),
            ];
        }

        $validated = $this->validate($rules);

        $validated['type'] = $this->selectedList->code;

        foreach ($validated as $key => $value) {
            if ($value === '') {
                $validated[$key] = null;
            }
        }

        $userId = $this->getCurrentUserId();

        if ($this->itemEditMode) {
            $item = ChecklistItem::find($this->checklist_item_id);

            if ((bool) $validated['is_active'] !== (bool) $item->is_active) {
                if ($validated['is_active']) {
                    $validated['activated_at']   = now();
                    $validated['deactivated_at'] = null;
                } else {
                    $validated['deactivated_at'] = now();
                    $validated['activated_at']   = null;
                }
            }

            $validated['updated_by'] = $userId;
            $validated['version']    = ($item->version ?? 1) + 1;

            $item->update($validated);
            session()->flash('message', 'Kalem güncellendi.');
        } else {
            $validated['created_by']   = $userId;
            $validated['updated_by']   = $userId;
            $validated['version']      = 1;
            $validated['activated_at'] = $validated['is_active'] ? now() : null;

            ChecklistItem::create($validated);
            session()->flash('message', 'Kalem eklendi.');
        }

        $this->itemModalOpen = false;
        $this->resetItemForm();
    }

    public function editItem($id)
    {
        $item = ChecklistItem::find($id);
        if (!$item) return;

        $this->checklist_item_id = $item->checklist_item_id;
        $this->name              = $item->name;
        $this->code              = $item->code;
        $this->description       = $item->description;
        $this->is_required       = (bool) $item->is_required;
        $this->sort_order        = $item->sort_order;
        $this->is_active         = (bool) $item->is_active;

        $this->itemEditMode  = true;
        $this->itemModalOpen = true;
    }

    /**
     * Kalem silme öncesi kontrol — doldurulmuşsa engelle
     */
    public function confirmDeleteItem($id)
    {
        $item = ChecklistItem::find($id);
        if (!$item) return;

        $filledCount = $item->employeeItems()->count();

        if ($filledCount > 0) {
            $this->itemDeleteId          = $id;
            $this->itemDeleteBlocked     = true;
            $this->itemDeleteBlockReason = 'Bu kalem ' . $filledCount . ' çalışan kaydında doldurulmuş. Silinirse geçmiş veriler kaybolur.';
            return;
        }

        $this->itemDeleteId = $id;
        $this->itemDeleteOpen = true;
    }

    public function closeItemDeleteBlocked()
    {
        $this->itemDeleteBlocked     = false;
        $this->itemDeleteBlockReason = '';
        $this->itemDeleteId          = null;
    }

    public function deactivateItem()
    {
        $item = ChecklistItem::find($this->itemDeleteId);
        if ($item) {
            $item->is_active      = false;
            $item->updated_by     = $this->getCurrentUserId();
            $item->version        = ($item->version ?? 1) + 1;
            $item->deactivated_at = now();
            $item->activated_at   = null;
            $item->save();
        }

        $this->closeItemDeleteBlocked();
        session()->flash('message', 'Kalem pasif yapıldı. Tüm veriler korundu.');
    }

    public function deleteItem()
    {
        $item = ChecklistItem::find($this->itemDeleteId);
        if ($item) {
            $item->deleted_by = $this->getCurrentUserId();
            $item->code       = $item->code . '_del_' . time();
            $item->save();
            $item->delete();
        }

        $this->itemDeleteId = null;
        $this->itemDeleteOpen = false;
        session()->flash('message', 'Kalem silindi.');
    }

    public function toggleItemActive($id)
    {
        $item = ChecklistItem::find($id);
        if ($item) {
            $item->is_active  = !$item->is_active;
            $item->updated_by = $this->getCurrentUserId();
            $item->version    = ($item->version ?? 1) + 1;

            if ($item->is_active) {
                $item->activated_at   = now();
                $item->deactivated_at = null;
            } else {
                $item->deactivated_at = now();
                $item->activated_at   = null;
            }

            $item->save();
        }
    }

    public function render()
    {
        return view('livewire.checklist-management');
    }
}
