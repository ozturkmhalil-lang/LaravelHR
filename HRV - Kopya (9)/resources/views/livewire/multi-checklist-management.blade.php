<div>
    <div>
    @if (session('message'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    {{-- Sekmeler (dinamik) --}}
    <ul class="nav nav-tabs mb-3">
        @foreach($this->lists as $list)
            <li class="nav-item">
                <a class="nav-link {{ $type === $list->code ? 'active' : '' }}"
                href="javascript:void(0);"
                wire:click="switchType('{{ $list->code }}')">
                    <i class="{{ $list->icon }} me-1"></i> {{ $list->name }}
                </a>
            </li>
        @endforeach
    </ul>
    {{-- Araç çubuğu --}}
    <div class="card mb-3">
        <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-primary" wire:click="openEmployeeModal">
                    <i class="ti ti-users-plus"></i> Çalışan Seç
                    @if(count($employeeIds) > 0)
                        <span class="badge bg-white text-primary ms-1">{{ count($employeeIds) }}</span>
                    @endif
                </button>

                @if(count($employeeIds) > 0)
                    <button type="button" class="btn btn-outline-secondary" wire:click="clearEmployees">
                        <i class="ti ti-x"></i> Temizle
                    </button>
                @endif
            </div>

            <div class="d-flex align-items-center gap-2">
                <span class="text-muted fs-13">{{ $this->title }}</span>
                @if(count($employeeIds) > 0)
                    <button type="button" class="btn btn-primary" wire:click="save" wire:loading.attr="disabled">
                        <i class="ti ti-device-floppy"></i>
                        <span wire:loading.remove wire:target="save">Kaydet</span>
                        <span wire:loading wire:target="save">Kaydediliyor...</span>
                    </button>
                @endif
            </div>
        </div>
    </div>

    @if(count($employeeIds) === 0)
        <div class="card">
            <div class="card-body text-center py-5">
                <span class="avatar avatar-xl bg-primary-transparent rounded-circle mb-3">
                    <i class="ti ti-users fs-36 text-primary"></i>
                </span>
                <h5>Çalışan Seçin</h5>
                <p class="text-muted mb-3">Çoklu doldurma için yukarıdaki <strong>Çalışan Seç</strong> butonunu kullanın.</p>
                <button type="button" class="btn btn-primary" wire:click="openEmployeeModal">
                    <i class="ti ti-users-plus"></i> Çalışan Seç
                </button>
            </div>
        </div>
    @else
        {{-- Matris --}}
        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0" style="min-width: max-content;">
                        <thead class="thead-light">
                            <tr>
                                <th style="min-width:260px; position:sticky; left:0; background:#f8f9fa; z-index:2;">
                                    Kalem
                                </th>
                                @foreach($this->employees as $emp)
                                    <th class="text-center" style="min-width:130px;">
                                        <div class="d-flex flex-column align-items-center">
                                            <span class="fw-semibold fs-13">{{ $emp->first_name }} {{ $emp->sur_name }}</span>
                                            <small class="text-muted fs-11">{{ $emp->employee_id }}</small>

                                            {{-- Doluluk --}}
                                            <div class="w-100 mt-2" style="min-width:100px;">
                                                <div class="d-flex justify-content-between fs-11 mb-1">
                                                    <span class="text-muted">{{ $this->progress[$emp->id]['done'] }}/{{ $this->progress[$emp->id]['total'] }}</span>
                                                    <span class="fw-bold {{ $this->progress[$emp->id]['percent'] == 100 ? 'text-success' : 'text-primary' }}">
                                                        {{ $this->progress[$emp->id]['percent'] }}%
                                                    </span>
                                                </div>
                                                <div class="progress" style="height:5px;">
                                                    <div class="progress-bar {{ $this->progress[$emp->id]['percent'] == 100 ? 'bg-success' : 'bg-primary' }}"
                                                         style="width: {{ $this->progress[$emp->id]['percent'] }}%"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($this->items as $item)
                                <tr wire:key="mrow-{{ $item->checklist_item_id }}">
                                    <td style="position:sticky; left:0; background:#fff; z-index:1;">
                                        <div class="d-flex align-items-center">
                                            <span class="badge bg-light text-dark me-2">{{ $item->sort_order }}</span>
                                            <div>
                                                <span class="fs-14 fw-medium">{{ $item->name }}</span>
                                                @if($item->is_required)
                                                    <span class="badge bg-danger-transparent text-danger ms-1">Zorunlu</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>

                                    @foreach($this->employees as $emp)
                                        @php
                                            $checked = !empty($this->matrix[$item->checklist_item_id][$emp->id]);
                                        @endphp
                                        <td class="text-center {{ $checked ? 'table-success' : '' }}">
                                            <div class="form-check form-check-md d-inline-flex justify-content-center">
                                                <input class="form-check-input"
                                                       type="checkbox"
                                                       wire:key="mchk-{{ $item->checklist_item_id }}-{{ $emp->id }}"
                                                       wire:click="toggleCell({{ $item->checklist_item_id }}, {{ $emp->id }})"
                                                       @checked($checked)>
                                            </div>
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ count($employeeIds) + 1 }}" class="text-center text-muted py-4">
                                        Bu liste için tanımlı kalem bulunamadı.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($this->items->count() > 0)
                <div class="card-footer d-flex justify-content-end">
                    <button type="button" class="btn btn-primary" wire:click="save" wire:loading.attr="disabled">
                        <i class="ti ti-device-floppy"></i>
                        <span wire:loading.remove wire:target="save">Kaydet</span>
                        <span wire:loading wire:target="save">Kaydediliyor...</span>
                    </button>
                </div>
            @endif
        </div>
    @endif

    {{-- Çalışan Seçim Modalı --}}
    @if ($employeeModalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            Çalışan Seç
                            <span class="badge bg-primary ms-2">{{ count($tempSelected) }} / {{ \App\Livewire\MultiChecklistManagement::MAX_EMPLOYEES }}</span>
                        </h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="closeEmployeeModal" aria-label="Close">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>

                    <div class="modal-body">
                        {{-- Arama --}}
                        <div class="mb-3">
                            <input type="text"
                                   class="form-control"
                                   placeholder="Ad Soyad veya çalışan no ara..."
                                   wire:model.live.debounce.400ms="employeeSearch"
                                   autocomplete="off">
                        </div>

                        {{-- Filtreler --}}
                        <div class="row g-2 mb-3">
                            {{-- 1. SATIR --}}
                            <div class="col-md-3">
                                <label class="form-label fs-12 mb-1">Durum</label>
                                <select class="form-select form-select-sm" wire:model.live="filterStatus">
                                    <option value="">Tümü (aktif + pasif)</option>
                                    <option value="active">Sadece Aktif</option>
                                    <option value="inactive">Sadece İşten Ayrılan</option>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fs-12 mb-1">Görev Yeri</label>
                                <select class="form-select form-select-sm" wire:model.live="filterDepartment">
                                    <option value="">Tümü</option>
                                    @foreach($this->departments as $dept)
                                        <option value="{{ $dept }}">{{ $dept }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fs-12 mb-1">İşe Giriş (Başlangıç)</label>
                                <input type="date" class="form-control form-control-sm" wire:model.live="filterHiredFrom">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fs-12 mb-1">İşe Giriş (Bitiş)</label>
                                <input type="date" class="form-control form-control-sm" wire:model.live="filterHiredTo">
                            </div>

                            {{-- 2. SATIR --}}
                            <div class="col-md-3">
                                <label class="form-label fs-12 mb-1">İşten Çıkış (Başlangıç)</label>
                                <input type="date" class="form-control form-control-sm" wire:model.live="filterTerminatedFrom">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fs-12 mb-1">İşten Çıkış (Bitiş)</label>
                                <input type="date" class="form-control form-control-sm" wire:model.live="filterTerminatedTo">
                            </div>

                            <div class="col-md-6 d-flex align-items-end">
                                <button type="button" class="btn btn-outline-secondary btn-sm w-100" wire:click="resetFilters">
                                    <i class="ti ti-filter-off"></i> Filtreleri Temizle
                                </button>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <small class="text-muted">{{ $this->searchResults->count() }} sonuç</small>
                        </div>

                        <div class="list-group" style="max-height:360px; overflow-y:auto;">
                            @forelse($this->searchResults as $emp)
                                @php $isSelected = in_array($emp->id, $tempSelected); @endphp
                                <button type="button"
                                        class="list-group-item list-group-item-action d-flex align-items-center {{ $isSelected ? 'active' : '' }}"
                                        wire:click="toggleTempEmployee({{ $emp->id }})">
                                    <span class="form-check form-check-md me-2">
                                        <input class="form-check-input" type="checkbox" @checked($isSelected) readonly>
                                    </span>
                                    <span class="flex-grow-1 text-start">
                                        <span class="d-block fw-medium">
                                            {{ $emp->first_name }} {{ $emp->sur_name }}
                                            @if($emp->getRawOriginal('is_active') !== 'active')
                                                <span class="badge bg-danger-transparent text-danger ms-1">Pasif</span>
                                            @endif
                                        </span>
                                        <small class="{{ $isSelected ? 'text-white-50' : 'text-muted' }}">
                                            {{ $emp->employee_id }}{{ $emp->main_department_id ? ' · ' . $emp->main_department_id : '' }}
                                            @if($emp->termination_date)
                                                · Çıkış: {{ \Carbon\Carbon::parse($emp->termination_date)->format('d.m.Y') }}
                                            @endif
                                        </small>
                                    </span>
                                </button>
                            @empty
                                <div class="list-group-item text-muted">Sonuç bulunamadı.</div>
                            @endforelse
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeEmployeeModal">İptal</button>
                        <button type="button" class="btn btn-primary" wire:click="applyEmployees">
                            <i class="ti ti-check"></i> Uygula ({{ count($tempSelected) }})
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>
</div>
