<div>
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
        <div class="col-xl-3 col-md-6">
            <div class="card bg-green-img">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0 me-2">
                                <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                                    <i class="ti ti-calendar text-success fs-18"></i>
                                </span>
                            </div>
                        </div>
                        <div class="text-end">
                            <p class="mb-1">Total Leaves</p>
                            <h4>{{ \App\Models\Leave::count() }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card bg-yellow-img">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0 me-2">
                                <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                                    <i class="ti ti-clock-pause text-warning fs-18"></i>
                                </span>
                            </div>
                        </div>
                        <div class="text-end">
                            <p class="mb-1">Pending</p>
                            <h4>{{ \App\Models\Leave::where('status', 'pending')->count() }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card bg-blue-img">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0 me-2">
                                <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                                    <i class="ti ti-circle-check text-info fs-18"></i>
                                </span>
                            </div>
                        </div>
                        <div class="text-end">
                            <p class="mb-1">Approved</p>
                            <h4>{{ \App\Models\Leave::where('status', 'approved')->count() }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card bg-pink-img">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0 me-2">
                                <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                                    <i class="ti ti-circle-x text-pink fs-18"></i>
                                </span>
                            </div>
                        </div>
                        <div class="text-end">
                            <p class="mb-1">Rejected</p>
                            <h4>{{ \App\Models\Leave::where('status', 'rejected')->count() }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{-- Leaves List --}}
    <div class="card">
        <div class="card-header">
            <div class="d-flex align-items-center justify-content-between flex-wrap row-gap-3 mb-3">
                <div class="d-flex">
                    <h5 class="me-2">Leave List</h5>
                    <span class="badge bg-primary-transparent me-2">Total : {{ $this->totalStats['total'] }}</span>
                    <span class="badge bg-secondary-transparent">Remaining : {{ $this->totalStats['remaining'] }}</span>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-grow-1">
                <div class="flex-grow-1">
                    <input type="text" class="form-control" placeholder="Çalışan adı ara..." wire:model.live.debounce.300ms="search">
                </div>
                <!-- Export -->
                <div class="dropdown">
                    <a href="javascript:void(0);" class="dropdown-toggle btn btn-white d-inline-flex align-items-center" data-bs-toggle="dropdown">
                        <i class="ti ti-file-export me-1"></i>Export
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end p-3">
                        <li><a href="javascript:void(0);" class="dropdown-item rounded-1"><i class="ti ti-file-type-pdf me-1"></i>Export as PDF</a></li>
                        <li><a href="javascript:void(0);" class="dropdown-item rounded-1"><i class="ti ti-file-type-xls me-1"></i>Export as Excel</a></li>
                    </ul>
                </div>
                <!-- Yeni İzin -->
                <button type="button" class="btn btn-primary" wire:click="openModal">
                    <i class="ti ti-plus"></i> Yeni İzin
                </button>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="custom-datatable-filter table-responsive">
                <table class="table table table-hover table-bordered align-middle">
                    <thead class="thead-light">
                        <tr>
                            <th class="no-sort">
                                <div class="form-check form-check-md">
                                    <input class="form-check-input" type="checkbox" id="select-all">
                                </div>
                            </th>
                            <th style="cursor:pointer;" wire:click="sortByField('leave_type_id')">
                                Leave Type
                                @if($sortField==='leave_type_id')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            <th style="cursor:pointer;" wire:click="sortByField('start_date')">
                                From
                                @if($sortField==='start_date')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            <th>Approved By</th>
                            <th style="cursor:pointer;" wire:click="sortByField('end_date')">
                                To
                                @if($sortField==='end_date')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            <th style="cursor:pointer;" wire:click="sortByField('duration')">
                                No of Days
                                @if($sortField==='duration')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            <th>Location</th>
                            <th style="cursor:pointer;" wire:click="sortByField('status')">
                                Status
                                @if($sortField==='status')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            <th></th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($leaves as $leave)
                            <tr wire:key="leave-{{ $leave->leave_id }}">
                                <td>
                                    <div class="form-check form-check-md">
                                        <input class="form-check-input" type="checkbox" value="{{ $leave->leave_id }}">
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <p class="fs-14 fw-medium d-flex align-items-center mb-0">{{ $leave->leaveType->name ?? '-' }}</p>
                                        @if($leave->reason)
                                            <a href="javascript:void(0);" class="ms-2" data-bs-toggle="tooltip" data-bs-placement="right" data-bs-title="{{ $leave->reason }}">
                                                <i class="ti ti-info-circle text-info"></i>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    @if($leave->start_time)
                                        {{ \Carbon\Carbon::parse($leave->start_date)->format('d M Y') }} {{ $leave->start_time }}
                                    @else
                                        {{ \Carbon\Carbon::parse($leave->start_date)->format('d M Y') }}
                                    @endif
                                </td>
                                <td>
                                    @if($leave->approver)
                                        <div class="d-flex align-items-center file-name-icon">
                                            <a href="javascript:void(0);" class="avatar avatar-md border avatar-rounded">
                                                @if($leave->approver->photo)
                                                    <img src="{{ asset('storage/' . $leave->approver->photo) }}" class="img-fluid" alt="img">
                                                @else
                                                    <img src="{{ asset('build/img/users/user-34.jpg') }}" class="img-fluid" alt="img">
                                                @endif
                                            </a>
                                            <div class="ms-2">
                                                <h6 class="fw-medium"><a href="javascript:void(0);">{{ $leave->approver->first_name ?? '' }} {{ $leave->approver->sur_name ?? '' }}</a></h6>
                                                <span class="fs-12 fw-normal">Manager</span>
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if($leave->end_date)
                                        @if($leave->end_time)
                                            {{ \Carbon\Carbon::parse($leave->end_date)->format('d M Y') }} {{ $leave->end_time }}
                                        @else
                                            {{ \Carbon\Carbon::parse($leave->end_date)->format('d M Y') }}
                                        @endif
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if($leave->leaveType && $leave->leaveType->unit === 'hour')
                                        {{ $leave->duration }} Hours
                                    @else
                                        {{ $leave->duration }} Days
                                    @endif
                                </td>
                                <td>
                                    @if($leave->location)
                                        <span class="fs-14">{{ $leave->location }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="btn btn-sm btn-white d-inline-flex align-items-center" style="cursor:default; pointer-events:none;">
                                        @if($leave->status === 'approved')
                                            <span class="rounded-circle bg-transparent-success d-flex justify-content-center align-items-center me-2"><i class="ti ti-point-filled text-success"></i></span> Approved
                                        @elseif($leave->status === 'rejected')
                                            <span class="rounded-circle bg-transparent-danger d-flex justify-content-center align-items-center me-2"><i class="ti ti-point-filled text-danger"></i></span> Declined
                                        @else
                                            <span class="rounded-circle bg-transparent-purple d-flex justify-content-center align-items-center me-2"><i class="ti ti-point-filled text-purple"></i></span> New
                                        @endif
                                    </span>
                                </td>
                                <td>
                                    <div class="action-icon d-inline-flex">
                                        <a href="javascript:void(0);" wire:click="editLeave({{ $leave->leave_id }})" class="me-2"><i class="ti ti-edit"></i></a>
                                        @if(!in_array($leave->status, ['approved', 'rejected']))
                                            <a href="javascript:void(0);" wire:click="confirmDelete({{ $leave->leave_id }})"><i class="ti ti-trash"></i></a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">No leaves found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer">
            {{ $leaves->links() }}
        </div>
    </div>

    {{-- Ekleme / Düzenleme Modal --}}
    @if ($modalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $editMode ? 'İzin Düzenle' : 'Yeni İzin Ekle' }}</h5>
                        <button type="button" class="btn-close" wire:click="closeModal" aria-label="Close"></button>
                    </div>

                    <form wire:submit="save">
                        <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Employee <span class="text-danger">*</span></label>
                                    <select wire:model="employee_id" class="form-control @error('employee_id') is-invalid @enderror">
                                        <option value="">Select Employee</option>
                                        @foreach($this->employees as $emp)
                                            <option value="{{ $emp->id }}">{{ $emp->first_name }} {{ $emp->sur_name }}</option>
                                        @endforeach
                                    </select>
                                    @error('employee_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Leave Type <span class="text-danger">*</span></label>
                                    <select wire:model.live="leave_type_id" class="form-control @error('leave_type_id') is-invalid @enderror">
                                        <option value="">Select Leave Type</option>
                                        @foreach($this->leaveTypes as $type)
                                            <option value="{{ $type->leave_type_id }}">{{ $type->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('leave_type_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Start Date <span class="text-danger">*</span></label>
                                    <input type="date" wire:model.live="start_date" class="form-control @error('start_date') is-invalid @enderror">
                                    @error('start_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6 mb-3" id="end-date-field">
                                    <label class="form-label">End Date</label>
                                    <input type="date" wire:model.live="end_date" class="form-control @error('end_date') is-invalid @enderror">
                                    @error('end_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6 mb-3" id="start-time-field" style="display:none;">
                                    <label class="form-label">Start Time</label>
                                    <input type="time" wire:model.live="start_time" class="form-control @error('start_time') is-invalid @enderror">
                                    @error('start_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6 mb-3" id="end-time-field" style="display:none;">
                                    <label class="form-label">End Time</label>
                                    <input type="time" wire:model.live="end_time" class="form-control @error('end_time') is-invalid @enderror">
                                    @error('end_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Duration</label>
                                    <input type="number" step="0.01" wire:model="duration" class="form-control" readonly>
                                    <small class="text-muted">Otomatik hesaplanır</small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">İzinde Bulunulacak Yer</label>
                                    <input type="text" wire:model="location" class="form-control" placeholder="Örn: İstanbul, yurt dışı, ev...">
                                </div>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Reason</label>
                                    <textarea wire:model="reason" class="form-control" rows="3" placeholder="İzin açıklaması..."></textarea>
                                </div>
                                <!-- Status (sadece bilgi, statik) -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Status</label>
                                    <div class="form-control bg-light d-flex align-items-center" style="cursor:default;">
                                        @if($status === 'approved')
                                            <span class="rounded-circle bg-transparent-success d-flex justify-content-center align-items-center me-2"><i class="ti ti-point-filled text-success"></i></span> Approved
                                        @elseif($status === 'rejected')
                                            <span class="rounded-circle bg-transparent-danger d-flex justify-content-center align-items-center me-2"><i class="ti ti-point-filled text-danger"></i></span> Declined
                                        @else
                                            <span class="rounded-circle bg-transparent-purple d-flex justify-content-center align-items-center me-2"><i class="ti ti-point-filled text-purple"></i></span> Pending
                                        @endif
                                    </div>
                                </div>

                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" wire:click="closeModal">İptal</button>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="save">{{ $editMode ? 'Güncelle' : 'Kaydet' }}</span>
                                <span wire:loading wire:target="save">İşleniyor...</span>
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
                        <button type="button" class="btn-close" wire:click="$set('deleteModalOpen', false)"></button>
                    </div>
                    <div class="modal-body text-center">
                        <span class="avatar avatar-xl bg-danger-transparent rounded-circle mb-3">
                            <i class="ti ti-trash fs-36"></i>
                        </span>
                        <h4>Delete Leave?</h4>
                        <p class="text-muted mb-3">Bu izin kaydını silmek istediğinizden emin misiniz?</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="$set('deleteModalOpen', false)">İptal</button>
                        <button type="button" class="btn btn-danger" wire:click="deleteLeave" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="deleteLeave">Sil</span>
                            <span wire:loading wire:target="deleteLeave">Siliniyor...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Saatlik izin alanlarını göster/gizle --}}
    <script>
        document.addEventListener('livewire:updated', function() {
            const leaveTypeSelect = document.querySelector('[wire\\:model\\.live="leave_type_id"]');
            if (leaveTypeSelect) {
                const selectedOption = leaveTypeSelect.options[leaveTypeSelect.selectedIndex];
                if (selectedOption && selectedOption.value) {
                    const endDateField = document.getElementById('end-date-field');
                    const startTimeField = document.getElementById('start-time-field');
                    const endTimeField = document.getElementById('end-time-field');
                    const selectedText = (selectedOption.text || '').toLowerCase();
                    const isHourly = selectedText.includes('hour') || selectedText.includes('saat');
                    if (isHourly) {
                        if (endDateField) endDateField.style.display = 'none';
                        if (startTimeField) startTimeField.style.display = '';
                        if (endTimeField) endTimeField.style.display = '';
                    } else {
                        if (endDateField) endDateField.style.display = '';
                        if (startTimeField) startTimeField.style.display = 'none';
                        if (endTimeField) endTimeField.style.display = 'none';
                    }
                }
            }
        });
    </script>
</div>
