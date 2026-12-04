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
        <li class="nav-item">
            <a href="javascript:void(0);"
               class="nav-link {{ $tab === 'plan-hr' ? 'active' : '' }}"
               wire:click="setTab('plan-hr')">
                <i class="ti ti-calendar-stats"></i> Yıllık İzin Planı (HR)
            </a>
        </li>
        <li class="nav-item">
            <a href="javascript:void(0);"
               class="nav-link {{ $tab === 'my-plan' ? 'active' : '' }}"
               wire:click="setTab('my-plan')">
                <i class="ti ti-calendar"></i> İzin Planım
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
        @if($tab === 'employee')
            <livewire:leave-management :key="'tab-employee'" />

        @elseif($tab === 'hr')
            <livewire:hr-leave-management :key="'tab-hr'" />

        @elseif($tab === 'admin')
            <livewire:leave-approval :key="'tab-admin'" />

        @elseif($tab === 'plan-hr')
            <livewire:annual-leave-plan :key="'tab-plan-hr'" />

        @elseif($tab === 'my-plan')
            <livewire:my-leave-plan :key="'tab-my-plan'" />

        @elseif($tab === 'rules')
            {{-- Alt sekmeler --}}
            <ul class="nav nav-pills mb-3">
                <li class="nav-item">
                    <a href="javascript:void(0);"
                       class="nav-link {{ $rulesTab === 'types' ? 'active' : '' }}"
                       wire:click="setRulesTab('types')">
                        <i class="ti ti-list"></i> İzin Tipleri
                    </a>
                </li>
                <li class="nav-item">
                    <a href="javascript:void(0);"
                       class="nav-link {{ $rulesTab === 'balances' ? 'active' : '' }}"
                       wire:click="setRulesTab('balances')">
                        <i class="ti ti-wallet"></i> İzin Bakiyeleri
                    </a>
                </li>
                <li class="nav-item">
                    <a href="javascript:void(0);"
                       class="nav-link {{ $rulesTab === 'periods' ? 'active' : '' }}"
                       wire:click="setRulesTab('periods')">
                        <i class="ti ti-calendar-event"></i> Plan Dönemleri
                    </a>
                </li>
            </ul>

            @if($rulesTab === 'types')
                <livewire:leave-type-management :key="'rules-types'" />
            @elseif($rulesTab === 'balances')
                <livewire:leave-balance-management :key="'rules-balances'" />
            @elseif($rulesTab === 'periods')
                <livewire:leave-plan-period-management :key="'rules-periods'" />
            @endif
        @endif
    </div>
</div>
