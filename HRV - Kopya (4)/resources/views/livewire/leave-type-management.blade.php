<div>
    <div>
    @if (session('message'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- İstatistik Kartları --}}
    <div class="row g-3 mb-1">
        <div class="col-xl-3 col-md-6">
            <div class="card bg-blue-img">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                        <i class="ti ti-calendar text-info fs-18"></i>
                    </span>
                    <div class="text-end">
                        <p class="mb-1">Toplam Tür</p>
                        <h4>{{ $this->totalStats['total'] }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card bg-green-img">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                        <i class="ti ti-circle-check text-success fs-18"></i>
                    </span>
                    <div class="text-end">
                        <p class="mb-1">Aktif</p>
                        <h4>{{ $this->totalStats['active'] }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card bg-yellow-img">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                        <i class="ti ti-calendar-event text-warning fs-18"></i>
                    </span>
                    <div class="text-end">
                        <p class="mb-1">Günlük</p>
                        <h4>{{ $this->totalStats['daily'] }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card bg-pink-img">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                        <i class="ti ti-clock text-pink fs-18"></i>
                    </span>
                    <div class="text-end">
                        <p class="mb-1">Saatlik</p>
                        <h4>{{ $this->totalStats['hourly'] }}</h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Liste --}}
    <div class="card">
        <div class="card-header">
            <div class="d-flex align-items-center justify-content-between flex-wrap row-gap-3 mb-3">
                <div class="d-flex">
                    <h5 class="me-2">İzin Tipleri</h5>
                    <span class="badge bg-primary-transparent me-2">Toplam : {{ $this->totalStats['total'] }}</span>
                    <span class="badge bg-secondary-transparent">Aktif : {{ $this->totalStats['active'] }}</span>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-grow-1 flex-wrap">
                <div class="flex-grow-1" style="min-width:200px;">
                    <input type="text" class="form-control" placeholder="İzin türü adı veya kod ara..." wire:model.live.debounce.300ms="search">
                </div>
                <select class="form-select" style="width:auto;" wire:model.live="filterModule">
                    <option value="">Tüm Modüller</option>
                    <option value="leave">İzin</option>
                    <option value="attendance">Devam</option>
                </select>
                <select class="form-select" style="width:auto;" wire:model.live="filterUnit">
                    <option value="">Tüm Birimler</option>
                    <option value="day">Günlük</option>
                    <option value="hour">Saatlik</option>
                </select>
                <select class="form-select" style="width:auto;" wire:model.live="filterStatus">
                    <option value="">Tüm Durumlar</option>
                    <option value="active">Aktif</option>
                    <option value="passive">Pasif</option>
                </select>
                <button type="button" class="btn btn-primary" wire:click="openModal">
                    <i class="ti ti-plus"></i> Yeni İzin Türü
                </button>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle">
                    <thead class="thead-light">
                        <tr>
                            <th style="cursor:pointer;" wire:click="sortByField('name')">İzin Türü</th>
                            <th style="cursor:pointer;" wire:click="sortByField('code')">Kod</th>
                            <th>Birim</th>
                            <th>Varsayılan Bakiye</th>
                            <th>Modül</th>
                            <th style="cursor:pointer;" wire:click="sortByField('is_active')">Durum</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($leaveTypes as $type)
                            @php
                                $rawIcon = $type->icon ?: 'ti-calendar';
                                $rawIcon = preg_replace('/^ti\s+/', '', $rawIcon);
                                $iconClass = 'ti ' . $rawIcon;
                            @endphp
                            <tr wire:key="lt-{{ $type->leave_type_id }}">
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="avatar avatar-sm rounded-circle me-2 d-flex align-items-center justify-content-center"
                                              style="background: {{ $type->color ?? '#4A6CF7' }}20; color: {{ $type->color ?? '#4A6CF7' }};">
                                            <i class="{{ $iconClass }}"></i>
                                        </span>
                                        <span class="fw-medium">{{ $type->name }}</span>
                                    </div>
                                </td>
                                <td><span class="badge bg-light text-dark">{{ $type->code }}</span></td>
                                <td>
                                    @if($type->unit === 'hour')
                                        <span class="badge bg-info-transparent text-info">Saatlik</span>
                                    @else
                                        <span class="badge bg-primary-transparent text-primary">Günlük</span>
                                    @endif
                                </td>
                                <td>
                                    @if($type->default_balance)
                                        {{ $type->default_balance }} {{ $type->unit === 'hour' ? 'saat' : 'gün' }}
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if($type->module === 'attendance')
                                        <span class="badge bg-secondary-transparent">Devam</span>
                                    @else
                                        <span class="badge bg-primary-transparent text-primary">İzin</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox"
                                               wire:click="toggleActive({{ $type->leave_type_id }})"
                                               {{ $type->is_active ? 'checked' : '' }}>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-icon d-inline-flex">
                                        <a href="javascript:void(0);" wire:click="editLeaveType({{ $type->leave_type_id }})" class="me-2" title="Düzenle">
                                            <i class="ti ti-edit"></i>
                                        </a>
                                        <a href="javascript:void(0);" wire:click="confirmDelete({{ $type->leave_type_id }})" title="Sil">
                                            <i class="ti ti-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">İzin türü bulunamadı.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer">
            {{ $leaveTypes->links('pagination::bootstrap-5') }}
        </div>
    </div>

    {{-- Ekleme / Düzenleme Modalı --}}
    @if ($modalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $editMode ? 'İzin Türü Düzenle' : 'Yeni İzin Türü' }}</h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="closeModal">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <form wire:submit="save">
                        <input type="hidden" wire:model="leave_type_id">
                        <div class="modal-body" style="max-height:70vh; overflow-y:auto;">
                            <div class="row">

                                {{-- Ad --}}
                                <div class="col-md-8 mb-3">
                                    <label class="form-label">İzin Türü Adı <span class="text-danger">*</span></label>
                                    <input type="text" wire:model="name"
                                           class="form-control @error('name') is-invalid @enderror"
                                           placeholder="Örn: Yıllık İzin">
                                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                {{-- Kod --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Kod <span class="text-danger">*</span></label>
                                    <input type="text" wire:model="code"
                                           class="form-control @error('code') is-invalid @enderror"
                                           placeholder="Örn: ANNUAL">
                                    @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                {{-- Birim --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Birim <span class="text-danger">*</span></label>
                                    <select wire:model.live="unit" class="form-select @error('unit') is-invalid @enderror">
                                        <option value="day">Günlük</option>
                                        <option value="hour">Saatlik</option>
                                    </select>
                                    @error('unit') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                {{-- Gün Tipi --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Gün Tipi <span class="text-danger">*</span></label>
                                    <select wire:model="day_type" class="form-select @error('day_type') is-invalid @enderror">
                                        <option value="business_day">İş Günü</option>
                                        <option value="calendar_day">Takvim Günü</option>
                                    </select>
                                    @error('day_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                {{-- Varsayılan Bakiye --}}
                                <div class="col-md-4 mb-3">
                                    @if($unit === 'hour')
                                        <label class="form-label">Varsayılan Bakiye (dakika)</label>
                                        <div class="input-group">
                                            <input type="number" step="1" min="0" max="1440"
                                                   wire:model="default_balance_minutes"
                                                   class="form-control @error('default_balance_minutes') is-invalid @enderror"
                                                   placeholder="Örn: 90">
                                            <span class="input-group-text">dk</span>
                                            @error('default_balance_minutes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                        <small class="text-muted">
                                            @if((int)$default_balance_minutes > 0)
                                                = {{ round($default_balance_minutes / 60, 2) }} saat
                                            @else
                                                Dakika cinsinden giriniz
                                            @endif
                                        </small>
                                    @else
                                        <label class="form-label">Varsayılan Bakiye (gün)</label>
                                        <div class="input-group">
                                            <input type="number" step="1" min="0"
                                                   wire:model="default_balance"
                                                   class="form-control @error('default_balance') is-invalid @enderror"
                                                   placeholder="Örn: 14">
                                            <span class="input-group-text">gün</span>
                                            @error('default_balance') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                        <small class="text-muted">Tam sayı giriniz</small>
                                    @endif
                                </div>

                                {{-- Modül --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Modül <span class="text-danger">*</span></label>
                                    <select wire:model="module" class="form-select @error('module') is-invalid @enderror">
                                        <option value="leave">İzin</option>
                                        <option value="attendance">Devam</option>
                                    </select>
                                    @error('module') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                {{-- Renk --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Renk</label>
                                    <select wire:model="color" class="form-select">
                                        @foreach($colorList as $hex => $label)
                                            <option value="{{ $hex }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- İkon --}}
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">İkon</label>
                                    <div class="d-flex flex-wrap gap-2 p-2 border rounded" style="max-height:140px; overflow-y:auto;">
                                        @foreach($iconList as $iconClass => $label)
                                            <button type="button"
                                                    class="btn btn-sm {{ $icon === $iconClass ? 'btn-primary' : 'btn-outline-secondary' }}"
                                                    wire:click="$set('icon', '{{ $iconClass }}')"
                                                    title="{{ $label }}"
                                                    style="width:38px; height:38px; padding:0;">
                                                <i class="ti {{ $iconClass }}"></i>
                                            </button>
                                        @endforeach
                                    </div>
                                    <small class="text-muted">Seçili: <i class="ti {{ $icon }} ms-1"></i> {{ $icon }}</small>
                                </div>

                                {{-- Yıllık İzin Hesabında Kullan --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label d-block">Yıllık İzin Hesabı</label>
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" wire:model="used_in_annual_leave" id="lt_annual">
                                        <label class="form-check-label" for="lt_annual">Kullanılsın</label>
                                    </div>
                                </div>

                                {{-- Aktif --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label d-block">Durum</label>
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" wire:model="is_active" id="lt_active">
                                        <label class="form-check-label" for="lt_active">Aktif</label>
                                    </div>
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

    {{-- Silme Onay Modalı --}}
    @if ($deleteModalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title text-danger">Silme Onayı</h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="$set('deleteModalOpen', false)">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <div class="modal-body text-center">
                        <span class="avatar avatar-xl bg-danger-transparent rounded-circle mb-3">
                            <i class="ti ti-trash fs-36"></i>
                        </span>
                        <h4>İzin türünü silmek istediğinize emin misiniz?</h4>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="$set('deleteModalOpen', false)">İptal</button>
                        <button type="button" class="btn btn-danger" wire:click="deleteLeaveType" wire:loading.attr="disabled">Sil</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>
</div>
