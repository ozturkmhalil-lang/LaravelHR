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
        <div class="col-xl-4 col-md-6">
            <div class="card bg-blue-img">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                        <i class="ti ti-calendar-plus text-info fs-18"></i>
                    </span>
                    <div class="text-end">
                        <p class="mb-1">Toplam Tanımlı</p>
                        <h4>{{ number_format($this->totalAssigned, 1) }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
            <div class="card bg-yellow-img">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                        <i class="ti ti-calendar-minus text-warning fs-18"></i>
                    </span>
                    <div class="text-end">
                        <p class="mb-1">Kullanılan</p>
                        <h4>{{ number_format($this->totalUsed, 1) }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
            <div class="card bg-green-img">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                        <i class="ti ti-calendar-check text-success fs-18"></i>
                    </span>
                    <div class="text-end">
                        <p class="mb-1">Kalan</p>
                        <h4>{{ number_format($this->totalRemaining, 1) }}</h4>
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
                    <h5 class="me-2">İzin Bakiyeleri</h5>
                    <span class="badge bg-primary-transparent me-2">Toplam : {{ $balances->total() }}</span>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-grow-1 flex-wrap">
                <div class="flex-grow-1" style="min-width:200px;">
                    <input type="text" class="form-control" placeholder="Çalışan adı veya TC no ara..." wire:model.live.debounce.300ms="search">
                </div>
                <select class="form-select" style="width:auto;" wire:model.live="filterLeaveType">
                    <option value="">Tüm İzin Türleri</option>
                    @foreach($leaveTypes as $type)
                        <option value="{{ $type->leave_type_id }}">{{ $type->name }}</option>
                    @endforeach
                </select>
                <select class="form-select" style="width:auto;" wire:model.live="filterYear">
                    <option value="">Tüm Yıllar</option>
                    @foreach($years as $y)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endforeach
                </select>
                <select class="form-select" style="width:auto;" wire:model.live="filterDepartment">
                    <option value="">Tüm Departmanlar</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept }}">{{ $dept }}</option>
                    @endforeach
                </select>
                <button type="button" class="btn btn-outline-primary" wire:click="openBulkModal">
                    <i class="ti ti-users-plus"></i> Toplu Ata
                </button>
                <button type="button" class="btn btn-primary" wire:click="openModal">
                    <i class="ti ti-plus"></i> Yeni Bakiye
                </button>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle">
                    <thead class="thead-light">
                        <tr>
                            <th style="cursor:pointer;" wire:click="sortByField('employee_id')">Çalışan</th>
                            <th>İzin Türü</th>
                            <th style="cursor:pointer; width:90px;" wire:click="sortByField('year')">Yıl</th>
                            <th style="width:110px;">Toplam</th>
                            <th style="width:110px;">Kullanılan</th>
                            <th style="width:110px;">Kalan</th>
                            <th style="width:100px;" class="text-center">Avans</th>
                            <th style="width:100px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($balances as $balance)
                            <tr wire:key="lb-{{ $balance->balance_id }}">
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="avatar avatar-sm border avatar-rounded me-2">
                                            @if($balance->employee && $balance->employee->photo)
                                                <img src="{{ asset('storage/' . $balance->employee->photo) }}" class="img-fluid" alt="img">
                                            @else
                                                <img src="{{ asset('build/img/users/user-34.jpg') }}" class="img-fluid" alt="img">
                                            @endif
                                        </span>
                                        <div>
                                            <span class="fw-medium d-block">
                                                {{ $balance->employee->first_name ?? '—' }} {{ $balance->employee->sur_name ?? '' }}
                                            </span>
                                            <small class="text-muted">{{ $balance->employee->employee_id ?? '' }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $balance->leaveType->name ?? '—' }}</td>
                                <td><span class="badge bg-light text-dark">{{ $balance->year }}</span></td>
                                <td>{{ number_format($balance->total_balance, 1) }}</td>
                                <td>{{ number_format($balance->used_balance, 1) }}</td>
                                <td>
                                    @if($balance->remaining_balance < 0)
                                        <span class="badge bg-danger-transparent text-danger">
                                            {{ number_format($balance->remaining_balance, 1) }}
                                        </span>
                                    @elseif($balance->remaining_balance == 0)
                                        <span class="badge bg-warning-transparent text-warning">0</span>
                                    @else
                                        <span class="badge bg-success-transparent text-success">
                                            {{ number_format($balance->remaining_balance, 1) }}
                                        </span>
                                    @endif
                                </td>

                                {{-- Avans İzin (kişi bazlı) --}}
                                <td class="text-center">
                                    <div class="form-check form-switch d-inline-flex justify-content-center">
                                        <input class="form-check-input" type="checkbox"
                                               wire:click="toggleAdvance({{ $balance->balance_id }})"
                                               {{ $balance->allow_advance ? 'checked' : '' }}>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-icon d-inline-flex">
                                        <a href="javascript:void(0);" wire:click="edit({{ $balance->balance_id }})" class="me-2" title="Düzenle">
                                            <i class="ti ti-edit"></i>
                                        </a>
                                        <a href="javascript:void(0);" wire:click="confirmDelete({{ $balance->balance_id }})" title="Sil">
                                            <i class="ti ti-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">İzin bakiyesi bulunamadı.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer">
            {{ $balances->links('pagination::bootstrap-5') }}
        </div>
    </div>
    {{-- ══════════ EKLEME / DÜZENLEME MODALI ══════════ --}}
    @if ($modalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $editMode ? 'İzin Bakiyesi Düzenle' : 'Yeni İzin Bakiyesi' }}</h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="closeModal">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <form wire:submit="{{ $editMode ? 'update' : 'store' }}">
                        <div class="modal-body" style="max-height:70vh; overflow-y:auto;">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Çalışan <span class="text-danger">*</span></label>
                                    <select wire:model="employee_id" class="form-select @error('employee_id') is-invalid @enderror">
                                        <option value="">Seçiniz</option>
                                        @foreach($this->employees as $emp)
                                            <option value="{{ $emp->id }}">{{ $emp->first_name }} {{ $emp->sur_name }} ({{ $emp->employee_id }})</option>
                                        @endforeach
                                    </select>
                                    @error('employee_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">İzin Türü <span class="text-danger">*</span></label>
                                    <select wire:model="leave_type_id" class="form-select @error('leave_type_id') is-invalid @enderror">
                                        <option value="">Seçiniz</option>
                                        @foreach($leaveTypes as $type)
                                            <option value="{{ $type->leave_type_id }}">{{ $type->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('leave_type_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Yıl <span class="text-danger">*</span></label>
                                    <input type="number" wire:model="year" class="form-control @error('year') is-invalid @enderror">
                                    @error('year') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Toplam Bakiye <span class="text-danger">*</span></label>
                                    <input type="number" step="0.5" wire:model.live="total_balance" class="form-control @error('total_balance') is-invalid @enderror">
                                    @error('total_balance') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Kullanılan</label>
                                    <input type="number" step="0.5" wire:model.live="used_balance" class="form-control">
                                </div>

                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Kalan</label>
                                    <input type="text" class="form-control bg-light" value="{{ $remaining_balance }}" readonly disabled>
                                </div>

                                {{-- Avans İzin --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label d-block">Avans İzin</label>
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" wire:model.live="allow_advance" id="lb_advance">
                                        <label class="form-check-label" for="lb_advance">Bu çalışan avans kullanabilir</label>
                                    </div>
                                </div>

                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Maks. Avans (gün)</label>
                                    <input type="number" step="1" min="0" max="365"
                                           wire:model="max_advance_days"
                                           class="form-control @error('max_advance_days') is-invalid @enderror"
                                           @if(!$allow_advance) disabled @endif>
                                    @error('max_advance_days') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" wire:click="closeModal">İptal</button>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="store,update">{{ $editMode ? 'Güncelle' : 'Kaydet' }}</span>
                                <span wire:loading wire:target="store,update">İşleniyor...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════ TOPLU ATAMA MODALI ══════════ --}}
    @if ($bulkModalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Toplu İzin Bakiyesi Ata</h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="closeBulkModal">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <div class="modal-body" style="max-height:70vh; overflow-y:auto;">
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label class="form-label">İzin Türü <span class="text-danger">*</span></label>
                                <select wire:model="bulkLeaveTypeId" class="form-select @error('bulkLeaveTypeId') is-invalid @enderror">
                                    <option value="">Seçiniz</option>
                                    @foreach($leaveTypes as $type)
                                        <option value="{{ $type->leave_type_id }}">{{ $type->name }}</option>
                                    @endforeach
                                </select>
                                @error('bulkLeaveTypeId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Yıl <span class="text-danger">*</span></label>
                                <input type="number" wire:model="bulkYear" class="form-control @error('bulkYear') is-invalid @enderror">
                                @error('bulkYear') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Toplam Bakiye <span class="text-danger">*</span></label>
                                <input type="number" step="0.5" wire:model="bulkTotalBalance" class="form-control @error('bulkTotalBalance') is-invalid @enderror">
                                @error('bulkTotalBalance') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="row mb-2">
                            <div class="col-md-6">
                                <input type="text" class="form-control form-control-sm" placeholder="Çalışan ara..." wire:model.live.debounce.300ms="bulkSearch">
                            </div>
                            <div class="col-md-6">
                                <select class="form-select form-select-sm" wire:model.live="bulkFilterDepartment">
                                    <option value="">Tüm Departmanlar</option>
                                    @foreach($departments as $dept)
                                        <option value="{{ $dept }}">{{ $dept }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        @php $bulk = $this->getBulkEmployeesPaginated(); @endphp

                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" wire:model.live="bulkSelectAll" id="bulk_all">
                                <label class="form-check-label" for="bulk_all">
                                    Tümünü seç ({{ $bulk['total'] }} çalışan)
                                </label>
                            </div>
                            <small class="text-muted">{{ count($bulkEmployeeIds) }} seçili</small>
                        </div>

                        <div class="table-responsive" style="max-height:320px; overflow-y:auto;">
                            <table class="table table-sm table-hover mb-0">
                                <tbody>
                                    @forelse($bulk['items'] as $emp)
                                        <tr wire:key="bulk-{{ $emp->id }}">
                                            <td style="width:40px;">
                                                <input class="form-check-input" type="checkbox"
                                                       wire:click="toggleBulkEmployee({{ $emp->id }})"
                                                       @checked(in_array((string) $emp->id, array_map('strval', $bulkEmployeeIds), true))>
                                            </td>
                                            <td>
                                                <span class="fw-medium">{{ $emp->first_name }} {{ $emp->sur_name }}</span>
                                                <small class="text-muted d-block">{{ $emp->employee_id }}</small>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td class="text-muted text-center py-3">Çalışan bulunamadı.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex align-items-center justify-content-between mt-2 flex-wrap gap-2">
                            <small class="text-muted">
                                Toplam <strong>{{ $bulk['total'] }}</strong> çalışan ·
                                Sayfa {{ $bulkPage }} / {{ $bulk['lastPage'] }}
                            </small>

                            <nav>
                                <ul class="pagination pagination-sm mb-0">
                                    {{-- İlk sayfa --}}
                                    <li class="page-item @if($bulkPage <= 1) disabled @endif">
                                        <a class="page-link" href="javascript:void(0);" wire:click="bulkGoToPage(1)">«</a>
                                    </li>

                                    {{-- Önceki --}}
                                    <li class="page-item @if($bulkPage <= 1) disabled @endif">
                                        <a class="page-link" href="javascript:void(0);" wire:click="bulkPrevPage">‹</a>
                                    </li>

                                    {{-- Sayfa numaraları --}}
                                    @php
                                        $start = max(1, $bulkPage - 2);
                                        $end   = min($bulk['lastPage'], $start + 4);
                                        $start = max(1, $end - 4);
                                    @endphp

                                    @for($p = $start; $p <= $end; $p++)
                                        <li class="page-item @if($p == $bulkPage) active @endif">
                                            <a class="page-link" href="javascript:void(0);" wire:click="bulkGoToPage({{ $p }})">{{ $p }}</a>
                                        </li>
                                    @endfor

                                    {{-- Sonraki --}}
                                    <li class="page-item @if($bulkPage >= $bulk['lastPage']) disabled @endif">
                                        <a class="page-link" href="javascript:void(0);" wire:click="bulkNextPage">›</a>
                                    </li>

                                    {{-- Son sayfa --}}
                                    <li class="page-item @if($bulkPage >= $bulk['lastPage']) disabled @endif">
                                        <a class="page-link" href="javascript:void(0);" wire:click="bulkGoToPage({{ $bulk['lastPage'] }})">»</a>
                                    </li>
                                </ul>
                            </nav>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeBulkModal">İptal</button>
                        <button type="button" class="btn btn-primary" wire:click="bulkAssign" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="bulkAssign">Ata ({{ count($bulkEmployeeIds) }})</span>
                            <span wire:loading wire:target="bulkAssign">İşleniyor...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════ SİLME ONAYI ══════════ --}}
    @if ($deleteModalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title text-danger">Silme Onayı</h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="cancelDelete">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <div class="modal-body text-center">
                        <span class="avatar avatar-xl bg-danger-transparent rounded-circle mb-3">
                            <i class="ti ti-trash fs-36"></i>
                        </span>
                        <h4>İzin bakiyesini silmek istediğinize emin misiniz?</h4>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="cancelDelete">İptal</button>
                        <button type="button" class="btn btn-danger" wire:click="delete" wire:loading.attr="disabled">Sil</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>
</div>
