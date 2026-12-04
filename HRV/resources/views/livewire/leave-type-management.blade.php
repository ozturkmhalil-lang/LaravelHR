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

    {{-- ══════════ KURAL BİLGİSİ ══════════ --}}
    @if($ruleId)
        <div class="alert alert-info py-2 px-3 mb-3">
            <i class="ti ti-info-circle"></i>
            <small>Bu liste <strong>{{ $this->ruleName }}</strong> kuralına ait izin türlerini gösterir.</small>
        </div>
    @endif

    {{-- ══════════ İSTATİSTİK KARTLARI ══════════ --}}
    <div class="row g-3 mb-1">
        <div class="col-xl-3 col-md-6">
            <div class="card bg-blue-img">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                        <i class="ti ti-list text-info fs-18"></i>
                    </span>
                    <div class="text-end">
                        <p class="mb-1">Toplam</p>
                        <h4>{{ $this->totalStats['total'] }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card bg-green-img">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                        <i class="ti ti-check text-success fs-18"></i>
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
                        <i class="ti ti-calendar text-warning fs-18"></i>
                    </span>
                    <div class="text-end">
                        <p class="mb-1">Günlük</p>
                        <h4>{{ $this->totalStats['daily'] }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card bg-purple-img">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                        <i class="ti ti-clock text-purple fs-18"></i>
                    </span>
                    <div class="text-end">
                        <p class="mb-1">Saatlik</p>
                        <h4>{{ $this->totalStats['hourly'] }}</h4>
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
                    <h5 class="me-2">İzin Türleri</h5>
                    <span class="badge bg-primary-transparent me-2">Toplam : {{ $leaveTypes->total() }}</span>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-grow-1 flex-wrap">
                <div class="flex-grow-1" style="min-width:200px;">
                    <input type="text" class="form-control"
                           placeholder="İzin türü ara..."
                           wire:model.live.debounce.300ms="search">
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
                    <option value="inactive">Pasif</option>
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
                            <th style="cursor:pointer;" wire:click="sortByField('name')">
                                İzin Türü
                                @if($sortField === 'name')
                                    <i class="ti ti-caret-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                @endif
                            </th>
                            <th style="cursor:pointer; width:100px;" wire:click="sortByField('code')">
                                Kod
                                @if($sortField === 'code')
                                    <i class="ti ti-caret-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                @endif
                            </th>
                            <th style="width:100px;" class="text-center">Birim</th>
                            <th style="width:120px;" class="text-center">Gün Tipi</th>
                            <th style="width:110px;" class="text-center">Varsayılan</th>
                            <th style="width:110px;" class="text-center">Tahakkuk</th>
                            <th style="width:90px;" class="text-center">Durum</th>
                            <th style="width:100px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($leaveTypes as $type)
                            <tr wire:key="lt-{{ $type->leave_type_id }}">
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="avatar avatar-sm rounded-circle me-2 d-flex align-items-center justify-content-center"
                                              style="background:{{ $type->color ?? '#4A6CF7' }}1A; color:{{ $type->color ?? '#4A6CF7' }};">
                                            <i class="ti {{ $type->icon ?? 'ti-calendar' }}"></i>
                                        </span>
                                        <div>
                                            <span class="fw-medium d-block">{{ $type->name }}</span>
                                            @if($type->used_in_annual_leave)
                                                <small class="badge bg-primary-transparent text-primary">Yıllık İzin</small>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td><code>{{ $type->code }}</code></td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark">
                                        {{ $type->unit === 'hour' ? 'Saat' : 'Gün' }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $type->day_type === 'business_day' ? 'bg-info-transparent text-info' : 'bg-warning-transparent text-warning' }}">
                                        {{ $type->day_type === 'business_day' ? 'İş Günü' : 'Takvim' }}
                                    </span>
                                </td>
                                <td class="text-center">{{ number_format($type->default_days ?? 0, 1) }}</td>
                                <td class="text-center">
                                    <small class="text-muted">
                                        {{ match($type->accrual_period) {
                                            'daily'   => 'Günlük',
                                            'monthly' => 'Aylık',
                                            default   => 'Yıllık',
                                        } }}
                                    </small>
                                </td>
                                <td class="text-center">
                                    <div class="form-check form-switch d-inline-flex justify-content-center">
                                        <input class="form-check-input" type="checkbox"
                                               wire:click="toggleActive({{ $type->leave_type_id }})"
                                               {{ $type->is_active ? 'checked' : '' }}>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-icon d-inline-flex">
                                        <a href="javascript:void(0);"
                                           wire:click="editLeaveType({{ $type->leave_type_id }})"
                                           class="me-2" title="Düzenle">
                                            <i class="ti ti-edit"></i>
                                        </a>
                                        <a href="javascript:void(0);"
                                           wire:click="confirmDelete({{ $type->leave_type_id }})"
                                           title="Sil">
                                            <i class="ti ti-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">İzin türü bulunamadı.</td>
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

    {{-- ══════════ EKLEME / DÜZENLEME MODALI ══════════ --}}
    @if($modalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">

                    <div class="modal-header">
                        <h5 class="modal-title">
                            {{ $editMode ? 'İzin Türü Düzenle' : 'Yeni İzin Türü' }}
                        </h5>
                        <button type="button" class="btn-close custom-btn-close"
                                wire:click="closeModal" aria-label="Close">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>

                    {{-- ══ SEKMELER ══ --}}
                    <div class="px-3 pt-3">
                        <ul class="nav nav-tabs mb-0">
                            <li class="nav-item">
                                <a href="javascript:void(0);"
                                   class="nav-link {{ $activeTab === 'general' ? 'active' : '' }}"
                                   wire:click="$set('activeTab', 'general')">
                                    <i class="ti ti-info-circle"></i> Genel
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="javascript:void(0);"
                                   class="nav-link {{ $activeTab === 'calc' ? 'active' : '' }}"
                                   wire:click="$set('activeTab', 'calc')">
                                    <i class="ti ti-calculator"></i> Hesaplama
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="javascript:void(0);"
                                   class="nav-link {{ $activeTab === 'accrual' ? 'active' : '' }}"
                                   wire:click="$set('activeTab', 'accrual')">
                                    <i class="ti ti-calendar-stats"></i> Tahakkuk
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="javascript:void(0);"
                                   class="nav-link {{ $activeTab === 'rules' ? 'active' : '' }}"
                                   wire:click="$set('activeTab', 'rules')">
                                    <i class="ti ti-shield-check"></i> Kurallar
                                </a>
                            </li>
                        </ul>
                    </div>

                    <form wire:submit="save">
                        <div class="modal-body" style="max-height:60vh; overflow-y:auto;">

                            {{-- ══════════ SEKME 1: GENEL ══════════ --}}
                            @if($activeTab === 'general')
                                <div class="row" wire:key="tab-general">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Ad <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control @error('name') is-invalid @enderror"
                                               wire:model="name">
                                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Kod <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control @error('code') is-invalid @enderror"
                                               wire:model="code" placeholder="ANNUAL">
                                        @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Modül <span class="text-danger">*</span></label>
                                        <select class="form-select" wire:model="module">
                                            <option value="leave">İzin</option>
                                            <option value="attendance">Devam</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label d-block">Durum</label>
                                        <div class="form-check form-switch mt-2">
                                            <input class="form-check-input" type="checkbox"
                                                   wire:model="is_active" id="lt_active">
                                            <label class="form-check-label" for="lt_active">Aktif</label>
                                        </div>
                                    </div>

                                    {{-- RENK PALETİ --}}
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Renk</label>
                                        <div class="d-flex flex-wrap gap-2 p-2 border rounded" style="max-height:120px; overflow-y:auto;">
                                            @foreach($colorList as $hex => $colorName)
                                                @php
                                                    $isLight = in_array(strtoupper($hex), ['#FFC107', '#20C997', '#17A2B8'], true);
                                                    $isSelected = strtoupper($color) === strtoupper($hex);
                                                @endphp
                                                <button type="button"
                                                        class="btn p-0 border-0 d-flex align-items-center justify-content-center"
                                                        wire:click="$set('color', '{{ $hex }}')"
                                                        title="{{ $colorName }}"
                                                        style="width:30px; height:30px; border-radius:50%;
                                                               background:{{ $hex }};
                                                               {{ $isSelected ? 'box-shadow:0 0 0 2px #fff, 0 0 0 4px ' . $hex . ';' : '' }}">
                                                    @if($isSelected)
                                                        <i class="ti ti-check {{ $isLight ? 'text-dark' : 'text-white' }}" style="font-size:13px;"></i>
                                                    @endif
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>

                                    {{-- İKON --}}
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">İkon</label>
                                        <div class="d-flex flex-wrap gap-2 p-2 border rounded" style="max-height:120px; overflow-y:auto;">
                                            @foreach($iconList as $iconClass => $iconName)
                                                <button type="button"
                                                        class="btn btn-sm {{ $icon === $iconClass ? 'btn-primary' : 'btn-outline-secondary' }}"
                                                        wire:click="$set('icon', '{{ $iconClass }}')"
                                                        title="{{ $iconName }}"
                                                        style="width:34px; height:34px; padding:0;">
                                                    <i class="ti {{ $iconClass }}"></i>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                            {{-- ══════════ SEKME 2: HESAPLAMA ══════════ --}}
                            @elseif($activeTab === 'calc')
                                <div class="row" wire:key="tab-calc">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Birim <span class="text-danger">*</span></label>
                                        <select class="form-select" wire:model.live="unit">
                                            <option value="day">Günlük</option>
                                            <option value="hour">Saatlik</option>
                                        </select>
                                    </div>

                                    @if($unit === 'day')
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Gün Tipi <span class="text-danger">*</span></label>
                                            <select class="form-select" wire:model="day_type">
                                                <option value="business_day">İş Günü</option>
                                                <option value="calendar_day">Takvim Günü</option>
                                            </select>
                                        </div>
                                    @endif

                                    {{-- Varsayılan gün / saat --}}
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">
                                            Varsayılan {{ $unit === 'hour' ? 'Saat' : 'Gün' }}
                                        </label>
                                        <input type="number" step="0.5" min="0"
                                               class="form-control @error('default_days') is-invalid @enderror"
                                               wire:model="default_days">
                                        <small class="text-muted">
                                            @if($unit === 'hour')
                                                Bu izin türünde tanımlı varsayılan saat hakkı
                                            @else
                                                Kıdem kuralı tanımlanmazsa bu değer kullanılır
                                            @endif
                                        </small>
                                        @error('default_days') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    </div>

                                    {{-- Maks. bakiye --}}
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">
                                            Maks. Bakiye ({{ $unit === 'hour' ? 'saat' : 'gün' }})
                                        </label>
                                        <input type="number" step="0.5" min="0"
                                               class="form-control @error('max_balance') is-invalid @enderror"
                                               wire:model="max_balance"
                                               placeholder="Sınırsız">
                                        <small class="text-muted">
                                            Boş bırakılırsa sınırsız birikir. Değer girilirse, tahakkukta bu sınırı aşan günler <strong>yanar</strong>.
                                        </small>
                                        @error('max_balance') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    </div>

                                    {{-- Yaş istisnası + Yarım gün — sadece günlük --}}
                                    @if($unit === 'day')
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label d-block">Yaş İstisnası</label>
                                            <div class="form-check form-switch mt-2">
                                                <input class="form-check-input" type="checkbox"
                                                       wire:model="age_rule_enabled" id="lt_age">
                                                <label class="form-check-label" for="lt_age">
                                                    18 altı / 50 üstü → en az 20 gün
                                                </label>
                                            </div>
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <label class="form-label d-block">Yarım Gün Desteği</label>
                                            <div class="form-check form-switch mt-2">
                                                <input class="form-check-input" type="checkbox"
                                                       wire:model="allows_half_day" id="lt_half">
                                                <label class="form-check-label" for="lt_half">Yarım gün kullanılabilir</label>
                                            </div>
                                        </div>

                                        {{-- Kıdem kuralı --}}
                                        <div class="col-12 mb-3">
                                            <label class="form-label d-flex align-items-center justify-content-between">
                                                <span>Kıdeme Göre Gün</span>
                                                <button type="button" class="btn btn-sm btn-outline-primary"
                                                        wire:click="addSeniorityRule">
                                                    <i class="ti ti-plus"></i> Satır Ekle
                                                </button>
                                            </label>

                                            @if(empty($seniorityRules))
                                                <div class="alert alert-light py-2 px-3 mb-0">
                                                    <small class="text-muted">Kıdem kuralı tanımlanmadı — varsayılan gün kullanılır.</small>
                                                </div>
                                            @else
                                                <div class="table-responsive">
                                                    <table class="table table-sm table-bordered mb-0">
                                                        <thead class="thead-light">
                                                            <tr>
                                                                <th style="width:120px;">Min. Yıl</th>
                                                                <th style="width:120px;">Max. Yıl</th>
                                                                <th style="width:120px;">Gün</th>
                                                                <th style="width:60px;"></th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach($seniorityRules as $i => $row)
                                                                <tr wire:key="sr-{{ $i }}">
                                                                    <td>
                                                                        <input type="number" min="0" class="form-control form-control-sm"
                                                                               wire:model="seniorityRules.{{ $i }}.min_year">
                                                                    </td>
                                                                    <td>
                                                                        <input type="number" min="0" class="form-control form-control-sm"
                                                                               wire:model="seniorityRules.{{ $i }}.max_year"
                                                                               placeholder="Sınırsız">
                                                                    </td>
                                                                    <td>
                                                                        <input type="number" step="0.5" min="0" class="form-control form-control-sm"
                                                                               wire:model="seniorityRules.{{ $i }}.days">
                                                                    </td>
                                                                    <td class="text-center">
                                                                        <div class="action-icon d-inline-flex">
                                                                            <a href="javascript:void(0);"
                                                                               wire:click="removeSeniorityRule({{ $i }})"
                                                                               title="Sil">
                                                                                <i class="ti ti-trash"></i>
                                                                            </a>
                                                                        </div>
                                                                    </td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            {{-- ══════════ SEKME 3: TAHAKKUK ══════════ --}}
                            @elseif($activeTab === 'accrual')
                                @php
                                    $hasEntitlement = ((float) ($default_days ?? 0) > 0) || !empty($seniorityRules);

                                    $periodLabel = match($accrual_period) {
                                        'daily'   => 'gün',
                                        'monthly' => 'ay',
                                        default   => 'yıl',
                                    };
                                @endphp

                                @if($hasEntitlement)
                                    <div class="row" wire:key="tab-accrual">
                                        {{-- Hak Ediş Periyodu --}}
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Hak Ediş Periyodu <span class="text-danger">*</span></label>
                                            <select class="form-select @error('accrual_period') is-invalid @enderror"
                                                    wire:model.live="accrual_period">
                                                <option value="daily">Günlük</option>
                                                <option value="monthly">Aylık</option>
                                                <option value="yearly">Yıllık</option>
                                            </select>
                                            <small class="text-muted">Hakedişin hangi sıklıkta tahakkuk edeceği</small>
                                            @error('accrual_period') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                        </div>

                                        {{-- Ne Zaman Kullanılabilir --}}
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Ne Zaman Kullanılabilir <span class="text-danger">*</span></label>
                                            <select class="form-select @error('accrual_timing') is-invalid @enderror"
                                                    wire:model="accrual_timing">
                                                <option value="period_start">Dönem Başı ({{ $periodLabel }} başında kullanılabilir)</option>
                                                <option value="period_end">Dönem Sonu ({{ $periodLabel }} bitince kullanılabilir)</option>
                                            </select>
                                            <small class="text-muted">Bakiye dönem içinde ne zaman kullanılabilir</small>
                                            @error('accrual_timing') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                        </div>

                                        {{-- Dönem Başlangıcı --}}
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Dönem Başlangıcı <span class="text-danger">*</span></label>
                                            <select class="form-select @error('accrual_anchor') is-invalid @enderror"
                                                    wire:model.live="accrual_anchor">
                                                <option value="calendar_year">Takvim Başı (dönemler takvime göre başlar)</option>
                                                <option value="hire_date">İşe Başlama Tarihi (dönemler yıl dönümünde başlar)</option>
                                            </select>
                                            <small class="text-muted">Tahakkuk döneminin başlangıç noktası</small>
                                            @error('accrual_anchor') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                        </div>

                                        {{-- İlk Hak Ediş İçin Min. Süre --}}
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">İlk Hak Ediş İçin Min. Süre (gün)</label>
                                            <input type="number" min="0" max="3650"
                                                   class="form-control @error('min_seniority_days') is-invalid @enderror"
                                                   wire:model.live="min_seniority_days">
                                            <small class="text-muted">
                                                <strong>0</strong> = hemen hak eder &nbsp;·&nbsp;
                                                <strong>30</strong> = 1 ay &nbsp;·&nbsp;
                                                <strong>365</strong> = 1 yıl
                                            </small>
                                            @error('min_seniority_days') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                        </div>

                                        {{-- Uyarı --}}
                                        @if($accrual_anchor === 'calendar_year' && (int) $min_seniority_days > 0)
                                            <div class="col-12 mb-3">
                                                <div class="alert alert-warning py-2 px-3 mb-0">
                                                    <small>
                                                        <i class="ti ti-alert-triangle"></i>
                                                        <strong>Takvim Başı + Minimum Kıdem</strong> birlikte kullanılırsa,
                                                        çalışan kıdemi dolduktan sonra bir sonraki dönem başlangıcını bekler.
                                                        Yıllık izin için <strong>İşe Başlama Tarihi</strong> önerilir.
                                                    </small>
                                                </div>
                                            </div>
                                        @endif
                                        {{-- ══ ÖNİZLEME — BURAYA ══ --}}
                                        <div class="col-12 mt-2">
                                            @php $p = $this->accrualPreview; @endphp
                                            <div class="alert alert-info py-2 px-3 mb-0">
                                                <small>
                                                    <i class="ti ti-info-circle"></i>
                                                    <strong>Örnek hesap</strong> — 6 ay önce işe girmiş bir çalışan için:
                                                    <br>
                                                    <span class="ms-3">
                                                        İşe giriş: <strong>{{ $p['hire']->format('d.m.Y') }}</strong>
                                                    </span>
                                                    <br>
                                                    <span class="ms-3">
                                                        İlk hak ediş: <strong>{{ $p['first_accrual']->format('d.m.Y') }}</strong>
                                                        ({{ $p['wait_days'] }} gün sonra)
                                                    </span>
                                                    <br>
                                                    <span class="ms-3">
                                                        Verilecek: <strong>{{ number_format($p['days'], 1) }} {{ $unit === 'hour' ? 'saat' : 'gün' }}</strong>
                                                    </span>
                                                    <br>
                                                    <span class="ms-3">
                                                        Sonraki: <strong>{{ $p['next_accrual']->format('d.m.Y') }}</strong>
                                                    </span>
                                                </small>
                                            </div>
                                        </div>
                                        {{-- ══ ÖNİZLEME SONU ══ --}}


                                    </div>
                                @else
                                    <div class="alert alert-light py-3 px-3 mb-0">
                                        <small class="text-muted">
                                            <i class="ti ti-info-circle"></i>
                                            Hakediş tanımlanmadığı için tahakkuk ayarları gerekmiyor.
                                            <strong>Hesaplama</strong> sekmesinde varsayılan gün veya kıdem kuralı girerseniz bu alanlar açılır.
                                        </small>
                                    </div>
                                @endif






                            {{-- ══════════ SEKME 4: KURALLAR ══════════ --}}
                            @elseif($activeTab === 'rules')
                                <div class="row" wire:key="tab-rules">
                                    {{-- Eksi bakiye --}}
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">
                                            Eksi Bakiye Hakkı ({{ $unit === 'hour' ? 'saat' : 'gün' }})
                                        </label>
                                        <input type="number" step="0.5" min="0"
                                               class="form-control @error('negative_days') is-invalid @enderror"
                                               wire:model="negative_days"
                                               @disabled($negative_unlimited)>
                                        <small class="text-muted">
                                            Boş = eksi bakiye yok
                                        </small>
                                        @error('negative_days') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    </div>

                                    <div class="col-md-4 mb-3">
                                        <label class="form-label d-block">Sınırsız Eksi Bakiye</label>
                                        <div class="form-check form-switch mt-2">
                                            <input class="form-check-input" type="checkbox"
                                                   wire:model.live="negative_unlimited" id="lt_neg_unlim">
                                            <label class="form-check-label" for="lt_neg_unlim">
                                                Limitsiz
                                            </label>
                                        </div>
                                    </div>

                                    {{-- Min. talep süresi --}}
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">
                                            Min. Talep Süresi ({{ $unit === 'hour' ? 'saat' : 'gün' }})
                                        </label>
                                        <input type="number" step="0.5" min="0"
                                               class="form-control @error('min_request_days') is-invalid @enderror"
                                               wire:model="min_request_days"
                                               placeholder="Sınır yok">
                                        <small class="text-muted">Boş = sınır yok</small>
                                        @error('min_request_days') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    </div>

                                    {{-- Önceden bildirim --}}
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Önceden Bildirim (gün)</label>
                                        <input type="number" min="0" max="365"
                                               class="form-control @error('advance_notice_days') is-invalid @enderror"
                                               wire:model="advance_notice_days">
                                        <small class="text-muted">0 = sınır yok</small>
                                        @error('advance_notice_days') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    </div>

                                    {{-- Tik alanları --}}
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label d-block">Belge İbrazı</label>
                                        <div class="form-check form-switch mt-2">
                                            <input class="form-check-input" type="checkbox"
                                                   wire:model="requires_document" id="lt_doc">
                                            <label class="form-check-label" for="lt_doc">
                                                Belge gerekli
                                            </label>
                                        </div>
                                    </div>

                                    <div class="col-md-4 mb-3">
                                        <label class="form-label d-block">Yerine Bakacak Kişi</label>
                                        <div class="form-check form-switch mt-2">
                                            <input class="form-check-input" type="checkbox"
                                                   wire:model="requires_substitute" id="lt_sub">
                                            <label class="form-check-label" for="lt_sub">
                                                Zorunlu
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label d-block">Geriye Dönük Talep</label>
                                        <div class="form-check form-switch mt-2">
                                            <input class="form-check-input" type="checkbox"
                                                wire:click="$toggle('allows_backdated')"
                                                {{ !$allows_backdated ? 'checked' : '' }}
                                                id="lt_back">
                                            <label class="form-check-label" for="lt_back">
                                                İzin verilmez
                                            </label>
                                        </div>
                                        <small class="text-muted">
                                            Kapalıysa geriye dönük talep yapılabilir
                                        </small>
                                    </div>
                                    {{-- Onay Gereksinimi --}}
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label d-block">Onay Gereksinimi</label>
                                        <div class="form-check form-switch mt-2">
                                            <input class="form-check-input" type="checkbox"
                                                   wire:model.live="requires_approval" id="lt_approval">
                                            <label class="form-check-label" for="lt_approval">
                                                Onay gerekli
                                            </label>
                                        </div>
                                        <small class="text-muted">
                                            Kapalıysa talep otomatik onaylanır
                                        </small>
                                    </div>

                                    {{-- Otomatik Onay Süresi --}}
                                    @if($requires_approval)
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Otomatik Onay Süresi (gün)</label>
                                            <input type="number" min="0" max="365"
                                                   class="form-control @error('auto_approve_after_days') is-invalid @enderror"
                                                   wire:model="auto_approve_after_days"
                                                   placeholder="Manuel onay">
                                            <small class="text-muted">
                                                Boş = manuel onay<br>
                                                Değer girilirse, bu süre sonunda otomatik onaylanır
                                            </small>
                                            @error('auto_approve_after_days') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                        </div>
                                    @endif


                                        {{-- Yıllık İzin Hesabı --}}
                                        @php
                                            $annualTypeId  = $this->currentAnnualTypeId;
                                            $isThisAnnual  = $annualTypeId && (int) $annualTypeId === (int) $leave_type_id;
                                            $isOtherAnnual = $annualTypeId && (int) $annualTypeId !== (int) $leave_type_id;
                                        @endphp

                                        @if(!$isOtherAnnual)
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label d-block">Yıllık İzin Hesabı</label>

                                                <div class="form-check form-switch mt-2">
                                                    <input class="form-check-input" type="checkbox"
                                                        wire:model="used_in_annual_leave" id="lt_annual"
                                                        @disabled($isThisAnnual)>
                                                    <label class="form-check-label" for="lt_annual">
                                                        Kullanılsın
                                                    </label>
                                                </div>

                                                @if($isThisAnnual)
                                                    <small class="text-muted d-block mb-2">
                                                        <i class="ti ti-lock"></i>
                                                        Bu tür yıllık izin olarak tanımlı
                                                    </small>

                                                    @php $impact = $this->annualTypeImpact; @endphp

                                                    @if($impact['can_remove'])
                                                        <button type="button"
                                                                class="btn btn-sm btn-outline-danger"
                                                                wire:click="confirmRemoveAnnualType">
                                                            <i class="ti ti-x"></i> Yıllık İzin Tanımını Kaldır
                                                        </button>
                                                    @else
                                                        <div class="alert alert-warning py-2 px-3 mb-0">
                                                            <small>
                                                                <i class="ti ti-alert-triangle"></i>
                                                                Bu türde <strong>{{ $impact['balances'] }} bakiye</strong> ve
                                                                <strong>{{ $impact['leaves'] }} izin</strong> kaydı var.
                                                                Yıllık izin tanımı kaldırılamaz.
                                                            </small>
                                                        </div>
                                                    @endif
                                                @else
                                                    <small class="text-muted">
                                                        Sadece bir izin türü yıllık izin olarak işaretlenebilir
                                                    </small>
                                                @endif
                                            </div>
                                        @else
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label d-block">Yıllık İzin Hesabı</label>
                                                <div class="alert alert-light py-2 px-3 mb-0">
                                                    <small class="text-muted">
                                                        <i class="ti ti-info-circle"></i>
                                                        Yıllık izin türü başka bir kayıtta tanımlı.
                                                    </small>
                                                </div>
                                            </div>
                                        @endif

                                </div>

                            @endif
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" wire:click="closeModal">
                                Vazgeç
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <span wire:loading.remove wire:target="save">{{ $editMode ? 'Güncelle' : 'Kaydet' }}</span>
                                <span wire:loading wire:target="save">İşleniyor...</span>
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
                        <h5 class="modal-title">İzin Türünü Sil</h5>
                        <button type="button" class="btn-close custom-btn-close"
                                wire:click="cancelDelete" aria-label="Close">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-0">Bu izin türünü silmek istediğinizden emin misiniz?</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" wire:click="cancelDelete">Vazgeç</button>
                        <button type="button" class="btn btn-danger" wire:click="deleteLeaveType">Sil</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
    {{-- ══════════ YILLIK İZİN TANIMI KALDIRMA ONAYI — BURAYA ══════════ --}}
    @if($confirmRemoveAnnual)
        <div class="modal fade show d-block" tabindex="-1" style="background:rgba(0,0,0,.5); z-index:1060;">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Yıllık İzin Tanımını Kaldır</h5>
                        <button type="button" class="btn-close custom-btn-close"
                                wire:click="cancelRemoveAnnual" aria-label="Close">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="d-flex align-items-start gap-3">
                            <i class="ti ti-alert-triangle text-warning fs-24"></i>
                            <div>
                                <p class="mb-2">
                                    Bu türün <strong>"Yıllık İzin"</strong> tanımı kaldırılacak.
                                </p>
                                <p class="mb-0 text-muted small">
                                    Bu türde bakiye veya izin kaydı bulunmadığı için işlem güvenli.
                                    Kaldırdıktan sonra başka bir türü yıllık izin olarak işaretleyebilirsiniz.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" wire:click="cancelRemoveAnnual">
                            Vazgeç
                        </button>
                        <button type="button" class="btn btn-danger" wire:click="removeAnnualType">
                            <i class="ti ti-check"></i> Evet, Kaldır
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
