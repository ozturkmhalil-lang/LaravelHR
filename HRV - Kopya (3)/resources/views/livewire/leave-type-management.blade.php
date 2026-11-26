<div>
    <div>
    {{-- Flash mesaj --}}
    @if (session('message'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- İstatistik Kartları --}}
    <div class="row g-3 mb-1">
        <div class="col-xl-3 col-md-6">
            <div class="card bg-blue-img">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0 me-2">
                                <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                                    <i class="ti ti-list text-info fs-18"></i>
                                </span>
                            </div>
                        </div>
                        <div class="text-end">
                            <p class="mb-1">Toplam İzin Türü</p>
                            <h4>{{ $this->totalStats['total'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card bg-green-img">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0 me-2">
                                <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                                    <i class="ti ti-circle-check text-success fs-18"></i>
                                </span>
                            </div>
                        </div>
                        <div class="text-end">
                            <p class="mb-1">Aktif</p>
                            <h4>{{ $this->totalStats['active'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card bg-yellow-img">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0 me-2">
                                <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                                    <i class="ti ti-calendar text-warning fs-18"></i>
                                </span>
                            </div>
                        </div>
                        <div class="text-end">
                            <p class="mb-1">Günlük</p>
                            <h4>{{ $this->totalStats['daily'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card bg-pink-img">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0 me-2">
                                <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                                    <i class="ti ti-clock text-pink fs-18"></i>
                                </span>
                            </div>
                        </div>
                        <div class="text-end">
                            <p class="mb-1">Saatlik</p>
                            <h4>{{ $this->totalStats['hourly'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- İzin Türleri Listesi --}}
    <div class="card">
        <div class="card-header">
            <div class="d-flex align-items-center justify-content-between flex-wrap row-gap-3 mb-3">
                <div class="d-flex">
                    <h5 class="me-2">İzin Türleri</h5>
                    <span class="badge bg-primary-transparent me-2">Toplam : {{ $this->totalStats['total'] }}</span>
                    <span class="badge bg-secondary-transparent">Aktif : {{ $this->totalStats['active'] }}</span>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-grow-1">
                <div class="flex-grow-1">
                    <input type="text" class="form-control" placeholder="İzin türü adı veya kodu ara..." wire:model.live.debounce.300ms="search">
                </div>
                {{-- Modül Filtresi --}}
                <select class="form-select" style="width:auto;" wire:model.live="filterModule">
                    <option value="">Tüm Modüller</option>
                    <option value="leave">İzinler</option>
                    <option value="attendance">Devamsızlık</option>
                </select>
                {{-- İzin Tipi Filtresi --}}
                <select class="form-select" style="width:auto;" wire:model.live="filterUnit">
                    <option value="">Tüm Tipler</option>
                    <option value="day">Günlük</option>
                    <option value="hour">Saatlik</option>
                </select>
                {{-- Durum Filtresi --}}
                <select class="form-select" style="width:auto;" wire:model.live="filterStatus">
                    <option value="">Tüm Durumlar</option>
                    <option value="active">Aktif</option>
                    <option value="passive">Pasif</option>
                </select>
                <!-- Yeni İzin Türü -->
                <button type="button" class="btn btn-primary" wire:click="openModal">
                    <i class="ti ti-plus"></i> Yeni İzin Türü
                </button>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="custom-datatable-filter table-responsive">
                <table class="table table-hover table-bordered align-middle">
                    <thead class="thead-light">
                        <tr>
                            <th style="cursor:pointer;" wire:click="sortByField('name')">
                                İzin Türü
                                @if($sortField==='name')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            <th style="cursor:pointer;" wire:click="sortByField('code')">
                                Kod
                                @if($sortField==='code')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            <th style="cursor:pointer;" wire:click="sortByField('unit')">
                                İzin Tipi
                                @if($sortField==='unit')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            <th>Gün Tipi</th>
                            <th>Varsayılan Bakiye</th>
                            <th>Yıllık İzin</th>
                            <th style="cursor:pointer;" wire:click="sortByField('module')">
                                Modül
                                @if($sortField==='module')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            <th style="cursor:pointer;" wire:click="sortByField('is_active')">
                                Durum
                                @if($sortField==='is_active')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            <th></th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($leaveTypes as $lt)
                            <tr wire:key="lt-{{ $lt->leave_type_id }}">
                                <td>
                                    <div class="d-flex align-items-center">
                                        @if($lt->color)
                                            <span class="avatar avatar-sm rounded-circle me-2 d-flex align-items-center justify-content-center" style="background-color: {{ $lt->color }};">
                                                <i class="ti {{ $lt->icon ?? 'ti-calendar' }} text-white"></i>
                                            </span>
                                        @else
                                            <span class="avatar avatar-sm rounded-circle bg-light me-2 d-flex align-items-center justify-content-center">
                                                <i class="ti {{ $lt->icon ?? 'ti-calendar' }} text-muted"></i>
                                            </span>
                                        @endif
                                        <p class="fs-14 fw-medium mb-0">{{ $lt->name }}</p>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark">{{ $lt->code }}</span>
                                </td>
                                <td>
                                    @if($lt->unit === 'hour')
                                        <span class="badge bg-pink-transparent text-pink">Saatlik</span>
                                    @else
                                        <span class="badge bg-warning-transparent text-warning">Günlük</span>
                                    @endif
                                </td>
                                <td>
                                    @if($lt->day_type === 'business_day')
                                        <span class="fs-14">İş Günü</span>
                                    @else
                                        <span class="fs-14">Takvim Günü</span>
                                    @endif
                                </td>
                                <td>
                                    @if($lt->default_balance !== null)
                                        <strong>{{ number_format($lt->default_balance, 1) }}</strong>
                                        <span class="text-muted fs-12">{{ $lt->unit === 'hour' ? 'saat' : 'gün' }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if($lt->used_in_annual_leave)
                                        <span class="badge bg-success-transparent text-success">
                                            <i class="ti ti-check me-1"></i> Evet
                                        </span>
                                    @else
                                        <span class="text-muted">Hayır</span>
                                    @endif
                                </td>
                                <td>
                                    @if($lt->module === 'leave')
                                        <span class="badge bg-primary-transparent text-primary">İzinler</span>
                                    @else
                                        <span class="badge bg-info-transparent text-info">Devamsızlık</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" wire:click="toggleActive({{ $lt->leave_type_id }})" {{ $lt->is_active ? 'checked' : '' }}>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-icon d-inline-flex">
                                        <a href="javascript:void(0);" wire:click="editLeaveType({{ $lt->leave_type_id }})" class="me-2"><i class="ti ti-edit"></i></a>
                                        <a href="javascript:void(0);" wire:click="confirmDelete({{ $lt->leave_type_id }})"><i class="ti ti-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">İzin türü bulunamadı.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer">
            {{ $leaveTypes->links() }}
        </div>
    </div>

    {{-- Ekleme / Düzenleme Modal --}}
    @if ($modalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $editMode ? 'İzin Türü Düzenle' : 'Yeni İzin Türü' }}</h5>
                            <button type="button" class="btn-close custom-btn-close" wire:click="closeModal" aria-label="Close">
                                <i class="ti ti-x"></i>
                            </button>
                    </div>
                    <form wire:submit="save">
                        <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                            <div class="row">

                                {{-- İzin Türü Adı --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">İzin Türü Adı <span class="text-danger">*</span></label>
                                    <input type="text" wire:model="name" class="form-control @error('name') is-invalid @enderror" placeholder="Örn: Yıllık İzin">
                                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                {{-- Kod --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Kod <span class="text-danger">*</span></label>
                                    <input type="text" wire:model="code" class="form-control @error('code') is-invalid @enderror" placeholder="Örn: ANNUAL" style="text-transform:uppercase;">
                                    @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <small class="text-muted">Benzersiz kod, büyük harf önerilir.</small>
                                </div>

                                {{-- İzin Tipi (Günlük/Saatlik) --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">İzin Tipi <span class="text-danger">*</span></label>
                                    <select wire:model.live="unit" class="form-control @error('unit') is-invalid @enderror">
                                        <option value="day">Günlük</option>
                                        <option value="hour">Saatlik</option>
                                    </select>
                                    @error('unit') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                {{-- Gün Tipi --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Gün Tipi <span class="text-danger">*</span></label>
                                    <select wire:model="day_type" class="form-control @error('day_type') is-invalid @enderror">
                                        <option value="business_day">İş Günü (Hafta sonu ve resmi tatiller hariç)</option>
                                        <option value="calendar_day">Takvim Günü (Tüm günler)</option>
                                    </select>
                                    @error('day_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                {{-- Varsayılan Bakiye --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Varsayılan Bakiye</label>
                                    <input type="number" step="0.5" wire:model="default_balance" class="form-control @error('default_balance') is-invalid @enderror" placeholder="Örn: 14">
                                    @error('default_balance') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <small class="text-muted">Boş bırakılırsa bakiye takibi yapılmaz.</small>
                                </div>

                                {{-- Modül --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Modül <span class="text-danger">*</span></label>
                                    <select wire:model="module" class="form-control @error('module') is-invalid @enderror">
                                        <option value="leave">İzinler Modülü</option>
                                        <option value="attendance">Devamsızlık Modülü</option>
                                    </select>
                                    @error('module') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                {{-- Renk --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Renk</label>
                                    <div class="d-flex flex-wrap gap-2">
                                        @foreach($colorList as $hex => $label)
                                            <label class="d-flex align-items-center" style="cursor:pointer;">
                                                <input type="radio" wire:model.live="color" value="{{ $hex }}" class="btn-check" name="color-radio" autocomplete="off">
                                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle {{ $color === $hex ? 'border border-3 border-dark shadow-sm' : 'border border-2 border-light' }}" style="width:32px; height:32px; background-color:{{ $hex }};">
                                                    @if($color === $hex)
                                                        <i class="ti ti-check text-white" style="font-size:16px;"></i>
                                                    @endif
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                    @error('color') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                </div>
                                {{-- İkon --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">İkon</label>
                                    <div class="d-flex flex-wrap gap-2" style="max-height:120px; overflow-y:auto; padding:8px; border:1px solid #dee2e6; border-radius:6px;">
                                        @foreach($iconList as $iconClass => $iconLabel)
                                            <label class="d-flex align-items-center justify-content-center" style="cursor:pointer;" title="{{ $iconLabel }}">
                                                <input type="radio" wire:model.live="icon" value="{{ $iconClass }}" class="btn-check" name="icon-radio" autocomplete="off">
                                                <span class="d-inline-flex align-items-center justify-content-center rounded {{ $icon === $iconClass ? 'border border-2 border-primary bg-primary-transparent' : 'border border-1 border-light' }}" style="width:36px; height:36px;">
                                                    <i class="ti {{ $iconClass }} {{ $icon === $iconClass ? 'text-primary' : 'text-muted' }}" style="font-size:18px;"></i>
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                    @error('icon') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    <small class="text-muted">Seçili: {{ $iconList[$icon] ?? $icon }}</small>
                                </div>
                                    {{-- Yıllık İzinde Kullanılacak mı --}}
                                <div class="col-md-6 mb-3">
                                    <div class="form-check form-switch mt-4">
                                        <input class="form-check-input" type="checkbox" wire:model="used_in_annual_leave" id="used_in_annual_leave">
                                        <label class="form-check-label" for="used_in_annual_leave">Yıllık İzin Raporlamasında Kullan</label>
                                    </div>
                                    <small class="text-muted">İşaretliyse, bu izin türü yıllık izin bakiyesinden düşülür.</small>
                                </div>

                                {{-- Aktif --}}
                                <div class="col-md-6 mb-3">
                                    <div class="form-check form-switch mt-4">
                                        <input class="form-check-input" type="checkbox" wire:model="is_active" id="is_active">
                                        <label class="form-check-label" for="is_active">Aktif</label>
                                    </div>
                                    <small class="text-muted">Pasif izin türleri yeni izin taleplerinde görünmez.</small>
                                </div>

                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" wire:click="closeModal">İptal</button>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="save">{{ $editMode ? 'Güncelle' : 'Kaydet' }}</span>
                                <span wire:loading wire:target="save">İşleniyor...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- Silme Onay Modal --}}
    @if ($deleteModalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title text-danger">Silme Onayı</h5>
                            <button type="button" class="btn-close custom-btn-close" wire:click="$set('deleteModalOpen', false)" aria-label="Close">
                                <i class="ti ti-x"></i>
                            </button>
                    </div>
                    <div class="modal-body text-center">
                        <span class="avatar avatar-xl bg-danger-transparent rounded-circle mb-3">
                            <i class="ti ti-trash fs-36"></i>
                        </span>
                        <h4>İzin Türünü Sil?</h4>
                        <p class="text-muted mb-3">Bu izin türünü silmek istediğinizden emin misiniz?</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="$set('deleteModalOpen', false)">İptal</button>
                        <button type="button" class="btn btn-danger" wire:click="deleteLeaveType" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="deleteLeaveType">Sil</span>
                            <span wire:loading wire:target="deleteLeaveType">Siliniyor...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>
</div>
