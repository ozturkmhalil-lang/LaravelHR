<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Url;

class LeaveHub extends Component
{
    #[Url(as: 'tab')]
    public $tab = 'employee';

    #[Url(as: 'rules')]
    public $rulesTab = 'types';

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
    }

    public function setRulesTab(string $tab): void
    {
        $this->rulesTab = $tab;
    }

    public function render()
    {
        return view('livewire.leave-hub');
    }
}
