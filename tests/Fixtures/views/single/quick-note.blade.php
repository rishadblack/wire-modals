<?php

use Livewire\Component;
use Rishadblack\WireModals\Traits\WithModals;

new class extends Component
{
    use WithModals;

    public function openQuickModal(): void
    {
        $this->modalOpen('QuickModal');
    }
};
?>

<div>Quick note</div>
