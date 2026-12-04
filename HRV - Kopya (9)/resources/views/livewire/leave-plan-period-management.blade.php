<div>
    @if (session('message'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="mb-0">Plan Dönemleri</h5>
        <button type="button" class="btn btn-primary" wire:click="openModal()">
            <i class="ti ti-plus"></i> Yeni Dönem
        </button>
    </div>

    {{-- DÖNEM KARTLARI --}}
    <div class="row g-3 mb-3">
        @forelse($this->periods as $period)
            @php $stats = $this->periodStats[$period->id] ?? []; @endphp
            <div class="col-xl-4 col-md-6" wire:key="period-{{ $period->id }}">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between mb-2">
                            <div>
                                <h5 class="mb-1">{{ $period->title }}</h5>
                                <small class="text-muted">{{ $period->year }} Yılı</small>
                            </div>
                            @if($period->status === 'open')
                                <span class="badge bg-success-transparent text-success">Açık</span>
                            @elseif($period->status === 'closed')
                                <span class="badge bg-secondary-transparent">Kapalı</span>
                            @else
                                <span class="badge bg-warning-transparent text-warning">Taslak</span>
                            @endif
                        </div>

                        <div class="fs-13 text-muted mb-3">
                            <i class="ti ti-calendar-event me-1"></i>
                            {{ $period->opens_at?->format('d.m.Y') }} — {{ $period->closes_at?->format('d.m.Y') }}
                        </div>

                        <div class="d-flex gap-2 mb-3">
                            <span class="badge bg-light text-dark">{{ $stats['employees'] ?? 0 }} çalışan</span>
                            <span class="badge bg-light text-dark">{{ $stats['total'] ?? 0 }} talep</span>
                        </div>

                        <div class="d-flex gap-2 flex-wrap">
                            @if($period->status === 'draft')
                                <button type="button" class="btn btn-sm btn-success" wire:click="openPeriod({{ $period->id }})">
                                    <i class="ti ti-mail-forward"></i> Dönemi Aç
                                </button>
                            @elseif($period->status === 'open')
                                <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="closePeriod({{ $period->id }})">
                                    <i class="ti ti-lock"></i> Kapat
                                </button>
                            @else
                                <button type="button" class="btn btn-sm btn-outline-success" wire:click="reopenPeriod({{ $period->id }})">
                                    <i class="ti ti-lock-open"></i> Yeniden Aç
                                </button>
                            @endif
                            <div class="action-icon d-inline-flex">
                                <a href="javascript:void(0);" wire:click="openModal({{ $period->id }})" class="me-2" title="Düzenle">
                                    <i class="ti ti-edit"></i>
                                </a>
                                <a href="javascript:void(0);" wire:click="confirmDelete({{ $period->id }})" title="Sil">
                                    <i class="ti ti-trash"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center py-5">
                        <span class="avatar avatar-xl bg-primary-transparent rounded-circle mb-3">
                            <i class="ti ti-calendar-off fs-36 text-primary"></i>
                        </span>
                        <h5>Henüz Plan Dönemi Yok</h5>
                        <p class="text-muted mb-3">Yıllık izin planı toplamak için bir dönem oluşturun.</p>
                        <button type="button" class="btn btn-primary" wire:click="openModal()">
                            <i class="ti ti-plus"></i> Yeni Dönem Oluştur
                        </button>
                    </div>
                </div>
            </div>
        @endforelse
    </div>

    {{-- PLAN YAPMASI GEREKENLER --}}
    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h5 class="mb-0">
                <i class="ti ti-alert-triangle text-warning me-1"></i> Plan Yapması Gerekenler
            </h5>
            <span class="badge bg-warning-transparent text-warning">{{ $this->mustPlanEmployees->count() }} çalışan</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Çalışan</th>
                            <th style="width:140px;">Çalışan No</th>
                            <th>Departman</th>
                            <th style="width:140px;" class="text-end">Kalan Bakiye</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($this->mustPlanEmployees as $emp)
                            <tr wire:key="mp-{{ $emp->id }}">
                                <td>{{ $emp->first_name }} {{ $emp->sur_name }}</td>
                                <td><span class="badge bg-light text-dark">{{ $emp->employee_id }}</span></td>
                                <td>{{ $emp->main_department_id ?? '—' }}</td>
                                <td class="text-end">
                                    <span class="badge bg-danger-transparent text-danger">
                                        {{ \App\Models\LeaveBalance::where('employee_id', $emp->id)->where('year', now()->year)->sum('remaining_balance') }} gün
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Plan yapması gereken çalışan yok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- DÖNEM MODALI --}}
    @if ($modalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $editMode ? 'Dönem Düzenle' : 'Yeni Plan Dönemi' }}</h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="closeModal">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <form wire:submit="save">
                        <div class="modal-body">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Yıl <span class="text-danger">*</span></label>
                                    <input type="number" wire:model="year" class="form-control @error('year') is-invalid @enderror">
                                    @error('year') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-8 mb-3">
                                    <label class="form-label">Dönem Adı <span class="text-danger">*</span></label>
                                    <input type="text" wire:model="title" class="form-control @error('title') is-invalid @enderror">
                                    @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Açılış <span class="text-danger">*</span></label>
                                    <input type="date" wire:model="opens_at" class="form-control @error('opens_at') is-invalid @enderror">
                                    @error('opens_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Kapanış <span class="text-danger">*</span></label>
                                    <input type="date" wire:model="closes_at" class="form-control @error('closes_at') is-invalid @enderror">
                                    @error('closes_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Durum</label>
                                    <select wire:model="status" class="form-select">
                                        <option value="draft">Taslak</option>
                                        <option value="open">Açık</option>
                                        <option value="closed">Kapalı</option>
                                    </select>
                                </div>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Açıklama</label>
                                    <textarea wire:model="description" class="form-control" rows="3" maxlength="1000"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" wire:click="closeModal">İptal</button>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="save">{{ $editMode ? 'Güncelle' : 'Oluştur' }}</span>
                                <span wire:loading wire:target="save">İşleniyor...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- SİLME ONAYI --}}
    @if ($deleteModalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title text-danger">Dönem Sil</h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="cancelDelete">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <div class="modal-body text-center">
                        <span class="avatar avatar-xl bg-danger-transparent rounded-circle mb-3">
                            <i class="ti ti-trash fs-36"></i>
                        </span>
                        <h4>Plan dönemini silmek istediğinize emin misiniz?</h4>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="cancelDelete">İptal</button>
                        <button type="button" class="btn btn-danger" wire:click="deletePeriod" wire:loading.attr="disabled">Sil</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
