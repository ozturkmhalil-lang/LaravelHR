<?php

namespace App\Livewire;

use App\Models\LeavePlanPeriod;
use Livewire\Component;
use Livewire\Attributes\Url;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use App\Models\LeaveType;
use App\Models\LeaveRule;

class LeaveHub extends Component
{
    #[Url(as: 'tab')]
    public $tab = 'employee';

    #[Url(as: 'rules')]
    public $rulesTab = 'types';

    #[Url(as: 'plan')]
    public $planTab = 'my';

    #[Computed]
    public function hasActivePlanPeriod(): bool
    {
        $today = now()->toDateString();

        return LeavePlanPeriod::where('status', 'open')
            ->whereDate('opens_at', '<=', $today)
            ->whereDate('closes_at', '>=', $today)
            ->exists();
    }

    #[Computed]
    public function annualTypeMissing(): bool
    {
        return LeaveType::where('used_in_annual_leave', 1)->doesntExist();
    }

    #[Computed]
    public function defaultRuleMissing(): bool
    {
        return LeaveRule::where('is_default', 1)->doesntExist();
    }


    #[On('plan-period-changed')]        // ← kendi metoduna bağlı
    public function onPlanPeriodChanged(): void
    {
        unset($this->hasActivePlanPeriod);
    }

    public function setTab(string $tab): void
    {
        if ($tab === 'plan' && !$this->hasActivePlanPeriod) {
            $this->planTab = 'periods';
        }

        $this->tab = $tab;
    }

    public function setPlanTab(string $tab): void
    {
        if (in_array($tab, ['my', 'hr'], true) && !$this->hasActivePlanPeriod) {
            session()->flash('error', 'Aktif izin planı dönemi bulunmuyor.');
            return;
        }

        $this->planTab = $tab;
    }

    public function setRulesTab(string $tab): void
    {

        if (!in_array($tab, ['rules', 'balances'], true)) {
        $tab = 'rules';
        }
        $this->rulesTab = $tab;
    }

    public function render()
    {
        return view('livewire.leave-hub');
    }
}
