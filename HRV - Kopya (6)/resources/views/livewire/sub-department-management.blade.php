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
        <div class="col-xl-4 col-md-12">
            <div class="card bg-blue-img">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0 me-2">
                                <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                                    <i class="ti ti-sitemap text-info fs-18"></i>
                                </span>
                            </div>
                        </div>
                        <div class="text-end">
                            <p class="mb-1">Toplam Alt Departman</p>
                            <h4>{{ $this->totalStats['total'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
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
        <div class="col-xl-4 col-md-6">
            <div class="card bg-pink-img">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0 me-2">
                                <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                                    <i class="ti ti-circle-x text-pink fs-18"></i>
                                </span>
                            </div>
                        </div>
                        <div class="text-end">
                            <p class="mb-1">Pasif</p>
                            <h4>{{ $this->totalStats['passive'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Alt Departman Listesi --}}
    <div class="card">
        <div class="card-header">
            <div class="d-flex align-items-center justify-content-between flex-wrap row-gap-3 mb-3">
                <div class="d-flex">
                    <h5 class="me-2">Alt Departmanlar</h5>
                    <span class="badge bg-primary-transparent me-2">Toplam : {{ $this->totalStats['total'] }}</span>
                    <span class="badge bg-secondary-transparent">Aktif : {{ $this->totalStats['active'] }}</span>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-grow-1">
                <div class="flex-grow-1">
                    <input type="text" class="form-control" placeholder="Alt departman adı veya kod ara..." wire:model.live.debounce.300ms="search">
                </div>
                <select class="form-select" style="width:auto;" wire:model.live="filterDepartment">
                    <option value="">Tüm Ana Departmanlar</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->department_id }}">{{ $dept->name }}</option>
                    @endforeach
                </select>
                <select class="form-select" style="width:auto;" wire:model.live="filterStatus">
                    <option value="">Tüm Durumlar</option>
                    <option value="active">Aktif</option>
                    <option value="passive">Pasif</option>
                </select>
                <button type="button" class="btn btn-primary" wire:click="openModal">
                    <i class="ti ti-plus"></i> Yeni Alt Departman
                </button>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="custom-datatable-filter table-responsive">
                <table class="table table-hover table-bordered align-middle">
                    <thead class="thead-light">
                        <tr>
                            <th style="cursor:pointer;" wire:click="sortByField('name')">
                                Alt Departman Adı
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
                            <th>Ana Departman</th>
                            <th>Açıklama</th>
                            <th>Çalışan Sayısı</th>
                            <th>Revizyon</th>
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
                        @forelse($subDepartments as $sub)
                            <tr wire:key="sub-{{ $sub->sub_department_id }}">
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="avatar avatar-sm rounded-circle bg-primary-transparent me-2 d-flex align-items-center justify-content-center">
                                            <i class="ti ti-sitemap text-primary"></i>
                                        </span>
                                        <p class="fs-14 fw-medium mb-0">{{ $sub->name }}</p>
                                    </div>
                                </td>
                                <td><span class="badge bg-light text-dark">{{ $sub->code }}</span></td>
                                <td>
                                    @if($sub->department)
                                        <span class="badge bg-primary-transparent text-primary">{{ $sub->department->name }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if($sub->description)
                                        <span class="fs-14" data-bs-toggle="tooltip" data-bs-title="{{ $sub->description }}">{{ strlen($sub->description) > 40 ? substr($sub->description, 0, 40) . '...' : $sub->description }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-info-transparent text-info">{{ $sub->employees_count }} kişi</span>
                                </td>
                                <td><span class="badge bg-secondary-transparent">v{{ $sub->version ?? 1 }}</span></td>
                                <td>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" wire:click="toggleActive({{ $sub->sub_department_id }})" {{ $sub->is_active ? 'checked' : '' }}>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-icon d-inline-flex">
                                        <a href="javascript:void(0);" wire:click="editSubDepartment({{ $sub->sub_department_id }})" class="me-2"><i class="ti ti-edit"></i></a>
                                        <a href="javascript:void(0);" wire:click="confirmDelete({{ $sub->sub_department_id }})"><i class="ti ti-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">Alt departman bulunamadı.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer">
            {{ $subDepartments->links('pagination::bootstrap-5') }}
        </div>
    </div>

    {{-- Ekleme / Düzenleme Modal --}}
    @if ($modalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $editMode ? 'Alt Departman Düzenle' : 'Yeni Alt Departman' }}</h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="closeModal" aria-label="Close">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>

                    <form wire:submit="save">
                        <input type="hidden" wire:model="sub_department_id">
                        <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                            <div class="row">

                                {{-- Ana Departman --}}
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Ana Departman <span class="text-danger">*</span></label>
                                    <select wire:model="department_id" class="form-select @error('department_id') is-invalid @enderror">
                                        <option value="">— Seçin —</option>
                                        @foreach($departments as $dept)
                                            <option value="{{ $dept->department_id }}">{{ $dept->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('department_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                {{-- Alt Departman Adı --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Alt Departman Adı <span class="text-danger">*</span></label>
                                    <input type="text" wire:model="name" class="form-control @error('name') is-invalid @enderror" placeholder="Örn: İşe Alım">
                                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                {{-- Kod --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Kod <span class="text-danger">*</span></label>
                                    <input type="text" wire:model="code" class="form-control @error('code') is-invalid @enderror" placeholder="Örn: IK-ISEALIM" style="text-transform:uppercase;">
                                    @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                {{-- Açıklama --}}
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Açıklama</label>
                                    <textarea wire:model="description" class="form-control @error('description') is-invalid @enderror" rows="3" maxlength="2000" placeholder="Alt departman açıklaması..."></textarea>
                                    @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <small class="text-muted">{{ strlen($description) }} / 2000 karakter</small>
                                </div>

                                {{-- Aktif --}}
                                <div class="col-md-12 mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" wire:model="is_active" id="sub_is_active">
                                        <label class="form-check-label" for="sub_is_active">Aktif</label>
                                    </div>
                                    <small class="text-muted">Pasif alt departmanlar seçim listelerinde görünmez.</small>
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
                        <h4>Alt Departmanı Sil?</h4>
                        <p class="text-muted mb-3">Bu alt departmanı silmek istediğinizden emin misiniz?</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="$set('deleteModalOpen', false)">İptal</button>
                        <button type="button" class="btn btn-danger" wire:click="deleteSubDepartment" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="deleteSubDepartment">Sil</span>
                            <span wire:loading wire:target="deleteSubDepartment">Siliniyor...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>
</div>
