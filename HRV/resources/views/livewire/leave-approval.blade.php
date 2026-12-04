<div>
    <div>
    {{-- Flash mesaj --}}
    @if (session('message'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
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
                            <p class="mb-1">Toplam İzin</p>
                            <h4>{{ $this->stats['total'] }}</h4>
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
                            <p class="mb-1">Beklemede</p>
                            <h4>{{ $this->stats['pending'] }}</h4>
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
                            <p class="mb-1">Onaylanan</p>
                            <h4>{{ $this->stats['approved'] }}</h4>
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
                            <p class="mb-1">Reddedilen</p>
                            <h4>{{ $this->stats['rejected'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- İzin Onay Listesi --}}
    <div class="card">
        <div class="card-header">
            <div class="d-flex align-items-center justify-content-between flex-wrap row-gap-3 mb-3">
                <div class="d-flex">
                    <h5 class="me-2">İzin Onay Yönetimi</h5>
                    <span class="badge bg-warning-transparent me-2">Beklemede : {{ $this->stats['pending'] }}</span>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-grow-1">
                <div class="flex-grow-1">
                    <input type="text" class="form-control" placeholder="Çalışan adı ara..." wire:model.live.debounce.300ms="search">
                </div>
                <select class="form-select" style="width:auto;" wire:model.live="filterStatus">
                    <option value="">Tüm Durumlar</option>
                    <option value="pending">Beklemede</option>
                    <option value="approved">Onaylanan</option>
                    <option value="rejected">Reddedilen</option>
                </select>
                <select class="form-select" style="width:auto;" wire:model.live="filterLeaveType">
                    <option value="">Tüm İzin Türleri</option>
                    @foreach($this->leaveTypes as $type)
                        <option value="{{ $type->leave_type_id }}">{{ $type->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="custom-datatable-filter table-responsive">
                <table class="table table-hover table-bordered align-middle">
                    <thead class="thead-light">
                        <tr>
                            <th>Çalışan</th>
                            <th style="cursor:pointer;" wire:click="sortByField('leave_type_id')">
                                İzin Türü
                                @if($sortField==='leave_type_id')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            <th style="cursor:pointer;" wire:click="sortByField('start_date')">
                                Başlangıç
                                @if($sortField==='start_date')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            <th style="cursor:pointer;" wire:click="sortByField('end_date')">
                                Bitiş
                                @if($sortField==='end_date')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            <th style="cursor:pointer;" wire:click="sortByField('duration')">
                                Süre
                                @if($sortField==='duration')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            <th>Açıklama</th>
                            <th style="cursor:pointer;" wire:click="sortByField('status')">
                                Durum
                                @if($sortField==='status')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            <th style="width:180px;">İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($leaves as $leave)
                            <tr wire:key="leave-{{ $leave->leave_id }}">
                                {{-- Çalışan --}}
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="avatar avatar-md border avatar-rounded me-2">
                                            @if($leave->employee && $leave->employee->photo)
                                                <img src="{{ asset('storage/' . $leave->employee->photo) }}" class="img-fluid" alt="img">
                                            @else
                                                <img src="{{ asset('build/img/users/user-34.jpg') }}" class="img-fluid" alt="img">
                                            @endif
                                        </span>
                                        <div>
                                            <h6 class="fw-medium mb-0">
                                                {{ $leave->employee->first_name ?? '—' }} {{ $leave->employee->sur_name ?? '' }}
                                            </h6>
                                            <small class="text-muted">{{ $leave->employee->employee_id ?? '' }}</small>
                                        </div>
                                    </div>
                                </td>

                                {{-- İzin Türü --}}
                                <td>{{ $leave->leaveType->name ?? '—' }}</td>

                                {{-- Tarih --}}
                                <td>{{ \Carbon\Carbon::parse($leave->start_date)->format('d.m.Y') }}</td>
                                <td>{{ $leave->end_date ? \Carbon\Carbon::parse($leave->end_date)->format('d.m.Y') : '—' }}</td>

                                @if($this->viewLeave?->document_path)
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Belge</label>
                                        <div>
                                            <a href="{{ asset('storage/' . $this->viewLeave->document_path) }}"
                                            target="_blank"
                                            class="btn btn-sm btn-outline-primary">
                                                <i class="ti ti-file-download"></i> Belgeyi Görüntüle
                                            </a>
                                        </div>
                                    </div>
                                @endif

                                {{-- Süre --}}
                                <td>{{ $leave->duration }} {{ $leave->leaveType->unit === 'hour' ? 'saat' : 'gün' }}</td>

                                {{-- Açıklama --}}
                                <td>
                                    @if($leave->reason)
                                        <span data-bs-toggle="tooltip" data-bs-title="{{ $leave->reason }}">
                                            {{ \Illuminate\Support\Str::limit($leave->reason, 40) }}
                                        </span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>

                                {{-- Durum --}}
                                <td>
                                    @if($leave->status === 'pending')
                                        <span class="badge bg-warning-transparent text-warning">Bekliyor</span>
                                    @elseif($leave->status === 'approved')
                                        <span class="badge bg-success-transparent text-success">Onaylandı</span>
                                    @else
                                        <span class="badge bg-danger-transparent text-danger">Reddedildi</span>
                                    @endif
                                </td>

                                {{-- İşlem --}}
                                <td>
                                    @if($leave->status === 'pending')
                                        <div class="action-icon d-inline-flex">
                                            <a href="javascript:void(0);" wire:click="confirmApprove({{ $leave->leave_id }})" class="me-2" title="Onayla">
                                                <i class="ti ti-check text-success"></i>
                                            </a>
                                            <a href="javascript:void(0);" wire:click="confirmReject({{ $leave->leave_id }})" title="Reddet">
                                                <i class="ti ti-x text-danger"></i>
                                            </a>
                                        </div>
                                    @else
                                        <a href="javascript:void(0);" wire:click="viewLeaveDetail({{ $leave->leave_id }})" title="Detay">
                                            <i class="ti ti-eye"></i>
                                        </a>
                                    @endif

                                    @if($leave->document_path)
                                        <a href="{{ asset('storage/' . $leave->document_path) }}" target="_blank"
                                        title="Belge" class="me-2">
                                            <i class="ti ti-paperclip"></i>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">İzin talebi bulunamadı.</td>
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

    {{-- Detay Modal --}}
    @if ($modalOpen && $viewLeave)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">İzin Detayı</h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="closeModal" aria-label="Close">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <div class="modal-body" style="max-height: 70vh; overflow-y: auto; overflow-x: hidden; word-wrap: break-word; word-break: break-word;">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted">Çalışan</label>
                                <div class="form-control bg-light" style="word-wrap: break-word; word-break: break-word; overflow-wrap: break-word;">{{ $viewLeave->employee->first_name ?? '' }} {{ $viewLeave->employee->sur_name ?? '' }}</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted">İzin Türü</label>
                                <div class="form-control bg-light" style="word-wrap: break-word; word-break: break-word; overflow-wrap: break-word;">{{ $viewLeave->leaveType->name ?? '-' }}</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted">Başlangıç</label>
                                <div class="form-control bg-light">
                                    @if($viewLeave->start_time)
                                        {{ \Carbon\Carbon::parse($viewLeave->start_date)->format('d M Y') }} {{ \Carbon\Carbon::parse($viewLeave->start_time)->format('H:i') }}
                                    @else
                                        {{ \Carbon\Carbon::parse($viewLeave->start_date)->format('d M Y') }}
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted">Bitiş</label>
                                <div class="form-control bg-light">
                                    @if($viewLeave->end_date)
                                        {{ \Carbon\Carbon::parse($viewLeave->end_date)->format('d M Y') }}
                                    @elseif($viewLeave->end_time)
                                        {{ \Carbon\Carbon::parse($viewLeave->start_date)->format('d M Y') }} {{ \Carbon\Carbon::parse($viewLeave->end_time)->format('H:i') }}
                                    @else
                                        —
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted">Süre</label>
                                <div class="form-control bg-light">
                                    @if($viewLeave->leaveType && $viewLeave->leaveType->unit === 'hour')
                                        @php
                                            $minutes = \Carbon\Carbon::parse($viewLeave->start_time)->diffInMinutes(\Carbon\Carbon::parse($viewLeave->end_time));
                                            $hours = floor($minutes / 60);
                                            $mins = $minutes % 60;
                                            $sure = '';
                                            if ($hours > 0) $sure .= $hours . ' Saat';
                                            if ($mins > 0) $sure .= ($hours > 0 ? ' ' : '') . $mins . ' Dakika';
                                            if ($sure === '') $sure = $minutes . ' Dakika';
                                        @endphp
                                        {{ \Carbon\Carbon::parse($viewLeave->start_time)->format('H:i') }} - {{ \Carbon\Carbon::parse($viewLeave->end_time)->format('H:i') }} <small class="text-muted">{{ $sure }}</small>
                                    @else
                                        {{ $viewLeave->duration }} Gün
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted">Durum</label>
                                <div class="form-control bg-light">
                                    @if($viewLeave->status === 'approved')
                                        Onaylandı
                                    @elseif($viewLeave->status === 'rejected')
                                        Reddedildi
                                    @else
                                        Beklemede
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted">İzinde Bulunulacak Yer</label>
                                <div class="form-control bg-light" style="word-wrap: break-word; word-break: break-word; overflow-wrap: break-word;">{{ $viewLeave->location ?? '—' }}</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted">Onaylayan</label>
                                <div class="form-control bg-light">
                                    @if($viewLeave->approver)
                                        {{ $viewLeave->approver->first_name ?? '' }} {{ $viewLeave->approver->sur_name ?? '' }}
                                    @else
                                        —
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label text-muted">Açıklama</label>
                                <div class="form-control bg-light" style="min-height:60px; max-height:150px; overflow-y: auto; word-wrap: break-word; word-break: break-word; overflow-wrap: break-word; white-space: pre-wrap;">{{ $viewLeave->reason ?? '—' }}</div>
                            </div>
                            {{-- Ret Sebebi (modal içinde) --}}
                            @if($viewLeave?->status === 'rejected' && $viewLeave?->rejection_reason)
                            <div class="col-md-12 mb-3">
                                <label class="form-label text-muted">Ret Sebebi</label>
                                <div class="form-control bg-light border-danger" style="min-height:60px; max-height:150px; overflow-y: auto; word-wrap: break-word; word-break: break-word; overflow-wrap: break-word; white-space: pre-wrap;">{{ $viewLeave->rejection_reason }}</div>
                            </div>
                            @endif
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeModal">Kapat</button>
                        @if($viewLeave->status === 'pending')
                            <button type="button" class="btn btn-success" wire:click="confirmApprove({{ $viewLeave->leave_id }})">
                                <i class="ti ti-check me-1"></i> Onayla
                            </button>
                            <button type="button" class="btn btn-danger" wire:click="confirmReject({{ $viewLeave->leave_id }})">
                                <i class="ti ti-x me-1"></i> Reddet
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Onay/Red Modal --}}
    @if ($confirmModalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            @if($confirmAction === 'approve')
                                <span class="text-success"><i class="ti ti-circle-check me-1"></i>İzin Onayı</span>
                            @else
                                <span class="text-danger"><i class="ti ti-circle-x me-1"></i>İzin Reddi</span>
                            @endif
                        </h5>
                        <button type="button" class="btn-close" wire:click="closeConfirmModal"></button>
                    </div>
                    <div class="modal-body">
                        @if($confirmAction === 'approve')
                            <div class="text-center">
                                <span class="avatar avatar-xl bg-success-transparent rounded-circle mb-3">
                                    <i class="ti ti-circle-check text-success fs-36"></i>
                                </span>
                                <h4>İzni Onayla?</h4>
                                <p class="text-muted mb-0">{{ $confirmLeaveName }} adlı çalışanın iznini onaylamak istediğinize emin misiniz?</p>
                            </div>
                        @else
                            <div class="text-center">
                                <span class="avatar avatar-xl bg-danger-transparent rounded-circle mb-3">
                                    <i class="ti ti-circle-x text-danger fs-36"></i>
                                </span>
                                <h4>İzni Reddet?</h4>
                                <p class="text-muted mb-0">{{ $confirmLeaveName }} adlı çalışanın iznini reddetmek istediğinize emin misiniz?</p>
                            </div>
                            <div class="mt-3 text-start">
                                <label class="form-label">Ret Sebebi <span class="text-danger">*</span></label>
                                <textarea wire:model.live="rejectionReason" class="form-control @error('rejectionReason') is-invalid @enderror" rows="3" maxlength="1000" placeholder="Ret sebebini yazınız... (Maksimum 1000 karakter)"></textarea>
                                <small class="text-muted">{{ strlen($rejectionReason) }} / 1000 karakter</small>
                                @error('rejectionReason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeConfirmModal">İptal</button>
                        @if($confirmAction === 'approve')
                            <button type="button" class="btn btn-success" wire:click="executeConfirm" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="executeConfirm"><i class="ti ti-check me-1"></i>Onayla</span>
                                <span wire:loading wire:target="executeConfirm">İşleniyor...</span>
                            </button>
                        @else
                            <button type="button" class="btn btn-danger" wire:click="executeConfirm" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="executeConfirm"><i class="ti ti-x me-1"></i>Reddet</span>
                                <span wire:loading wire:target="executeConfirm">İşleniyor...</span>
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>
</div>
