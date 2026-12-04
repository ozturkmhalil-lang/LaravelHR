<div>
    {{-- ══════════ FLASH ══════════ --}}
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

    {{-- ══════════ KURAL LİSTESİ ══════════ --}}
    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h5 class="mb-0">İzin Kuralları</h5>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-primary" wire:click="openAssignModal">
                    <i class="ti ti-users-plus"></i> Çalışanlara Ata
                </button>
                <button type="button" class="btn btn-primary" wire:click="openModal">
                    <i class="ti ti-plus"></i> Yeni Kural
                </button>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th style="width:40px;"></th>
                            <th>Kural Adı</th>
                            <th>Açıklama</th>
                            <th class="text-center" style="width:110px;">İzin Türü</th>
                            <th class="text-center" style="width:100px;">Durum</th>
                            <th style="width:140px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($this->rules_list as $rule)
                            <tr class="{{ $selectedRuleId === $rule->id ? 'table-active' : '' }}"
                                wire:key="rule-{{ $rule->id }}">
                                <td class="text-center">
                                    <a href="javascript:void(0);" wire:click="selectRule({{ $rule->id }})">
                                        <i class="ti ti-chevron-{{ $selectedRuleId === $rule->id ? 'down' : 'right' }}"></i>
                                    </a>
                                </td>
                                <td>
                                    <a href="javascript:void(0);" wire:click="selectRule({{ $rule->id }})"
                                       class="fw-medium text-decoration-none">
                                        {{ $rule->name }}
                                    </a>
                                    <small class="text-muted d-block">{{ $rule->code }}</small>
                                    @if($rule->is_default)
                                        <span class="badge bg-info-transparent text-info mt-1">Genel</span>
                                    @endif
                                </td>
                                <td class="text-muted">{{ $rule->description ?: '—' }}</td>
                                <td class="text-center">
                                    <span class="badge bg-primary-transparent text-primary">
                                        {{ $rule->leave_types_count }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    @if($rule->is_active)
                                        <span class="badge bg-success-transparent text-success">Aktif</span>
                                    @else
                                        <span class="badge bg-secondary-transparent text-secondary">Pasif</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="action-icon d-inline-flex">
                                        <a href="javascript:void(0);" wire:click="openModal({{ $rule->id }})"
                                           class="me-2" title="Düzenle">
                                            <i class="ti ti-edit"></i>
                                        </a>
                                        <a href="javascript:void(0);" wire:click="toggleActive({{ $rule->id }})"
                                           class="me-2" title="{{ $rule->is_active ? 'Pasife al' : 'Aktifleştir' }}">
                                            <i class="ti ti-{{ $rule->is_active ? 'toggle-right' : 'toggle-left' }}"></i>
                                        </a>
                                        <a href="javascript:void(0);" wire:click="confirmDelete({{ $rule->id }})"
                                           title="Sil">
                                            <i class="ti ti-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    Henüz kural tanımlanmamış.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ══════════ SEÇİLİ KURALIN İZİN TÜRLERİ ══════════ --}}
    @if($this->selectedRule)
        <div class="card mt-3">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="ti ti-list"></i>
                    {{ $this->selectedRule->name }} — İzin Türleri
                </h6>
            </div>
            <div class="card-body">
                <livewire:leave-type-management
                    :rule-id="$selectedRuleId"
                    :key="'types-rule-' . $selectedRuleId" />
            </div>
        </div>
    @endif

    {{-- ══════════ YENİ/DÜZENLE MODALI ══════════ --}}
    @if($modalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            {{ $editMode ? 'Kural Düzenle' : 'Yeni Kural' }}
                        </h5>
                        <button type="button" class="btn-close custom-btn-close"
                                wire:click="closeModal" aria-label="Close">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>

                    <form wire:submit="save">
                        <div class="modal-body">
                            @php
                                $defaultRuleId    = $this->currentDefaultRuleId;
                                $isThisDefault    = $defaultRuleId && (int) $defaultRuleId === (int) $rule_id;
                                $isOtherDefault   = $defaultRuleId && (int) $defaultRuleId !== (int) $rule_id;
                                $anyAssigned      = $this->anyEmployeeAssigned;
                                $canChangeDefault = !$isThisDefault && !$anyAssigned;
                            @endphp

                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Kod <span class="text-danger">*</span></label>
                                    <input type="text"
                                           class="form-control @error('code') is-invalid @enderror"
                                           wire:model="code"
                                           placeholder="TR-LAW">
                                    @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-8 mb-3">
                                    <label class="form-label">Kural Adı <span class="text-danger">*</span></label>
                                    <input type="text"
                                           class="form-control @error('name') is-invalid @enderror"
                                           wire:model="name"
                                           placeholder="Türkiye İş Kanunu">
                                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-12 mb-3">
                                    <label class="form-label">Açıklama</label>
                                    <textarea class="form-control" rows="3"
                                              wire:model="description"
                                              placeholder="Bu kuralın kapsamı..."></textarea>
                                </div>

                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Sıra</label>
                                    <input type="number" class="form-control"
                                           wire:model="sort_order" min="0">
                                </div>

                                {{-- Durum --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label d-block">Durum</label>
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox"
                                               wire:model="is_active" id="rule_active">
                                        <label class="form-check-label" for="rule_active">Aktif</label>
                                    </div>
                                </div>

                                {{-- Genel Kural --}}
                                @if(!$isOtherDefault)
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label d-block">Genel Kural</label>
                                        <div class="form-check form-switch mt-2">
                                            <input class="form-check-input" type="checkbox"
                                                   wire:model="is_default" id="rule_default"
                                                   @disabled(!$canChangeDefault)>
                                            <label class="form-check-label" for="rule_default">
                                                Varsayılan
                                            </label>
                                        </div>
                                        <small class="text-muted">
                                            @if($isThisDefault)
                                                <i class="ti ti-lock"></i>
                                                Bu kural genel kural — değiştirilemez
                                            @elseif($anyAssigned)
                                                <i class="ti ti-lock"></i>
                                                Çalışanlara kural atanmış — genel kural değiştirilemez
                                            @else
                                                Kuralı olmayan çalışanlara uygulanır
                                            @endif
                                        </small>
                                    </div>
                                @else
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label d-block">Genel Kural</label>
                                        <div class="alert alert-light py-2 px-3 mb-0">
                                            <small class="text-muted">
                                                <i class="ti ti-info-circle"></i>
                                                Genel kural başka bir kayıtta tanımlı.
                                            </small>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" wire:click="closeModal">Vazgeç</button>
                            <button type="submit" class="btn btn-primary">
                                {{ $editMode ? 'Güncelle' : 'Kaydet' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════ SİLME MODALI ══════════ --}}
    @if($deleteModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Kuralı Sil</h5>
                        <button type="button" class="btn-close custom-btn-close"
                                wire:click="cancelDelete" aria-label="Close">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-0">Bu kuralı silmek istediğinize emin misiniz?</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" wire:click="cancelDelete">Vazgeç</button>
                        <button type="button" class="btn btn-danger" wire:click="deleteRule">Sil</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════ ÇALIŞANLARA KURAL ATA ══════════ --}}
    @if($assignModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background:rgba(0,0,0,.5); z-index:1050;">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">

                    <div class="modal-header">
                        <h5 class="modal-title">Çalışanlara Kural Ata</h5>
                        <button type="button" class="btn-close custom-btn-close"
                                wire:click="closeAssignModal" aria-label="Close">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>

                    <div class="modal-body">

                        {{-- Kural seçimi --}}
                        <div class="mb-3">
                            <label class="form-label">Kural <span class="text-danger">*</span></label>
                            <select class="form-select @error('assignRuleId') is-invalid @enderror"
                                    wire:model.live="assignRuleId">
                                <option value="">Seçiniz</option>
                                @foreach($this->rules_list as $rule)
                                    <option value="{{ $rule->id }}">
                                        {{ $rule->name }} ({{ $rule->code }})
                                    </option>
                                @endforeach
                            </select>
                            @error('assignRuleId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        {{-- Filtreler --}}
                        <div class="row g-2 mb-3">
                            <div class="col-md-7">
                                <input type="text" class="form-control"
                                       placeholder="Ad, soyad veya sicil no ara..."
                                       wire:model.live.debounce.300ms="assignSearch">
                            </div>
                            <div class="col-md-5">
                                <select class="form-select" wire:model.live="assignDepartment">
                                    <option value="">Tüm Departmanlar</option>
                                    @foreach($this->assignDepartments as $dept)
                                        <option value="{{ $dept }}">{{ $dept }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        {{-- Uyarı --}}
                        <div class="alert alert-warning py-2 px-3">
                            <small>
                                <i class="ti ti-alert-triangle"></i>
                                Zaten bir kurala atanmış çalışanların kuralı <strong>değiştirilecek</strong>.
                                Mevcut bakiyeleri korunur, gelecek tahakkuklar yeni kurala göre yapılır.
                            </small>
                        </div>

                        {{-- Çalışan listesi --}}
                        <div class="table-responsive" style="max-height:340px; overflow-y:auto;">
                            <table class="table table-sm table-bordered mb-0">
                                <thead class="thead-light" style="position:sticky; top:0;">
                                    <tr>
                                        <th style="width:40px;" class="text-center">
                                            <input type="checkbox"
                                                class="form-check-input"
                                                wire:click="toggleSelectAll"
                                                {{ $assignSelectAll ? 'checked' : '' }}
                                                title="Filtreye uyan tüm çalışanları seç">
                                        </th>
                                        <th>Çalışan</th>
                                        <th>Departman</th>
                                        <th>Mevcut Kural</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($this->assignEmployees as $emp)
                                        @php $hasRule = (bool) $emp->leave_rule_id; @endphp
                                        <tr class="{{ $hasRule ? 'table-secondary' : '' }}">
                                            <td class="text-center">
                                                <input type="checkbox"
                                                       class="form-check-input"
                                                       wire:click="toggleAssignEmployee({{ $emp->id }})"
                                                       {{ in_array($emp->id, array_map('intval', $assignEmployeeIds), true) ? 'checked' : '' }}>
                                            </td>
                                            <td>
                                                {{ $emp->first_name }} {{ $emp->sur_name }}
                                                <small class="text-muted d-block">{{ $emp->employee_id }}</small>
                                            </td>
                                            <td>{{ $emp->main_department_id ?: '—' }}</td>
                                            <td>
                                                @if($hasRule)
                                                    <span class="badge bg-secondary-transparent text-secondary">
                                                        {{ $emp->leaveRule->name ?? '—' }}
                                                    </span>
                                                @else
                                                    <span class="badge bg-warning-transparent text-warning">
                                                        Atanmamış
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-3">
                                                Çalışan bulunamadı.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                                <div class="d-flex align-items-center justify-content-between mt-3 flex-wrap gap-2">
                                    <small class="text-muted">
                                        Toplam <strong>{{ $this->assignEmployees->total() }}</strong> çalışan
                                    </small>
                                    {{ $this->assignEmployees->links('livewire::bootstrap') }}
                                </div>
                        </div>

                        @error('assignEmployeeIds')
                            <div class="text-danger small mt-2">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="modal-footer">
                        <span class="text-muted me-auto">
                            @if(count($assignEmployeeIds) > 0)
                                <strong>{{ count($assignEmployeeIds) }}</strong> çalışan seçildi
                                @if($assignSelectAll)
                                    <span class="badge bg-info-transparent text-info ms-1">Tümü</span>
                                @endif
                            @else
                                Çalışan seçilmedi
                            @endif
                        </span>
                        <button type="button" class="btn btn-light" wire:click="closeAssignModal">
                            Vazgeç
                        </button>
                        <button type="button" class="btn btn-primary"
                                wire:click="applyAssignment"
                                wire:loading.attr="disabled"
                                wire:target="applyAssignment">
                            <span wire:loading.remove wire:target="applyAssignment">
                                <i class="ti ti-check"></i> Ata
                            </span>
                            <span wire:loading wire:target="applyAssignment">
                                <span class="spinner-border spinner-border-sm me-1"></span>
                                Atanıyor...
                            </span>
                        </button>
                    </div>

                </div>
            </div>
        </div>
    @endif

</div>
