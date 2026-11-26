<div>
    {{-- ══════════ FLASH MESAJ ══════════ --}}
    @if (session('message'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ══════════ İSTATİSTİK KARTLARI ══════════ --}}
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

    {{-- ══════════ LİSTE ══════════ --}}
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
                    <input type="text" class="form-control"
                           placeholder="Çalışan adı veya TC no ara..."
                           wire:model.live.debounce.300ms="search">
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
                            <th style="cursor:pointer;" wire:click="sortByField('employee_id')">
                                Çalışan
                                @if($sortField === 'employee_id')
                                    <i class="ti ti-caret-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                @endif
                            </th>
                            <th>İzin Türü</th>
                            <th style="cursor:pointer; width:90px;" wire:click="sortByField('year')">
                                Yıl
                                @if($sortField === 'year')
                                    <i class="ti ti-caret-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                @endif
                            </th>
                            <th style="cursor:pointer; width:110px;" wire:click="sortByField('total_balance')">
                                Toplam
                                @if($sortField === 'total_balance')
                                    <i class="ti ti-caret-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                @endif
                            </th>
                            <th style="cursor:pointer; width:110px;" wire:click="sortByField('used_balance')">
                                Kullanılan
                                @if($sortField === 'used_balance')
                                    <i class="ti ti-caret-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                @endif
                            </th>
                            <th style="cursor:pointer; width:110px;" wire:click="sortByField('remaining_balance')">
                                Kalan
                                @if($sortField === 'remaining_balance')
                                    <i class="ti ti-caret-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                @endif
                            </th>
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
        <div class="modal fade show d-block" tabindex="-1" style="background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content position-relative">
                    {{-- Sağ üst kapatma ikonu --}}
                    <div class="modal-header">
                        <h5 class="modal-title">
                            {{ $editMode ? 'İzin Bakiyesi Düzenle' : 'Yeni İzin Bakiyesi' }}
                        </h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="closeModal" aria-label="Close">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <form wire:submit="{{ $editMode ? 'update' : 'store' }}">
                        <div class="modal-body" style="max-height:70vh; overflow-y:auto;">
                            <div class="row">

                                {{-- ÇALIŞAN --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Çalışan @if(!$editMode)<span class="text-danger">*</span>@endif</label>

                                    @if($editMode)
                                        {{-- Düzenleme: değiştirilemez, sadece ad + sicil --}}
                                        <input type="text" class="form-control bg-light" readonly
                                               value="{{ $this->selectedEmployee
                                                    ? $this->selectedEmployee->first_name . ' ' . $this->selectedEmployee->sur_name . ' (' . $this->selectedEmployee->employee_id . ')'
                                                    : '—' }}">
                                        @error('employee_id')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    @else
                                        {{-- Yeni kayıt: aranabilir seçici --}}
                                        @if($this->selectedEmployee)
                                            <div class="mb-2">
                                                <span class="badge bg-primary-transparent text-primary">
                                                    Seçili: {{ $this->selectedEmployee->first_name }} {{ $this->selectedEmployee->sur_name }}
                                                    ({{ $this->selectedEmployee->employee_id }})
                                                    <a href="javascript:void(0);" wire:click="clearEmployee" class="ms-1 text-danger">✕</a>
                                                </span>
                                            </div>
                                        @endif

                                        <div class="position-relative">
                                            <input type="text"
                                                   class="form-control @error('employee_id') is-invalid @enderror"
                                                   placeholder="Ad Soyad veya çalışan no yazın (en az 2 karakter)..."
                                                   wire:model.live.debounce.400ms="employeeSearch"
                                                   autocomplete="off">

                                            @if(mb_strlen(trim($employeeSearch)) >= 2)
                                                <div class="list-group position-absolute w-100 shadow-sm"
                                                     style="z-index:1000; max-height:320px; overflow-y:auto;">
                                                    @forelse($this->employeeResults as $emp)
                                                        <button type="button"
                                                                class="list-group-item list-group-item-action d-flex align-items-center"
                                                                wire:key="emp-{{ $emp->id }}"
                                                                wire:click="selectEmployee({{ $emp->id }})">
                                                            <span class="flex-grow-1 text-start">
                                                                <span class="d-block fw-medium">
                                                                    {!! $this->highlight($emp->first_name . ' ' . $emp->sur_name, $employeeSearch) !!}
                                                                </span>
                                                                <small class="text-muted">
                                                                    {{ $emp->employee_id }}
                                                                    @if($emp->main_department_id)
                                                                        · {{ $emp->main_department_id }}
                                                                    @endif
                                                                </small>
                                                            </span>
                                                            <i class="ti ti-chevron-right text-muted"></i>
                                                        </button>
                                                    @empty
                                                        <div class="list-group-item text-muted">Sonuç bulunamadı.</div>
                                                    @endforelse
                                                </div>
                                            @endif
                                        </div>

                                        @error('employee_id')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    @endif
                                </div>

                                {{-- İZİN TÜRÜ --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">İzin Türü <span class="text-danger">*</span></label>
                                    <select class="form-select @error('leave_type_id') is-invalid @enderror"
                                            wire:model="leave_type_id">
                                        <option value="">Seçiniz</option>
                                        @foreach($leaveTypes as $type)
                                            <option value="{{ $type->leave_type_id }}">{{ $type->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('leave_type_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- YIL --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Yıl <span class="text-danger">*</span></label>
                                    <select class="form-select @error('year') is-invalid @enderror" wire:model="year">
                                        <option value="">Seçiniz</option>
                                        @foreach($years as $y)
                                            <option value="{{ $y }}">{{ $y }}</option>
                                        @endforeach
                                    </select>
                                    @error('year')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- TOPLAM --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Toplam Bakiye <span class="text-danger">*</span></label>
                                    <input type="number" step="0.5" min="0"
                                           class="form-control @error('total_balance') is-invalid @enderror"
                                           wire:model.live="total_balance">
                                    @error('total_balance')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- KULLANILAN --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Kullanılan</label>
                                    <input type="number" step="0.5" min="0"
                                           class="form-control @error('used_balance') is-invalid @enderror"
                                           wire:model.live="used_balance">
                                    @error('used_balance')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- KALAN (hesaplanan, salt okunur) --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Kalan</label>
                                    <input type="text" class="form-control bg-light" readonly
                                           value="{{ number_format((float) $total_balance - (float) $used_balance, 1) }}">
                                </div>

                                {{-- AVANS İZNİ --}}
                                <div class="col-md-8 mb-3">
                                    <label class="form-label d-block">Avans İzni</label>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="allowAdvance"
                                               wire:model.live="allow_advance">
                                        <label class="form-check-label" for="allowAdvance">
                                            Bu kişi avans izin kullanabilir
                                        </label>
                                    </div>
                                </div>

                                @if($allow_advance)
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Maks. Avans Gün</label>
                                        <input type="number" min="0" max="365"
                                               class="form-control @error('max_advance_days') is-invalid @enderror"
                                               wire:model="max_advance_days">
                                        @error('max_advance_days')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                @endif

                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" wire:click="closeModal">İptal</button>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="store,update">
                                    {{ $editMode ? 'Güncelle' : 'Kaydet' }}
                                </span>
                                <span wire:loading wire:target="store,update">
                                    <i class="ti ti-loader-2"></i> Kaydediliyor...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════ TOPLU ATAMA MODALI ══════════ --}}
    @if ($bulkModalOpen)
        @php $bulk = $this->getBulkEmployeesPaginated(); @endphp
        <div class="modal fade show d-block" tabindex="-1" style="background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-xl modal-dialog-centered">
                <div class="modal-content position-relative">
                    <div class="modal-header">
                        <h5 class="modal-title">Toplu İzin Bakiyesi Ata</h5>
                    </div>

                    {{-- Sağ üst kapatma ikonu --}}
                    <button type="button"
                            class="btn btn-icon btn-sm btn-soft-danger position-absolute"
                            style="top:1rem; right:1rem;"
                            wire:click="closeBulkModal"
                            title="Kapat">
                        <i class="ti ti-x"></i>
                    </button>

                    <div class="modal-body" style="max-height:75vh; overflow-y:auto;">

                        {{-- ÜST: izin türü / yıl / bakiye --}}
                        <div class="row mb-3">
                            <div class="col-md-4 mb-2">
                                <label class="form-label">İzin Türü <span class="text-danger">*</span></label>
                                <select class="form-select @error('bulkLeaveTypeId') is-invalid @enderror"
                                        wire:model="bulkLeaveTypeId">
                                    <option value="">Seçiniz</option>
                                    @foreach($leaveTypes as $type)
                                        <option value="{{ $type->leave_type_id }}">{{ $type->name }}</option>
                                    @endforeach
                                </select>
                                @error('bulkLeaveTypeId')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="form-label">Yıl <span class="text-danger">*</span></label>
                                <select class="form-select @error('bulkYear') is-invalid @enderror" wire:model="bulkYear">
                                    <option value="">Seçiniz</option>
                                    @foreach($years as $y)
                                        <option value="{{ $y }}">{{ $y }}</option>
                                    @endforeach
                                </select>
                                @error('bulkYear')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="form-label">Toplam Bakiye <span class="text-danger">*</span></label>
                                <input type="number" step="0.5" min="0"
                                       class="form-control @error('bulkTotalBalance') is-invalid @enderror"
                                       wire:model="bulkTotalBalance">
                                @error('bulkTotalBalance')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        {{-- ÇALIŞAN FİLTRELERİ --}}
                        <div class="d-flex align-items-center gap-2 flex-wrap mb-2">
                            <div class="flex-grow-1" style="min-width:220px;">
                                <input type="text" class="form-control"
                                       placeholder="Çalışan ara (ad, soyad, sicil, TC)..."
                                       wire:model.live.debounce.300ms="bulkSearch">
                            </div>
                            <select class="form-select" style="width:auto;" wire:model.live="bulkFilterDepartment">
                                <option value="">Tüm Departmanlar</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept }}">{{ $dept }}</option>
                                @endforeach
                            </select>
                            <select class="form-select" style="width:auto;" wire:model.live="bulkPerPage">
                                <option value="15">15 / sayfa</option>
                                <option value="25">25 / sayfa</option>
                                <option value="50">50 / sayfa</option>
                            </select>
                        </div>

                        {{-- SEÇİM ÖZETİ --}}
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="bulkSelectAll"
                                       wire:model.live="bulkSelectAll">
                                <label class="form-check-label" for="bulkSelectAll">
                                    Filtreye uyan tümünü seç
                                </label>
                            </div>
                            <span class="badge bg-primary-transparent">
                                Seçili: {{ count($bulkEmployeeIds) }}
                            </span>
                        </div>

                        {{-- ÇALIŞAN LİSTESİ --}}
                        <div class="table-responsive border rounded">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width:40px;"></th>
                                        <th>Çalışan</th>
                                        <th>Sicil</th>
                                        <th>Departman</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($bulk['employees'] as $emp)
                                        <tr wire:key="bulk-emp-{{ $emp->id }}">
                                            <td>
                                                <input class="form-check-input" type="checkbox"
                                                       wire:click="toggleBulkEmployee({{ $emp->id }})"
                                                       {{ in_array($emp->id, $bulkEmployeeIds, true) ? 'checked' : '' }}>
                                            </td>
                                            <td>{{ $emp->first_name }} {{ $emp->sur_name }}</td>
                                            <td><small class="text-muted">{{ $emp->employee_id }}</small></td>
                                            <td><small class="text-muted">{{ $emp->main_department_id ?? '—' }}</small></td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-3">Çalışan bulunamadı.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        {{-- SAYFALAMA --}}
                        <div class="d-flex align-items-center justify-content-between mt-2">
                            <small class="text-muted">
                                Toplam {{ $bulk['total'] }} çalışan · Sayfa {{ $bulk['page'] }} / {{ $bulk['lastPage'] }}
                            </small>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-secondary"
                                        wire:click="bulkPrevPage" @disabled($bulk['page'] <= 1)>
                                    <i class="ti ti-chevron-left"></i>
                                </button>
                                <button type="button" class="btn btn-outline-secondary"
                                        wire:click="bulkNextPage" @disabled($bulk['page'] >= $bulk['lastPage'])>
                                    <i class="ti ti-chevron-right"></i>
                                </button>
                            </div>
                        </div>

                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" wire:click="closeBulkModal">İptal</button>
                        <button type="button" class="btn btn-primary" wire:click="bulkAssign"
                                wire:loading.attr="disabled" wire:target="bulkAssign">
                            <span wire:loading.remove wire:target="bulkAssign">
                                <i class="ti ti-check"></i> {{ count($bulkEmployeeIds) }} Çalışana Ata
                            </span>
                            <span wire:loading wire:target="bulkAssign">
                                <i class="ti ti-loader-2"></i> Atanıyor...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════ SİLME ONAY MODALI ══════════ --}}
    @if ($deleteModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content position-relative">
                    <div class="modal-header">
                        <h5 class="modal-title">İzin Bakiyesini Sil</h5>
                    </div>
                    <div class="modal-body">
                        <p class="mb-0">Bu izin bakiyesi kaydını silmek istediğinize emin misiniz? Bu işlem geri alınamaz.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" wire:click="cancelDelete">İptal</button>
                        <button type="button" class="btn btn-danger" wire:click="delete"
                                wire:loading.attr="disabled" wire:target="delete">
                            <span wire:loading.remove wire:target="delete">Sil</span>
                            <span wire:loading wire:target="delete">
                                <i class="ti ti-loader-2"></i> Siliniyor...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
