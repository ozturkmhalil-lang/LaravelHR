{{--
|--------------------------------------------------------------------------
| EmployeeManager Livewire Component View
|--------------------------------------------------------------------------
|
| Tüm CRUD işlemleri (listele, ekle, düzenle, sil) bu dosya içinde
| modal popup'lar ile yapılır. Hiçbir jQuery/AJAX kullanılmaz.
| Tüm interaktivite Livewire wire: direktifleri ile sağlanır.
|
| İkonlar: Tabler Icons (ti ti-*) — Bootstrap Icons DEĞİL.
| Sıralama: sortByField() — sortField + sortDirection
| İstatistikler: render() içinden geliyor (Controller'dan DEĞİL).
| is_active: getRawOriginal('is_active') ile raw ENUM okunur.
| Modal: 3 sekmeli — İstihdam, Kişisel, Sistem
|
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
    <div class="row g-3 mb-1">
        {{-- Toplam Çalışan --}}
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center overflow-hidden">
                        <div>
                            <span class="avatar avatar-lg bg-dark rounded-circle"><i
                                    class="ti ti-users"></i></span>
                        </div>
                        <div class="ms-2 overflow-hidden">
                            <p class="fs-12 fw-medium mb-1 text-truncate">Total Employee</p>
                            <h4>{{ $totalEmployees }}</h4>
                        </div>
                    </div>

                </div>
            </div>
        </div>
        {{-- Aktif Çalışan --}}
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center overflow-hidden">
                            <div>
                                <span class="avatar avatar-lg bg-success rounded-circle"><i
                                        class="ti ti-user-share"></i></span>
                            </div>
                            <div class="ms-2 overflow-hidden">
                                <p class="fs-12 fw-medium mb-1 text-truncate">Active</p>
                                <h4>{{ $activeEmployees }}</h4>
                            </div>
                        </div>
                </div>
            </div>
        </div>
        {{-- Pasif Çalışan --}}
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center overflow-hidden">
                        <div>
                            <span class="avatar avatar-lg bg-danger rounded-circle"><i
                                    class="ti ti-user-pause"></i></span>
                        </div>
                        <div class="ms-2 overflow-hidden">
                            <p class="fs-12 fw-medium mb-1 text-truncate">InActive</p>
                            <h4>{{ $inactiveEmployees }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        {{-- Yeni Katılanlar --}}
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center overflow-hidden">
                        <div>
                            <span class="avatar avatar-lg bg-info rounded-circle"><i
                                    class="ti ti-user-plus"></i></span>
                        </div>
                        <div class="ms-2 overflow-hidden">
                            <p class="fs-12 fw-medium mb-1 text-truncate">New Joiners</p>
                            <h4>{{ $newJoiners  }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{-- Başlık + Yeni Ekle butonu + arama butonu --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="d-flex align-items-center gap-2 flex-grow-1">
            {{-- Arama --}}
            <div class="flex-grow-1">
                <input
                    type="text"
                    class="form-control"
                    placeholder="Ad, soyad, çalışan no veya e-posta ara..."
                    wire:model.live.debounce.300ms="search"
                >
            </div>

            {{-- Durum Filtresi --}}
            <select class="form-select" style="width:auto;" wire:model.live="filterStatus">
                <option value="">Tüm Durumlar</option>
                <option value="active">Aktif</option>
                <option value="inactive">Pasif</option>
            </select>

            {{-- Şirket Filtresi --}}
            <select class="form-select" style="width:auto;" wire:model.live="filterCompany">
                <option value="">Tüm Şirketler</option>
                @foreach($this->companyOptions as $c)
                    <option value="{{ $c->company_id }}">{{ $c->company_name }}</option>
                @endforeach
            </select>

            {{-- Görev Yeri Filtresi --}}
            <select class="form-select" style="width:auto;" wire:model.live="filterDepartment">
                <option value="">Tüm Görev Yerleri</option>
                @foreach($this->departmentOptions as $dept)
                    <option value="{{ $dept }}">{{ $dept }}</option>
                @endforeach
            </select>

            {{-- Filtreleri Temizle --}}
            @if($search || $filterStatus !== '' || $filterCompany)
                <button type="button" class="btn btn-outline-secondary" wire:click="resetFilters" title="Filtreleri Temizle">
                    <i class="ti ti-filter-off"></i>
                </button>
            @endif

            {{-- Export Dropdown --}}
            <div class="dropdown">
                <a href="javascript:void(0);" class="dropdown-toggle btn btn-white d-inline-flex align-items-center" data-bs-toggle="dropdown">
                    <i class="ti ti-file-export me-1"></i>Export
                </a>
                <ul class="dropdown-menu dropdown-menu-end p-3">
                    <li>
                        <a href="{{ route('employees.export.pdf') }}" class="dropdown-item rounded-1">
                            <i class="ti ti-file-type-pdf me-1"></i>Export as PDF
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('employees.export.excel') }}" class="dropdown-item rounded-1">
                            <i class="ti ti-file-type-xls me-1"></i>Export as Excel
                        </a>
                    </li>
                </ul>
            </div>
            <button type="button" class="btn btn-primary" wire:click="openModal">
                <i class="ti ti-plus"></i> Yeni Çalışan
            </button>
        </div>
    </div>

    {{-- Tablo --}}
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="gridjs-table table table-hover table-bordered align-middle">
                    <thead>
                        <tr class="gridjs-tr">
                            {{-- Checkbox (Tümünü Seç) --}}
                            <th class="gridjs-th">
                                <span class="gridjs-th-content">
                                    <div class="form-check form-check-md">
                                        <input class="form-check-input" type="checkbox" id="select-all" wire:model.live="selectAll">
                                    </div>
                                </span>
                            </th>
                            {{-- Çalışan Adı --}}
                            <th class="gridjs-th gridjs-th-sort" style="cursor:pointer;" wire:click="sortByField('first_name')">
                                <span class="gridjs-th-content">Ad Soyad</span>
                                @if($sortField==='first_name')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            {{-- Çalışan No --}}
                            <th class="gridjs-th gridjs-th-sort" style="cursor:pointer;" wire:click="sortByField('employee_id')">
                                <span class="gridjs-th-content">Çalışan No</span>
                                @if($sortField==='employee_id')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            {{-- E-posta --}}
                            <th class="gridjs-th gridjs-th-sort" style="cursor:pointer;" wire:click="sortByField('email')">
                                <span class="gridjs-th-content">E-posta</span>
                                @if($sortField==='email')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            {{-- Telefon --}}
                            <th class="gridjs-th"><span class="gridjs-th-content">Telefon</span></th>
                            {{-- İşe Giriş --}}
                            <th class="gridjs-th gridjs-th-sort" style="cursor:pointer;" wire:click="sortByField('hired_on')">
                                <span class="gridjs-th-content">İşe Giriş</span>
                                @if($sortField==='hired_on')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            {{-- Durum --}}
                            <th class="gridjs-th"><span class="gridjs-th-content">Durum</span></th>
                            {{-- İşlemler --}}
                            <th class="gridjs-th"><span class="gridjs-th-content">&nbsp;</span></th>
                        </tr>
                    </thead>
                    <tbody class="gridjs-tbody">
                        @forelse ($employees as $emp)
                            <tr class="gridjs-tr">
                                {{-- Checkbox --}}
                                <td class="gridjs-td">
                                    <div class="form-check form-check-md">
                                        <input class="form-check-input" type="checkbox" wire:model.live="selected" value="{{ $emp->id }}">
                                    </div>
                                </td>
                                {{-- Ad Soyad + Foto --}}
                                <td class="gridjs-td">
                                    <div class="d-flex align-items-center file-name-icon">
                                        <a href="javascript:void(0);" class="avatar avatar-md border rounded-circle" wire:click="edit({{ $emp->id }})">
                                            @if($emp->photo)
                                                <img src="{{ asset('storage/' . $emp->photo) }}" class="img-fluid rounded-circle" alt="img" style="width:100%;height:100%;object-fit:cover;">
                                            @else
                                                <i class="ti ti-user fs-16"></i>
                                            @endif
                                        </a>
                                                {{-- Foto Büyütme (CSS-only, Bootstrap JS yok) --}}
                                                @if($photoPreviewOpen && $photo)
                                                    <div style="position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.8);display:flex;align-items:center;justify-content:center;cursor:zoom-out;" wire:click="$set('photoPreviewOpen', false)">
                                                        <img src="{{ asset('storage/' . ltrim($photo, '/')) }}" alt="photo" style="max-width:90%;max-height:80vh;border-radius:8px;object-fit:contain;" onclick="event.stopPropagation()">
                                                    </div>
                                                @endif

                                        <div class="ms-2">
                                            <h6 class="fw-medium"><a href="javascript:void(0);" wire:click="edit({{ $emp->id }})">{{ $emp->first_name }} {{ $emp->middle_name }} {{ $emp->sur_name }}</a></h6>
                                        </div>
                                    </div>
                                </td>

                                {{-- Çalışan No --}}
                                <td class="gridjs-td">{{ $emp->employee_id }}</td>
                                {{-- E-posta --}}
                                <td class="gridjs-td">{{ $emp->email ?? '-' }}</td>
                                {{-- Telefon --}}
                                <td class="gridjs-td">{{ $emp->phone_cell ?? '-' }}</td>
                                {{-- İşe Giriş --}}
                                <td class="gridjs-td">{{ $emp->hired_on?->format('d M Y') }}</td>
                                {{-- Durum --}}
                                <td class="gridjs-td">
                                    @if($emp->getRawOriginal('is_active') === 'active')
                                        <span class="badge badge-success d-inline-flex align-items-center badge-xs">
                                            <i class="ti ti-point-filled me-1"></i>Aktif
                                        </span>
                                    @else
                                        <span class="badge badge-danger d-inline-flex align-items-center badge-xs">
                                            <i class="ti ti-point-filled me-1"></i>Pasif
                                        </span>
                                    @endif
                                </td>
                                {{-- İşlemler --}}
                                <td class="gridjs-td">
                                    <div class="action-icon d-inline-flex">
                                        <a href="javascript:void(0);" class="me-2" wire:click="edit({{ $emp->id }})" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-original-title="Düzenle"><i class="ti ti-edit"></i></a>
                                        <a href="javascript:void(0);" wire:click="confirmDelete({{ $emp->id }})" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-original-title="Sil"><i class="ti ti-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="gridjs-tr">
                                <td class="gridjs-td text-center text-muted py-4" colspan="8">
                                    Kayıt bulunamadı.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            {{ $employees->links('pagination::bootstrap-5') }}
        </div>
    </div>

    {{-- Ekleme / Düzenleme Modal Popup (3 Sekmeli) --}}
    @if(!$this->hasShifts)
        <div class="alert alert-warning d-flex align-items-start gap-2">
            <i class="ti ti-alert-triangle fs-18 mt-1"></i>
            <div>
                <strong>Vardiya tanımı bulunmuyor.</strong><br>
                Çalışan kaydı oluşturmadan önce en az bir vardiya tanımlamalısınız.
                <a href="{{ route('shifts') }}" class="alert-link">Vardiya tanımla</a>
            </div>
        </div>
    @endif

    @if ($modalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            {{ $editMode ? 'Çalışan Düzenle' : 'Yeni Çalışan Ekle' }}
                        </h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="closeModal" aria-label="Close">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>

                    <form wire:submit="{{ $editMode ? 'update' : 'store' }}">
                        <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">

                            {{-- ──────────────────────────────────────────── --}}
                            {{-- Foto Upload (her sekmenin üstünde ortak)     --}}
                            {{-- ──────────────────────────────────────────── --}}
                            <div class="col-md-12">
                                <div class="d-flex align-items-center flex-wrap row-gap-3 bg-light w-100 rounded p-3 mb-4">
                                    <div class="d-flex align-items-center justify-content-center avatar avatar-xxl rounded-circle border border-dashed me-2 flex-shrink-0 text-dark frames" style="cursor:{{ $photo ? 'zoom-in' : 'default' }};" @if($photo) wire:click="$set('photoPreviewOpen', true)" @endif>
                                        @if($photo)
                                            <img src="{{ asset('storage/' . ltrim($photo, '/')) }}" alt="photo" class="rounded-circle" style="width:100%;height:100%;object-fit:cover;">
                                        @else
                                            <i class="ti ti-user fs-1 text-muted"></i>
                                        @endif
                                    </div>
                                    <div class="profile-upload">
                                        <div class="mb-2">
                                            <h6 class="mb-1">Upload Photo</h6>
                                            <p class="fs-12">Image should be below 4 mb</p>
                                        </div>
                                        <div class="profile-uploader d-flex align-items-center">
                                            <div class="drag-upload-btn btn btn-sm btn-primary me-2">
                                                Upload
                                                <input type="file" class="form-control image-sign" wire:model="photoFile" accept="image/*" style="position:absolute;opacity:0;cursor:pointer;">
                                            </div>
                                            @if($photo)
                                                <a href="javascript:void(0);" class="btn btn-light btn-sm" wire:click="$set('photo', null)">Cancel</a>
                                            @endif
                                        </div>
                                        @error('photoFile')<div class="text-danger fs-12 mt-1">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                            </div>

                            {{-- ──────────────────────────────────────────── --}}
                            {{-- Sekme Navigasyonu                             --}}
                            {{-- ──────────────────────────────────────────── --}}
                            <ul class="nav nav-tabs nav-tabs-bottom mb-4">
                                <li class="nav-item">
                                    <a class="nav-link {{ $activeTab === 'tab-employment' ? 'active' : '' }}"
                                       href="javascript:void(0);"
                                       wire:click="$set('activeTab', 'tab-employment')">
                                        <i class="ti ti-briefcase me-1"></i>İstihdam & Organizasyon
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ $activeTab === 'tab-personal' ? 'active' : '' }}"
                                       href="javascript:void(0);"
                                       wire:click="$set('activeTab', 'tab-personal')">
                                        <i class="ti ti-id-badge-2 me-1"></i>Kişisel Bilgiler
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ $activeTab === 'tab-system' ? 'active' : '' }}"
                                       href="javascript:void(0);"
                                       wire:click="$set('activeTab', 'tab-system')">
                                        <i class="ti ti-settings me-1"></i>Sistem & Hesap
                                    </a>
                                </li>
                                @if($editMode)
                                <li class="nav-item">
                                    <a class="nav-link {{ $activeTab === 'tab-password' ? 'active' : '' }}"
                                       href="javascript:void(0);"
                                       wire:click="$set('activeTab', 'tab-password')">
                                        <i class="ti ti-lock me-1"></i>Şifre
                                    </a>
                                </li>
                                @endif

                            </ul>

                            {{-- ══════════════════════════════════════════════ --}}
                            {{-- SEKME 1: İstihdam & Organizasyon               --}}
                            {{-- ══════════════════════════════════════════════ --}}
                            @if ($activeTab === 'tab-employment')
                            <div class="row">

                                {{-- Çalışan No --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Çalışan No <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control {{ $errors->has('employee_id') ? 'is-invalid' : '' }}" wire:model="employee_id" placeholder="EMP001">
                                    @error('employee_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Ad --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Ad <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control {{ $errors->has('first_name') ? 'is-invalid' : '' }}" wire:model="first_name">
                                    @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- İkinci Ad --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">İkinci Ad</label>
                                    <input type="text" class="form-control {{ $errors->has('middle_name') ? 'is-invalid' : '' }}" wire:model="middle_name">
                                    @error('middle_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Soyad --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Soyad <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control {{ $errors->has('sur_name') ? 'is-invalid' : '' }}" wire:model="sur_name">
                                    @error('sur_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Şirket --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Şirket</label>
                                    <select class="form-select {{ $errors->has('company_main_id') ? 'is-invalid' : '' }}" wire:model="company_main_id">
                                        <option value="">— Seçiniz —</option>
                                        @foreach($companies as $company)
                                            <option value="{{ $company->company_id }}">{{ $company->company_name }}</option>
                                        @endforeach
                                    </select>
                                    @error('company_main_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                {{-- Ana Departman --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Ana Departman</label>
                                    <select class="form-select {{ $errors->has('main_department_id') ? 'is-invalid' : '' }}" wire:model.live="main_department_id">
                                        <option value="">Seçiniz</option>
                                        @foreach($departments ?? [] as $dept)
                                            <option value="{{ $dept->name }}">{{ $dept->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('main_department_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Alt Departman --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Alt Departman</label>
                                    <select class="form-select {{ $errors->has('sub_department_id') ? 'is-invalid' : '' }}" wire:model="sub_department_id" @if(empty($main_department_id)) disabled @endif>
                                        <option value="">{{ empty($main_department_id) ? 'Önce ana departman seçin' : 'Seçiniz' }}</option>
                                        @foreach($subDepartments ?? [] as $sub)
                                            <option value="{{ $sub->name }}">{{ $sub->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('sub_department_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                {{-- Ünvan --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Ünvan</label>
                                    <select class="form-select {{ $errors->has('job_title_id') ? 'is-invalid' : '' }}" wire:model="job_title_id">
                                        <option value="">Seçiniz</option>
                                        @foreach($jobTitles ?? [] as $jt)
                                            <option value="{{ $jt->job_title_id }}">{{ $jt->name }} ({{ $jt->departmentRelation?->name }})</option>
                                        @endforeach
                                    </select>
                                    @error('job_title_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- İstihdam Türü --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">İstihdam Türü <span class="text-danger">*</span></label>
                                    <select class="form-select {{ $errors->has('employment_type') ? 'is-invalid' : '' }}" wire:model="employment_type">
                                        <option value="full_time">Tam Zamanlı</option>
                                        <option value="part_time">Yarı Zamanlı</option>
                                        <option value="contract">Sözleşmeli</option>
                                        <option value="intern">Stajyer</option>
                                        <option value="temporary">Geçici</option>
                                    </select>
                                    @error('employment_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Sözleşme Türü --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Sözleşme Türü <span class="text-danger">*</span></label>
                                    <select class="form-select {{ $errors->has('contract_type') ? 'is-invalid' : '' }}" wire:model="contract_type">
                                        <option value="permanent">Süresiz</option>
                                        <option value="fixed_term">Belirli Süreli</option>
                                        <option value="probation">Deneme</option>
                                        <option value="freelance">Serbest</option>
                                    </select>
                                    @error('contract_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Yönetici --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Yönetici</label>
                                    <select class="form-select {{ $errors->has('manager_id') ? 'is-invalid' : '' }}" wire:model="manager_id">
                                        <option value="">— Seçiniz —</option>
                                        @foreach($managers as $mgr)
                                            <option value="{{ $mgr->id }}">{{ $mgr->first_name }} {{ $mgr->sur_name }} ({{ $mgr->employee_id }})</option>
                                        @endforeach
                                    </select>
                                    @error('manager_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Kadro Derecesi --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Kadro Derecesi</label>
                                    <input type="number" class="form-control {{ $errors->has('grade_id') ? 'is-invalid' : '' }}" wire:model="grade_id">
                                    @error('grade_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Rapor Verdiği Kişi --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Rapor Verdiği Kişi</label>
                                    <select class="form-select {{ $errors->has('reports_to_id') ? 'is-invalid' : '' }}" wire:model="reports_to_id">
                                        <option value="">— Seçiniz —</option>
                                        @foreach($managers as $mgr)
                                            <option value="{{ $mgr->id }}">{{ $mgr->first_name }} {{ $mgr->sur_name }} ({{ $mgr->employee_id }})</option>
                                        @endforeach
                                    </select>
                                    @error('reports_to_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Yaka --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Yaka <span class="text-danger">*</span></label>
                                    <select class="form-select {{ $errors->has('collar_id') ? 'is-invalid' : '' }}" wire:model="collar_id">
                                        <option value="white">Beyaz Yaka</option>
                                        <option value="blue">Mavi Yaka</option>
                                        <option value="no_collar">Diğer</option>
                                    </select>
                                    @error('collar_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                {{-- Vardiya --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Vardiya <span class="text-danger">*</span></label>

                                    <div class="d-flex gap-2">
                                        <select class="form-select @error('shift_id') is-invalid @enderror"
                                                wire:model="shift_id"
                                                @disabled(!$this->hasShifts)>
                                            <option value="">Seçiniz</option>
                                            @foreach($this->shifts as $shift)
                                                <option value="{{ $shift->id }}">
                                                    {{ $shift->name }} ({{ $shift->workingDaysCount() }} gün/hafta)
                                                </option>
                                            @endforeach
                                        </select>

                                        <a href="{{ route('shifts') }}" class="btn btn-outline-primary" title="Yeni vardiya tanımla">
                                            <i class="ti ti-plus"></i>
                                        </a>
                                    </div>

                                    <small class="text-muted">
                                        Çalışanın haftada kaç gün ve hangi saatlerde çalıştığını belirler.
                                    </small>

                                    @error('shift_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                </div>


                                {{-- İşe Giriş Tarihi --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">İşe Giriş Tarihi <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control {{ $errors->has('hired_on') ? 'is-invalid' : '' }}" wire:model="hired_on">
                                    @error('hired_on')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Deneme Süresi Bitişi --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Deneme Süresi Bitişi</label>
                                    <input type="date" class="form-control {{ $errors->has('probation_end_date') ? 'is-invalid' : '' }}" wire:model="probation_end_date">
                                    @error('probation_end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Aktif mi? --}}
                                <div class="col-md-4 mb-3 d-flex align-items-center">
                                    <div class="form-check form-switch d-inline-flex align-items-center" style="width: 2.8rem; height: 1.4rem;">
                                        <input type="checkbox" class="form-check-input" wire:model="is_active" id="is_active" role="switch" style="width: 2.8rem; height: 1.4rem; cursor: pointer;">
                                    </div>
                                    <label class="form-check-label ms-2" for="is_active" style="font-size: 0.875rem;">
                                        {{ $is_active ? 'Aktif' : 'Pasif' }}
                                    </label>
                                </div>

                                {{-- İşten Ayrılma Tarihi --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">İşten Ayrılma Tarihi</label>
                                    <input type="date" class="form-control {{ $errors->has('termination_date') ? 'is-invalid' : '' }}" wire:model="termination_date">
                                    @error('termination_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- İşten Ayrılma Nedeni --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">İşten Ayrılma Nedeni</label>
                                    <input type="text" class="form-control {{ $errors->has('termination_reason') ? 'is-invalid' : '' }}" wire:model="termination_reason">
                                    @error('termination_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                            </div>
                            @endif

                            {{-- ══════════════════════════════════════════════ --}}
                            {{-- SEKME 2: Kişisel Bilgiler                       --}}
                            {{-- ══════════════════════════════════════════════ --}}
                            @if ($activeTab === 'tab-personal')
                            <div class="row">

                                {{-- TC Kimlik No --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">TC Kimlik No <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control {{ $errors->has('identity_no') ? 'is-invalid' : '' }}" wire:model="identity_no">
                                    @error('identity_no')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- SGK No --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">SGK No</label>
                                    <input type="text" class="form-control {{ $errors->has('social_security_no') ? 'is-invalid' : '' }}" wire:model="social_security_no">
                                    @error('social_security_no')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Cinsiyet --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Cinsiyet</label>
                                    <select class="form-select {{ $errors->has('gender') ? 'is-invalid' : '' }}" wire:model="gender">
                                        <option value="">— Seçiniz —</option>
                                        <option value="male">Erkek</option>
                                        <option value="female">Kadın</option>
                                        <option value="other">Diğer</option>
                                    </select>
                                    @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Doğum Tarihi --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Doğum Tarihi</label>
                                    <input type="date" class="form-control {{ $errors->has('birth_date') ? 'is-invalid' : '' }}" wire:model="birth_date">
                                    @error('birth_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Doğum Yeri --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Doğum Yeri</label>
                                    <input type="text" class="form-control {{ $errors->has('birth_place') ? 'is-invalid' : '' }}" wire:model="birth_place">
                                    @error('birth_place')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Medeni Durum --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Medeni Durum</label>
                                    <select class="form-select {{ $errors->has('marital_status') ? 'is-invalid' : '' }}" wire:model="marital_status">
                                        <option value="">— Seçiniz —</option>
                                        <option value="single">Bekar</option>
                                        <option value="married">Evli</option>
                                        <option value="divorced">Boşanmış</option>
                                        <option value="widowed">Dul</option>
                                    </select>
                                    @error('marital_status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Uyruk --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Uyruk</label>
                                    <input type="text" class="form-control {{ $errors->has('nationality') ? 'is-invalid' : '' }}" wire:model="nationality" placeholder="Türkiye">
                                    @error('nationality')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Eğitim Durumu --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Eğitim Durumu</label>
                                    <input type="number" class="form-control {{ $errors->has('education_status_id') ? 'is-invalid' : '' }}" wire:model="education_status_id">
                                    @error('education_status_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Okuduğu Bölüm --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Okuduğu Bölüm</label>
                                    <input type="text" class="form-control {{ $errors->has('field_of_study') ? 'is-invalid' : '' }}" wire:model="field_of_study">
                                    @error('field_of_study')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Mezun Olduğu Okul --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Mezun Olduğu Okul</label>
                                    <input type="text" class="form-control {{ $errors->has('graduation_school') ? 'is-invalid' : '' }}" wire:model="graduation_school">
                                    @error('graduation_school')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Bildiği Diller --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Bildiği Diller</label>
                                    <input type="text" class="form-control {{ $errors->has('languages') ? 'is-invalid' : '' }}" wire:model="languages" placeholder="Türkçe, İngilizce">
                                    @error('languages')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- E-posta --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">E-posta</label>
                                    <input type="email" class="form-control {{ $errors->has('email') ? 'is-invalid' : '' }}" wire:model="email">
                                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Cep Telefonu --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Cep Telefonu</label>
                                    <input type="text" class="form-control {{ $errors->has('phone_cell') ? 'is-invalid' : '' }}" wire:model="phone_cell" placeholder="+90 5xx xxx xx xx">
                                    @error('phone_cell')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Adres --}}
                                <div class="col-12 mb-3">
                                    <label class="form-label">Adres</label>
                                    <textarea class="form-control {{ $errors->has('adress') ? 'is-invalid' : '' }}" wire:model="adress" rows="2"></textarea>
                                    @error('adress')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                {{-- Ülke --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Ülke <span class="text-danger">*</span></label>
                                    <select class="form-select @error('address_country') is-invalid @enderror"
                                            wire:model.live="address_country">
                                        @foreach($this->countries as $code => $name)
                                            <option value="{{ $code }}">{{ $name }}</option>
                                        @endforeach
                                    </select>
                                    @error('address_country') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                {{-- Şehir --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Şehir</label>

                                    @if(!empty($this->cities))
                                        {{-- Listesi olan ülke: aranabilir seçim --}}
                                        <input list="city-list"
                                            class="form-control @error('address_city') is-invalid @enderror"
                                            wire:model="address_city"
                                            placeholder="Yazarak arayın veya seçin...">

                                        <datalist id="city-list">
                                            @foreach($this->cities as $city)
                                                <option value="{{ $city }}">
                                            @endforeach
                                        </datalist>
                                    @else
                                        {{-- Listesi olmayan ülke: serbest yazım --}}
                                        <input type="text"
                                            class="form-control @error('address_city') is-invalid @enderror"
                                            wire:model="address_city"
                                            placeholder="Şehir adı yazın...">

                                        <small class="text-muted">
                                            Bu ülke için hazır liste yok, şehir adını elle yazabilirsiniz.
                                        </small>
                                    @endif

                                    @error('address_city') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                </div>
                                {{-- Pasaport No --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Pasaport No</label>
                                    <input type="text" class="form-control {{ $errors->has('passport_no') ? 'is-invalid' : '' }}" wire:model="passport_no">
                                    @error('passport_no')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Pasaport Bitiş --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Pasaport Bitiş Tarihi</label>
                                    <input type="date" class="form-control {{ $errors->has('passport_expiry') ? 'is-invalid' : '' }}" wire:model="passport_expiry">
                                    @error('passport_expiry')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Askerlik Durumu --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Askerlik Durumu</label>
                                    <select class="form-select {{ $errors->has('military_status') ? 'is-invalid' : '' }}" wire:model="military_status">
                                        <option value="">— Seçiniz —</option>
                                        <option value="completed">Yaptı</option>
                                        <option value="exempt">Muaf</option>
                                        <option value="postponed">Tecilli</option>
                                        <option value="not_applicable">Uygulanamaz</option>
                                    </select>
                                    @error('military_status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Engellilik Durumu --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Engellilik Durumu</label>
                                    <select class="form-select {{ $errors->has('disability_status') ? 'is-invalid' : '' }}" wire:model="disability_status">
                                        <option value="none">Yok</option>
                                        <option value="partial">Kısmi</option>
                                        <option value="full">Tam</option>
                                    </select>
                                    @error('disability_status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Engel Oranı --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Engel Oranı (%)</label>
                                    <input type="number" step="0.01" class="form-control {{ $errors->has('disability_rate') ? 'is-invalid' : '' }}" wire:model="disability_rate" placeholder="0.00">
                                    @error('disability_rate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Acil Durum Telefonu --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Acil Durum Telefonu</label>
                                    <input type="text" class="form-control {{ $errors->has('phone_emergency') ? 'is-invalid' : '' }}" wire:model="phone_emergency">
                                    @error('phone_emergency')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Acil Durum Kişisi --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Acil Durum Kişisi</label>
                                    <input type="text" class="form-control {{ $errors->has('phone_emergency_name') ? 'is-invalid' : '' }}" wire:model="phone_emergency_name">
                                    @error('phone_emergency_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Hakkında --}}
                                <div class="col-12 mb-3">
                                    <label class="form-label">Hakkında</label>
                                    <textarea class="form-control {{ $errors->has('about') ? 'is-invalid' : '' }}" wire:model="about" rows="3"></textarea>
                                    @error('about')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                            </div>
                            @endif

                            {{-- ══════════════════════════════════════════════ --}}
                            {{-- SEKME 3: Sistem & Hesap                          --}}
                            {{-- ══════════════════════════════════════════════ --}}
                            @if ($activeTab === 'tab-system')
                            <div class="row">

                                {{-- Mesai --}}
                                <div class="col-md-3 mb-3 d-flex align-items-center">
                                    <div class="form-check form-switch d-inline-flex align-items-center" style="width: 2.8rem; height: 1.4rem;">
                                        <input type="checkbox" class="form-check-input" wire:model="overtime" id="overtime" role="switch" style="width: 2.8rem; height: 1.4rem; cursor: pointer;">
                                    </div>
                                    <label class="form-check-label ms-2" for="overtime" style="font-size: 0.875rem;">
                                        Mesai
                                    </label>
                                </div>

                                {{-- Öneri Üyeliği --}}
                                <div class="col-md-3 mb-3 d-flex align-items-center">
                                    <div class="form-check form-switch d-inline-flex align-items-center" style="width: 2.8rem; height: 1.4rem;">
                                        <input type="checkbox" class="form-check-input" wire:model="suggestion_memb" id="suggestion_memb" role="switch" style="width: 2.8rem; height: 1.4rem; cursor: pointer;">
                                    </div>
                                    <label class="form-check-label ms-2" for="suggestion_memb" style="font-size: 0.875rem;">
                                        Öneri Üyeliği
                                    </label>
                                </div>

                                {{-- Dil --}}
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Dil <span class="text-danger">*</span></label>
                                    <select class="form-select {{ $errors->has('lang') ? 'is-invalid' : '' }}" wire:model="lang">
                                        <option value="tr">Türkçe</option>
                                        <option value="en">English</option>
                                        <option value="de">Deutsch</option>
                                        <option value="fr">Français</option>
                                        <option value="es">Español</option>
                                    </select>
                                    @error('lang')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Para Birimi --}}
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Para Birimi <span class="text-danger">*</span></label>
                                    <select class="form-select {{ $errors->has('salary_currency') ? 'is-invalid' : '' }}" wire:model="salary_currency">
                                        <option value="TRY">TRY (₺)</option>
                                        <option value="USD">USD ($)</option>
                                        <option value="EUR">EUR (€)</option>
                                        <option value="GBP">GBP (£)</option>
                                    </select>
                                    @error('salary_currency')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Maaş Tutarı --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Maaş Tutarı</label>
                                    <input type="number" step="0.01" class="form-control {{ $errors->has('salary_amount') ? 'is-invalid' : '' }}" wire:model="salary_amount" placeholder="0.00">
                                    @error('salary_amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Banka Adı --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Banka Adı</label>
                                    <input type="text" class="form-control {{ $errors->has('bank_name') ? 'is-invalid' : '' }}" wire:model="bank_name">
                                    @error('bank_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- IBAN --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">IBAN</label>
                                    <input type="text" class="form-control {{ $errors->has('bank_iban') ? 'is-invalid' : '' }}" wire:model="bank_iban" placeholder="TR00 0000 0000 ...">
                                    @error('bank_iban')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Bordro No --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Bordro No</label>
                                    <input type="text" class="form-control {{ $errors->has('payroll_id') ? 'is-invalid' : '' }}" wire:model="payroll_id">
                                    @error('payroll_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Devam Takip No --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Devam Takip No</label>
                                    <input type="text" class="form-control {{ $errors->has('time_attendace_id') ? 'is-invalid' : '' }}" wire:model="time_attendace_id">
                                    @error('time_attendace_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Maliyet Merkezi --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Maliyet Merkezi</label>
                                    <input type="text"
                                        class="form-control @error('cost_center_id') is-invalid @enderror"
                                        wire:model="cost_center_id"
                                        placeholder="Örn. CC-1001">
                                    @error('cost_center_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                 <div class="col-md-6 mb-3">
                                    <label class="form-label">İzin Kuralı</label>
                                    <input type="text" class="form-control bg-light" readonly
                                        value="{{ $this->selectedEmployee?->leaveRule?->name ?? 'Genel Kural (varsayılan)' }}">
                                    <small class="text-muted">
                                        İzin Kuralları → Çalışanlara Ata'dan yönetilir
                                    </small>
                                </div>
                            </div>
                            @endif
                                                        {{-- ══════════════════════════════════════════════ --}}
                            {{-- SEKME 4: Şifre                                 --}}
                            {{-- ══════════════════════════════════════════════ --}}
                            @if ($activeTab === 'tab-password' && $editMode)
                            <div class="row">

                                {{-- Şifre durumu --}}
                                <div class="col-md-12 mb-4">
                                    @if($id === auth()->id())
                                        <div class="alert alert-info mb-3">
                                            <i class="ti ti-info-circle me-1"></i>
                                            Kendi hesabınızı düzenliyorsunuz. Şifre işlemleri için profil menüsünden
                                            <a href="{{ url('change-password') }}" class="fw-medium">Şifre Değiştir</a> seçeneğini kullanın.
                                        </div>
                                    @endif
                                    <div class="alert {{ $this->hasPassword($id) ? 'alert-success' : 'alert-warning' }} mb-0">
                                        <i class="ti {{ $this->hasPassword($id) ? 'ti-shield-check' : 'ti-alert-triangle' }} me-1"></i>
                                        @if($this->hasPassword($id))
                                            Bu çalışanın şifresi <strong>tanımlı</strong>. Sisteme giriş yapabilir.
                                        @else
                                            Bu çalışanın şifresi <strong>tanımlı değil</strong>. Kayıt olması gerekiyor.
                                        @endif
                                    </div>
                                </div>

                                {{-- Link gönder --}}
                                <div class="col-md-6 mb-3">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h6 class="mb-2">
                                                <i class="ti ti-mail-forward me-1 text-primary"></i>
                                                Şifre Sıfırlama Linki Gönder
                                            </h6>
                                            <p class="text-muted fs-13 mb-3">
                                                Çalışanın e-posta adresine şifre belirleme bağlantısı gönderilir.
                                                Mevcut şifre silinir, yeni şifre belirlenene kadar giriş yapamaz.
                                            </p>
                                                <button type="button"
                                                        class="btn btn-primary btn-sm"
                                                        wire:click="confirmResetLink({{ $id }})"
                                                        @if($id === auth()->id()) disabled @endif
                                                        title="{{ $id === auth()->id() ? 'Kendi hesabınız için kullanamazsınız' : '' }}">
                                                    <i class="ti ti-send"></i> Link Gönder
                                                </button>
                                        </div>
                                    </div>
                                </div>

                                {{-- Şifreyi sil --}}
                                <div class="col-md-6 mb-3">
                                    <div class="card h-100 border-danger">
                                        <div class="card-body">
                                            <h6 class="mb-2 text-danger">
                                                <i class="ti ti-trash me-1"></i>
                                                Şifreyi Sil
                                            </h6>
                                            <p class="text-muted fs-13 mb-3">
                                                Çalışanın şifresi tamamen silinir. Kullanıcı <strong>yeniden kayıt olmak</strong>
                                                zorunda kalır. Mail gönderilmez.
                                            </p>
                                            <button type="button"
                                                    class="btn btn-outline-danger btn-sm"
                                                    wire:click="confirmClearPassword({{ $id }})"
                                                    @if(!$this->hasPassword($id) || $id === auth()->id()) disabled @endif
                                                    title="{{ $id === auth()->id() ? 'Kendi şifrenizi buradan silemezsiniz' : '' }}">
                                                <i class="ti ti-lock-off"></i> Şifreyi Sil
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                {{-- Bilgi --}}
                                <div class="col-md-12">
                                    <div class="alert alert-info mb-0">
                                        <i class="ti ti-info-circle me-1"></i>
                                        <small>
                                            <strong>Link Gönder</strong> → Çalışan e-postasındaki bağlantıdan yeni şifre belirler.
                                            <br><strong>Şifreyi Sil</strong> → Şifre kaldırılır, çalışan <code>/register</code>'dan yeniden kayıt olur.
                                        </small>
                                    </div>
                                </div>

                            </div>
                            @endif
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" wire:click="closeModal">İptal</button>
                            <button type="submit"
                                    class="btn btn-primary"
                                    wire:loading.attr="disabled"
                                    @disabled(!$this->hasShifts)>
                                <span wire:loading.remove wire:target="store,update">{{ $editMode ? 'Güncelle' : 'Kaydet' }}</span>
                                <span wire:loading wire:target="store,update">İşleniyor...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- Silme Onay Modal Popup --}}
    @if ($confirmingDelete)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title text-danger">Silme Onayı</h5>
                        <button type="button" class="btn-close" wire:click="cancelDelete"></button>
                    </div>
                    <div class="modal-body">
                        <p>Bu çalışanı silmek istediğinize emin misiniz?</p>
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

    {{-- Şifre Sıfırlama Onay Modal Popup --}}
    @if ($confirmingReset)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="ti ti-key me-1"></i>Şifre Sıfırlama Onayı
                        </h5>
                        <button type="button" class="btn-close" wire:click="cancelResetLink"></button>
                    </div>
                    <div class="modal-body">
                        <p>Bu çalışana şifre sıfırlama linki göndermek istediğinize emin misiniz?</p>
                        <p class="text-muted small">Çalışanın mevcut şifresi sıfırlanacak ve e-postasına sıfırlama linki gönderilecek.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="cancelResetLink">Hayır</button>
                        <button type="button" class="btn btn-primary" wire:click="sendResetLink" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="sendResetLink">Evet, Gönder</span>
                            <span wire:loading wire:target="sendResetLink">Gönderiliyor...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
        {{-- ══════════ ŞİFRE SİLME ONAY MODALI ══════════ --}}
    @if ($confirmingClearPassword)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5); z-index:1060;">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title text-danger">
                            <i class="ti ti-alert-triangle me-1"></i> Şifreyi Sil
                        </h5>
                        <button type="button" class="btn-close" wire:click="cancelClearPassword"></button>
                    </div>
                    <div class="modal-body text-center">
                        <span class="avatar avatar-xl bg-danger-transparent rounded-circle mb-3">
                            <i class="ti ti-lock-off fs-36"></i>
                        </span>
                        <h5>Şifre silinsin mi?</h5>
                        <p class="text-muted mb-0">
                            Bu çalışanın şifresi tamamen silinecek ve
                            <strong>mevcut oturumları kapatılacak</strong>.
                            Kullanıcı <code>/register</code> sayfasından yeniden kayıt olmak zorunda kalacak.
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="cancelClearPassword">İptal</button>
                        <button type="button" class="btn btn-danger" wire:click="clearPassword" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="clearPassword">Evet, Sil</span>
                            <span wire:loading wire:target="clearPassword">Siliniyor...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif


</div>
