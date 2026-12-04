<div>
    @if (session('message'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ══════════ LİSTELER ══════════ --}}
    <div class="card mb-3">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <h5 class="mb-0">Kontrol Listeleri</h5>
                <span class="badge bg-primary-transparent">{{ $this->lists->count() }}</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                {{-- Pasifleri Göster --}}
                <button type="button"
                        class="btn btn-sm {{ $showInactive ? 'btn-secondary' : 'btn-outline-secondary' }}"
                        wire:click="toggleShowInactive"
                        title="Pasif listeleri {{ $showInactive ? 'gizle' : 'göster' }}">
                    <i class="ti {{ $showInactive ? 'ti-eye-off' : 'ti-eye' }}"></i>
                    {{ $showInactive ? 'Pasifleri Gizle' : 'Pasifleri Göster' }}
                </button>

                <button type="button" class="btn btn-primary btn-sm" wire:click="openListModal">
                    <i class="ti ti-plus"></i> Yeni Liste
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="row g-2">
                @forelse($this->lists as $list)
                    <div class="col-xl-3 col-md-4 col-sm-6" wire:key="list-{{ $list->id }}">
                        <div class="border rounded p-3 h-100 {{ $selectedListId == $list->id ? 'border-primary bg-primary-transparent' : '' }} {{ !$list->is_active ? 'opacity-75' : '' }}"
                             style="cursor:pointer;" wire:click="selectList({{ $list->id }})">
                            <div class="d-flex align-items-start justify-content-between mb-2">
                                <div class="d-flex align-items-center">
                                    <i class="{{ $list->icon }} fs-18 me-2 {{ $list->is_active ? 'text-primary' : 'text-muted' }}"></i>
                                    <span class="fw-semibold {{ !$list->is_active ? 'text-muted' : '' }}">{{ $list->name }}</span>
                                </div>
                                <div class="dropdown" wire:click.stop>
                                    <a href="javascript:void(0);" data-bs-toggle="dropdown">
                                        <i class="ti ti-dots-vertical text-muted"></i>
                                    </a>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <a class="dropdown-item" href="javascript:void(0);" wire:click="editList({{ $list->id }})">
                                                <i class="ti ti-edit me-1"></i> Düzenle
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="javascript:void(0);" wire:click="toggleListActive({{ $list->id }})">
                                                <i class="ti {{ $list->is_active ? 'ti-eye-off' : 'ti-eye' }} me-1"></i>
                                                {{ $list->is_active ? 'Pasif Yap' : 'Aktif Yap' }}
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item text-danger" href="javascript:void(0);" wire:click="confirmDeleteList({{ $list->id }})">
                                                <i class="ti ti-trash me-1"></i> Sil
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                            <div class="d-flex align-items-center justify-content-between">
                                <small class="text-muted">{{ $list->itemsByType()->count() }} kalem</small>
                                @if($list->is_active)
                                    <span class="badge bg-success-transparent text-success">Aktif</span>
                                @else
                                    <span class="badge bg-secondary-transparent">Pasif</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center text-muted py-4">
                        @if($showInactive)
                            Henüz liste yok.
                        @else
                            Aktif liste yok. <a href="javascript:void(0);" wire:click="toggleShowInactive">Pasifleri göster</a>
                        @endif
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- ══════════ KALEMLER ══════════ --}}
    @if($this->selectedList)
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <i class="{{ $this->selectedList->icon }} fs-18 text-primary"></i>
                    <div>
                        <h5 class="mb-0">
                            {{ $this->selectedList->name }}
                            @if(!$this->selectedList->is_active)
                                <span class="badge bg-secondary-transparent ms-1">Pasif</span>
                            @endif
                        </h5>
                        <small class="text-muted">{{ $this->items->count() }} kalem</small>
                    </div>
                </div>
                <button type="button" class="btn btn-primary btn-sm" wire:click="openItemModal">
                    <i class="ti ti-plus"></i> Yeni Kalem
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th style="width:70px;">Sıra</th>
                                <th>Ad</th>
                                <th style="width:140px;">Kod</th>
                                <th>Açıklama</th>
                                <th style="width:110px;">Zorunlu</th>
                                <th style="width:90px;">Durum</th>
                                <th style="width:100px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($this->items as $item)
                                <tr wire:key="item-{{ $item->checklist_item_id }}">
                                    <td><span class="badge bg-light text-dark">{{ $item->sort_order }}</span></td>
                                    <td><span class="fw-medium">{{ $item->name }}</span></td>
                                    <td><span class="badge bg-light text-dark">{{ $item->code }}</span></td>
                                    <td>
                                        @if($item->description)
                                            <small class="text-muted">{{ \Illuminate\Support\Str::limit($item->description, 50) }}</small>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($item->is_required)
                                            <span class="badge bg-danger-transparent text-danger">Zorunlu</span>
                                        @else
                                            <span class="badge bg-secondary-transparent">Opsiyonel</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox"
                                                   wire:click="toggleItemActive({{ $item->checklist_item_id }})"
                                                   {{ $item->is_active ? 'checked' : '' }}>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="action-icon d-inline-flex">
                                            <a href="javascript:void(0);" wire:click="editItem({{ $item->checklist_item_id }})" class="me-2" title="Düzenle">
                                                <i class="ti ti-edit"></i>
                                            </a>
                                            <a href="javascript:void(0);" wire:click="confirmDeleteItem({{ $item->checklist_item_id }})" title="Sil">
                                                <i class="ti ti-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">Bu listede kalem yok.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════ LİSTE MODALI ══════════ --}}
    @if ($listModalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $listEditMode ? 'Liste Düzenle' : 'Yeni Liste' }}</h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="closeListModal">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <form wire:submit="saveList">
                        <div class="modal-body" style="max-height:70vh; overflow-y:auto;">
                            <div class="row">
                                <div class="col-md-8 mb-3">
                                    <label class="form-label">Liste Adı <span class="text-danger">*</span></label>
                                    <input type="text" wire:model="list_name"
                                           class="form-control @error('list_name') is-invalid @enderror"
                                           placeholder="Örn: Oryantasyon Kontrol Listesi">
                                    @error('list_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Kod <span class="text-danger">*</span></label>
                                    <input type="text" wire:model="list_code"
                                           class="form-control @error('list_code') is-invalid @enderror"
                                           placeholder="Örn: oryantasyon">
                                    @error('list_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <small class="text-muted">Benzersiz, boşluksuz</small>
                                </div>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Açıklama</label>
                                    <textarea wire:model="list_description" class="form-control" rows="2" maxlength="1000"></textarea>
                                </div>

                                {{-- İKON SEÇİCİ --}}
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">İkon</label>
                                    <div class="d-flex flex-wrap gap-2 p-2 border rounded" style="max-height:170px; overflow-y:auto;">
                                        @foreach($this->iconOptions() as $ic)
                                            <button type="button"
                                                    class="btn btn-sm {{ $list_icon === $ic ? 'btn-primary' : 'btn-outline-secondary' }}"
                                                    wire:click="$set('list_icon', '{{ $ic }}')"
                                                    title="{{ $ic }}"
                                                    style="width:38px; height:38px; padding:0;">
                                                <i class="{{ $ic }} fs-16"></i>
                                            </button>
                                        @endforeach
                                    </div>
                                    <small class="text-muted">
                                        Seçili: <i class="{{ $list_icon }} ms-1"></i>
                                        <code>{{ $list_icon }}</code>
                                    </small>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Sıralama</label>
                                    <input type="number" wire:model="list_sort_order" class="form-control" min="0">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label d-block">Durum</label>
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" wire:model="list_is_active" id="list_active">
                                        <label class="form-check-label" for="list_active">Aktif</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" wire:click="closeListModal">İptal</button>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="saveList">{{ $listEditMode ? 'Güncelle' : 'Kaydet' }}</span>
                                <span wire:loading wire:target="saveList">İşleniyor...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════ KALEM MODALI ══════════ --}}
    @if ($itemModalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            {{ $itemEditMode ? 'Kalem Düzenle' : 'Yeni Kalem' }}
                            @if($this->selectedList)
                                <span class="badge bg-primary ms-2">{{ $this->selectedList->name }}</span>
                            @endif
                        </h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="closeItemModal">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <form wire:submit="saveItem">
                        <div class="modal-body" style="max-height:70vh; overflow-y:auto;">
                            <div class="row">
                                <div class="col-md-8 mb-3">
                                    <label class="form-label">Ad <span class="text-danger">*</span></label>
                                    <input type="text" wire:model="name"
                                           class="form-control @error('name') is-invalid @enderror"
                                           placeholder="Örn: Nüfus Cüzdanı Fotokopisi">
                                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Kod <span class="text-danger">*</span></label>
                                    <input type="text" wire:model="code"
                                           class="form-control @error('code') is-invalid @enderror"
                                           placeholder="Örn: NUFUS">
                                    @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Açıklama</label>
                                    <textarea wire:model="description" class="form-control" rows="3" maxlength="2000"></textarea>
                                    <small class="text-muted">{{ strlen($description) }} / 2000</small>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Sıralama</label>
                                    <input type="number" wire:model="sort_order" class="form-control" min="0">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label d-block">Zorunluluk</label>
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" wire:model="is_required" id="item_required">
                                        <label class="form-check-label" for="item_required">Zorunlu</label>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label d-block">Durum</label>
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" wire:model="is_active" id="item_active">
                                        <label class="form-check-label" for="item_active">Aktif</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" wire:click="closeItemModal">İptal</button>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="saveItem">{{ $itemEditMode ? 'Güncelle' : 'Kaydet' }}</span>
                                <span wire:loading wire:target="saveItem">İşleniyor...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════ LİSTE SİLME ONAYI ══════════ --}}
    @if ($listDeleteOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title text-danger">Liste Sil</h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="$set('listDeleteOpen', false)">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <div class="modal-body text-center">
                        <span class="avatar avatar-xl bg-danger-transparent rounded-circle mb-3">
                            <i class="ti ti-trash fs-36"></i>
                        </span>
                        <h4>Listeyi silmek istediğinize emin misiniz?</h4>
                        <p class="text-muted mb-0">Bu liste boş — güvenle silinebilir.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="$set('listDeleteOpen', false)">İptal</button>
                        <button type="button" class="btn btn-danger" wire:click="deleteList" wire:loading.attr="disabled">Sil</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════ LİSTE SİLME ENGELLENDİ ══════════ --}}
    @if ($listDeleteBlocked)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title text-warning">
                            <i class="ti ti-alert-triangle me-1"></i> Silme Engellendi
                        </h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="closeDeleteBlocked">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-warning mb-3">
                            <i class="ti ti-info-circle me-1"></i>
                            {{ $listDeleteBlockReason }}
                        </div>
                        <p class="mb-2 fw-medium">Bunun yerine ne yapmak istersiniz?</p>
                        <div class="d-flex flex-column gap-2">
                            <button type="button" class="btn btn-outline-secondary text-start" wire:click="deactivateList">
                                <i class="ti ti-eye-off me-2"></i>
                                <strong>Pasif Yap</strong>
                                <div class="small text-muted ms-4">Liste gizlenir, tüm veriler korunur. İstediğinizde tekrar aktif edebilirsiniz.</div>
                            </button>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeDeleteBlocked">Vazgeç</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════ KALEM SİLME ENGELLENDİ ══════════ --}}
    @if ($itemDeleteBlocked)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title text-warning">
                            <i class="ti ti-alert-triangle me-1"></i> Silme Engellendi
                        </h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="closeItemDeleteBlocked">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-warning mb-3">
                            <i class="ti ti-info-circle me-1"></i>
                            {{ $itemDeleteBlockReason }}
                        </div>

                        <p class="mb-2 fw-medium">Bunun yerine ne yapmak istersiniz?</p>

                        <div class="d-flex flex-column gap-2">
                            <button type="button" class="btn btn-outline-secondary text-start" wire:click="deactivateItem">
                                <i class="ti ti-eye-off me-2"></i>
                                <strong>Pasif Yap</strong>
                                <div class="small text-muted ms-4">Kalem gizlenir, tüm veriler korunur. İstediğinizde tekrar aktif edebilirsiniz.</div>
                            </button>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeItemDeleteBlocked">Vazgeç</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════ KALEM SİLME ONAYI ══════════ --}}
    @if ($itemDeleteOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title text-danger">Kalem Sil</h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="$set('itemDeleteOpen', false)">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <div class="modal-body text-center">
                        <span class="avatar avatar-xl bg-danger-transparent rounded-circle mb-3">
                            <i class="ti ti-trash fs-36"></i>
                        </span>
                        <h4>Kalemi silmek istediğinize emin misiniz?</h4>
                        <p class="text-muted mb-0">Bu kalem hiçbir çalışanda doldurulmamış — güvenle silinebilir.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="$set('itemDeleteOpen', false)">İptal</button>
                        <button type="button" class="btn btn-danger" wire:click="deleteItem" wire:loading.attr="disabled">Sil</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>
