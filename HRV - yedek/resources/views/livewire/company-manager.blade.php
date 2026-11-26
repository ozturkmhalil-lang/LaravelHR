<div>
    <div class="row">

        <!-- Total Companies -->
        <div class="col-lg-3 col-md-6 d-flex">
            <div class="card flex-fill">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center overflow-hidden">
                        <span class="avatar avatar-lg bg-primary flex-shrink-0">
                            <i class="ti ti-building fs-16"></i>
                        </span>
                        <div class="ms-2 overflow-hidden">
                            <p class="fs-12 fw-medium mb-1 text-truncate">Total Companies</p>
                            <h4>{{ $totalCompanies  }}</h4>
                        </div>
                    </div>
                    <div id="total-chart"></div>
                </div>
            </div>
        </div>
        <!-- /Total Companies -->

        <!-- Total Companies -->
        <div class="col-lg-3 col-md-6 d-flex">
            <div class="card flex-fill">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center overflow-hidden">
                        <span class="avatar avatar-lg bg-success flex-shrink-0">
                            <i class="ti ti-building fs-16"></i>
                        </span>
                        <div class="ms-2 overflow-hidden">
                            <p class="fs-12 fw-medium mb-1 text-truncate">Active Companies</p>
                            <h4>{{ $activeCompanies }}</h4>
                        </div>
                    </div>
                    <div id="active-chart"></div>
                </div>
            </div>
        </div>
        <!-- /Total Companies -->

        <!-- Inactive Companies -->
        <div class="col-lg-3 col-md-6 d-flex">
            <div class="card flex-fill">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center overflow-hidden">
                        <span class="avatar avatar-lg bg-danger flex-shrink-0">
                            <i class="ti ti-building fs-16"></i>
                        </span>
                        <div class="ms-2 overflow-hidden">
                            <p class="fs-12 fw-medium mb-1 text-truncate">Inactive Companies</p>
                            <h4>{{ $inactiveCompanies }}</h4>
                        </div>
                    </div>
                    <div id="inactive-chart"></div>
                </div>
            </div>
        </div>
        <!-- /Inactive Companies -->

        <!-- Company Location -->
        <div class="col-lg-3 col-md-6 d-flex">
            <div class="card flex-fill">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center overflow-hidden">
                        <span class="avatar avatar-lg bg-skyblue flex-shrink-0">
                            <i class="ti ti-map-pin-check fs-16"></i>
                        </span>
                        <div class="ms-2 overflow-hidden">
                            <p class="fs-12 fw-medium mb-1 text-truncate">Company Location</p>
                            <h4>180</h4>
                        </div>
                    </div>
                    <div id="location-chart"></div>
                </div>
            </div>
        </div>
        <!-- /Company Location -->

    </div>
    <div>

        {{-- Flash mesaj --}}
        @if (session('message'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('message') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                <h5>Companies List</h5>
                <div class="d-flex my-xl-auto right-content align-items-center flex-wrap row-gap-3">

                    {{-- Arama --}}
                    <div class="me-3">
                        <div class="input-icon position-relative">
                            <span class="input-icon-addon">
                                <i class="ti ti-search text-gray-9"></i>
                            </span>
                            <input
                                type="text"
                                class="form-control"
                                placeholder="Şirket adı veya e-posta ara..."
                                wire:model.live.debounce.300ms="search"
                            >
                        </div>
                    </div>

                    {{-- Status Filtre --}}
                    <div class="dropdown me-3">
                        <a href="javascript:void(0);"
                            class="dropdown-toggle btn btn-white d-inline-flex align-items-center"
                            data-bs-toggle="dropdown">
                            Select Status
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end p-3">
                            <li>
                                <a href="javascript:void(0);" class="dropdown-item rounded-1"
                                    wire:click="setStatusFilter('')">
                                    All
                                </a>
                            </li>
                            <li>
                                <a href="javascript:void(0);" class="dropdown-item rounded-1"
                                    wire:click="setStatusFilter('active')">
                                    Active
                                </a>
                            </li>
                            <li>
                                <a href="javascript:void(0);" class="dropdown-item rounded-1"
                                    wire:click="setStatusFilter('inactive')">
                                    Inactive
                                </a>
                            </li>
                        </ul>
                    </div>
                    <div class="d-flex my-xl-auto right-content align-items-center flex-wrap row-gap-3">
                        <div class="me-3">
                            <div class="input-icon position-relative">
                                <span class="input-icon-addon">
                                    <i class="ti ti-calendar text-gray-9"></i>
                                </span>
                                <input type="text" class="form-control date-range bookingrange"
                                    placeholder="dd/mm/yyyy - dd/mm/yyyy">
                            </div>
                        </div>
                    </div>

                    <div class="dropdown me-3">
                        <a href="javascript:void(0);"
                            class="dropdown-toggle btn btn-white d-inline-flex align-items-center"
                            data-bs-toggle="dropdown">
                            <i class="ti ti-file-export me-1"></i>Export
                        </a>
                        <ul class="dropdown-menu  dropdown-menu-end p-3">
                            <li>
                                <a href="javascript:void(0);" class="dropdown-item rounded-1"><i
                                        class="ti ti-file-type-pdf me-1"></i>Export as PDF</a>
                            </li>
                            <li>
                                <a href="javascript:void(0);" class="dropdown-item rounded-1"><i
                                        class="ti ti-file-type-xls me-1"></i>Export as Excel </a>
                            </li>
                        </ul>
                    </div>

                    {{-- Yeni Şirket Ekle --}}
                    <button type="button" class="btn btn-primary" wire:click="openModal">
                        <i class="ti ti-plus me-1"></i> Add Company
                    </button>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="custom-datatable-filter table-responsive">
                    <table class="table">
                        <thead class="thead-light">
                            <tr>
                                <th class="no-sort">
                                    <div class="form-check form-check-md">
                                        <input class="form-check-input" type="checkbox" id="select-all">
                                    </div>
                                </th>
                                <th wire:click="sortByField('company_name')" style="cursor:pointer;">
                                    Company Name
                                    @if ($sortField === 'company_name')
                                        <i class="ti {{ $sortDirection === 'asc' ? 'ti-caret-up-filled text-success' : 'ti-caret-down-filled text-danger' }}"></i>
                                    @else
                                        <i class="ti ti-arrows-vertical text-muted opacity-50"></i>
                                    @endif
                                </th>
                                <th wire:click="sortByField('email')" style="cursor:pointer;">
                                    Email
                                    @if ($sortField === 'email')
                                        <i class="ti {{ $sortDirection === 'asc' ? 'ti-caret-up-filled text-success' : 'ti-caret-down-filled text-danger' }}"></i>
                                    @else
                                        <i class="ti ti-arrows-vertical text-muted opacity-50"></i>
                                    @endif
                                </th>
                                <th wire:click="sortByField('website')" style="cursor:pointer;">
                                    Account URL
                                    @if ($sortField === 'website')
                                        <i class="ti {{ $sortDirection === 'asc' ? 'ti-caret-up-filled text-success' : 'ti-caret-down-filled text-danger' }}"></i>
                                    @else
                                        <i class="ti ti-arrows-vertical text-muted opacity-50"></i>
                                    @endif
                                </th>
                                <th wire:click="sortByField('phone')" style="cursor:pointer;">
                                    Phone
                                    @if ($sortField === 'phone')
                                        <i class="ti {{ $sortDirection === 'asc' ? 'ti-caret-up-filled text-success' : 'ti-caret-down-filled text-danger' }}"></i>
                                    @else
                                        <i class="ti ti-arrows-vertical text-muted opacity-50"></i>
                                    @endif
                                </th>
                                <th>Currency</th>
                                <th wire:click="sortByField('created_at')" style="cursor:pointer;">
                                    Created Date
                                    @if ($sortField === 'created_at')
                                        <i class="ti {{ $sortDirection === 'asc' ? 'ti-caret-up-filled text-success' : 'ti-caret-down-filled text-danger' }}"></i>
                                    @else
                                        <i class="ti ti-arrows-vertical text-muted opacity-50"></i>
                                    @endif
                                </th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($companies as $company)
                                <tr>
                                    <td>
                                        <div class="form-check form-check-md">
                                            <input class="form-check-input" type="checkbox">
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center file-name-icon">
                                            <a href="javascript:void(0);" class="avatar avatar-md border rounded-circle">
                                                <img src="{{ URL::asset('build/img/company/company-0' . (($company->company_id % 10) + 1) . '.svg') }}"
                                                    class="img-fluid" alt="img"
                                                    onerror="this.src='{{ URL::asset('build/img/company/company-01.svg') }}'">
                                            </a>
                                            <div class="ms-2">
                                                <h6 class="fw-medium">
                                                    <a href="javascript:void(0);">{{ $company->company_name }}</a>
                                                </h6>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $company->email }}</td>
                                    <td>{{ $company->website ?? '-' }}</td>
                                    <td>{{ $company->phone ?? '-' }}</td>
                                    <td>{{ $company->currency }}</td>
                                    <td>{{ $company->created_at ? $company->created_at->format('d M Y') : '-' }}</td>
                                    {{-- Status Badge --}}
                                    <td>
                                        @php $rawActive = $company->getRawOriginal('is_active'); @endphp
                                        @if ($rawActive === 'active')
                                            <span class="badge badge-success d-inline-flex align-items-center badge-xs">
                                                <i class="ti ti-point-filled me-1"></i>Active
                                            </span>
                                        @else
                                            <span class="badge badge-danger d-inline-flex align-items-center badge-xs">
                                                <i class="ti ti-point-filled me-1"></i>Inactive
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="action-icon d-inline-flex">
                                            {{-- Durum değiştir --}}
                                            <a href="javascript:void(0);" class="me-2"
                                                wire:click="toggleActive({{ $company->company_id }})"
                                                title="Toggle Status">
                                                <i class="ti ti-toggle-{{ $company->is_active ? 'left' : 'right' }}"></i>
                                            </a>
                                            {{-- Düzenle --}}
                                            <a href="javascript:void(0);" class="me-2"
                                                wire:click="edit({{ $company->company_id }})"
                                                title="Edit">
                                                <i class="ti ti-edit"></i>
                                            </a>
                                            {{-- Sil --}}
                                            <a href="javascript:void(0);"
                                                wire:click="confirmDelete({{ $company->company_id }})"
                                                title="Delete">
                                                <i class="ti ti-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">
                                        Kayıt bulunamadı.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Ekleme / Düzenleme Modal Popup --}}
        @if ($modalOpen)
            <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">
                                {{ $editMode ? 'Edit Company' : 'Add Company' }}
                            </h5>
                            <button type="button" class="btn-close" wire:click="closeModal"></button>
                        </div>

                        <form wire:submit="{{ $editMode ? 'update' : 'store' }}">
                            <div class="modal-body">
                                <div class="row">

                                    {{-- Şirket Adı --}}
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Company Name <span class="text-danger">*</span></label>
                                        <input
                                            type="text"
                                            class="form-control {{ $errors->has('company_name') ? 'is-invalid' : '' }}"
                                            wire:model="company_name"
                                        >
                                        @error('company_name')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    {{-- E-posta --}}
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Email <span class="text-danger">*</span></label>
                                        <input
                                            type="email"
                                            class="form-control {{ $errors->has('email') ? 'is-invalid' : '' }}"
                                            wire:model="email"
                                        >
                                        @error('email')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    {{-- Web Sitesi --}}
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Website</label>
                                        <input
                                            type="url"
                                            class="form-control {{ $errors->has('website') ? 'is-invalid' : '' }}"
                                            wire:model="website"
                                            placeholder="https://example.com"
                                        >
                                        @error('website')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    {{-- Telefon --}}
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Phone</label>
                                        <input
                                            type="text"
                                            class="form-control {{ $errors->has('phone') ? 'is-invalid' : '' }}"
                                            wire:model="phone"
                                        >
                                        @error('phone')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    {{-- Adres --}}
                                    <div class="col-12 mb-3">
                                        <label class="form-label">Address</label>
                                        <textarea
                                            class="form-control {{ $errors->has('adress') ? 'is-invalid' : '' }}"
                                            wire:model="adress"
                                            rows="2"
                                        ></textarea>
                                        @error('adress')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    {{-- Para Birimi --}}
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Currency <span class="text-danger">*</span></label>
                                        <select
                                            class="form-select {{ $errors->has('currency') ? 'is-invalid' : '' }}"
                                            wire:model="currency"
                                        >
                                            <option value="TRY">TRY (₺)</option>
                                            <option value="USD">USD ($)</option>
                                            <option value="EUR">EUR (€)</option>
                                            <option value="GBP">GBP (£)</option>
                                        </select>
                                        @error('currency')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    {{-- Dil --}}
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Language <span class="text-danger">*</span></label>
                                        <select
                                            class="form-select {{ $errors->has('language') ? 'is-invalid' : '' }}"
                                            wire:model="language"
                                        >
                                            <option value="tr">Türkçe</option>
                                            <option value="en">English</option>
                                            <option value="de">Deutsch</option>
                                            <option value="fr">Français</option>
                                            <option value="es">Español</option>
                                        </select>
                                        @error('language')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    {{-- Aktif mi? --}}
                                    <div class="col-12 mb-3">
                                        <div class="form-check">
                                            <input
                                                type="checkbox"
                                                class="form-check-input"
                                                wire:model="is_active"
                                                id="is_active"
                                            >
                                            <label class="form-check-label" for="is_active">
                                                Active
                                            </label>
                                        </div>
                                    </div>

                                </div>
                            </div>

                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" wire:click="closeModal">
                                    Cancel
                                </button>
                                <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                                    <span wire:loading.remove wire:target="store,update">
                                        {{ $editMode ? 'Update' : 'Save' }}
                                    </span>
                                    <span wire:loading wire:target="store,update">Processing...</span>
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
                            <h5 class="modal-title text-danger">Delete Confirmation</h5>
                            <button type="button" class="btn-close" wire:click="cancelDelete"></button>
                        </div>
                        <div class="modal-body">
                            <p>Are you sure you want to delete this company?</p>
                            <p class="text-muted small">This action cannot be undone.</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" wire:click="cancelDelete">
                                Cancel
                            </button>
                            <button type="button" class="btn btn-danger" wire:click="delete" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="delete">Delete</span>
                                <span wire:loading wire:target="delete">Deleting...</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="d-flex justify-content-between align-items-center mt-3">
            <div class="text-muted small">
                {{ $companies->firstItem() ?? 0 }} - {{ $companies->lastItem() ?? 0 }} / {{ $companies->total() }}
            </div>
            {{ $companies->links() }}
        </div>
    </div>
</div>
