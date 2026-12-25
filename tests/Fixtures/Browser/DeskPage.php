<?php

namespace Rishadblack\WireModals\Tests\Fixtures\Browser;

use Illuminate\Contracts\View\View;
use Livewire\Component;

/** A list page: every trigger the browser tests click. */
class DeskPage extends Component
{
    public int $renders = 0;

    public bool $extra = false;

    public function bump(): void
    {
        $this->renders++;
        $this->extra = ! $this->extra;
    }

    /** Open a component from PHP, without a trigger. */
    public function openFromPhp(int $id): void
    {
        $this->dispatch('wire-modals:load', payload: ['component' => 'desk.note', 'action' => 'openNoteModal', 'id' => $id])->to('wire-modals.host');
    }

    public function render(): View
    {
        return view('fixtures::browser.desk');
    }
}
