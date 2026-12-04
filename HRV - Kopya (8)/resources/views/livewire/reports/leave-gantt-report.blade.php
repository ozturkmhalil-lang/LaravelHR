<div>
    {{-- ══════════ FİLTRELER ══════════ --}}
    <div class="card mb-3">
        <div class="card-body d-flex align-items-center gap-2 flex-wrap">
            <select class="form-select" style="width:auto;" wire:model.live="year">
                @foreach($this->years as $y)
                    <option value="{{ $y }}">{{ $y }}</option>
                @endforeach
            </select>

            <div class="flex-grow-1" style="min-width:180px;">
                <input type="text" class="form-control" placeholder="Çalışan ara..." wire:model.live.debounce.300ms="search">
            </div>

            <select class="form-select" style="width:auto;" wire:model.live="filterDepartment">
                <option value="">Tüm Departmanlar</option>
                @foreach($this->departments as $dept)
                    <option value="{{ $dept }}">{{ $dept }}</option>
                @endforeach
            </select>

            <select class="form-select" style="width:auto;" wire:model.live="filterLeaveType">
                <option value="">Tüm İzin Türleri</option>
                @foreach($this->leaveTypes as $type)
                    <option value="{{ $type->leave_type_id }}">{{ $type->name }}</option>
                @endforeach
            </select>

            <select class="form-select" style="width:auto;" wire:model.live="filterStatus">
                <option value="approved">Sadece Onaylı</option>
                <option value="pending">Sadece Bekleyen</option>
                <option value="all">Tümü</option>
            </select>
            <select class="form-select form-select-sm" style="width:auto;" wire:model.live="perPage">
                <option value="10">10 / sayfa</option>
                <option value="25">25 / sayfa</option>
                <option value="50">50 / sayfa</option>
            </select>
            {{-- Yakınlaştırma --}}
            <div class="btn-group" role="group">
                <button type="button"
                        class="btn btn-sm {{ $zoom === 'day' ? 'btn-primary' : 'btn-outline-primary' }}"
                        wire:click="$set('zoom', 'day')">
                    <i class="ti ti-calendar"></i> Günlük
                </button>
                <button type="button"
                        class="btn btn-sm {{ $zoom === 'week' ? 'btn-primary' : 'btn-outline-primary' }}"
                        wire:click="$set('zoom', 'week')">
                    <i class="ti ti-calendar-week"></i> Haftalık
                </button>
                <button type="button"
                        class="btn btn-sm {{ $zoom === 'month' ? 'btn-primary' : 'btn-outline-primary' }}"
                        wire:click="$set('zoom', 'month')">
                    <i class="ti ti-calendar-month"></i> Aylık
                </button>
            </div>

            {{-- Ay seçici — sadece günlük görünümde --}}
            @if($zoom === 'day')
                <select class="form-select" style="width:auto;" wire:model.live="filterMonth">
                    <option value="">Tüm Yıl</option>
                    @foreach($this->months as $num => $name)
                        <option value="{{ $num }}">{{ $name }}</option>
                    @endforeach
                </select>
            @endif

            {{-- Export --}}
            <div class="btn-group" role="group">
                <button type="button" class="btn btn-sm btn-outline-success" wire:click="exportExcel">
                    <i class="ti ti-file-type-xls"></i> Excel
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger" wire:click="exportPdf">
                    <i class="ti ti-file-type-pdf"></i> PDF
                </button>
            </div>
            <div class="form-check form-switch d-flex align-items-center gap-2 ms-2">
                <input class="form-check-input" type="checkbox"
                       wire:model.live="onlyWithLeaves" id="only_leaves">
                <label class="form-check-label fs-13" for="only_leaves">
                    Sadece izni olanlar
                </label>
            </div>
        </div>
    </div>

    {{-- ══════════ GANTT ══════════ --}}
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">
                {{ $year }} Yılı İzin Gantt Şeması
                @if($zoom === 'day' && $filterMonth)
                    <span class="badge bg-primary-transparent text-primary ms-2">
                        {{ $this->months[(int) $filterMonth] }}
                    </span>
                @endif
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <div style="min-width: {{ $this->timelineWidth + 590 }}px;">

                    {{-- Başlık --}}
                    <div class="d-flex border-bottom bg-light" style="position:sticky; top:0; z-index:3;">
                        <div style="width:260px; min-width:260px; padding:8px 12px; border-right:1px solid #dee2e6; position:sticky; left:0; background:#f8f9fa; z-index:4;">
                            <strong class="fs-13">Çalışan</strong>
                        </div>

                        <div style="width:110px; min-width:110px; padding:8px 6px; border-right:1px solid #dee2e6; text-align:center;">
                            <strong class="fs-13">Toplam Bakiye</strong>
                        </div>

                        <div style="position:relative; width:{{ $this->timelineWidth }}px; height:38px;">
                            @if($zoom === 'day')
                                @foreach($this->dayHeaders as $d)
                                    <div style="position:absolute; left:{{ $d['left'] }}px; width:{{ $this->dayWidth }}px; height:100%;
                                                border-left:1px solid #e9ecef;
                                                background:{{ $d['isWeekend'] ? '#f8f9fa' : 'transparent' }};
                                                display:flex; align-items:center; justify-content:center;">
                                        <small class="{{ $d['isWeekend'] ? 'text-danger' : 'text-muted' }}" style="font-size:9px;">
                                            {{ $d['day'] }}
                                        </small>
                                    </div>
                                @endforeach
                            @elseif($zoom === 'week')
                                @foreach($this->weekHeaders as $w)
                                    <div style="position:absolute; left:{{ $w['left'] }}px; width:{{ $w['width'] }}px; height:100%; border-left:1px solid #e9ecef; display:flex; align-items:center; justify-content:center; overflow:hidden;">
                                        <small class="text-muted" style="font-size:9px;">{{ $w['name'] }}</small>
                                    </div>
                                @endforeach
                            @else
                                @foreach($this->monthHeaders as $m)
                                    <div style="position:absolute; left:{{ $m['left'] }}px; width:{{ $m['width'] }}px; height:100%; border-left:1px solid #dee2e6; display:flex; align-items:center; justify-content:center;">
                                        <small class="fw-semibold text-muted">{{ $m['name'] }}</small>
                                    </div>
                                @endforeach
                            @endif
                        </div>

                        <div style="width:110px; min-width:110px; padding:8px 6px; border-left:1px solid #dee2e6; text-align:center;">
                            <strong class="fs-13">Kullanılan</strong>
                        </div>

                        <div style="width:110px; min-width:110px; padding:8px 6px; border-left:1px solid #dee2e6; text-align:center;">
                            <strong class="fs-13">Kalan</strong>
                        </div>
                    </div>

                    {{-- Satırlar --}}
                    @forelse($this->rows as $row)
                        @php $bs = $this->balanceSummary[$row['employee']->id] ?? null; @endphp

                        <div class="d-flex border-bottom" wire:key="gantt-{{ $row['employee']->id }}" style="height:44px;">
                            {{-- Çalışan --}}
                            <div style="width:260px; min-width:260px; padding:6px 12px; border-right:1px solid #dee2e6; position:sticky; left:0; background:#fff; z-index:2;">
                                <div class="d-flex align-items-center h-100">
                                    <span class="avatar avatar-sm border avatar-rounded me-2">
                                        @if($row['employee']->photo)
                                            <img src="{{ asset('storage/' . $row['employee']->photo) }}" class="img-fluid" alt="img">
                                        @else
                                            <img src="{{ asset('build/img/users/user-34.jpg') }}" class="img-fluid" alt="img">
                                        @endif
                                    </span>
                                    <div class="overflow-hidden">
                                        <span class="fw-medium d-block fs-13 text-truncate">
                                            <x-highlight :text="$row['employee']->first_name . ' ' . $row['employee']->sur_name" :term="$search" />
                                        </span>
                                        <small class="text-muted">{{ $row['employee']->employee_id }}</small>
                                    </div>
                                </div>
                            </div>

                            {{-- Toplam Bakiye --}}
                            <div style="width:110px; min-width:110px; padding:6px; border-right:1px solid #dee2e6; text-align:center; display:flex; align-items:center; justify-content:center;">
                                @if($bs)
                                    <span class="badge bg-info-transparent text-info">{{ number_format($bs['total'], 0) }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </div>

                            {{-- Timeline --}}
                            <div style="position:relative; width:{{ $this->timelineWidth }}px; height:100%; background-image: repeating-linear-gradient(to right, transparent, transparent {{ $this->dayWidth * 7 - 1 }}px, #f1f3f5 {{ $this->dayWidth * 7 - 1 }}px, #f1f3f5 {{ $this->dayWidth * 7 }}px);">

                                @foreach($this->monthHeaders as $m)
                                    <div style="position:absolute; left:{{ $m['left'] }}px; top:0; bottom:0; width:1px; background:#dee2e6;"></div>
                                @endforeach

                                @if($zoom === 'day')
                                    @foreach($this->dayHeaders as $d)
                                        @if($d['isWeekend'])
                                            <div style="position:absolute; left:{{ $d['left'] }}px; top:0; bottom:0; width:{{ $this->dayWidth }}px; background:#f8f9fa;"></div>
                                        @endif
                                    @endforeach
                                @endif
                                @foreach($row['bars'] as $bar)
                                    @php
                                        $isHourly = ($bar['unit'] ?? 'day') === 'hour';
                                        $label    = $isHourly
                                            ? number_format($bar['duration'] ?? 0, 1) . 's'
                                            : number_format($bar['duration'] ?? $bar['days'], 0) . 'g';
                                        $unitText = $isHourly ? 'saat' : 'gün';

                                        $radius = $bar['is_first'] && $bar['is_last']
                                            ? '4px'
                                            : ($bar['is_first'] ? '4px 0 0 4px' : ($bar['is_last'] ? '0 4px 4px 0' : '0'));

                                        $tooltip = $bar['name']
                                            . ' · ' . $bar['start'] . ' – ' . $bar['end']
                                            . ' · ' . number_format($bar['duration'], 0) . ' ' . $unitText
                                            . ($bar['status'] === 'pending' ? ' (bekliyor)' : '');
                                    @endphp

                                    <div style="position:absolute;
                                                left:{{ $bar['left'] }}px;
                                                width:{{ $bar['width'] }}px;
                                                top:8px;
                                                height:28px;
                                                background:{{ $bar['color'] }};
                                                opacity:{{ $bar['status'] === 'pending' ? '0.45' : '0.9' }};
                                                border-radius:{{ $radius }};
                                                cursor:pointer;
                                                display:flex;
                                                align-items:center;
                                                justify-content:center;
                                                padding:0 3px;
                                                overflow:hidden;"
                                        title="{{ $tooltip }}">

                                        @if(!$isHourly && $bar['width'] >= 30)
                                            <small style="color:#fff; font-size:10px; font-weight:600; white-space:nowrap; text-shadow:0 1px 2px rgba(0,0,0,.35);">
                                                {{ $label }}
                                            </small>
                                        @endif
                                    </div>
                                @endforeach

                            </div>

                            {{-- Kullanılan --}}
                            <div style="width:110px; min-width:110px; padding:6px; border-left:1px solid #dee2e6; text-align:center; display:flex; align-items:center; justify-content:center;">
                                @if($bs && $bs['used'] > 0)
                                    <span class="badge bg-warning-transparent text-warning">{{ number_format($bs['used'], 0) }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </div>

                            {{-- Kalan --}}
                            <div style="width:110px; min-width:110px; padding:6px; border-left:1px solid #dee2e6; text-align:center; display:flex; align-items:center; justify-content:center;">
                                @if($bs)
                                    @if($bs['remaining'] < 0)
                                        <span class="badge bg-danger-transparent text-danger">{{ number_format($bs['remaining'], 0) }}</span>
                                    @elseif($bs['remaining'] == 0)
                                        <span class="badge bg-secondary-transparent">0</span>
                                    @else
                                        <span class="badge bg-success-transparent text-success">{{ number_format($bs['remaining'], 0) }}</span>
                                    @endif
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-5">
                            <i class="ti ti-calendar-off fs-36 d-block mb-2"></i>
                            Kayıt bulunamadı.
                        </div>
                    @endforelse

                </div>
            </div>
        </div>

        {{-- SAYFALAMA --}}
        <div class="card-footer d-flex align-items-center justify-content-between flex-wrap gap-2">
            <small class="text-muted">
                Toplam <strong>{{ $this->employeesPaginated->total() }}</strong> çalışan ·
                Sayfa {{ $this->employeesPaginated->currentPage() }} / {{ $this->employeesPaginated->lastPage() }}
            </small>

            <nav>
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item @if($this->employeesPaginated->onFirstPage()) disabled @endif">
                        <a class="page-link" href="javascript:void(0);" wire:click="gotoPage(1)">«</a>
                    </li>

                    <li class="page-item @if($this->employeesPaginated->onFirstPage()) disabled @endif">
                        <a class="page-link" href="javascript:void(0);" wire:click="previousPage">‹</a>
                    </li>

                    @php
                        $current = $this->employeesPaginated->currentPage();
                        $last    = $this->employeesPaginated->lastPage();
                        $start   = max(1, $current - 2);
                        $end     = min($last, $start + 4);
                        $start   = max(1, $end - 4);
                    @endphp

                    @for($p = $start; $p <= $end; $p++)
                        <li class="page-item @if($p == $current) active @endif">
                            <a class="page-link" href="javascript:void(0);" wire:click="gotoPage({{ $p }})">{{ $p }}</a>
                        </li>
                    @endfor

                    <li class="page-item @if(!$this->employeesPaginated->hasMorePages()) disabled @endif">
                        <a class="page-link" href="javascript:void(0);" wire:click="nextPage">›</a>
                    </li>

                    <li class="page-item @if(!$this->employeesPaginated->hasMorePages()) disabled @endif">
                        <a class="page-link" href="javascript:void(0);" wire:click="gotoPage({{ $this->employeesPaginated->lastPage() }})">»</a>
                    </li>
                </ul>
            </nav>
        </div>
    </div>

    {{-- RENK AÇIKLAMASI --}}
    <div class="card mt-3">
        <div class="card-body d-flex align-items-center gap-3 flex-wrap">
            <small class="text-muted fw-medium">İzin Türleri:</small>
            @foreach($this->leaveTypes as $type)
                <span class="d-inline-flex align-items-center gap-1">
                    <span style="width:12px; height:12px; border-radius:3px; background:{{ $type->color ?? '#4A6CF7' }}; display:inline-block;"></span>
                    <small>{{ $type->name }}</small>
                </span>
            @endforeach
            <span class="d-inline-flex align-items-center gap-1 ms-3">
                <span style="width:12px; height:12px; border-radius:3px; background:#4A6CF7; opacity:0.45; display:inline-block;"></span>
                <small class="text-muted">Soluk = Bekleyen</small>
            </span>
        </div>
    </div>
</div>
