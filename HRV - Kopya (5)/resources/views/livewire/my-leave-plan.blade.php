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

    @if(!$this->period)
        <div class="card">
            <div class="card-body text-center py-5">
                <span class="avatar avatar-xl bg-secondary-transparent rounded-circle mb-3">
                    <i class="ti ti-calendar-off fs-36 text-muted"></i>
                </span>
                <h5>Aktif Plan Dönemi Yok</h5>
                <p class="text-muted mb-0">İK yeni bir plan dönemi açtığında burada görünecek.</p>
            </div>
        </div>
    @else
        {{-- Dönem bilgisi --}}
        <div class="card mb-3">
            <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div>
                    <h5 class="mb-1">{{ $this->period->title }}</h5>
                    <small class="text-muted">
                        {{ $this->period->opens_at->format('d.m.Y') }} –
                        {{ $this->period->closes_at->format('d.m.Y') }}
                    </small>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <div class="text-end">
                        <small class="text-muted d-block">Kalan Bakiye</small>
                        <strong class="text-success">{{ $this->remainingBalance }} gün</strong>
                    </div>
                    <div class="text-end">
                        <small class="text-muted d-block">Planlanan</small>
                        <strong class="text-primary">{{ $this->totalPlanned }} gün</strong>
                    </div>
                    @if($this->period->isOpen())
                        <button type="button" class="btn btn-primary" wire:click="openModal">
                            <i class="ti ti-plus"></i> Plan Ekle
                        </button>
                    @endif
                </div>
            </div>
        </div>

        {{-- Plan listesi --}}
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Plan Tercihlerim</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th style="width:80px;">Öncelik</th>
                                <th>İzin Türü</th>
                                <th>Başlangıç</th>
                                <th>Bitiş</th>
                                <th style="width:90px;">Gün</th>
                                <th>Not</th>
                                <th style="width:110px;">Durum</th>
                                <th style="width:100px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($this->myPlans as $plan)
                                <tr wire:key="plan-{{ $plan->id }}">
                                    <td class="text-center">
                                        <span class="badge bg-primary-transparent text-primary">
                                            {{ $plan->priority }}. tercih
                                        </span>
                                    </td>
                                    <td>{{ $plan->leaveType->name ?? '—' }}</td>
                                    <td>{{ $plan->start_date->format('d.m.Y') }}</td>
                                    <td>{{ $plan->end_date->format('d.m.Y') }}</td>
                                    <td>{{ $plan->duration }}</td>
                                    <td>
                                        @if($plan->note)
                                            <small class="text-muted">{{ \Illuminate\Support\Str::limit($plan->note, 40) }}</small>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($plan->status === 'pending')
                                            <span class="badge bg-warning-transparent text-warning">Bekliyor</span>
                                        @elseif($plan->status === 'approved')
                                            <span class="badge bg-success-transparent text-success">Onaylandı</span>
                                        @else
                                            <span class="badge bg-danger-transparent text-danger">Reddedildi</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($plan->status === 'pending' && $this->period->isOpen())
                                            <div class="action-icon d-inline-flex">
                                                <a href="javascript:void(0);" wire:click="openModal({{ $plan->id }})" class="me-2" title="Düzenle">
                                                    <i class="ti ti-edit"></i>
                                                </a>
                                                <a href="javascript:void(0);" wire:click="deletePlan({{ $plan->id }})" title="Sil">
                                                    <i class="ti ti-trash"></i>
                                                </a>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        Henüz plan girmediniz.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- Plan ekleme modalı --}}
    @if ($modalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $editId ? 'Plan Düzenle' : 'Plan Ekle' }}</h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="closeModal">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <form wire:submit="save">
                        <div class="modal-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Öncelik <span class="text-danger">*</span></label>
                                    <select wire:model="priority" class="form-select @error('priority') is-invalid @enderror">
                                        <option value="1">1. Tercih</option>
                                        <option value="2">2. Tercih</option>
                                        <option value="3">3. Tercih</option>
                                    </select>
                                    @error('priority') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">İzin Türü <span class="text-danger">*</span></label>
                                    <select wire:model="leave_type_id" class="form-select @error('leave_type_id') is-invalid @enderror">
                                        <option value="">Seçiniz</option>
                                        @foreach($this->leaveTypes as $type)
                                            <option value="{{ $type->leave_type_id }}">{{ $type->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('leave_type_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Başlangıç <span class="text-danger">*</span></label>
                                    <input type="date" wire:model="start_date" class="form-control @error('start_date') is-invalid @enderror">
                                    @error('start_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Bitiş <span class="text-danger">*</span></label>
                                    <input type="date" wire:model="end_date" class="form-control @error('end_date') is-invalid @enderror">
                                    @error('end_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Not</label>
                                    <textarea wire:model="note" class="form-control" rows="2" maxlength="500"
                                              placeholder="Örn: Aile ziyareti, yurt dışı tatil..."></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" wire:click="closeModal">İptal</button>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="save">Kaydet</span>
                                <span wire:loading wire:target="save">Kaydediliyor...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
