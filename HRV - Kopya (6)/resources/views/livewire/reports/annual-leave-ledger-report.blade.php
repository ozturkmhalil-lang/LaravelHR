<div>
    {{-- ══════════ FİLTRELER (yazdırmada gizlenir) ══════════ --}}
    <div class="card mb-3 d-print-none">
        <div class="card-body d-flex align-items-center gap-2 flex-wrap">
            <select class="form-select" style="width:auto;" wire:model.live="year">
                @foreach($this->years as $y)
                    <option value="{{ $y }}">{{ $y }}</option>
                @endforeach
            </select>

                        @if($this->selectedEmployee)
                {{-- Seçili çalışan --}}
                <div class="border rounded px-2 py-1 d-flex align-items-center gap-2" style="min-width:260px;">
                    <span class="avatar avatar-sm border avatar-rounded">
                        @if($this->selectedEmployee->photo)
                            <img src="{{ asset('storage/' . $this->selectedEmployee->photo) }}" class="img-fluid" alt="img">
                        @else
                            <img src="{{ asset('build/img/users/user-34.jpg') }}" class="img-fluid" alt="img">
                        @endif
                    </span>
                    <div class="flex-grow-1">
                        <span class="fw-medium d-block fs-13">
                            {{ $this->selectedEmployee->first_name }} {{ $this->selectedEmployee->sur_name }}
                        </span>
                        <small class="text-muted">{{ $this->selectedEmployee->employee_id }}</small>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="clearEmployee">
                        <i class="ti ti-x"></i>
                    </button>
                </div>
            @else
                {{-- Arama --}}
                <div class="position-relative" style="min-width:260px;">
                    <input type="text"
                           class="form-control"
                           placeholder="Çalışan ara (ad, soyad, sicil, TC)..."
                           wire:model.live.debounce.400ms="employeeSearch"
                           autocomplete="off">

                    @if(mb_strlen(trim($employeeSearch)) >= 2)
                        <div class="list-group position-absolute w-100 shadow-sm"
                             style="z-index:1000; max-height:320px; overflow-y:auto;">
                            @forelse($this->searchResults as $emp)
                                <button type="button"
                                        class="list-group-item list-group-item-action py-2"
                                        wire:click="selectEmployee({{ $emp->id }})">
                                    <div class="d-flex align-items-center">
                                        <div class="text-start">
                                            <span class="fw-medium d-block fs-13">
                                                <x-highlight :text="$emp->first_name . ' ' . $emp->sur_name" :term="$employeeSearch" />
                                            </span>
                                            <small class="text-muted">
                                                <x-highlight :text="$emp->employee_id" :term="$employeeSearch" />
                                                @if($emp->main_department_id)
                                                    · {{ $emp->main_department_id }}
                                                @endif
                                            </small>
                                        </div>
                                    </div>
                                </button>
                            @empty
                                <div class="list-group-item text-muted py-2">Sonuç bulunamadı.</div>
                            @endforelse
                        </div>
                    @endif
                </div>
            @endif
            @if($this->selectedEmployee)
                <button type="button" class="btn btn-outline-secondary ms-auto"
                        onclick="document.title='{{ $year }} Yılı Ücretli İzin Defteri'; window.print();">
                    <i class="ti ti-printer"></i> Yazdır / PDF
                </button>
            @endif
        </div>
    </div>

    {{-- ══════════ ÇALIŞAN SEÇİLMEDİYSE ══════════ --}}
    @if(!$this->selectedEmployee)
        <div class="card d-print-none">
            <div class="card-body text-center py-5">
                <span class="avatar avatar-xl bg-primary-transparent rounded-circle mb-3">
                    <i class="ti ti-user-search fs-36 text-primary"></i>
                </span>
                <h5>Çalışan Seçin</h5>
                <p class="text-muted mb-0">
                    Ücretli izin defterini görüntülemek için yukarıdan bir çalışan seçin.
                </p>
            </div>
        </div>
    @else
        {{-- ══════════ YAZDIRILACAK ALAN — BURADAN BAŞLAR ══════════ --}}
        <div id="print-area">

            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ $year }} Yılı Ücretli İzin Defteri</h5>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0" style="font-size:12px;">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width:45px;" class="text-center">Sıra</th>
                                    <th style="min-width:160px;">Adı Soyadı</th>
                                    <th style="width:100px;">İşe Giriş</th>
                                    <th style="width:140px;">Kıdemi</th>
                                    <th style="width:120px;">İzne Hak Kazandığı Tarih</th>
                                    <th style="width:100px;">İzin Başlangıç</th>
                                    <th style="width:100px;">İzin Bitiş</th>
                                    <th style="width:60px;" class="text-center">Gün</th>
                                    <th style="min-width:160px;" class="text-center">Çalışan İmzası</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($this->paginatedRows['items'] as $row)
                                    <tr wire:key="alr-{{ $row['leave_id'] }}">
                                        <td class="text-center">{{ $row['no'] }}</td>

                                        <td>
                                            <span class="fw-medium">
                                                {{ $row['employee']->first_name }} {{ $row['employee']->sur_name }}
                                            </span>
                                        </td>

                                        <td><small>{{ $row['hired_on']?->format('d.m.Y') ?? '—' }}</small></td>

                                        <td><small>{{ $row['seniority'] ?? '—' }}</small></td>

                                        <td><small class="fw-medium">{{ $row['entitlement_date']?->format('d.m.Y') ?? '—' }}</small></td>

                                        <td><small>{{ $row['start_date']->format('d.m.Y') }}</small></td>

                                        <td><small>{{ $row['end_date']->format('d.m.Y') }}</small></td>

                                        <td class="text-center">
                                            <span class="badge bg-primary-transparent text-primary">
                                                {{ $row['duration'] }}
                                            </span>
                                        </td>

                                        {{-- İMZA ALANI --}}
                                        <td style="height:60px; background:#fcfcfc;">
                                            <div style="height:50px;"></div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center text-muted py-5">
                                            <i class="ti ti-file-off fs-36 d-block mb-2"></i>
                                            Bu çalışan için {{ $year }} yılında onaylı yıllık izin kaydı yok.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- SAYFALAMA (yazdırmada gizlenir) --}}
                @if($this->paginatedRows['lastPage'] > 1)
                    <div class="card-footer d-flex align-items-center justify-content-between flex-wrap gap-2 d-print-none">
                        <small class="text-muted">
                            Toplam <strong>{{ $this->paginatedRows['total'] }}</strong> kayıt ·
                            Sayfa {{ $this->paginatedRows['page'] }} / {{ $this->paginatedRows['lastPage'] }}
                        </small>

                        <nav>
                            <ul class="pagination pagination-sm mb-0">
                                <li class="page-item @if($this->paginatedRows['page'] <= 1) disabled @endif">
                                    <a class="page-link" href="javascript:void(0);" wire:click="gotoPage(1)">«</a>
                                </li>

                                <li class="page-item @if($this->paginatedRows['page'] <= 1) disabled @endif">
                                    <a class="page-link" href="javascript:void(0);" wire:click="previousPage">‹</a>
                                </li>

                                @php
                                    $cur   = $this->paginatedRows['page'];
                                    $last  = $this->paginatedRows['lastPage'];
                                    $start = max(1, $cur - 2);
                                    $end   = min($last, $start + 4);
                                    $start = max(1, $end - 4);
                                @endphp

                                @for($p = $start; $p <= $end; $p++)
                                    <li class="page-item @if($p == $cur) active @endif">
                                        <a class="page-link" href="javascript:void(0);" wire:click="gotoPage({{ $p }})">{{ $p }}</a>
                                    </li>
                                @endfor

                                <li class="page-item @if($this->paginatedRows['page'] >= $this->paginatedRows['lastPage']) disabled @endif">
                                    <a class="page-link" href="javascript:void(0);" wire:click="nextPage">›</a>
                                </li>

                                <li class="page-item @if($this->paginatedRows['page'] >= $this->paginatedRows['lastPage']) disabled @endif">
                                    <a class="page-link" href="javascript:void(0);" wire:click="gotoPage({{ $this->paginatedRows['lastPage'] }})">»</a>
                                </li>
                            </ul>
                        </nav>
                    </div>
                @endif
            </div>

            {{-- NOT (yazdırmada gizlenir) --}}
            <div class="card mt-3 d-print-none">
                <div class="card-body">
                    <small class="text-muted">
                        <strong>Not:</strong> Bu defter 4857 sayılı İş Kanunu'na uygun olarak düzenlenmiştir.
                        Her satır çalışan tarafından imzalanmalıdır. İmza alanı boş bırakılmıştır.
                    </small>
                </div>
            </div>

        </div>
        {{-- ══════════ YAZDIRILACAK ALAN — BURADA BİTER ══════════ --}}
    @endif

    {{-- ══════════ YAZDIRMA CSS — INLINE (push gerekmez) ══════════ --}}
    <style>
        @media print {
            /* Layout parçalarını tamamen gizle */
            .header,
            .sidebar,
            .sidebar-overlay,
            .chat-sidebar,
            .chat-window,
            .page-breadcrumb,
            .footer,
            .d-print-none,
            .btn,
            .pagination,
            .card-footer,
            .modal,
            .modal-backdrop,
            .toast-container {
                display: none !important;
            }

            /* Gövde boşluklarını sıfırla */
            html, body {
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
                overflow: visible !important;
            }

            .page-wrapper,
            .content,
            .container,
            .container-fluid {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
            }

            /* Sadece yazdırma alanı görünsün */
            body * { visibility: hidden; }

            #print-area,
            #print-area * { visibility: visible; }

            #print-area {
                position: absolute !important;
                left: 0 !important;
                top: 0 !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            /* Tablo stili */
            .card { border: none !important; box-shadow: none !important; margin: 0 !important; }
            .card-header { background: #fff !important; border-bottom: 2px solid #000 !important; padding: 6px 0 !important; }
            .card-header h5 { font-size: 14px !important; margin: 0 !important; }
            .card-body { padding: 0 !important; }

            table { font-size: 10px !important; width: 100% !important; border-collapse: collapse !important; }
            th, td { border: 1px solid #000 !important; padding: 4px !important; }

            .badge {
                background: none !important;
                color: #000 !important;
                border: none !important;
                font-weight: normal !important;
                padding: 0 !important;
            }

            .table-responsive { overflow: visible !important; }

            @page { size: A4 landscape; margin: 10mm; }
        }
    </style>
</div>
