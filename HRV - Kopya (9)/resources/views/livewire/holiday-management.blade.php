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
                                    <i class="ti ti-calendar text-info fs-18"></i>
                                </span>
                            </div>
                        </div>
                        <div class="text-end">
                            <p class="mb-1">Toplam Tatil</p>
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
                                    <i class="ti ti-repeat text-success fs-18"></i>
                                </span>
                            </div>
                        </div>
                        <div class="text-end">
                            <p class="mb-1">Tekrarlı</p>
                            <h4>{{ $this->totalStats['recurring'] }}</h4>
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
                                    <i class="ti ti-calendar-event text-warning fs-18"></i>
                                </span>
                            </div>
                        </div>
                        <div class="text-end">
                            <p class="mb-1">Yıllık</p>
                            <h4>{{ $this->totalStats['yearly'] }}</h4>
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
                                    <i class="ti ti-calendar-check text-pink fs-18"></i>
                                </span>
                            </div>
                        </div>
                        <div class="text-end">
                            <p class="mb-1">Bu Yıl</p>
                            <h4>{{ $this->totalStats['thisYear'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tatil Listesi --}}
    <div class="card">
        <div class="card-header">
            <div class="d-flex align-items-center justify-content-between flex-wrap row-gap-3 mb-3">
                <div class="d-flex">
                    <h5 class="me-2">Tatil Günleri</h5>
                    <span class="badge bg-primary-transparent me-2">Toplam : {{ $this->totalStats['total'] }}</span>
                    <span class="badge bg-secondary-transparent">Bu Yıl : {{ $this->totalStats['thisYear'] }}</span>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-grow-1">
                <div class="flex-grow-1">
                    <input type="text" class="form-control" placeholder="Tatil adı ara..." wire:model.live.debounce.300ms="search">
                </div>
                <select class="form-select" style="width:auto;" wire:model.live="filterType">
                    <option value="">Tüm Türler</option>
                    <option value="national">Resmi Tatil</option>
                    <option value="religious">Dini Bayram</option>
                    <option value="company">Şirket Tatili</option>
                </select>
                <select class="form-select" style="width:auto;" wire:model.live="filterYear">
                    <option value="">Tüm Yıllar</option>
                    @foreach($years as $y)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endforeach
                </select>
                <select class="form-select" style="width:auto;" wire:model.live="filterStatus">
                    <option value="">Tüm Durumlar</option>
                    <option value="active">Aktif</option>
                    <option value="passive">Pasif</option>
                </select>
                <button type="button" class="btn btn-primary" wire:click="openModal">
                    <i class="ti ti-plus"></i> Yeni Tatil
                </button>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="custom-datatable-filter table-responsive">
                <table class="table table-hover table-bordered align-middle">
                    <thead class="thead-light">
                        <tr>
                            <th style="cursor:pointer;" wire:click="sortByField('name')">
                                Tatil Adı
                                @if($sortField==='name')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            <th style="cursor:pointer;" wire:click="sortByField('date')">
                                Tarih
                                @if($sortField==='date')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            <th style="cursor:pointer;" wire:click="sortByField('type')">
                                Tür
                                @if($sortField==='type')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            <th>Tekrarlı</th>
                            <th>Yıl</th>
                            <th>Açıklama</th>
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
                        @forelse($holidays as $holiday)
                            <tr wire:key="holiday-{{ $holiday->id }}">
                                <td>
                                    <p class="fs-14 fw-medium mb-0">{{ $holiday->name }}</p>
                                </td>
                                <td>
                                    @if($holiday->is_recurring)
                                        <span class="text-primary">{{ \Carbon\Carbon::parse($holiday->date)->format('d M') }}</span>
                                        <i class="ti ti-repeat ms-1 text-muted" data-bs-toggle="tooltip" title="Her yıl tekrarlı"></i>
                                    @else
                                        <span>{{ \Carbon\Carbon::parse($holiday->date)->format('d M Y') }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($holiday->type === 'national')
                                        <span class="badge bg-primary-transparent text-primary">Resmi Tatil</span>
                                    @elseif($holiday->type === 'religious')
                                        <span class="badge bg-success-transparent text-success">Dini Bayram</span>
                                    @else
                                        <span class="badge bg-info-transparent text-info">Şirket Tatili</span>
                                    @endif
                                </td>
                                <td>
                                    @if($holiday->is_recurring)
                                        <span class="badge bg-success-transparent text-success">
                                            <i class="ti ti-check me-1"></i> Evet
                                        </span>
                                    @else
                                        <span class="text-muted">Hayır</span>
                                    @endif
                                </td>
                                <td>
                                    @if($holiday->is_recurring)
                                        <span class="text-muted">Her yıl</span>
                                    @else
                                        {{ $holiday->year ?? '—' }}
                                    @endif
                                </td>
                                <td>
                                    @if($holiday->description)
                                        <span class="text-muted text-truncate d-inline-block" style="max-width:200px;" data-bs-toggle="tooltip" title="{{ $holiday->description }}">
                                            {{ $holiday->description }}
                                        </span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" wire:click="toggleActive({{ $holiday->id }})" {{ $holiday->is_active ? 'checked' : '' }}>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-icon d-inline-flex">
                                        <a href="javascript:void(0);" wire:click="editHoliday({{ $holiday->id }})" class="me-2"><i class="ti ti-edit"></i></a>
                                        <a href="javascript:void(0);" wire:click="confirmDelete({{ $holiday->id }})"><i class="ti ti-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">Tatil günü bulunamadı.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer">
            {{ $holidays->links() }}
        </div>
    </div>

    {{-- Ekleme / Düzenleme Modal --}}
    @if ($modalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $editMode ? 'Tatil Düzenle' : 'Yeni Tatil Günü' }}</h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="closeModal" aria-label="Close">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <form wire:submit="save">
                        <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                            <div class="row">

                                {{-- Tatil Adı --}}
                                <div class="col-md-8 mb-3">
                                    <label class="form-label">Tatil Adı <span class="text-danger">*</span></label>
                                    <input type="text" wire:model="name" class="form-control @error('name') is-invalid @enderror" placeholder="Örn: 29 Ekim Cumhuriyet Bayramı">
                                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                {{-- Tarih --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Tarih <span class="text-danger">*</span></label>
                                    <input type="date" wire:model="date" class="form-control @error('date') is-invalid @enderror">
                                    @error('date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                {{-- Tür --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Tatil Türü <span class="text-danger">*</span></label>
                                    <select wire:model.live="type" class="form-control @error('type') is-invalid @enderror">
                                        <option value="national">Resmi Tatil</option>
                                        <option value="religious">Dini Bayram</option>
                                        <option value="company">Şirket Tatili</option>
                                    </select>
                                    @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                {{-- Tekrarlı --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Tekrarlı mı?</label>
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" wire:model.live="is_recurring" id="is_recurring">
                                        <label class="form-check-label" for="is_recurring">Her yıl tekrarlı (sabit tarih)</label>
                                    </div>
                                    <small class="text-muted">İşaretliyse her yıl aynı gün tatil sayılır (1 Ocak gibi). Dini bayramlar için işaretleme.</small>
                                </div>

                                {{-- Yıl (sadece tekrarlı değilse) --}}
                                @if (!$is_recurring)
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Yıl</label>
                                    <input type="number" wire:model="year" class="form-control @error('year') is-invalid @enderror" min="2020" max="2100" placeholder="Örn: 2026">
                                    @error('year') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <small class="text-muted">Dini bayramlar yıl bazında değişir, hangi yıl olduğunu belirtin.</small>
                                </div>
                                @endif

                                {{-- Açıklama --}}
                                <div class="col-12 mb-3">
                                    <label class="form-label">Açıklama</label>
                                    <textarea wire:model="description" class="form-control @error('description') is-invalid @enderror" rows="2" placeholder="Varsa ek bilgiler..."></textarea>
                                    @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                {{-- Aktif --}}
                                <div class="col-12 mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" wire:model="is_active" id="holiday_is_active">
                                        <label class="form-check-label" for="holiday_is_active">Aktif</label>
                                    </div>
                                    <small class="text-muted">Pasif tatiller izin hesaplamasında sayılmaz.</small>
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
                        <button type="button" class="btn-close" wire:click="$set('deleteModalOpen', false)"></button>
                    </div>
                    <div class="modal-body text-center">
                        <span class="avatar avatar-xl bg-danger-transparent rounded-circle mb-3">
                            <i class="ti ti-trash fs-36"></i>
                        </span>
                        <h4>Tatil Gününü Sil?</h4>
                        <p class="text-muted mb-3">Bu tatil gününü silmek istediğinizden emin misiniz?</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="$set('deleteModalOpen', false)">İptal</button>
                        <button type="button" class="btn btn-danger" wire:click="deleteHoliday" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="deleteHoliday">Sil</span>
                            <span wire:loading wire:target="deleteHoliday">Siliniyor...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>
</div>
