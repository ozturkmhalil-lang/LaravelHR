<div>
    <div>
    @if (session('message'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Sekmeler --}}
    <ul class="nav nav-tabs mb-3">
        @foreach($this->lists as $list)
            <li class="nav-item">
                <a class="nav-link {{ $type === $list->code ? 'active' : '' }}"
                   href="javascript:void(0);"
                   wire:click="switchType('{{ $list->code }}')">
                    <i class="{{ $list->icon }} me-1"></i> {{ $list->name }}
                </a>
            </li>
        @endforeach
    </ul>

    {{-- Çalışan Seçimi --}}
    <div class="card mb-3">
        <div class="card-body">
            @if($this->selectedEmployee)
                {{-- Seçili çalışan --}}
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="d-flex align-items-center">
                        <span class="avatar avatar-md border avatar-rounded me-2">
                            @if($this->selectedEmployee->photo)
                                <img src="{{ asset('storage/' . $this->selectedEmployee->photo) }}" class="img-fluid" alt="img">
                            @else
                                <img src="{{ asset('build/img/users/user-34.jpg') }}" class="img-fluid" alt="img">
                            @endif
                        </span>
                        <div>
                            <h6 class="mb-0">{{ $this->selectedEmployee->first_name }} {{ $this->selectedEmployee->sur_name }}</h6>
                            <small class="text-muted">
                                {{ $this->selectedEmployee->employee_id }}
                                @if($this->selectedEmployee->main_department_id)
                                    · {{ $this->selectedEmployee->main_department_id }}
                                @endif
                            </small>
                        </div>
                    </div>
                    <button type="button" class="btn btn-outline-secondary btn-sm" wire:click="clearEmployee">
                        <i class="ti ti-refresh"></i> Değiştir
                    </button>
                </div>
            @else
                {{-- Arama --}}
                <label class="form-label">Çalışan Ara</label>
                <div class="position-relative">
                    <input type="text"
                           class="form-control"
                           placeholder="Ad Soyad veya çalışan no yazın (en az 2 karakter)..."
                           wire:model.live.debounce.400ms="employeeSearch"
                           autocomplete="off">

                    @if(mb_strlen(trim($employeeSearch)) >= 2)
                        <div class="list-group position-absolute w-100 shadow-sm"
                             style="z-index:1000; max-height:320px; overflow-y:auto;">
                            @forelse($this->searchResults as $emp)
                                <button type="button"
                                        class="list-group-item list-group-item-action d-flex align-items-center"
                                        wire:click="selectEmployee({{ $emp->id }})">
                                    <span class="flex-grow-1 text-start">
                                        <span class="d-block fw-medium">
                                            <x-highlight :text="$emp->first_name . ' ' . $emp->sur_name" :term="$employeeSearch" />
                                        </span>
                                        <small class="text-muted">
                                            <x-highlight :text="$emp->employee_id" :term="$employeeSearch" />
                                            @if($emp->main_department_id)
                                                · {{ $emp->main_department_id }}
                                            @endif
                                        </small>
                                    </span>
                                    <i class="ti ti-chevron-right text-muted"></i>
                                </button>
                            @empty
                                <div class="list-group-item text-muted">Sonuç bulunamadı.</div>
                            @endforelse
                        </div>
                    @endif
                </div>
                <small class="text-muted">Arama yapın lütfen.</small>
            @endif
        </div>
    </div>

    @if(!$this->selectedEmployee)
        <div class="card">
            <div class="card-body text-center py-5">
                <span class="avatar avatar-xl bg-primary-transparent rounded-circle mb-3">
                    <i class="ti ti-clipboard-list fs-36 text-primary"></i>
                </span>
                <h5>Çalışan Seçin</h5>
                <p class="text-muted mb-0">{{ $this->title }} listesini görüntülemek için yukarıdan bir çalışan arayıp seçin.</p>
            </div>
        </div>
    @else
        {{-- Çalışan + İlerleme --}}
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div class="d-flex align-items-center">
                        <span class="avatar avatar-lg border avatar-rounded me-3">
                            @if($this->selectedEmployee->photo)
                                <img src="{{ asset('storage/' . $this->selectedEmployee->photo) }}" class="img-fluid" alt="img">
                            @else
                                <img src="{{ asset('build/img/users/user-34.jpg') }}" class="img-fluid" alt="img">
                            @endif
                        </span>
                        <div>
                            <h5 class="mb-1">{{ $this->selectedEmployee->first_name }} {{ $this->selectedEmployee->sur_name }}</h5>
                            <span class="fs-13 text-muted">
                                {{ $this->selectedEmployee->employee_id }}
                                @if($this->selectedEmployee->main_department_id)
                                    · {{ $this->selectedEmployee->main_department_id }}
                                @endif
                            </span>
                        </div>
                    </div>

                    <div class="text-end" style="min-width:220px;">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="fs-13 fw-medium">Tamamlanma</span>
                            <span class="fs-13 fw-bold">{{ $this->progress['done'] }} / {{ $this->progress['total'] }}</span>
                        </div>
                        <div class="progress" style="height:8px;">
                            <div class="progress-bar {{ $this->progress['percent'] == 100 ? 'bg-success' : 'bg-primary' }}"
                                 style="width: {{ $this->progress['percent'] }}%"></div>
                        </div>
                        <small class="text-muted">
                            @if($this->progress['missing'] > 0)
                                {{ $this->progress['missing'] }} eksik
                            @else
                                Tümü tamam
                            @endif
                        </small>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kontrol Listesi --}}
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <h5 class="mb-0">{{ $this->title }}</h5>
                <div class="d-flex align-items-center gap-2">
                    <button type="button"
                            class="btn btn-outline-warning"
                            wire:click="openReminderModal"
                            @if(!$this->reminderStatus['canSend']) disabled title="{{ $this->reminderStatus['reason'] }}" @endif>
                        <i class="ti ti-mail-forward"></i> Hatırlatma Gönder
                    </button>

                    <button type="button" class="btn btn-primary" wire:click="save" wire:loading.attr="disabled">
                        <i class="ti ti-device-floppy"></i>
                        <span wire:loading.remove wire:target="save">Kaydet</span>
                        <span wire:loading wire:target="save">Kaydediliyor...</span>
                    </button>
                </div>
            </div>

            @if(!$this->reminderStatus['canSend'])
                <div class="alert alert-light border-start border-3 border-warning mx-3 mt-3 mb-0 py-2">
                    <small class="text-muted">
                        <i class="ti ti-info-circle me-1"></i>{{ $this->reminderStatus['reason'] }}
                    </small>
                </div>
            @endif

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th style="width:40px;"></th>
                                <th style="width:60px;">Sıra</th>
                                <th>Belge</th>
                                <th style="width:110px;">Zorunlu</th>
                                <th style="width:90px;" class="text-center">Tamam</th>
                                <th style="width:180px;">Tarih</th>
                                <th style="width:240px;">Not</th>
                            </tr>
                        </thead>
                        <tbody id="checklist-rows">
                            @forelse($this->items as $item)
                                @php
                                    $row = $this->checklist[$item->checklist_item_id] ?? ['is_received' => false, 'received_date' => null, 'note' => ''];
                                @endphp
                                <tr wire:key="eci-{{ $employeeId }}-{{ $item->checklist_item_id }}"
                                    data-id="{{ $item->checklist_item_id }}"
                                    class="{{ $row['is_received'] ? 'table-success' : '' }}">
                                    <td class="drag-handle"
                                        draggable="true"
                                        style="cursor:row-resize;"
                                        title="Sürükleyerek sırala">
                                        <span class="btn btn-light btn-sm d-inline-flex align-items-center justify-content-center p-1">
                                            <i class="ti ti-grip-vertical"></i>
                                        </span>
                                    </td>
                                    <td><span class="badge bg-light text-dark">{{ $item->sort_order }}</span></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <i class="ti {{ $row['is_received'] ? 'ti-circle-check text-success' : 'ti-circle text-muted' }} me-2 fs-16"></i>
                                            <div>
                                                <p class="fs-14 fw-medium mb-0">{{ $item->name }}</p>
                                                @if($item->description)
                                                    <small class="text-muted">{{ $item->description }}</small>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if($item->is_required)
                                            <span class="badge bg-danger-transparent text-danger">Zorunlu</span>
                                        @else
                                            <span class="badge bg-secondary-transparent">Opsiyonel</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="form-check form-check-md d-inline-flex justify-content-center">
                                            <input class="form-check-input"
                                                   type="checkbox"
                                                   wire:key="chk-{{ $employeeId }}-{{ $item->checklist_item_id }}"
                                                   wire:click="toggleReceived({{ $item->checklist_item_id }})"
                                                   @checked($row['is_received'])>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="date"
                                               class="form-control form-control-sm"
                                               wire:model.blur="checklist.{{ $item->checklist_item_id }}.received_date"
                                               @if(!$row['is_received']) disabled @endif>
                                    </td>
                                    <td>
                                        <input type="text"
                                               class="form-control form-control-sm"
                                               placeholder="Not..."
                                               maxlength="500"
                                               wire:model.blur="checklist.{{ $item->checklist_item_id }}.note">
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        Bu liste için tanımlı belge bulunamadı.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

                       @if($this->items->count() > 0)
                <div class="card-footer d-flex justify-content-end gap-2">
                    <button type="button"
                            class="btn btn-outline-warning"
                            wire:click="openReminderModal"
                            @if(!$this->reminderStatus['canSend']) disabled @endif>
                        <i class="ti ti-mail-forward"></i> Hatırlatma Gönder
                    </button>
                    <button type="button" class="btn btn-primary" wire:click="save" wire:loading.attr="disabled">
                        <i class="ti ti-device-floppy"></i>
                        <span wire:loading.remove wire:target="save">Kaydet</span>
                        <span wire:loading wire:target="save">Kaydediliyor...</span>
                    </button>
                </div>
            @endif
        </div>
    @endif

    {{-- Hatırlatma Onay Modalı --}}
    @if ($reminderModalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="ti ti-mail-forward me-1"></i> Hatırlatma Maili Gönder
                        </h5>
                        <button type="button" class="btn-close" wire:click="closeReminderModal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2">
                            <strong>{{ $this->selectedEmployee?->first_name }} {{ $this->selectedEmployee?->sur_name }}</strong>
                            adlı çalışana <strong>{{ $this->title }}</strong> listesindeki eksik belgeler için
                            hatırlatma maili gönderilecek.
                        </p>

                        <p class="mb-2">
                            <span class="badge bg-warning-transparent text-warning">
                                {{ $this->missingItems->count() }} eksik belge
                            </span>
                            <span class="badge bg-secondary-transparent ms-1">
                                {{ $this->selectedEmployee?->email ?? 'e-posta yok' }}
                            </span>
                        </p>

                        <div class="alert alert-light border-start border-3 border-info py-2 mb-0">
                            <small class="text-muted">
                                <i class="ti ti-info-circle me-1"></i>
                                Spam koruması: aynı çalışana <strong>{{ \App\Livewire\EmployeeChecklistManagement::REMINDER_COOLDOWN_HOURS }} saatte 1</strong>,
                                haftada en fazla <strong>{{ \App\Livewire\EmployeeChecklistManagement::REMINDER_MAX_PER_WEEK }}</strong> hatırlatma gönderilebilir.
                                @if($this->reminderStatus['weekCount'] > 0)
                                    Bu hafta gönderilen: <strong>{{ $this->reminderStatus['weekCount'] }}</strong>
                                @endif
                            </small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeReminderModal">İptal</button>
                        <button type="button" class="btn btn-warning" wire:click="sendReminder" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="sendReminder">Evet, Gönder</span>
                            <span wire:loading wire:target="sendReminder">Gönderiliyor...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>
</div>


{{-- Sürükle-bırak: yerleşik HTML5 API — kütüphane YOK --}}
<script>
(function () {
    let dragged = null;

    document.addEventListener('dragstart', function (e) {
        const handle = e.target.closest('.drag-handle');
        if (!handle) return;

        const tr = handle.closest('tr[data-id]');
        if (!tr) return;

        dragged = tr;
        tr.classList.add('table-active');
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', tr.dataset.id);
    });

    document.addEventListener('dragover', function (e) {
        if (!dragged) return;

        const tbody = dragged.parentNode;
        if (!tbody || !tbody.contains(e.target)) return;

        e.preventDefault();

        const tr = e.target.closest('tr[data-id]');
        if (!tr || tr === dragged) return;

        const rect = tr.getBoundingClientRect();
        const after = (e.clientY - rect.top) > rect.height / 2;
        tbody.insertBefore(dragged, after ? tr.nextSibling : tr);
    });

    document.addEventListener('drop', function (e) {
        if (dragged) e.preventDefault();
    });

    document.addEventListener('dragend', function () {
        if (!dragged) return;

        const tbody = dragged.parentNode;
        dragged.classList.remove('table-active');

        if (tbody) {
            const ids = Array.from(tbody.querySelectorAll('tr[data-id]'))
                .map(function (x) { return x.dataset.id; });

            const root = tbody.closest('[wire\\:id]');
            if (root && ids.length) {
                window.Livewire.find(root.getAttribute('wire:id')).call('reorder', ids);
            }
        }

        dragged = null;
    });
})();
</script>
