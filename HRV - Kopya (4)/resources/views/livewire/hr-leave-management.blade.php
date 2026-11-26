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
            <div class="card bg-blue-img">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0 me-2">
                                <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                                    <i class="ti ti-calendar-check text-info fs-18"></i>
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
                                    <i class="ti ti-alert-triangle text-warning fs-18"></i>
                                </span>
                            </div>
                        </div>
                        <div class="text-end">
                            <p class="mb-1">Belge Bekleyen</p>
                            <h4>{{ $this->stats['document_pending'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card bg-green-img">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0 me-2">
                                <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                                    <i class="ti ti-clipboard-check text-success fs-18"></i>
                                </span>
                            </div>
                        </div>
                        <div class="text-end">
                            <p class="mb-1">Belge Geldi</p>
                            <h4>{{ $this->stats['document_received'] }}</h4>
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
                                    <i class="ti ti-shield-check text-pink fs-18"></i>
                                </span>
                            </div>
                        </div>
                        <div class="text-end">
                            <p class="mb-1">İK Onaylı</p>
                            <h4>{{ $this->stats['hr_approved'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Liste --}}
    <div class="card">
        <div class="card-header">
            <div class="d-flex align-items-center justify-content-between flex-wrap row-gap-3 mb-3">
                <div class="d-flex">
                    <h5 class="me-2">İK İzin Yönetimi</h5>
                    <span class="badge bg-warning-transparent me-2">Belge Bekleyen : {{ $this->stats['document_pending'] }}</span>
                    <span class="badge bg-danger-transparent">Reddedilen : {{ $this->stats['rejected'] }}</span>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-grow-1 flex-wrap">
                <div class="flex-grow-1" style="min-width:200px;">
                    <input type="text" class="form-control" placeholder="Çalışan adı veya kimlik no ara..." wire:model.live.debounce.300ms="search">
                </div>
                <select class="form-select" style="width:auto;" wire:model.live="filterLeaveType">
                    <option value="">Tüm İzin Türleri</option>
                    @foreach($leaveTypes as $lt)
                        <option value="{{ $lt->leave_type_id }}">{{ $lt->name }}</option>
                    @endforeach
                </select>
                <select class="form-select" style="width:auto;" wire:model.live="filterStatus">
                    <option value="">Tüm Durumlar</option>
                    <option value="approved">Onaylanan</option>
                    <option value="rejected">Reddedilen</option>
                </select>
                <select class="form-select" style="width:auto;" wire:model.live="filterDocument">
                    <option value="">Tüm Belge Durumları</option>
                    <option value="pending">Belge Bekliyor</option>
                    <option value="received">Belge Geldi</option>
                </select>
                <select class="form-select" style="width:auto;" wire:model.live="filterHr">
                    <option value="">Tüm İK Durumları</option>
                    <option value="pending">İK Onayı Bekliyor</option>
                    <option value="approved">İK Onaylı</option>
                </select>
                <button type="button" class="btn btn-outline-warning" wire:click="sendBulkReminders" wire:loading.attr="disabled">
                    <i class="ti ti-mail-forward"></i> Seçilenlere Hatırlatma
                </button>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="custom-datatable-filter table-responsive">
                <table class="table table-hover table-bordered align-middle">
                    <thead class="thead-light">
                        <tr>
                            <th style="width:40px;">
                                <div class="form-check form-check-md">
                                    <input class="form-check-input" type="checkbox" wire:model.live="selectAll">
                                </div>
                            </th>
                            <th>Çalışan</th>
                            <th>İzin Türü</th>
                            <th>Başlangıç</th>
                            <th>Bitiş</th>
                            <th>Süre</th>
                            <th>Yönetici Onayı</th>
                            <th>Belge Durumu</th>
                            <th>İK Onayı</th>
                            <th style="width:200px;">İşlem</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($leaves as $leave)
                            @php
                                // Sadece onaylı + belge bekleyen + kilitlenmemiş izinler seçilebilir
                                $selectable = $leave->status === 'approved'
                                    && $leave->document_status === 'pending'
                                    && !$leave->hr_approved_at;
                            @endphp
                            <tr wire:key="hr-leave-{{ $leave->leave_id }}">
                                <td>
                                    <div class="form-check form-check-md">
                                        <input class="form-check-input"
                                               type="checkbox"
                                               value="{{ $leave->leave_id }}"
                                               wire:model.live="selected"
                                               @if(!$selectable) disabled title="Bu kayıt hatırlatma için uygun değil" @endif>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <a href="javascript:void(0);" class="avatar avatar-md border avatar-rounded me-2">
                                            @if($leave->employee && $leave->employee->photo)
                                                <img src="{{ asset('storage/' . $leave->employee->photo) }}" class="img-fluid" alt="img">
                                            @else
                                                <img src="{{ asset('build/img/users/user-34.jpg') }}" class="img-fluid" alt="img">
                                            @endif
                                        </a>
                                        <div>
                                            <h6 class="fw-medium mb-0">{{ $leave->employee->first_name ?? '' }} {{ $leave->employee->sur_name ?? '' }}</h6>
                                            <span class="fs-12 text-muted">{{ $leave->employee->main_department_id ?? '' }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $leave->leaveType->name ?? '-' }}</td>
                                <td>{{ \Carbon\Carbon::parse($leave->start_date)->format('d.m.Y') }}</td>
                                <td>{{ $leave->end_date ? \Carbon\Carbon::parse($leave->end_date)->format('d.m.Y') : '-' }}</td>
                                <td>{{ $leave->duration }} gün</td>

                                {{-- Yönetici Onayı / Ret --}}
                                <td>
                                    @if($leave->status === 'approved')
                                        <span class="badge bg-success-transparent text-success">
                                            <i class="ti ti-check me-1"></i>Onaylandı
                                        </span>
                                        <div class="fs-11 text-muted mt-1">
                                            {{ $leave->approved_at ? \Carbon\Carbon::parse($leave->approved_at)->format('d.m.Y H:i') : '' }}
                                        </div>
                                    @else
                                        <span class="badge bg-danger-transparent text-danger">
                                            <i class="ti ti-x me-1"></i>Reddedildi
                                        </span>
                                        @if($leave->rejection_reason)
                                            <div class="fs-11 text-muted mt-1" data-bs-toggle="tooltip" data-bs-title="{{ $leave->rejection_reason }}">
                                                {{ strlen($leave->rejection_reason) > 30 ? substr($leave->rejection_reason, 0, 30) . '...' : $leave->rejection_reason }}
                                            </div>
                                        @endif
                                    @endif
                                </td>

                                {{-- Belge Durumu --}}
                                <td>
                                    @if($leave->status === 'rejected')
                                        <span class="text-muted">—</span>
                                    @elseif($leave->document_status === 'received')
                                        <span class="badge bg-success-transparent text-success">
                                            <i class="ti ti-clipboard-check me-1"></i>Geldi
                                        </span>
                                        <div class="fs-11 text-muted mt-1">
                                            {{ $leave->document_received_at ? \Carbon\Carbon::parse($leave->document_received_at)->format('d.m.Y H:i') : '' }}
                                        </div>
                                    @else
                                        <span class="badge bg-warning-transparent text-warning">
                                            <i class="ti ti-alert-triangle me-1"></i>Bekliyor
                                        </span>
                                        @if($leave->reminder_count > 0)
                                            <div class="fs-11 text-muted mt-1">
                                                {{ $leave->reminder_count }} hatırlatma gönderildi
                                            </div>
                                        @endif
                                    @endif
                                </td>

                                {{-- İK Onayı (reddedilenler dahil) --}}
                                <td>
                                    @if($leave->hr_approved_at)
                                        <span class="badge bg-success-transparent text-success">
                                            <i class="ti ti-shield-check me-1"></i>Onaylı
                                        </span>
                                        <div class="fs-11 text-muted mt-1">
                                            {{ \Carbon\Carbon::parse($leave->hr_approved_at)->format('d.m.Y H:i') }}
                                        </div>
                                    @else
                                        <span class="badge bg-secondary-transparent">Bekliyor</span>
                                    @endif
                                </td>

                                {{-- İşlem --}}
                                <td>
                                    <div class="action-icon d-inline-flex">
                                        @if($leave->status === 'rejected')
                                            {{-- İK onayı ver --}}
                                            @if(!$leave->hr_approved_at)
                                                <a href="javascript:void(0);" wire:click="confirmAction('approve', {{ $leave->leave_id }})" class="me-2" title="İK Onayı Ver">
                                                    <i class="ti ti-shield-check text-primary"></i>
                                                </a>
                                            @else
                                                {{-- İK onayını geri al --}}
                                                <a href="javascript:void(0);" wire:click="confirmAction('undo_approve', {{ $leave->leave_id }})" class="me-2" title="İK Onayını Geri Al">
                                                    <i class="ti ti-shield-off text-secondary"></i>
                                                </a>
                                            @endif

                                            {{-- İlk haline getir (sadece kilit açıkken) --}}
                                            @if(!$leave->hr_approved_at)
                                                <a href="javascript:void(0);" wire:click="confirmAction('cancel', {{ $leave->leave_id }})" title="İlk Haline Getir (Beklemede)">
                                                    <i class="ti ti-arrow-back-up text-danger"></i>
                                                </a>
                                            @endif
                                        @else
                                            {{-- Belge geldi olarak işaretle --}}
                                            @if($leave->document_status === 'pending')
                                                <a href="javascript:void(0);" wire:click="confirmAction('receive', {{ $leave->leave_id }})" class="me-2" title="Belge Geldi Olarak İşaretle">
                                                    <i class="ti ti-clipboard-check text-success"></i>
                                                </a>
                                            @endif

                                            {{-- Belge işaretini geri al --}}
                                            @if($leave->document_status === 'received' && !$leave->hr_approved_at)
                                                <a href="javascript:void(0);" wire:click="confirmAction('undo_receive', {{ $leave->leave_id }})" class="me-2" title="Belge İşaretini Geri Al">
                                                    <i class="ti ti-arrow-back-up text-secondary"></i>
                                                </a>
                                            @endif

                                            {{-- İK onayı ver --}}
                                            @if($leave->document_status === 'received' && !$leave->hr_approved_at)
                                                <a href="javascript:void(0);" wire:click="confirmAction('approve', {{ $leave->leave_id }})" class="me-2" title="İK Onayı Ver">
                                                    <i class="ti ti-shield-check text-primary"></i>
                                                </a>
                                            @endif

                                            {{-- İK onayını geri al --}}
                                            @if($leave->hr_approved_at)
                                                <a href="javascript:void(0);" wire:click="confirmAction('undo_approve', {{ $leave->leave_id }})" class="me-2" title="İK Onayını Geri Al">
                                                    <i class="ti ti-shield-off text-secondary"></i>
                                                </a>
                                            @endif

                                            {{-- Hatırlatma maili --}}
                                            @if($leave->document_status === 'pending')
                                                <a href="javascript:void(0);" wire:click="confirmAction('remind', {{ $leave->leave_id }})" class="me-2" title="Hatırlatma Maili Gönder">
                                                    <i class="ti ti-mail-forward text-warning"></i>
                                                </a>
                                            @endif

                                            {{-- Yönetici onayını iptal et (sadece kilit açıkken) --}}
                                            @if(!$leave->hr_approved_at)
                                                <a href="javascript:void(0);" wire:click="confirmAction('cancel', {{ $leave->leave_id }})" title="İlk Haline Getir (Beklemede)">
                                                    <i class="ti ti-arrow-back-up text-danger"></i>
                                                </a>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center text-muted py-4">Kayıt bulunamadı.</td>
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

    {{-- Onay Modalı --}}
    @if ($confirmModalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            @if($confirmActionType === 'receive')
                                <span class="text-success"><i class="ti ti-clipboard-check me-1"></i>Belge Teslim Alındı</span>
                            @elseif($confirmActionType === 'undo_receive')
                                <span class="text-secondary"><i class="ti ti-arrow-back-up me-1"></i>Belge İşaretini Geri Al</span>
                            @elseif($confirmActionType === 'approve')
                                <span class="text-primary"><i class="ti ti-shield-check me-1"></i>İK Onayı</span>
                            @elseif($confirmActionType === 'undo_approve')
                                <span class="text-secondary"><i class="ti ti-shield-off me-1"></i>İK Onayını Geri Al</span>
                            @elseif($confirmActionType === 'remind')
                                <span class="text-warning"><i class="ti ti-mail-forward me-1"></i>Hatırlatma Gönder</span>
                            @else
                                <span class="text-danger"><i class="ti ti-arrow-back-up me-1"></i>İzni İlk Haline Getir</span>
                            @endif
                        </h5>
                        <button type="button" class="btn-close" wire:click="closeConfirmModal"></button>
                    </div>

                    <div class="modal-body">
                        <div class="text-center mb-3">
                            <h5 class="mb-1">{{ $confirmLeaveName }}</h5>
                        </div>

                        @if($confirmActionType === 'receive')
                            <p class="text-muted text-center mb-0">
                                Bu çalışanın ıslak imzalı izin belgesi teslim alındı olarak işaretlenecek.
                            </p>

                        @elseif($confirmActionType === 'undo_receive')
                            <div class="alert alert-secondary py-2">
                                <i class="ti ti-info-circle me-1"></i>
                                Belge teslim alındı işareti geri alınacak. Belge durumu tekrar
                                <strong>"Bekliyor"</strong> olacak ve hatırlatma gönderilebilir hale gelecek.
                            </div>

                        @elseif($confirmActionType === 'approve')
                            <p class="text-muted text-center mb-0">
                                İzin kaydı İK tarafından onaylanacak ve <strong>kilitlenecek</strong>.
                                Kilitli izinlerde değişiklik yapılamaz.
                            </p>

                        @elseif($confirmActionType === 'undo_approve')
                            <div class="alert alert-secondary py-2">
                                <i class="ti ti-info-circle me-1"></i>
                                İK onayı geri alınacak. İzin tekrar <strong>İK onayı bekliyor</strong> durumuna dönecek.
                                Belge durumu ve yönetici kararı korunur.
                            </div>

                        @elseif($confirmActionType === 'remind')
                            <p class="text-muted text-center mb-0">
                                Çalışana ıslak imzalı izin belgesini teslim etmesi için hatırlatma e-postası gönderilecek.
                            </p>

                        @else
                            <div class="alert alert-danger py-2">
                                <i class="ti ti-alert-triangle me-1"></i>
                                İzin kaydı <strong>çalışanın ilk talebine (beklemede)</strong> dönecek.
                                Yönetici onayı / ret kararı, belge durumu ve İK onayı sıfırlanacak.
                            </div>
                            <label class="form-label">İptal Sebebi <span class="text-muted">(opsiyonel)</span></label>
                            <textarea wire:model="cancellationReason" class="form-control @error('cancellationReason') is-invalid @enderror" rows="3" maxlength="500" placeholder="Örn: Amir yanlışlıkla ret verdi..."></textarea>
                            @error('cancellationReason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <small class="text-muted">{{ strlen($cancellationReason) }} / 500 karakter</small>
                        @endif
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeConfirmModal">İptal</button>
                        <button type="button"
                                class="btn {{ $confirmActionType === 'cancel' ? 'btn-danger' : ($confirmActionType === 'remind' ? 'btn-warning' : (in_array($confirmActionType, ['undo_approve', 'undo_receive']) ? 'btn-secondary' : 'btn-primary')) }}"
                                wire:click="executeConfirm" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="executeConfirm">
                                @if($confirmActionType === 'receive') Evet, Teslim Alındı
                                @elseif($confirmActionType === 'undo_receive') Evet, Geri Al
                                @elseif($confirmActionType === 'approve') Evet, Onayla
                                @elseif($confirmActionType === 'undo_approve') Evet, Geri Al
                                @elseif($confirmActionType === 'remind') Evet, Gönder
                                @else Evet, İlk Haline Getir
                                @endif
                            </span>
                            <span wire:loading wire:target="executeConfirm">İşleniyor...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>
</div>
