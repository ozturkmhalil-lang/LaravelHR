<div>
    {{-- Filtreler --}}
    <div class="card mb-3">
        <div class="card-body d-flex align-items-center gap-2 flex-wrap">
            <select class="form-select" style="width:auto;" wire:model.live="year">
                @foreach($this->years as $y)
                    <option value="{{ $y }}">{{ $y }} Yılı</option>
                @endforeach
            </select>

            <div class="flex-grow-1" style="min-width:200px;">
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
        </div>
    </div>

    {{-- Özet --}}
    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card bg-blue-img">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                        <i class="ti ti-users text-info fs-18"></i>
                    </span>
                    <div class="text-end">
                        <p class="mb-1">Çalışan</p>
                        <h4>{{ $this->summary['employees'] }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-green-img">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                        <i class="ti ti-calendar-check text-success fs-18"></i>
                    </span>
                    <div class="text-end">
                        <p class="mb-1">Toplam İzin Günü</p>
                        <h4>{{ $this->summary['total_days'] }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-yellow-img">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                        <i class="ti ti-chart-bar text-warning fs-18"></i>
                    </span>
                    <div class="text-end">
                        <p class="mb-1">Kişi Başı Ortalama</p>
                        <h4>{{ $this->summary['avg_days'] }}</h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-pink-img">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                        <i class="ti ti-flame text-pink fs-18"></i>
                    </span>
                    <div class="text-end">
                        <p class="mb-1">En Yoğun Ay</p>
                        <h4 class="fs-16">{{ $this->summary['busiest_month'] }}</h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Matris --}}
    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
            <h5 class="mb-0">{{ $year }} Yılı İzin Planı</h5>
            <div class="form-check form-switch d-flex align-items-center gap-2">
                <input class="form-check-input" type="checkbox"
                    wire:model.live="onlyWithPlan" id="only_plan">
                <label class="form-check-label fs-13" for="only_plan">
                    Sadece plan girenler
                </label>
            </div>
            <div class="d-flex align-items-center gap-2">
                <small class="text-muted">
                    {{ $this->employeesPaginated->total() }} çalışan
                </small>
                <select class="form-select form-select-sm" style="width:auto;" wire:model.live="perPage">
                    <option value="10">10 / sayfa</option>
                    <option value="25">25 / sayfa</option>
                    <option value="50">50 / sayfa</option>
                    <option value="100">100 / sayfa</option>
                </select>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                {{-- ══ BOŞ DURUM ══ --}}
                @if($this->employeesPaginated->isEmpty())
                    <div class="alert alert-info">
                        <i class="ti ti-info-circle"></i>
                        @if($onlyWithPlan)
                            Bu dönem için henüz plan girişi yapılmamış.
                            <a href="javascript:void(0);" wire:click="$set('onlyWithPlan', false)" class="alert-link">
                                Tüm çalışanları göster
                            </a>
                        @else
                            Çalışan bulunamadı.
                        @endif
                    </div>
                @endif
                <table class="table table-bordered align-middle mb-0" style="min-width: max-content;">
                    <thead class="thead-light">
                        <tr>
                            <th style="min-width:220px; position:sticky; left:0; background:#f8f9fa; z-index:2;">
                                Çalışan
                            </th>
                            @foreach($this->months as $num => $name)
                                <th class="text-center" style="min-width:80px;">{{ $name }}</th>
                            @endforeach
                            <th class="text-center" style="min-width:70px;">Toplam</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($this->rows as $row)
                            <tr wire:key="alp-{{ $row['employee']->id }}">
                                <td style="position:sticky; left:0; background:#fff; z-index:1;">
                                    <div class="d-flex align-items-center">
                                        <span class="avatar avatar-sm border avatar-rounded me-2">
                                            @if($row['employee']->photo)
                                                <img src="{{ asset('storage/' . $row['employee']->photo) }}" class="img-fluid" alt="img">
                                            @else
                                                <img src="{{ asset('build/img/users/user-34.jpg') }}" class="img-fluid" alt="img">
                                            @endif
                                        </span>
                                        <div>
                                            <span class="fw-medium d-block fs-13">
                                                <x-highlight :text="$row['employee']->first_name . ' ' . $row['employee']->sur_name" :term="$search" />
                                            </span>
                                            <small class="text-muted">{{ $row['employee']->employee_id }}</small>
                                        </div>
                                    </div>
                                </td>

                                @foreach($this->months as $num => $name)
                                    <td class="text-center p-1">
                                        @if(!empty($row['matrix'][$num]))
                                            @foreach($row['matrix'][$num] as $item)
                                                <span class="badge mb-1 d-block"
                                                      style="background: {{ $item['color'] }}20; color: {{ $item['color'] }}; font-size:10px;"
                                                      title="{{ $item['name'] }} · {{ $item['start'] }} - {{ $item['end'] }} · {{ $item['days'] }} gün">
                                                    {{ $item['days'] }}g
                                                </span>
                                            @endforeach
                                        @else
                                            <span class="text-muted">·</span>
                                        @endif
                                    </td>
                                @endforeach

                                <td class="text-center">
                                    @if($row['total'] > 0)
                                        <span class="badge bg-primary-transparent text-primary">{{ $row['total'] }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="14" class="text-center text-muted py-4">
                                    Kayıt bulunamadı.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer">
            {{ $this->employeesPaginated->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>
