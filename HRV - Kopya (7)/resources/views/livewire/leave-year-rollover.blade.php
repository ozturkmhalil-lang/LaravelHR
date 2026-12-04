<div>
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

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Yıl Geçişi (İzin Devri)</h5>
        </div>

        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Kaynak Yıl</label>
                    <input type="number" class="form-control @error('fromYear') is-invalid @enderror"
                           wire:model.live="fromYear" min="2020" max="2100">
                    @error('fromYear') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label">Hedef Yıl</label>
                    <input type="number" class="form-control @error('toYear') is-invalid @enderror"
                           wire:model.live="toYear" min="2021" max="2101">
                    @error('toYear') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label">İzin Türü</label>
                    <select class="form-select" wire:model.live="leaveTypeId">
                        <option value="">Tümü (bakiyeli türler)</option>
                        @foreach($this->leaveTypes as $type)
                            <option value="{{ $type->leave_type_id }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <button type="button" class="btn btn-primary w-100"
                            wire:click="previewRollover"
                            @disabled($this->pendingLeaves->isNotEmpty())>
                        <i class="ti ti-eye"></i> Önizle
                    </button>
                </div>
            </div>
            <div class="alert alert-info mt-3 mb-0">
                <i class="ti ti-info-circle"></i>
                Devir, kaynak yıldaki <strong>kalan bakiyeyi</strong> hedef yılın
                <strong>devir</strong> alanına aktarır. Hakediş ayrıca tanımlanır.
                Negatif bakiyeler de olduğu gibi devredilir.
            </div>
            @if($this->pendingLeaves->isNotEmpty())
                <div class="alert alert-warning mt-3 mb-0">
                    <div class="d-flex align-items-start gap-2 mb-2">
                        <i class="ti ti-alert-triangle fs-18 mt-1"></i>
                        <div>
                            <strong>{{ $this->pendingLeaves->count() }} adet bekleyen izin talebi var.</strong><br>
                            <small>
                                {{ $fromYear }} yılında bekleyen izinler onaylanırsa devir eksik kalır.
                                Devirden önce bunları onaylayın veya reddedin.
                            </small>
                        </div>
                    </div>

                    <div class="table-responsive" style="max-height:240px; overflow-y:auto;">
                        <table class="table table-sm table-bordered mb-0 bg-white">
                            <thead class="thead-light">
                                <tr>
                                    <th>Çalışan</th>
                                    <th>İzin Türü</th>
                                    <th>Başlangıç</th>
                                    <th>Bitiş</th>
                                    <th class="text-end">Gün</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($this->pendingLeaves as $leave)
                                    <tr>
                                        <td>
                                            {{ $leave->employee->first_name ?? '—' }}
                                            {{ $leave->employee->sur_name ?? '' }}
                                            <small class="text-muted d-block">
                                                {{ $leave->employee->employee_id ?? '' }}
                                            </small>
                                        </td>
                                        <td>{{ $leave->leaveType->name ?? '—' }}</td>
                                        <td>{{ \Carbon\Carbon::parse($leave->start_date)->format('d.m.Y') }}</td>
                                        <td>{{ $leave->end_date ? \Carbon\Carbon::parse($leave->end_date)->format('d.m.Y') : '—' }}</td>
                                        <td class="text-end">{{ number_format($leave->duration, 1) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        @if($previewed)
            <div class="card-body border-top">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h6 class="mb-0">
                        Önizleme — {{ count($preview) }} kayıt
                    </h6>
                    <div class="d-flex gap-2">
                        <span class="badge bg-success-transparent text-success">
                            {{ collect($preview)->where('status', 'create')->count() }} oluşturulacak
                        </span>
                        <span class="badge bg-warning-transparent text-warning">
                            {{ collect($preview)->where('status', 'update')->count() }} güncellenecek
                        </span>
                        <span class="badge bg-secondary-transparent text-secondary">
                            {{ collect($preview)->where('status', 'applied')->count() }} atlanacak
                        </span>
                    </div>
                </div>

                <div class="table-responsive" style="max-height:420px; overflow-y:auto;">
                    <table class="table table-sm table-hover table-bordered align-middle">
                        <thead class="thead-light" style="position:sticky; top:0; z-index:1;">
                            <tr>
                                <th>Çalışan</th>
                                <th>İzin Türü</th>
                                <th class="text-end">Kalan</th>
                                <th class="text-end">Devir</th>
                                <th class="text-center">Durum</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($preview as $row)
                                <tr wire:key="rv-{{ $row['balance_id'] }}">
                                    <td>
                                        <span class="fw-medium">{{ $row['employee'] }}</span>
                                        <small class="text-muted d-block">{{ $row['employee_no'] }}</small>
                                    </td>
                                    <td>{{ $row['leave_type'] }}</td>
                                    <td>
                                        @if($row['remaining'] < 0)
                                            <span class="text-danger fw-medium">{{ number_format($row['remaining'], 1) }}</span>
                                        @else
                                            {{ number_format($row['remaining'], 1) }}
                                        @endif
                                    </td>
                                    <td class="text-end fw-medium">{{ number_format($row['carry'], 1) }}</td>
                                    <td class="text-center">
                                        @if($row['status'] === 'create')
                                            <span class="badge bg-success-transparent text-success">Oluşturulacak</span>
                                        @elseif($row['status'] === 'update')
                                            <span class="badge bg-warning-transparent text-warning">Güncellenecek</span>
                                        @else
                                            <span class="badge bg-secondary-transparent text-secondary">Atlanacak</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        {{ $fromYear }} yılına ait bakiye kaydı bulunamadı.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if(count($preview) > 0)
                    <div class="d-flex justify-content-end gap-2 mt-3">
                        <button type="button" class="btn btn-outline-secondary" wire:click="resetPreview">
                            Vazgeç
                        </button>
                        <button type="button" class="btn btn-success" wire:click="confirmRollover">
                            <i class="ti ti-arrows-exchange"></i> Devri Uygula
                        </button>
                    </div>
                @endif
            </div>
        @endif
    </div>
    {{-- ══════════ DEVİR ONAY MODALI ══════════ --}}
    @if($confirmModalOpen)
        <div class="modal fade show d-block" ...>
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">

                    <div class="modal-header">
                        <h5 class="modal-title">Devri Onayla</h5>
                        <button ... wire:click="cancelRollover">...</button>
                    </div>

                    <div class="modal-body">
                        <div class="d-flex align-items-start gap-3">
                            <i class="ti ti-alert-triangle text-warning fs-24"></i>
                            <div>
                                <p><strong>{{ $fromYear }} → {{ $toYear }}</strong> devri uygulanacak.</p>
                                <p class="text-muted">...özet...</p>
                            </div>
                        </div>

                        {{-- ══ CHECKBOX BURAYA ══ --}}
                        <div class="form-check mt-3">
                            <input class="form-check-input" type="checkbox"
                                wire:model.live="confirmChecked" id="confirmRollover">
                            <label class="form-check-label" for="confirmRollover">
                                <strong>{{ $fromYear }} → {{ $toYear }}</strong> devrini uygulamak istediğimi onaylıyorum.
                                Bu işlemin kaynak yılı kilitleyeceğini biliyorum.
                            </label>
                        </div>
                        {{-- ══ ŞİFRE ALANI ══ --}}
                        <div class="mt-3">
                            <label class="form-label">
                                Devam etmek için şifrenizi girin <span class="text-danger">*</span>
                            </label>
                            <input type="password"
                                class="form-control @error('confirmPassword') is-invalid @enderror"
                                wire:model="confirmPassword"
                                autocomplete="current-password"
                                placeholder="••••••••">
                            @error('confirmPassword') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" wire:click="cancelRollover">
                            Vazgeç
                        </button>
                        <button type="button" class="btn btn-success"
                                wire:click="applyRollover"
                                @disabled(!$confirmChecked || empty($confirmPassword))>
                            <i class="ti ti-check"></i> Evet, Devri Uygula
                        </button>
                    </div>

                </div>
            </div>
        </div>
    @endif

</div>
