<div>
    {{-- ══════════ ÜST SEKMELER ══════════ --}}
    <ul class="nav nav-tabs mb-3" style="position:sticky; top:0; z-index:10; background:#fff;">
        <li class="nav-item">
            <a href="javascript:void(0);"
               class="nav-link {{ $tab === 'employee' ? 'active' : '' }}"
               wire:click="setTab('employee')">
                <i class="ti ti-user"></i> Leaves (Employee)
            </a>
        </li>
        <li class="nav-item">
            <a href="javascript:void(0);"
               class="nav-link {{ $tab === 'hr' ? 'active' : '' }}"
               wire:click="setTab('hr')">
                <i class="ti ti-users"></i> Leaves (HR)
            </a>
        </li>
        <li class="nav-item">
            <a href="javascript:void(0);"
               class="nav-link {{ $tab === 'admin' ? 'active' : '' }}"
               wire:click="setTab('admin')">
                <i class="ti ti-shield-check"></i> Leaves (Admin)
            </a>
        </li>

        {{-- YILLIK İZİN PLANI — her zaman tıklanabilir --}}
        <li class="nav-item">
            <a href="javascript:void(0);"
               class="nav-link {{ $tab === 'plan' ? 'active' : '' }}"
               wire:click="setTab('plan')">
                <i class="ti ti-calendar-stats"></i> Yıllık İzin Planı
                @if(!$this->hasActivePlanPeriod)
                    <span class="badge bg-warning-transparent text-warning ms-1"
                          title="Aktif plan dönemi bulunmuyor">!</span>
                @endif
            </a>
        </li>

        <li class="nav-item">
            <a href="javascript:void(0);"
               class="nav-link {{ $tab === 'rules' ? 'active' : '' }}"
               wire:click="setTab('rules')">
                <i class="ti ti-settings"></i> İzin Kuralları
            </a>
        </li>
    </ul>

    {{-- ══════════ SEKME İÇERİKLERİ ══════════ --}}
    <div>

        {{-- ══════════ SAĞLIK KONTROLLERİ — sadece HR sekmelerinde ══════════ --}}
        @if(in_array($tab, ['hr', 'rules'], true))

            @if($this->annualTypeMissing)
                <div class="alert alert-danger d-flex align-items-start gap-2 mb-3">
                    <i class="ti ti-alert-triangle fs-18 mt-1"></i>
                    <div>
                        <strong>Yıllık izin türü tanımlı değil.</strong><br>
                        <small>
                            Bakiye hesaplama, Gantt şeması ve avans kontrolü çalışmaz.
                            İzin Kuralları → Kurallar → İzin Tipleri'nden bir türü yıllık izin olarak işaretleyin.
                        </small>
                    </div>
                </div>
            @endif

            @if($this->defaultRuleMissing)
                <div class="alert alert-danger d-flex align-items-start gap-2 mb-3">
                    <i class="ti ti-alert-triangle fs-18 mt-1"></i>
                    <div>
                        <strong>Varsayılan izin kuralı tanımlı değil.</strong><br>
                        <small>
                            Kuralı atanmamış çalışanlara tahakkuk yapılamaz.
                            İzin Kuralları → Kurallar'dan bir kuralı "Genel Kural" olarak işaretleyin.
                        </small>
                    </div>
                </div>
            @endif

        @endif



        @if($tab === 'employee')
            <livewire:leave-management :key="'tab-employee'" />

        @elseif($tab === 'hr')
            <livewire:hr-leave-management :key="'tab-hr'" />

        @elseif($tab === 'admin')
            <livewire:leave-approval :key="'tab-admin'" />

        @elseif($tab === 'plan')
            {{-- ══════════ ALT SEKMELER ══════════ --}}
            <ul class="nav nav-pills mb-3">

                {{-- 1. İzin Planım — dönem yoksa gri --}}
                <li class="nav-item">
                    @if($this->hasActivePlanPeriod)
                        <a href="javascript:void(0);"
                           class="nav-link {{ $planTab === 'my' ? 'active' : '' }}"
                           wire:click="setPlanTab('my')">
                            <i class="ti ti-calendar"></i> İzin Planım
                        </a>
                    @else
                        <span class="nav-link disabled"
                              style="cursor:not-allowed; opacity:.5;"
                              title="Aktif izin planı dönemi bulunmuyor">
                            <i class="ti ti-calendar"></i> İzin Planım
                        </span>
                    @endif
                </li>

                {{-- 2. Yıllık İzin Planı (HR) — dönem yoksa gri --}}
                <li class="nav-item">
                    @if($this->hasActivePlanPeriod)
                        <a href="javascript:void(0);"
                           class="nav-link {{ $planTab === 'hr' ? 'active' : '' }}"
                           wire:click="setPlanTab('hr')">
                            <i class="ti ti-users"></i> Yıllık İzin Planı (HR)
                        </a>
                    @else
                        <span class="nav-link disabled"
                              style="cursor:not-allowed; opacity:.5;"
                              title="Aktif izin planı dönemi bulunmuyor">
                            <i class="ti ti-users"></i> Yıllık İzin Planı (HR)
                        </span>
                    @endif
                </li>

                {{-- 3. Plan Dönemleri — her zaman açık --}}
                <li class="nav-item">
                    <a href="javascript:void(0);"
                       class="nav-link {{ $planTab === 'periods' ? 'active' : '' }}"
                       wire:click="setPlanTab('periods')">
                        <i class="ti ti-calendar-event"></i> Plan Dönemleri
                    </a>
                </li>
            </ul>

            {{-- ══════════ ALT SEKME İÇERİKLERİ ══════════ --}}
            @if($planTab === 'my' && $this->hasActivePlanPeriod)
                <livewire:my-leave-plan :key="'plan-my'" />
            @elseif($planTab === 'hr' && $this->hasActivePlanPeriod)
                <livewire:annual-leave-plan :key="'plan-hr'" />
            @elseif($planTab === 'periods')
                <livewire:leave-plan-period-management :key="'plan-periods'" />
            @else
                {{-- Güvenlik ağı --}}
                <div class="alert alert-warning">
                    <i class="ti ti-alert-triangle"></i>
                    Aktif izin planı dönemi bulunmuyor.
                    <a href="javascript:void(0);"
                       wire:click="setPlanTab('periods')"
                       class="alert-link">
                        Plan Dönemi Tanımla
                    </a>
                </div>
            @endif

        @elseif($tab === 'rules')
            {{-- ══════════ ALT SEKMELER ══════════ --}}
            <ul class="nav nav-pills mb-3">
                {{-- 1. Kurallar (varsayılan) --}}
                <li class="nav-item">
                    <a href="javascript:void(0);"
                       class="nav-link {{ $rulesTab === 'rules' ? 'active' : '' }}"
                       wire:click="setRulesTab('rules')">
                        <i class="ti ti-book"></i> Kurallar
                    </a>
                </li>
                {{-- 3. İzin Bakiyeleri --}}
                <li class="nav-item">
                    <a href="javascript:void(0);"
                       class="nav-link {{ $rulesTab === 'balances' ? 'active' : '' }}"
                       wire:click="setRulesTab('balances')">
                        <i class="ti ti-wallet"></i> İzin Bakiyeleri
                    </a>
                </li>
            </ul>

            {{-- ══════════ ALT SEKME İÇERİKLERİ ══════════ --}}
            @if($rulesTab === 'rules')
                <livewire:leave-rule-management :key="'rules-list'" />
            @elseif($rulesTab === 'balances')
                <livewire:leave-balance-management :key="'rules-balances'" />
            @endif
        @endif
    </div>
</div>
