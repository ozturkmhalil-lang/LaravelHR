{{--
|--------------------------------------------------------------------------
| LeaveBalanceManagement Livewire Component View
|--------------------------------------------------------------------------
|
| İzin bakiyelerinin listesi, ekleme, düzenleme, silme ve toplu atama
| işlemleri bu dosya içinde modal popup'lar ile yapılır.
| Tüm interaktivite Livewire wire: direktifleri ile sağlanır.
|
| İkonlar: Tabler Icons (ti ti-*)
|--}}
<div>

    {{-- Flash mesaj --}}
    @if (session('message'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- İstatistik Kartları --}}
    <div class="row g-3 mb-4">
        {{-- Toplam Bakiye --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center overflow-hidden">
                        <span class="avatar avatar-lg flex-shrink-0" style="background-color: #4A6CF7;">
                            <i class="ti ti-wallet fs-16 text-white"></i>
                        </span>
                        <div class="ms-2 overflow-hidden">
                            <p class="fs-12 fw-medium mb-1 text-truncate">Toplam Bakiye</p>
                            <h4>{{ number_format($this->totalAssigned, 1) }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        {{-- Kullanılan --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center overflow-hidden">
                        <span class="avatar avatar-lg flex-shrink-0" style="background-color: #FF6B0D;">
                            <i class="ti ti-calendar-minus fs-16 text-white"></i>
                        </span>
                        <div class="ms-2 overflow-hidden">
                            <p class="fs-12 fw-medium mb-1 text-truncate">Kullanılan</p>
                            <h4>{{ number_format($this->totalUsed, 1) }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        {{-- Kalan --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center overflow-hidden">
                        <span class="avatar avatar-lg flex-shrink-0" style="background-color: #28A745;">
                            <i class="ti ti-calendar-check fs-16 text-white"></i>
                        </span>
                        <div class="ms-2 overflow-hidden">
                            <p class="fs-12 fw-medium mb-1 text-truncate">Kalan</p>
                            <h4>{{ number_format($this->totalRemaining, 1) }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Başlık + Butonlar --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">İzin Bakiyeleri</h3>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-outline-primary" wire:click="openBulkModal">
                <i class="ti ti-users-plus"></i> Toplu Atama
            </button>
            <button type="button" class="btn btn-primary" wire:click="openModal">
                <i class="ti ti-plus"></i> Yeni Bakiye
            </button>
        </div>
    </div>

    {{-- Filtreler --}}
    <div class="row g-2 mb-3">
        <div class="col-md-4">
            <input
                type="text"
                class="form-control"
                placeholder="Çalışan adı veya kimlik no ara..."
                wire:model.live.debounce.300ms="search"
            >
        </div>
        <div class="col-md-3">
            <select class="form-select" wire:model.live="filterLeaveType">
                <option value="">Tüm İzin Türleri</option>
                @foreach($leaveTypes as $lt)
                    <option value="{{ $lt->leave_type_id }}">{{ $lt->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select class="form-select" wire:model.live="filterDepartment">
                <option value="">Tüm Departmanlar</option>
                @foreach(($departments ?? []) as $dept)
                    <option value="{{ $dept }}">{{ $dept }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select class="form-select" wire:model.live="filterYear">
                <option value="">Tüm Yıllar</option>
                @foreach($years as $y)
                    <option value="{{ $y }}">{{ $y }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Tablo --}}
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="gridjs-table table table-hover table-bordered align-middle">
                    <thead>
                        <tr class="gridjs-tr">
                            <th class="gridjs-th gridjs-th-sort" style="cursor:pointer;" wire:click="sortByField('employee_id')">
                                <span class="gridjs-th-content">Çalışan</span>
                                @if($sortField==='employee_id')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @endif
                            </th>
                            <th class="gridjs-th">İzin Türü</th>
                            <th class="gridjs-th gridjs-th-sort" style="cursor:pointer;" wire:click="sortByField('year')">
                                <span class="gridjs-th-content">Yıl</span>
                                @if($sortField==='year')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @endif
                            </th>
                            <th class="gridjs-th gridjs-th-sort" style="cursor:pointer;" wire:click="sortByField('total_balance')">
                                <span class="gridjs-th-content">Toplam</span>
                                @if($sortField==='total_balance')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @endif
                            </th>
                            <th class="gridjs-th">Kullanılan</th>
                            <th class="gridjs-th">Kalan</th>
                            <th class="gridjs-th text-center" style="width:120px;">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($balances as $balance)
                            <tr class="gridjs-tr">
                                <td>
                                    {{ $balance->employee?->first_name }} {{ $balance->employee?->sur_name }}
                                </td>
                                <td>
                                    @if($balance->leaveType?->color)
                                        <span class="badge" style="background-color: {{ $balance->leaveType->color }};">
                                            @if($balance->leaveType?->icon)
                                                <i class="ti {{ $balance->leaveType->icon }} me-1"></i>
                                            @endif
                                            {{ $balance->leaveType?->name }}
                                        </span>
                                    @else
                                        {{ $balance->leaveType?->name }}
                                    @endif
                                </td>
                                <td>{{ $balance->year }}</td>
                                <td><strong>{{ number_format($balance->total_balance, 1) }}</strong></td>
                                <td class="text-warning">{{ number_format($balance->used_balance, 1) }}</td>
                                <td>
                                    @if($balance->remaining_balance > 0)
                                        <span class="text-success fw-medium">{{ number_format($balance->remaining_balance, 1) }}</span>
                                    @elseif($balance->remaining_balance < 0)
                                        <span class="text-danger fw-medium">{{ number_format($balance->remaining_balance, 1) }}</span>
                                    @else
                                        <span class="text-muted">0.0</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="action-icon d-inline-flex">
                                        <a href="javascript:void(0);" wire:click="edit({{ $balance->balance_id }})" class="me-2" title="Düzenle"><i class="ti ti-edit"></i></a>
                                        <a href="javascript:void(0);" wire:click="confirmDelete({{ $balance->balance_id }})" title="Sil"><i class="ti ti-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">Kayıt bulunamadı.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div class="mt-3">
                {{ $balances->links() }}
            </div>
        </div>
    </div>

    {{-- Ekle/Düzenle Modal --}}
    @if ($modalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form wire:submit="{{ $editMode ? 'update' : 'store' }}">
                        <div class="modal-header">
                            <h5 class="modal-title">
                                <i class="ti {{ $editMode ? 'ti-edit' : 'ti-plus' }} me-1"></i>
                                {{ $editMode ? 'Bakiye Düzenle' : 'Yeni İzin Bakiyesi' }}
                            </h5>
                            <button type="button" class="btn-close custom-btn-close" wire:click="closeModal" aria-label="Close">
                                <i class="ti ti-x"></i>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="row">

                                {{-- Çalışan --}}
                                <div class="col-12 mb-3">
                                    <label class="form-label">Çalışan <span class="text-danger">*</span></label>
                                    <select class="form-select {{ $errors->has('employee_id') ? 'is-invalid' : '' }}" wire:model="employee_id" @if($editMode) disabled @endif>
                                        <option value="">— Çalışan Seçin —</option>
                                        @foreach(\App\Models\Employee::where('is_active', 'active')->orderBy('first_name')->get() as $emp)
                                            <option value="{{ $emp->id }}">{{ $emp->first_name }} {{ $emp->sur_name }} ({{ $emp->identity_no }})</option>
                                        @endforeach
                                    </select>
                                    @error('employee_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- İzin Türü --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">İzin Türü <span class="text-danger">*</span></label>
                                    <select class="form-select {{ $errors->has('leave_type_id') ? 'is-invalid' : '' }}" wire:model="leave_type_id" @if($editMode) disabled @endif>
                                        <option value="">— Seçin —</option>
                                        @foreach($leaveTypes as $lt)
                                            <option value="{{ $lt->leave_type_id }}">{{ $lt->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('leave_type_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Yıl --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Yıl <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control {{ $errors->has('year') ? 'is-invalid' : '' }}" wire:model="year" min="2020" max="2100" @if($editMode) disabled @endif>
                                    @error('year')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Toplam Bakiye --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Toplam Bakiye <span class="text-danger">*</span></label>
                                    <input type="number" step="0.5" class="form-control {{ $errors->has('total_balance') ? 'is-invalid' : '' }}" wire:model="total_balance" placeholder="örn. 14">
                                    @error('total_balance')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Kullanılan --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Kullanılan</label>
                                    <input type="number" step="0.5" class="form-control {{ $errors->has('used_balance') ? 'is-invalid' : '' }}" wire:model="used_balance">
                                    @error('used_balance')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Kalan (otomatik) --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Kalan (otomatik)</label>
                                    <input type="number" step="0.5" class="form-control" wire:model="remaining_balance" readonly>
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

    {{-- Toplu Atama Modal --}}
    @if ($bulkModalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <form wire:submit="bulkAssign">
                        <div class="modal-header">
                            <h5 class="modal-title">
                                <i class="ti ti-users-plus me-1"></i> Toplu Bakiye Atama
                            </h5>
                            <button type="button" class="btn-close custom-btn-close" wire:click="closeBulkModal" aria-label="Close">
                                <i class="ti ti-x"></i>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-info py-2">
                                <i class="ti ti-info-circle me-1"></i>
                                Çalışanları seçin, izin türü/yıl/bakiye belirleyin. Zaten bakiyesi olanlar atlanır.
                            </div>

                            {{-- İzin Türü + Yıl + Bakiye --}}
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">İzin Türü <span class="text-danger">*</span></label>
                                    <select class="form-select {{ $errors->has('bulkLeaveTypeId') ? 'is-invalid' : '' }}" wire:model="bulkLeaveTypeId">
                                        <option value="">— Seçin —</option>
                                        @foreach($leaveTypes as $lt)
                                            <option value="{{ $lt->leave_type_id }}">{{ $lt->name }} (Varsayılan: {{ $lt->default_balance ?? '-' }})</option>
                                        @endforeach
                                    </select>
                                    @error('bulkLeaveTypeId')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Yıl <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control {{ $errors->has('bulkYear') ? 'is-invalid' : '' }}" wire:model="bulkYear" min="2020" max="2100">
                                    @error('bulkYear')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Toplam Bakiye <span class="text-danger">*</span></label>
                                    <input type="number" step="0.5" class="form-control {{ $errors->has('bulkTotalBalance') ? 'is-invalid' : '' }}" wire:model="bulkTotalBalance" placeholder="örn. 14">
                                    @error('bulkTotalBalance')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>

                            {{-- Çalışan Seçimi --}}
                            <div class="mb-2">
                                <label class="form-label fw-bold">
                                    Çalışan Seç <span class="text-danger">*</span>
                                    <span class="badge bg-primary ms-1">{{ count($bulkEmployeeIds) }} seçili</span>
                                </label>
                                @error('bulkEmployeeIds')<div class="text-danger small">{{ $message }}</div>@enderror
                            </div>

                            {{-- Arama + Departman Filtresi + Tümünü Seç --}}
                            <div class="d-flex gap-2 mb-2">
                                <input type="text" class="form-control form-control-sm" placeholder="Çalışan ara..." wire:model.live.debounce.300ms="bulkSearch">
                                <select class="form-select form-select-sm" style="width:auto;" wire:model.live="bulkFilterDepartment">
                                    <option value="">Tüm Departmanlar</option>
                                    @foreach(($departments ?? []) as $dept)
                                        <option value="{{ $dept }}">{{ $dept }}</option>
                                    @endforeach
                                </select>
                                <div class="form-check form-check-sm d-flex align-items-center" style="white-space:nowrap;">
                                    <input class="form-check-input" type="checkbox" id="bulk-select-all" wire:model.live="bulkSelectAll">
                                    <label class="form-check-label ms-1 fs-13" for="bulk-select-all">Tümünü Seç</label>
                                </div>
                            </div>

                            {{-- Çalışan Listesi --}}
                            <div class="border rounded" style="max-height: 300px; overflow-y: auto;">
                                @php $bulkData = $this->getBulkEmployeesPaginated(); @endphp
                                @foreach($bulkData['items'] as $emp)
                                    <div class="d-flex align-items-center px-3 py-2 border-bottom" style="cursor:pointer;" wire:click="toggleBulkEmployee({{ $emp->id }})">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" value="{{ $emp->id }}" wire:model.live="bulkEmployeeIds">
                                        </div>
                                        <div class="ms-2">
                                            <span class="fw-medium">{{ $emp->first_name }} {{ $emp->sur_name }}</span>
                                            <span class="text-muted small ms-1">({{ $emp->identity_no ?? '-' }})</span>
                                        </div>
                                    </div>
                                @endforeach
                                @if($bulkData['items']->isEmpty())
                                    <div class="text-center text-muted py-4">Çalışan bulunamadı.</div>
                                @endif
                            </div>

                            {{-- Sayfalama --}}
                            @if($bulkData['lastPage'] > 1)
                            <div class="d-flex align-items-center justify-content-between mt-2">
                                <small class="text-muted">
                                    Sayfa {{ $bulkPage }} / {{ $bulkData['lastPage'] }} ({{ $bulkData['total'] }} çalışan)
                                </small>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="bulkPrevPage" @if($bulkPage <= 1) disabled @endif>
                                        <i class="ti ti-chevron-left"></i>
                                    </button>
                                    @for($p = 1; $p <= $bulkData['lastPage']; $p++)
                                        @if($p == $bulkPage)
                                            <button type="button" class="btn btn-sm btn-primary" wire:click="bulkGoToPage({{ $p }})">{{ $p }}</button>
                                        @elseif($p == 1 || $p == $bulkData['lastPage'] || abs($p - $bulkPage) <= 1)
                                            <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="bulkGoToPage({{ $p }})">{{ $p }}</button>
                                        @elseif($p == 2 || $p == $bulkData['lastPage'] - 1)
                                            <span class="px-1">…</span>
                                        @endif
                                    @endfor
                                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="bulkNextPage" @if($bulkPage >= $bulkData['lastPage']) disabled @endif>
                                        <i class="ti ti-chevron-right"></i>
                                    </button>
                                </div>
                            </div>
                            @endif
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" wire:click="closeBulkModal">İptal</button>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="bulkAssign">
                                    <i class="ti ti-check me-1"></i>{{ count($bulkEmployeeIds) }} Çalışana Ata
                                </span>
                                <span wire:loading wire:target="bulkAssign">Atanıyor...</span>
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
                        <button type="button" class="btn-close custom-btn-close" wire:click="cancelDelete" aria-label="Close">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p>Bu izin bakiyesini silmek istediğinize emin misiniz?</p>
                        <p class="text-muted small">Bu işlem geri alınamaz.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="cancelDelete">İptal</button>
                        <button type="button" class="btn btn-danger" wire:click="delete" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="delete">Sil</span>
                            <span wire:loading wire:target="delete">Siliniyor...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>
