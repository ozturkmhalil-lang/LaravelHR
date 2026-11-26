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
        <div class="col-xl-4 col-md-12">
            <div class="card bg-blue-img">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0 me-2">
                                <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                                    <i class="ti ti-id-badge-2 text-info fs-18"></i>
                                </span>
                            </div>
                        </div>
                        <div class="text-end">
                            <p class="mb-1">Toplam Görev</p>
                            <h4>{{ $this->totalStats['total'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
            <div class="card bg-green-img">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0 me-2">
                                <span class="avatar avatar-md rounded-circle bg-white d-flex align-items-center justify-content-center">
                                    <i class="ti ti-circle-check text-success fs-18"></i>
                                </span>
                            </div>
                        </div>
                        <div class="text-end">
                            <p class="mb-1">Aktif</p>
                            <h4>{{ $this->totalStats['active'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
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
                            <p class="mb-1">Pasif</p>
                            <h4>{{ $this->totalStats['passive'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Görev Tanımları Listesi --}}
    <div class="card">
        <div class="card-header">
            <div class="d-flex align-items-center justify-content-between flex-wrap row-gap-3 mb-3">
                <div class="d-flex">
                    <h5 class="me-2">Görev Tanımları</h5>
                    <span class="badge bg-primary-transparent me-2">Toplam : {{ $this->totalStats['total'] }}</span>
                    <span class="badge bg-secondary-transparent">Aktif : {{ $this->totalStats['active'] }}</span>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-grow-1">
                <div class="flex-grow-1">
                    <input type="text" class="form-control" placeholder="Görev adı, kod veya bölüm ara..." wire:model.live.debounce.300ms="search">
                </div>
                <select class="form-select" style="width:auto;" wire:model.live="filterStatus">
                    <option value="">Tüm Durumlar</option>
                    <option value="active">Aktif</option>
                    <option value="passive">Pasif</option>
                </select>
                <button type="button" class="btn btn-primary" wire:click="openModal">
                    <i class="ti ti-plus"></i> Yeni Görev
                </button>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="custom-datatable-filter table-responsive">
                <table class="table table-hover table-bordered align-middle">
                    <thead class="thead-light">
                        <tr>
                            <th style="cursor:pointer;" wire:click="sortByField('name')">
                                Görev Adı
                                @if($sortField==='name')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            <th style="cursor:pointer;" wire:click="sortByField('code')">
                                Kod
                                @if($sortField==='code')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            <th>Bölüm</th>
                            <th>Kadro Seviyesi</th>
                            <th>Çalışan</th>
                            <th>Revizyon</th>
                            <th style="cursor:pointer;" wire:click="sortByField('is_active')">
                                Durum
                                @if($sortField==='is_active')
                                    <i class="ti {{ $sortDirection==='asc' ? 'ti-caret-up' : 'ti-caret-down' }} ms-1"></i>
                                @else
                                    <i class="ti ti-caret-up ms-1 text-muted opacity-50"></i>
                                @endif
                            </th>
                            <th></th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($jobTitles as $jt)
                            <tr wire:key="jt-{{ $jt->job_title_id }}">
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="avatar avatar-sm rounded-circle bg-primary-transparent me-2 d-flex align-items-center justify-content-center">
                                            <i class="ti ti-id-badge-2 text-primary"></i>
                                        </span>
                                        <p class="fs-14 fw-medium mb-0">{{ $jt->name }}</p>
                                    </div>
                                </td>
                                <td><span class="badge bg-light text-dark">{{ $jt->code }}</span></td>
                                <td>{{ $jt->departmentRelation?->name ?? '—' }}</td>
                                <td>{{ $jt->cadre_level ?? '—' }}</td>
                                <td><span class="badge bg-info-transparent text-info">{{ $jt->employees()->count() }} kişi</span></td>
                                <td><span class="badge bg-secondary-transparent">v{{ $jt->version ?? 1 }}</span></td>
                                <td>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" wire:click="toggleActive({{ $jt->job_title_id }})" {{ $jt->is_active ? 'checked' : '' }}>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-icon d-inline-flex">
                                        <a href="javascript:void(0);" wire:click="editJobTitle({{ $jt->job_title_id }})" class="me-2"><i class="ti ti-edit"></i></a>
                                        <a href="javascript:void(0);" wire:click="confirmDelete({{ $jt->job_title_id }})"><i class="ti ti-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">Görev tanımı bulunamadı.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer">
            {{ $jobTitles->links() }}
        </div>
    </div>

    {{-- Ekleme / Düzenleme Modal (Tab'lı) --}}
    @if ($modalOpen)
        <div class="modal fade show" tabindex="-1" style="display:block; background:rgba(0,0,0,.5);">
            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ $editMode ? 'Görev Düzenle' : 'Yeni Görev Tanımı' }}</h5>
                        <button type="button" class="btn-close custom-btn-close" wire:click="closeModal" aria-label="Close">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>

                    <form wire:submit="save">
                        <input type="hidden" wire:model="job_title_id">
                        <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">

                            <ul class="nav nav-tabs mb-3" id="jtTabs" role="tablist">
                                <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-genel" type="button"><i class="ti ti-id me-1"></i>Genel</a></li>
                                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-org" type="button"><i class="ti ti-building-tree me-1"></i>Organizasyon</a></li>
                                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-tanim" type="button"><i class="ti ti-file-text me-1"></i>Görev Tanımı</a></li>
                                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-nitelik" type="button"><i class="ti ti-school me-1"></i>Nitelikler</a></li>
                                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-yetkinlik" type="button"><i class="ti ti-target me-1"></i>Yetkinlikler</a></li>
                                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-iliski" type="button"><i class="ti ti-users me-1"></i>İlişkiler</a></li>
                                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-calisma" type="button"><i class="ti ti-clock me-1"></i>Çalışma Koşulları</a></li>
                                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-ik" type="button"><i class="ti ti-cash me-1"></i>İnsan Kaynakları</a></li>
                                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-risk" type="button"><i class="ti ti-shield-check me-1"></i>Risk & Uyum</a></li>
                                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-degisiklik" type="button"><i class="ti ti-history me-1"></i>Değişiklik Bilgileri</a></li>
                            </ul>

                            <div class="tab-content">

                                {{-- Tab: Genel --}}
                                <div class="tab-pane fade show active" id="tab-genel" role="tabpanel">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Görev Adı <span class="text-danger">*</span></label>
                                            <input type="text" wire:model="name" class="form-control @error('name') is-invalid @enderror" placeholder="Örn: Müdür">
                                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Kod <span class="text-danger">*</span></label>
                                            <input type="text" wire:model="code" class="form-control @error('code') is-invalid @enderror" placeholder="Örn: MUDUR" style="text-transform:uppercase;">
                                            @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Bölüm</label>
                                            <select wire:model="department_id" class="form-select @error('department_id') is-invalid @enderror">
                                                <option value="">— Seçin —</option>
                                                @foreach($departments ?? [] as $dept)
                                                    <option value="{{ $dept->department_id }}">{{ $dept->name }}</option>
                                                @endforeach
                                            </select>
                                            @error('department_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Kadro Seviyesi</label>
                                            <select wire:model="cadre_level" class="form-select">
                                                <option value="">— Seçin —</option>
                                                <option value="Üst Yönetim">Üst Yönetim</option>
                                                <option value="Orta Yönetim">Orta Yönetim</option>
                                                <option value="Alt Yönetim">Alt Yönetim</option>
                                                <option value="Kıdemli Uzman">Kıdemli Uzman</option>
                                                <option value="Uzman">Uzman</option>
                                                <option value="Başlangıç Seviyesi">Başlangıç Seviyesi</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Organizasyon Sırası</label>
                                            <input type="number" wire:model="org_order" class="form-control" placeholder="Örn: 3" min="0">
                                            <small class="text-muted">Hiyerarşide kaçıncı seviye</small>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <div class="form-check form-switch mt-4">
                                                <input class="form-check-input" type="checkbox" wire:model="is_active" id="jt_active">
                                                <label class="form-check-label" for="jt_active">Aktif</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Tab: Organizasyon --}}
                                <div class="tab-pane fade" id="tab-org" role="tabpanel">
                                    <div class="row">
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">İlk Amiri</label>
                                            <select wire:model="first_manager_id" class="form-select">
                                                <option value="">— Seçin —</option>
                                                @foreach($employees as $emp)
                                                    <option value="{{ $emp->id }}">{{ $emp->first_name }} {{ $emp->sur_name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Hiyerarşik Amir</label>
                                            <select wire:model="hierarchical_manager_id" class="form-select">
                                                <option value="">— Seçin —</option>
                                                @foreach($employees as $emp)
                                                    <option value="{{ $emp->id }}">{{ $emp->first_name }} {{ $emp->sur_name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Vekalet Eden</label>
                                            <select wire:model="deputy_id" class="form-select">
                                                <option value="">— Seçin —</option>
                                                @foreach($employees as $emp)
                                                    <option value="{{ $emp->id }}">{{ $emp->first_name }} {{ $emp->sur_name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Yönetilen Ekip Büyüklüğü</label>
                                            <input type="number" wire:model="team_size" class="form-control" placeholder="Örn: 5" min="0">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Bütçe Sorumluluğu</label>
                                            <input type="text" wire:model="budget_responsibility" class="form-control" placeholder="Örn: 500.000 TL / Yok">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Karar Yetkisi Seviyesi</label>
                                            <select wire:model="decision_level" class="form-select">
                                                <option value="">— Seçin —</option>
                                                <option value="Düşük">Düşük</option>
                                                <option value="Orta">Orta</option>
                                                <option value="Yüksek">Yüksek</option>
                                                <option value="Tam Yetki">Tam Yetki</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                {{-- Tab: Görev Tanımı --}}
                                <div class="tab-pane fade" id="tab-tanim" role="tabpanel">
                                    <div class="row">
                                        <div class="col-md-12 mb-3">
                                            <label class="form-label">Görevin Tanımı</label>
                                            <textarea wire:model="job_description" class="form-control" rows="3" placeholder="Görevin genel tanımı..."></textarea>
                                        </div>
                                        <div class="col-md-12 mb-3">
                                            <label class="form-label">Temel Görev ve Sorumluluklar</label>
                                            <textarea wire:model="main_duties" class="form-control" rows="5" placeholder="Her satıra bir madde..."></textarea>
                                        </div>
                                        <div class="col-md-12 mb-3">
                                            <label class="form-label">Yetkiler</label>
                                            <textarea wire:model="authorities" class="form-control" rows="4" placeholder="Görevin yetkileri..."></textarea>
                                        </div>
                                    </div>
                                </div>

                                {{-- Tab: Nitelikler --}}
                                <div class="tab-pane fade" id="tab-nitelik" role="tabpanel">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Tahsil / Eğitim</label>
                                            <select wire:model="education_level" class="form-select">
                                                <option value="">— Seçin —</option>
                                                <option value="İlkokul">İlkokul</option>
                                                <option value="Ortaokul">Ortaokul</option>
                                                <option value="Lise">Lise</option>
                                                <option value="Ön Lisans">Ön Lisans</option>
                                                <option value="Lisans">Lisans</option>
                                                <option value="Yüksek Lisans">Yüksek Lisans</option>
                                                <option value="Doktora">Doktora</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label class="form-label">Deneyim Süresi (Yıl)</label>
                                            <input type="number" wire:model="experience_years" class="form-control" placeholder="Örn: 5" min="0" max="60">
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label class="form-label">Yabancı Dil</label>
                                            <input type="text" wire:model="foreign_language" class="form-control" placeholder="Örn: İngilizce (İleri)">
                                        </div>
                                        <div class="col-md-12 mb-3">
                                            <label class="form-label">İşin Gerekleri</label>
                                            <textarea wire:model="job_requirements" class="form-control" rows="4" placeholder="Aranan nitelikler, deneyim, beceriler..."></textarea>
                                        </div>
                                        <div class="col-md-12 mb-3">
                                            <label class="form-label">Sertifikalar / Lisanslar</label>
                                            <textarea wire:model="certificates" class="form-control" rows="3" placeholder="Zorunlu ve opsiyonel sertifikalar..."></textarea>
                                        </div>
                                    </div>
                                </div>

                                {{-- Tab: Yetkinlikler --}}
                                <div class="tab-pane fade" id="tab-yetkinlik" role="tabpanel">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Temel Yetkinlikler</label>
                                            <textarea wire:model="core_competencies" class="form-control" rows="5" placeholder="İletişim, problem çözme, takım çalışması..."></textarea>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Teknik Yetkinlikler</label>
                                            <textarea wire:model="technical_competencies" class="form-control" rows="5" placeholder="Mesleki teknik bilgi ve beceriler..."></textarea>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Liderlik Yetkinlikleri</label>
                                            <textarea wire:model="leadership_competencies" class="form-control" rows="4" placeholder="Yönetici rolü varsa liderlik becerileri..."></textarea>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Dijital Yetkinlikler</label>
                                            <textarea wire:model="digital_competencies" class="form-control" rows="4" placeholder="Yazılım, sistem, dijital araç bilgisi..."></textarea>
                                        </div>
                                    </div>
                                </div>

                                {{-- Tab: İlişkiler --}}
                                <div class="tab-pane fade" id="tab-iliski" role="tabpanel">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">İç İlişkiler</label>
                                            <textarea wire:model="internal_relations" class="form-control" rows="5" placeholder="Kurum içi bağlantılar, raporlama ilişkileri..."></textarea>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Dış İlişkiler</label>
                                            <textarea wire:model="external_relations" class="form-control" rows="5" placeholder="Kurum dışı bağlantılar, tedarikçiler, müşteriler..."></textarea>
                                        </div>
                                    </div>
                                </div>

                                {{-- Tab: Çalışma Koşulları --}}
                                <div class="tab-pane fade" id="tab-calisma" role="tabpanel">
                                    <div class="row">
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Çalışma Şekli</label>
                                            <select wire:model="work_type" class="form-select">
                                                <option value="">— Seçin —</option>
                                                <option value="Tam Zamanlı">Tam Zamanlı</option>
                                                <option value="Yarı Zamanlı">Yarı Zamanlı</option>
                                                <option value="Sözleşmeli">Sözleşmeli</option>
                                                <option value="Proje Bazlı">Proje Bazlı</option>
                                                <option value="Stajyer">Stajyer</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Çalışma Saatleri / Vardiya</label>
                                            <input type="text" wire:model="working_hours" class="form-control" placeholder="Örn: 09:00-18:00 / Vardiyalı">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Seyahat Gerekliliği</label>
                                            <select wire:model="travel_requirement" class="form-select">
                                                <option value="">— Seçin —</option>
                                                <option value="Yok">Yok</option>
                                                <option value="Ara Sıra">Ara Sıra</option>
                                                <option value="Sık">Sık</option>
                                                <option value="Yurt Dışı">Yurt Dışı</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Lokasyon / İş Yeri</label>
                                            <input type="text" wire:model="location" class="form-control" placeholder="Örn: Merkez Ofis / Uzaktan">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Acil Durum Rolü</label>
                                            <input type="text" wire:model="emergency_role" class="form-control" placeholder="Örn: Kriz Ekibi Lideri / Yok">
                                        </div>
                                    </div>
                                </div>

                                {{-- Tab: İnsan Kaynakları --}}
                                <div class="tab-pane fade" id="tab-ik" role="tabpanel">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Maaş Bandı / Ücret Aralığı</label>
                                            <input type="text" wire:model="salary_band" class="form-control" placeholder="Örn: 30.000-45.000 TL">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Yedekleme Planı</label>
                                            <input type="text" wire:model="backup_plan" class="form-control" placeholder="Örn: Vekalet eden + 2 yedek">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Kariyer Yolu</label>
                                            <input type="text" wire:model="career_path" class="form-control" placeholder="Örn: Uzman → Kıdemli Uzman → Müdür">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Oryantasyon Süresi</label>
                                            <input type="text" wire:model="orientation_period" class="form-control" placeholder="Örn: 2 hafta / 30 gün">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Düzenli Eğitim Gereksinimi</label>
                                            <input type="text" wire:model="training_requirement" class="form-control" placeholder="Örn: Yıllık 40 saat">
                                        </div>
                                        <div class="col-md-12 mb-3">
                                            <label class="form-label">Performans Kriterleri / KPI'lar</label>
                                            <textarea wire:model="performance_criteria" class="form-control" rows="4" placeholder="Ölçülebilir performans göstergeleri..."></textarea>
                                        </div>
                                        <div class="col-md-12 mb-3">
                                            <label class="form-label">Terfi Kriterleri</label>
                                            <textarea wire:model="promotion_criteria" class="form-control" rows="3" placeholder="Üst göreve geçiş kriterleri..."></textarea>
                                        </div>
                                    </div>
                                </div>

                                {{-- Tab: Risk & Uyumluluk --}}
                                <div class="tab-pane fade" id="tab-risk" role="tabpanel">
                                    <div class="row">
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">İSG Sorumluluğu</label>
                                            <select wire:model="isg_responsibility" class="form-select">
                                                <option value="">— Seçin —</option>
                                                <option value="Yok">Yok</option>
                                                <option value="Düşük">Düşük</option>
                                                <option value="Orta">Orta</option>
                                                <option value="Yüksek">Yüksek</option>
                                                <option value="İSG Sorumlusu">İSG Sorumlusu</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Gizlilik Seviyesi</label>
                                            <select wire:model="confidentiality_level" class="form-select">
                                                <option value="">— Seçin —</option>
                                                <option value="Genel">Genel</option>
                                                <option value="Hizmete Özel">Hizmete Özel</option>
                                                <option value="Gizli">Gizli</option>
                                                <option value="Çok Gizli">Çok Gizli</option>
                                            </select>
                                        </div>
                                        <div class="col-md-12 mb-3">
                                            <label class="form-label">Etik Kurallar / Sektörel Uyum</label>
                                            <textarea wire:model="ethical_rules" class="form-control" rows="4" placeholder="Etik kurallar, sektörel uyum gereksinimleri..."></textarea>
                                        </div>
                                    </div>
                                </div>

                                {{-- Tab: Değişiklik Bilgileri --}}
                                <div class="tab-pane fade" id="tab-degisiklik" role="tabpanel">
                                    @if($editMode)
                                        @php $jt = \App\Models\JobTitle::find($this->job_title_id); @endphp
                                        <div class="row">
                                            <div class="col-md-12 mb-3">
                                                <label class="form-label">Son Değişiklik Sebebi</label>
                                                <textarea wire:model="last_change_reason" class="form-control" rows="3" placeholder="Bu değişikliğin sebebi..."></textarea>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <div class="form-control bg-light" style="min-height:38px;">
                                                    <small class="text-muted d-block">Oluşturan</small>
                                                    <strong>{{ $jt?->creator?->first_name }} {{ $jt?->creator?->sur_name ?? '—' }}</strong>
                                                </div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <div class="form-control bg-light" style="min-height:38px;">
                                                    <small class="text-muted d-block">Oluşturma Tarihi</small>
                                                    <strong>{{ $jt?->created_at?->format('d.m.Y H:i') ?? '—' }}</strong>
                                                </div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <div class="form-control bg-light" style="min-height:38px;">
                                                    <small class="text-muted d-block">Son Güncelleyen</small>
                                                    <strong>{{ $jt?->updater?->first_name }} {{ $jt?->updater?->sur_name ?? '—' }}</strong>
                                                </div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <div class="form-control bg-light" style="min-height:38px;">
                                                    <small class="text-muted d-block">Son Güncelleme Tarihi</small>
                                                    <strong>{{ $jt?->updated_at?->format('d.m.Y H:i') ?? '—' }}</strong>
                                                </div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <div class="form-control bg-light" style="min-height:38px;">
                                                    <small class="text-muted d-block">Aktif Edildiği Tarih</small>
                                                    <strong>{{ $jt?->activated_at?->format('d.m.Y H:i') ?? '—' }}</strong>
                                                </div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <div class="form-control bg-light" style="min-height:38px;">
                                                    <small class="text-muted d-block">Pasif Edildiği Tarih</small>
                                                    <strong>{{ $jt?->deactivated_at?->format('d.m.Y H:i') ?? '—' }}</strong>
                                                </div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <div class="form-control bg-light" style="min-height:38px;">
                                                    <small class="text-muted d-block">Revizyon Numarası</small>
                                                    <strong>v{{ $jt?->version ?? 1 }}</strong>
                                                </div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <div class="form-control bg-light" style="min-height:38px;">
                                                    <small class="text-muted d-block">Son Değişiklik Sebebi</small>
                                                    <strong>{{ $jt?->last_change_reason ?? '—' }}</strong>
                                                </div>
                                            </div>
                                        </div>
                                    @else
                                        <div class="text-center text-muted py-4">
                                            <i class="ti ti-info-circle fs-24 mb-2"></i>
                                            <p>Değişiklik bilgileri kayıt oluştuktan sonra görüntülenir.</p>
                                        </div>
                                    @endif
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
                        <button type="button" class="btn-close custom-btn-close" wire:click="$set('deleteModalOpen', false)" aria-label="Close">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <div class="modal-body text-center">
                        <span class="avatar avatar-xl bg-danger-transparent rounded-circle mb-3">
                            <i class="ti ti-trash fs-36"></i>
                        </span>
                        <h4>Görev Tanımını Sil?</h4>
                        <p class="text-muted mb-3">Bu görev tanımını silmek istediğinizden emin misiniz?</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="$set('deleteModalOpen', false)">İptal</button>
                        <button type="button" class="btn btn-danger" wire:click="deleteJobTitle" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="deleteJobTitle">Sil</span>
                            <span wire:loading wire:target="deleteJobTitle">Siliniyor...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>
</div>
