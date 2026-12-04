{{--
|--------------------------------------------------------------------------
| CompanyManager Livewire Component View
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
        {{-- Toplam Şirket --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center overflow-hidden">
                        <span class="avatar avatar-lg flex-shrink-0" style="background-color: #FF6B0D;">
                            <i class="ti ti-building fs-16 text-white"></i>
                        </span>
                        <div class="ms-2 overflow-hidden">
                            <p class="fs-12 fw-medium mb-1 text-truncate">Total Companies</p>
                            <h4>{{ $totalCompanies }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        {{-- Aktif Şirket --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center overflow-hidden">
                        <span class="avatar avatar-lg flex-shrink-0" style="background-color: #28A745;">
                            <i class="ti ti-building fs-16 text-white"></i>
                        </span>
                        <div class="ms-2 overflow-hidden">
                            <p class="fs-12 fw-medium mb-1 text-truncate">Active Companies</p>
                            <h4>{{ $activeCompanies }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        {{-- Pasif Şirket --}}
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center overflow-hidden">
                        <span class="avatar avatar-lg flex-shrink-0" style="background-color: #DC3545;">
                            <i class="ti ti-building fs-16 text-white"></i>
                        </span>
                        <div class="ms-2 overflow-hidden">
                            <p class="fs-12 fw-medium mb-1 text-truncate">Inactive Companies</p>
                            <h4>{{ $inactiveCompanies }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{-- Başlık + Yeni Ekle butonu + arama --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="d-flex align-items-center gap-2 flex-grow-1">

            {{-- Arama --}}
            <div class="flex-grow-1">
                <input
                    type="text"
                    class="form-control"
                    placeholder="Şirket adı, e-posta, kod veya vergi no ara..."
                    wire:model.live.debounce.300ms="search"
                >
            </div>
            {{-- Export Dropdown --}}
            <div class="dropdown">
                <a href="javascript:void(0);" class="dropdown-toggle btn btn-white d-inline-flex align-items-center" data-bs-toggle="dropdown">
                    <i class="ti ti-file-export me-1"></i>Export
                </a>
                <ul class="dropdown-menu dropdown-menu-end p-3">
                    <li>
                        <a href="{{ route('companies.export.pdf') }}" class="dropdown-item rounded-1">
                            <i class="ti ti-file-type-pdf me-1"></i>Export as PDF
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('companies.export.excel') }}" class="dropdown-item rounded-1">
                            <i class="ti ti-file-type-xls me-1"></i>Export as Excel
                        </a>
                    </li>
                </ul>
            </div>
            <button type="button" class="btn btn-primary" wire:click="openModal">
                <i class="ti ti-plus"></i> Yeni Şirket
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
                            {{-- Şirket Adı --}}
                            <th class="gridjs-th gridjs-th-sort" style="cursor:pointer;" wire:click="sortByField('company_name')">
                                <span class="gridjs-th-content">Şirket Adı</span>
                                @if($sortField==='company_name')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            <th class="gridjs-th gridjs-th-sort" style="cursor:pointer;" wire:click="sortByField('brand_name')">
                                <span class="gridjs-th-content">Brand Name</span>
                                @if($sortField==='brand_name')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            <th class="gridjs-th gridjs-th-sort" style="cursor:pointer;" wire:click="sortByField('tax_number')">
                                <span class="gridjs-th-content">Tax Number</span>
                                @if($sortField==='tax_number')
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
                            {{-- Web Sitesi --}}
                            <th class="gridjs-th gridjs-th-sort" style="cursor:pointer;" wire:click="sortByField('website')">
                                <span class="gridjs-th-content">Web Sitesi</span>
                                @if($sortField==='website')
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
                        @forelse ($companies as $company)
                            <tr class="gridjs-tr">
                                {{-- Checkbox --}}
                                <td class="gridjs-td">
                                    <div class="form-check form-check-md">
                                        <input class="form-check-input" type="checkbox" wire:model="selected" value="{{ $company->company_id }}">
                                    </div>
                                </td>
                                {{-- Şirket Adı + Logo --}}
                                <td class="gridjs-td">
                                    <div class="d-flex align-items-center file-name-icon">
                                        <a href="#" class="avatar avatar-md border rounded-circle">
                                            @if($company->logo)
                                                <img src="{{ asset('storage/' . $company->logo) }}" class="img-fluid" alt="img">
                                            @else
                                                <i class="ti ti-building fs-16"></i>
                                            @endif
                                        </a>
                                        <div class="ms-2">
                                            <h6 class="fw-medium">{{ $company->company_name }}</h6>
                                        </div>
                                    </div>
                                </td>
                                <td class="gridjs-td">{{ $company->brand_name }}</td>
                                <td class="gridjs-td">{{ $company->tax_number }}</td>
                                {{-- E-posta --}}
                                <td class="gridjs-td">{{ $company->email }}</td>
                                {{-- Web Sitesi --}}
                                <td class="gridjs-td">{{ $company->website ?? '-' }}</td>
                                {{-- Durum --}}
                                <td class="gridjs-td">
                                    @if($company->getRawOriginal('is_active') === 'active')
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
                                        <a href="javascript:void(0);" class="me-2" wire:click="edit({{ $company->company_id }})">
                                            <i class="ti ti-edit"></i>
                                        </a>
                                        <a href="javascript:void(0);" wire:click="confirmDelete({{ $company->company_id }})">
                                            <i class="ti ti-trash"></i>
                                        </a>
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
            {{ $companies->links() }}
        </div>
    </div>

    {{-- Ekleme / Düzenleme Modal Popup --}}
    @if ($modalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            {{ $editMode ? 'Şirket Düzenle' : 'Yeni Şirket Ekle' }}
                        </h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="closeModal" aria-label="Close">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>

                    <form wire:submit="{{ $editMode ? 'update' : 'store' }}">
                        <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                            <div class="row">
                                {{-- Logo Upload --}}
                                <div class="col-md-12">
                                    <div class="d-flex align-items-center flex-wrap row-gap-3 bg-light w-100 rounded p-3 mb-4">
                                        <div class="d-flex align-items-center justify-content-center avatar avatar-xxl rounded-circle border border-dashed me-2 flex-shrink-0 text-dark frames">
                                            @if($logo)
                                                <img src="{{ asset('storage/' . $logo) }}" alt="logo" class="rounded-circle" style="width:100%;height:100%;object-fit:cover;">
                                            @else
                                                <i class="ti ti-photo fs-1 text-muted"></i>
                                            @endif
                                        </div>
                                        <div class="profile-upload">
                                            <div class="mb-2">
                                                <h6 class="mb-1">Upload Logo</h6>
                                                <p class="fs-12">Image should be below 4 mb</p>
                                            </div>
                                            <div class="profile-uploader d-flex align-items-center">
                                                <div class="drag-upload-btn btn btn-sm btn-primary me-2">
                                                    Upload
                                                    <input type="file" class="form-control image-sign" wire:model="logoFile" accept="image/*" style="position:absolute;opacity:0;cursor:pointer;">
                                                </div>
                                                @if($logo)
                                                    <a href="javascript:void(0);" class="btn btn-light btn-sm" wire:click="$set('logo', null)">Cancel</a>
                                                @endif
                                            </div>
                                            @error('logoFile')<div class="text-danger fs-12 mt-1">{{ $message }}</div>@enderror
                                        </div>
                                    </div>
                                </div>

                                {{-- Şirket Adı --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Company Name<span class="text-danger">*</span></label>
                                    <input type="text" class="form-control {{ $errors->has('company_name') ? 'is-invalid' : '' }}" wire:model="company_name">
                                    @error('company_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Marka Adı --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Brand Name</label>
                                    <input type="text" class="form-control {{ $errors->has('brand_name') ? 'is-invalid' : '' }}" wire:model="brand_name">
                                    @error('brand_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Şirket Kodu --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Code</label>
                                    <input type="text" class="form-control {{ $errors->has('company_code') ? 'is-invalid' : '' }}" wire:model="company_code" placeholder="HRV">
                                    @error('company_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Vergi Numarası --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Tax Number</label>
                                    <input type="text" class="form-control {{ $errors->has('tax_number') ? 'is-invalid' : '' }}" wire:model="tax_number">
                                    @error('tax_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Vergi Dairesi --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Tax Office</label>
                                    <input type="text" class="form-control {{ $errors->has('tax_office') ? 'is-invalid' : '' }}" wire:model="tax_office">
                                    @error('tax_office')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Ticaret Sicil No --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Ticaret Sicil No</label>
                                    <input type="text" class="form-control {{ $errors->has('trade_registry_number') ? 'is-invalid' : '' }}" wire:model="trade_registry_number">
                                    @error('trade_registry_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Şirket Türü --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Şirket Türü <span class="text-danger">*</span></label>
                                    <select class="form-select {{ $errors->has('legal_form') ? 'is-invalid' : '' }}" wire:model="legal_form">
                                        <option value="limited">Limited Şirket</option>
                                        <option value="joint">Anonim Şirket</option>
                                        <option value="sole">Şahıs Şirketi</option>
                                        <option value="other">Diğer</option>
                                    </select>
                                    @error('legal_form')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Üst Şirket --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Üst Şirket</label>
                                    <select class="form-select {{ $errors->has('parent_company_id') ? 'is-invalid' : '' }}" wire:model="parent_company_id">
                                        <option value="">— Yok —</option>
                                        @foreach($parentCompanies as $parent)
                                            <option value="{{ $parent->company_id }}">{{ $parent->company_name }}</option>
                                        @endforeach
                                    </select>
                                    @error('parent_company_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- E-posta --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">E-posta <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control {{ $errors->has('email') ? 'is-invalid' : '' }}" wire:model="email">
                                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Web Sitesi --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Web Sitesi</label>
                                    <input type="url" class="form-control {{ $errors->has('website') ? 'is-invalid' : '' }}" wire:model="website" placeholder="https://example.com">
                                    @error('website')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Telefon --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Telefon</label>
                                    <input type="text" class="form-control {{ $errors->has('phone') ? 'is-invalid' : '' }}" wire:model="phone">
                                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                {{-- Adres --}}
                                <div class="col-12 mb-3">
                                    <label class="form-label">Adres</label>
                                    <textarea class="form-control {{ $errors->has('address') ? 'is-invalid' : '' }}" wire:model="address" rows="2"></textarea>
                                    @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Şehir --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Şehir</label>
                                    <input type="text" class="form-control {{ $errors->has('city') ? 'is-invalid' : '' }}" wire:model="city">
                                    @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Ülke --}}
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Ülke</label>
                                    <input type="text" class="form-control {{ $errors->has('country') ? 'is-invalid' : '' }}" wire:model="country">
                                    @error('country')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Para Birimi --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Para Birimi <span class="text-danger">*</span></label>
                                    <select class="form-select {{ $errors->has('currency') ? 'is-invalid' : '' }}" wire:model="currency">
                                        <option value="TRY">TRY (₺)</option>
                                        <option value="USD">USD ($)</option>
                                        <option value="EUR">EUR (€)</option>
                                        <option value="GBP">GBP (£)</option>
                                    </select>
                                    @error('currency')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                {{-- Dil --}}
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Dil <span class="text-danger">*</span></label>
                                    <select class="form-select {{ $errors->has('language') ? 'is-invalid' : '' }}" wire:model="language">
                                        <option value="tr">Türkçe</option>
                                        <option value="en">English</option>
                                        <option value="de">Deutsch</option>
                                        <option value="fr">Français</option>
                                        <option value="es">Español</option>
                                    </select>
                                    @error('language')<div class="invalid-feedback">{{ $message }}</div>@enderror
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

                                {{-- Açıklama --}}
                                <div class="col-12 mb-3">
                                    <label class="form-label">Açıklama</label>
                                    <textarea class="form-control {{ $errors->has('description') ? 'is-invalid' : '' }}" wire:model="description" rows="3"></textarea>
                                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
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
                        <p>Bu şirketi silmek istediğinize emin misiniz?</p>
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
