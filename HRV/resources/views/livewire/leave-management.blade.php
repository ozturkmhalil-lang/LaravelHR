<div>
    <div>
    {{-- Flash mesaj --}}
    @if (session('message'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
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
                                        {{ \Carbon\Carbon::parse($leave->start_date)->format('d M Y') }} {{ \Carbon\Carbon::parse($leave->start_time)->format('H:i') }}
                                    @else
                                        {{ \Carbon\Carbon::parse($leave->start_date)->format('d M Y') }}
                                    @endif
                                </td>
                                <td>
                                    @if($leave->approver)
                                        <div class="d-flex align-items-center file-name-icon">
                                            <a href="javascript:void(0);" class="avatar avatar-md border avatar-rounded overflow-hidden">
                                                @if($leave->approver->photo)
                                                    <img src="{{ asset('storage/' . $leave->approver->photo) }}" alt="img">
                                                @else
                                                    <img src="{{ asset('build/img/users/user-34.jpg') }}" alt="img">
                                                @endif
                                            </a>
                                            <div class="ms-2">
                                                <h6 class="fw-medium">
                                                    <a href="javascript:void(0);">
                                                        {{ $leave->approver->first_name ?? '' }} {{ $leave->approver->sur_name ?? '' }}
                                                    </a>
                                                </h6>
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
                                            {{ \Carbon\Carbon::parse($leave->end_date)->format('d M Y') }} {{ \Carbon\Carbon::parse($leave->end_time)->format('H:i') }}
                                        @else
                                            {{ \Carbon\Carbon::parse($leave->end_date)->format('d M Y') }}
                                        @endif
                                    @elseif($leave->end_time)
                                        {{ \Carbon\Carbon::parse($leave->start_date)->format('d M Y') }} {{ \Carbon\Carbon::parse($leave->end_time)->format('H:i') }}
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if($leave->leaveType && $leave->leaveType->unit === 'hour')
                                        @if($leave->start_time && $leave->end_time)
                                            @php
                                                $minutes = \Carbon\Carbon::parse($leave->start_time)->diffInMinutes(\Carbon\Carbon::parse($leave->end_time));
                                                $hours = floor($minutes / 60);
                                                $mins = $minutes % 60;
                                                $sure = '';
                                                if ($hours > 0) $sure .= $hours . ' Saat';
                                                if ($mins > 0) $sure .= ($hours > 0 ? ' ' : '') . $mins . ' Dakika';
                                                if ($sure === '') $sure = $minutes . ' Dakika';
                                            @endphp
                                            {{ $sure }}
                                        @else
                                            {{ $leave->duration }} Hours
                                        @endif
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
                                        @if(in_array($leave->status, ['approved', 'rejected']))
                                            <a href="javascript:void(0);" wire:click="editLeave({{ $leave->leave_id }})" class="me-2"><i class="ti ti-eye"></i></a>
                                        @else
                                            <a href="javascript:void(0);" wire:click="editLeave({{ $leave->leave_id }})" class="me-2"><i class="ti ti-edit"></i></a>
                                        @endif
                                        @if($leave->status === 'approved')
                                            <a href="{{ route('leave.pdf', $leave->leave_id) }}" class="me-2" title="PDF İndir" target="_blank"><i class="ti ti-file-type-pdf text-danger"></i></a>
                                        @endif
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
            {{ $leaves->links('pagination::bootstrap-5') }}
        </div>
    </div>

    {{-- ══════════════════════════════════════════════ --}}
    {{-- Ekleme / Düzenleme Modal (@if pattern)        --}}
    {{-- ══════════════════════════════════════════════ --}}
    @if ($modalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            @if($viewMode ?? false) İzin Detayı
                            @elseif($editMode) İzin Düzenle
                            @else Yeni İzin Ekle
                            @endif
                        </h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="closeModal" aria-label="Close">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <form wire:submit="save">
                        {{-- ══════════ BAKİYE HATASI ══════════ --}}
                        @error('balance')
                            <div class="alert alert-danger mx-3 mt-3 mb-0">
                                <i class="ti ti-alert-triangle me-1"></i>
                                {{ $message }}
                            </div>
                        @enderror
                        <div class="modal-body" style="max-height: 70vh; overflow-y: auto; overflow-x: hidden; word-wrap: break-word; word-break: break-word;">
                            <div class="row">
                                <!-- Employee — giriş yapan kullanıcı (sabit) -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Çalışan</label>
                                    @if($this->currentEmployee)
                                        <div class="form-control bg-light d-flex align-items-center" style="cursor:default;">
                                            <div>
                                                <span class="fw-medium d-block fs-13">
                                                    {{ $this->currentEmployee->first_name }} {{ $this->currentEmployee->sur_name }}
                                                    <small class="text-muted">{{ $this->currentEmployee->employee_id }}</small>
                                                </span>

                                            </div>
                                        </div>
                                    @else
                                        <div class="form-control bg-light text-muted">
                                            Kullanıcı bilgisi bulunamadı
                                        </div>
                                    @endif

                                    @error('employee_id') <div class="text-danger fs-12 mt-1">{{ $message }}</div> @enderror
                                </div>

                                <!-- Leave Type -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Leave Type <span class="text-danger">*</span></label>
                                    <select wire:model.live="leave_type_id" class="form-control @error('leave_type_id') is-invalid @enderror" id="leave_type_select" @if($viewMode ?? false) disabled @endif>
                                        <option value="">Select Leave Type</option>
                                        @foreach($this->leaveTypes as $type)
                                            <option value="{{ $type->leave_type_id }}" data-unit="{{ $type->unit }}">{{ $type->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('leave_type_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <!-- Start Date -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Start Date <span class="text-danger">*</span></label>
                                    <input type="date"
                                        wire:model.live="start_date"
                                        wire:click="calculateDuration"
                                        class="form-control @error('start_date') is-invalid @enderror"
                                        @if($viewMode ?? false) disabled @endif>
                                    @error('start_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <!-- End Date (daily only) -->
                                @if($selectedUnit !== 'hour')
                                <div class="col-md-6 mb-3" id="end-date-field">
                                    <label class="form-label">End Date</label>
                                    <input type="date"
                                        wire:model.live="end_date"
                                        wire:click="calculateDuration"
                                        class="form-control @error('end_date') is-invalid @enderror"
                                        @if($viewMode ?? false) disabled @endif>

                                    @error('end_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                @endif
                                @php
                                    $selectedType = $this->leaveTypes->firstWhere('leave_type_id', $leave_type_id);
                                    $canHalfDay   = $selectedType
                                                    && $selectedType->allows_half_day
                                                    && $start_date
                                                    && $start_date === $end_date;
                                @endphp

                                @if($canHalfDay)
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Süre</label>
                                        <div class="form-check form-switch mt-2">
                                            <input class="form-check-input" type="checkbox"
                                                wire:model.live="halfDay" id="half_day">
                                            <label class="form-check-label" for="half_day">
                                                Yarım Gün (0.5)
                                            </label>
                                        </div>
                                        <small class="text-muted">İşaretlenmezse tam gün sayılır</small>
                                    </div>
                                @endif
                                <!-- Start Time (hourly only) -->
                                @if($selectedUnit === 'hour')
                                <div class="col-md-6 mb-3" id="start-time-field">
                                    <label class="form-label">Start Time</label>
                                    <input type="time"
                                        wire:model.live="start_time"
                                        wire:click="calculateDuration"
                                        class="form-control @error('start_time') is-invalid @enderror"
                                        @if($viewMode ?? false) disabled @endif>
                                    @error('start_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                @endif
                                <!-- End Time (hourly only) -->
                                @if($selectedUnit === 'hour')
                                <div class="col-md-6 mb-3" id="end-time-field">
                                    <label class="form-label">End Time</label>
                                    <input type="time"
                                        wire:model.live="end_time"
                                        wire:click="calculateDuration"
                                        class="form-control @error('end_time') is-invalid @enderror"
                                        @if($viewMode ?? false) disabled @endif>
                                    @error('end_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                @endif
                                <!-- Duration (daily only) -->
                                @if($selectedUnit !== 'hour')
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Duration</label>
                                    <input type="number" wire:model="duration" class="form-control" readonly disabled>
                                    <small class="text-muted">Otomatik hesaplanır</small>
                                    @error('duration')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                                @endif
                                {{-- Duration (hourly only) --}}
                                @if($selectedUnit === 'hour')
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Duration</label>
                                    @if($start_time && $end_time)
                                        @php
                                            // $duration saat cinsinden (ör. 1.28) — mutlak değer al, dakikaya çevir
                                            $totalMinutes = (int) round(abs((float) $duration) * 60);
                                            $hours = intdiv($totalMinutes, 60);
                                            $mins  = $totalMinutes % 60;

                                            $sure = trim(
                                                ($hours > 0 ? $hours . ' Saat' : '') .
                                                ($mins > 0 ? ($hours > 0 ? ' ' : '') . $mins . ' Dakika' : '')
                                            );

                                            if ($sure === '') {
                                                $sure = '0 Dakika';
                                            }
                                        @endphp
                                        <input type="text" class="form-control" value="{{ $sure }}" readonly disabled>
                                    @else
                                        <input type="text" class="form-control" value="Saatleri seçiniz" readonly disabled>
                                        <small class="text-muted">Başlangıç ve bitiş saati seçin</small>
                                    @endif
                                </div>
                                @endif
                                {{-- İş Başı Tarihi (daily only) --}}
                                @if($selectedUnit !== 'hour' && !empty($end_date))
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">İş Başı Tarihi</label>
                                    <div class="form-control bg-light" style="font-weight:bold; color:#155724;">
                                        @php
                                            $isBas = \Carbon\Carbon::parse($end_date)->addDay();
                                            $holidays = \App\Models\Holiday::where('is_active', true)->pluck('date')->map(fn($d) => \Carbon\Carbon::parse($d)->format('Y-m-d'))->toArray();
                                            while ($isBas->isWeekend() || in_array($isBas->format('Y-m-d'), $holidays)) {
                                                $isBas->addDay();
                                            }
                                        @endphp
                                        {{ $isBas->format('d.m.Y') }} ({{ $isBas->isoFormat('dddd') }})
                                    </div>
                                    <small class="text-muted">İzin bitişinden sonraki ilk çalışma günü</small>
                                </div>
                                @endif

                                <!-- Location -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">İzinde Bulunulacak Yer</label>
                                    <input type="text" wire:model="location" class="form-control" placeholder="Örn: İstanbul, yurt dışı, ev..." @if($viewMode ?? false) disabled @endif>
                                </div>
                                <!-- Reason -->
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Reason</label>
                                    <textarea wire:model.live="reason" class="form-control @error('reason') is-invalid @enderror" rows="3" maxlength="1000" placeholder="İzin açıklaması..." @if($viewMode ?? false) disabled @endif></textarea>
                                    @error('reason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <small class="text-muted">{{ strlen($reason) }} / 1000 karakter</small>
                                </div>
                                <!-- Status (sadece bilgi, statik) -->
                                <div class="col-md-6 mb-1">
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
                                @php
                                    $selectedType = $this->leaveTypes->firstWhere('leave_type_id', $leave_type_id);
                                @endphp

                                @if($selectedType?->requires_document)
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">
                                            Belge <span class="text-danger">*</span>
                                        </label>
                                        <input type="file"
                                            class="form-control @error('document') is-invalid @enderror"
                                            wire:model="document"
                                            accept=".pdf,.jpg,.jpeg,.png">
                                        <small class="text-muted">PDF, JPG veya PNG · Max 5 MB</small>

                                        <div wire:loading wire:target="document" class="text-muted small mt-1">
                                            <span class="spinner-border spinner-border-sm me-1"></span>
                                            Yükleniyor...
                                        </div>

                                        @error('document') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    </div>
                                @endif
                            </div>
                            {{-- Ret Sebebi (sadece reddedilmiş izinlerde) --}}
                            @if(($viewMode ?? false) && $status === 'rejected')
                                <div class="mt-1">
                                    <div class="alert alert-danger mb-0" style="padding: 8px 12px; max-height:150px; overflow-y: auto; word-wrap: break-word; word-break: break-word;">
                                        <div style="font-weight:bold; font-size:13px; margin-bottom:12px; line-height: 1.2;"><i class="ti ti-circle-x me-1"></i>Ret Sebebi</div>
                                        <div style="margin:0; font-size:12px; white-space: pre-wrap;">{{ trim($leave_id ? \App\Models\Leave::find($leave_id)?->rejection_reason ?? 'Belirtilmemiş' : 'Belirtilmemiş') }}</div>
                                    </div>
                                </div>
                            @endif
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" wire:click="closeModal">Kapat</button>
                            @if(!($viewMode ?? false))
                                <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                                    <span wire:loading.remove wire:target="save">{{ $editMode ? 'Güncelle' : 'Kaydet' }}</span>
                                    <span wire:loading wire:target="save">İşleniyor...</span>
                                </button>
                            @endif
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

        {{-- ══════════ AVANS İZİN ONAY MODALI ══════════ --}}
    @if ($advanceModalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title text-warning">
                            <i class="ti ti-alert-triangle me-1"></i> Avans İzin Onayı
                        </h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="closeAdvanceModal">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-warning mb-3">
                            <i class="ti ti-info-circle me-1"></i>
                            {{ $advanceInfo['message'] ?? '' }}
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <div class="border rounded p-2 text-center">
                                    <small class="text-muted d-block">Kalan Bakiye</small>
                                    <strong class="fs-16">{{ $advanceInfo['remaining'] ?? 0 }} gün</strong>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="border rounded p-2 text-center">
                                    <small class="text-muted d-block">Talep</small>
                                    <strong class="fs-16">{{ $advanceInfo['duration'] ?? 0 }} gün</strong>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="border rounded p-2 text-center border-warning">
                                    <small class="text-muted d-block">Eksiye Düşecek</small>
                                    <strong class="fs-16 text-danger">-{{ $advanceInfo['advance_days'] ?? 0 }} gün</strong>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="border rounded p-2 text-center">
                                    <small class="text-muted d-block">Avans Limiti</small>
                                    <strong class="fs-16">{{ $advanceInfo['max_advance'] ?? 0 }} gün</strong>
                                </div>
                            </div>
                        </div>

                        <div class="border rounded p-3 bg-light mb-3">
                            <p class="mb-0 fs-13">
                                {{ \App\Services\LeaveBalanceService::advanceConsentText(
                                    $advanceInfo['advance_days'] ?? 0,
                                    $advanceInfo['max_advance'] ?? 0
                                ) }}
                            </p>
                        </div>

                        <div class="form-check">
                            <input class="form-check-input @error('advanceAgreed') is-invalid @enderror"
                                   type="checkbox"
                                   wire:model.live="advanceAgreed"
                                   id="advance_agreed">
                            <label class="form-check-label" for="advance_agreed">
                                Yukarıdaki metni okudum, avans izin kullanımını <strong>onaylıyorum</strong>.
                            </label>
                            @error('advanceAgreed') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeAdvanceModal">Vazgeç</button>
                        <button type="button" class="btn btn-warning"
                                wire:click="confirmAdvance"
                                wire:loading.attr="disabled"
                                @if(!$advanceAgreed) disabled @endif>
                            <span wire:loading.remove wire:target="confirmAdvance">Onayla ve İzni Ver</span>
                            <span wire:loading wire:target="confirmAdvance">İşleniyor...</span>
                        </button>
                    </div>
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
                        <h4>İzin kaydını sil</h4>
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

    {{-- ══════════ AVANS İZİN ONAY MODALI ══════════ --}}
    @if ($advanceModalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title text-warning">
                            <i class="ti ti-alert-triangle me-1"></i> Avans İzin Onayı
                        </h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="closeAdvanceModal">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-warning mb-3">
                            <i class="ti ti-info-circle me-1"></i>
                            {{ $advanceInfo['message'] ?? '' }}
                        </div>

                        <div class="row mb-3">
                            <div class="col-6">
                                <small class="text-muted d-block">Mevcut Bakiye</small>
                                <strong>{{ $advanceInfo['remaining'] ?? 0 }} gün</strong>
                            </div>
                            <div class="col-6">
                                <small class="text-muted d-block">Talep Edilen</small>
                                <strong>{{ $advanceInfo['duration'] ?? 0 }} gün</strong>
                            </div>
                            <div class="col-6 mt-2">
                                <small class="text-muted d-block">Eksiye Düşecek</small>
                                <strong class="text-danger">{{ $advanceInfo['advance_days'] ?? 0 }} gün</strong>
                            </div>
                            <div class="col-6 mt-2">
                                <small class="text-muted d-block">Avans Limiti</small>
                                <strong>{{ $advanceInfo['max_advance'] ?? 0 }} gün</strong>
                            </div>
                        </div>

                        <div class="border rounded p-3 bg-light mb-3">
                            <p class="mb-0 fs-13">
                                Bu izin talebini onayladığımda,
                                <strong>{{ $advanceInfo['advance_days'] ?? 0 }} gün</strong>
                                izin bakiyemi avans olarak kullanmış olacağım.
                                Kalan bakiyem eksiye düşecek ve ileride hak edeceğim izinlerden düşülecektir.
                                Avans limitim <strong>{{ $advanceInfo['max_advance'] ?? 0 }} gün</strong>dür.
                                Bu durumu kabul ediyorum.
                            </p>
                        </div>

                        <div class="form-check">
                            <input class="form-check-input @error('advanceAgreed') is-invalid @enderror"
                                   type="checkbox"
                                   wire:model.live="advanceAgreed"
                                   id="advance_agree">
                            <label class="form-check-label fw-medium" for="advance_agree">
                                Yukarıdaki metni okudum, avans izin kullanımını onaylıyorum.
                            </label>
                            @error('advanceAgreed') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeAdvanceModal">Vazgeç</button>
                        <button type="button" class="btn btn-warning" wire:click="confirmAdvance"
                                @if(!$advanceAgreed) disabled @endif>
                            <i class="ti ti-check"></i> Onaylıyorum ve Devam Et
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
</div>
