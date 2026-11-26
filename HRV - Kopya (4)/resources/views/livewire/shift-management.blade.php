<div>
    @if (session('message'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="ti ti-alert-triangle me-1"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Başlık --}}
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h5 class="mb-0">Vardiyalar</h5>
            <small class="text-muted">Çalışma saatleri, molalar ve çalışma günleri</small>
        </div>
        <button type="button" class="btn btn-primary" wire:click="openModal()">
            <i class="ti ti-plus"></i> Yeni Vardiya
        </button>
    </div>

    {{-- Tablo --}}
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th style="min-width:180px;">Vardiya</th>
                            <th style="width:90px;">Kod</th>
                            <th style="width:130px;">Saat</th>
                            <th style="width:130px;">Yemek Molası</th>
                            <th style="width:130px;">Ara Mola</th>
                            <th style="width:100px;" class="text-center">Net Günlük</th>
                            <th style="width:100px;" class="text-center">Net Haftalık</th>
                            <th style="min-width:150px;">Çalışma Günleri</th>
                            <th style="width:80px;" class="text-center">Çalışan</th>
                            <th style="width:80px;">Durum</th>
                            <th style="width:90px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($shifts as $shift)
                            <tr wire:key="shift-{{ $shift->id }}">
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="fw-medium">{{ $shift->name }}</span>
                                        @if($shift->is_night_shift)
                                            <span class="badge bg-dark-transparent text-dark ms-2" title="Gece Vardiyası">
                                                <i class="ti ti-moon"></i>
                                            </span>
                                        @endif
                                        @if($shift->is_flexible)
                                            <span class="badge bg-info-transparent text-info ms-1" title="Esnek Çalışma">
                                                <i class="ti ti-clock"></i>
                                            </span>
                                        @endif
                                    </div>
                                    @if($shift->description)
                                        <small class="text-muted d-block">{{ \Illuminate\Support\Str::limit($shift->description, 50) }}</small>
                                    @endif
                                </td>

                                <td><span class="badge bg-light text-dark">{{ $shift->code }}</span></td>

                                <td>
                                    <small class="fw-medium">{{ $shift->time_range }}</small>
                                </td>

                                <td>
                                    @if($shift->lunch_range)
                                        <small>{{ $shift->lunch_range }}</small>
                                        <small class="text-muted d-block">{{ $shift->lunch_minutes }} dk</small>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>

                                <td>
                                    @if($shift->break_range)
                                        <small>{{ $shift->break_range }}</small>
                                        <small class="text-muted d-block">{{ $shift->break_minutes }} dk</small>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>

                                <td class="text-center">
                                    @if($shift->netHours() > 0)
                                        <span class="badge bg-primary-transparent text-primary">{{ $shift->netHours() }} s</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>

                                <td class="text-center">
                                    @if($shift->weeklyNetHours() > 0)
                                        <span class="badge bg-success-transparent text-success">{{ $shift->weeklyNetHours() }} s</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>

                                <td>
                                    <small>{{ $shift->working_days_label }}</small>
                                </td>

                                <td class="text-center">
                                    <span class="badge bg-light text-dark">{{ $shift->employees()->count() }}</span>
                                </td>

                                <td>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox"
                                               wire:click="toggleActive({{ $shift->id }})"
                                               {{ $shift->is_active ? 'checked' : '' }}>
                                    </div>
                                </td>

                                <td>
                                    <div class="action-icon d-inline-flex">
                                        <a href="javascript:void(0);" wire:click="openModal({{ $shift->id }})" class="me-2" title="Düzenle">
                                            <i class="ti ti-edit"></i>
                                        </a>
                                        <a href="javascript:void(0);" wire:click="confirmDelete({{ $shift->id }})" title="Sil">
                                            <i class="ti ti-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center text-muted py-4">
                                    Henüz vardiya tanımlanmamış.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ══════════ MODAL ══════════ --}}
    @if ($modalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $editMode ? 'Vardiya Düzenle' : 'Yeni Vardiya' }}</h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="closeModal">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>

                    <form wire:submit="save">
                        <div class="modal-body" style="max-height:70vh; overflow-y:auto;">

                            {{-- TEMEL --}}
                            <h6 class="mb-3"><i class="ti ti-info-circle me-1"></i> Temel Bilgiler</h6>
                            <div class="row">
                                <div class="col-md-8 mb-3">
                                    <label class="form-label">Vardiya Adı <span class="text-danger">*</span></label>
                                    <input type="text" wire:model="name"
                                           class="form-control @error('name') is-invalid @enderror"
                                           placeholder="Örn: Standart Mesai">
                                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Kod <span class="text-danger">*</span></label>
                                    <input type="text" wire:model="code"
                                           class="form-control @error('code') is-invalid @enderror"
                                           placeholder="Örn: STD">
                                    @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Açıklama</label>
                                    <textarea wire:model="description" class="form-control" rows="2" maxlength="1000"></textarea>
                                </div>
                            </div>

                            <hr class="my-3">

                            {{-- SAATLER --}}
                            <h6 class="mb-3"><i class="ti ti-clock me-1"></i> Çalışma Saatleri</h6>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Başlangıç</label>
                                    <input type="time" wire:model="start_time"
                                           class="form-control @error('start_time') is-invalid @enderror">
                                    @error('start_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Bitiş</label>
                                    <input type="time" wire:model="end_time"
                                           class="form-control @error('end_time') is-invalid @enderror">
                                    @error('end_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <hr class="my-3">

                            {{-- YEMEK MOLASI --}}
                            <h6 class="mb-3"><i class="ti ti-tools-kitchen-2 me-1"></i> Yemek Molası</h6>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Başlangıç</label>
                                    <input type="time" wire:model="lunch_start"
                                           class="form-control @error('lunch_start') is-invalid @enderror">
                                    @error('lunch_start') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Bitiş</label>
                                    <input type="time" wire:model="lunch_end"
                                           class="form-control @error('lunch_end') is-invalid @enderror">
                                    @error('lunch_end') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Süre (dk)</label>
                                    <input type="number" wire:model="lunch_minutes" min="0" max="480"
                                           class="form-control @error('lunch_minutes') is-invalid @enderror"
                                           placeholder="Otomatik">
                                    @error('lunch_minutes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <small class="text-muted">Saat girilirse otomatik hesaplanır</small>
                                </div>
                            </div>

                            <hr class="my-3">

                            {{-- ARA MOLA --}}
                            <h6 class="mb-3"><i class="ti ti-coffee me-1"></i> Ara Mola</h6>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Başlangıç</label>
                                    <input type="time" wire:model="break_start"
                                           class="form-control @error('break_start') is-invalid @enderror">
                                    @error('break_start') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Bitiş</label>
                                    <input type="time" wire:model="break_end"
                                           class="form-control @error('break_end') is-invalid @enderror">
                                    @error('break_end') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Süre (dk)</label>
                                    <input type="number" wire:model="break_minutes" min="0" max="480"
                                           class="form-control @error('break_minutes') is-invalid @enderror"
                                           placeholder="Otomatik">
                                    @error('break_minutes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    <small class="text-muted">Saat girilirse otomatik hesaplanır</small>
                                </div>
                            </div>

                            <hr class="my-3">

                            {{-- ÇALIŞMA GÜNLERİ --}}
                            <h6 class="mb-3"><i class="ti ti-calendar-week me-1"></i> Çalışma Günleri</h6>
                            <div class="row mb-3">
                                @foreach([
                                    'mon' => 'Pazartesi', 'tue' => 'Salı', 'wed' => 'Çarşamba',
                                    'thu' => 'Perşembe', 'fri' => 'Cuma', 'sat' => 'Cumartesi', 'sun' => 'Pazar',
                                ] as $field => $label)
                                    <div class="col-md-3 col-6 mb-2">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox"
                                                   wire:model="{{ $field }}" id="sh_{{ $field }}">
                                            <label class="form-check-label" for="sh_{{ $field }}">{{ $label }}</label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <hr class="my-3">

                            {{-- GECE / ESNEK --}}
                            <h6 class="mb-3"><i class="ti ti-settings me-1"></i> Ek Ayarlar</h6>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label d-block">Gece Vardiyası</label>
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox"
                                               wire:model="is_night_shift" id="sh_night">
                                        <label class="form-check-label" for="sh_night">Evet</label>
                                    </div>
                                </div>

                                <div class="col-md-4 mb-3">
                                    <label class="form-label d-block">Esnek Çalışma</label>
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox"
                                               wire:model.live="is_flexible" id="sh_flex">
                                        <label class="form-check-label" for="sh_flex">Evet</label>
                                    </div>
                                </div>

                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Tolerans (dk)</label>
                                    <input type="number" wire:model="flex_tolerance_minutes" min="0" max="240"
                                           class="form-control @error('flex_tolerance_minutes') is-invalid @enderror"
                                           @if(!$is_flexible) disabled @endif>
                                    @error('flex_tolerance_minutes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-4 mb-3">
                                    <label class="form-label d-block">Durum</label>
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox"
                                               wire:model="is_active" id="sh_active">
                                        <label class="form-check-label" for="sh_active">Aktif</label>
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

    {{-- ══════════ SİLME ONAYI ══════════ --}}
    @if ($deleteModalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title text-danger">Vardiya Sil</h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="cancelDelete">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <div class="modal-body text-center">
                        <span class="avatar avatar-xl bg-danger-transparent rounded-circle mb-3">
                            <i class="ti ti-trash fs-36"></i>
                        </span>
                        <h4>Vardiyayı silmek istediğinize emin misiniz?</h4>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="cancelDelete">İptal</button>
                        <button type="button" class="btn btn-danger" wire:click="deleteShift" wire:loading.attr="disabled">Sil</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
