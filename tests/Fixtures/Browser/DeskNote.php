<?php

namespace Rishadblack\WireModals\Tests\Fixtures\Browser;

use Illuminate\Contracts\View\View;
use Livewire\Component;
use Rishadblack\WireModals\Attributes\ModalAction;
use Rishadblack\WireModals\Traits\WithModals;

/** A record with an owning modal and two sub-modals. */
class DeskNote extends Component
{
    use WithModals;

    public int|string|null $note_id = null;

    public int $runs = 0;

    public bool $withModal = true;

    /**
     * @param  array{id: int|string|null, data: array<string, string>}  $data
     */
    #[ModalAction(default: true)]
    public function openNoteModal(array $data): void
    {
        usleep((int) ($data['data']['delay'] ?? 0) * 1000);

        $this->note_id = $data['id'];
        $this->runs++;
        $this->withModal = true;

        $this->modalOpen('NoteModal');
    }

    /** Opens and closes in one response, so the close arrives while Bootstrap is still opening. */
    public function openAndCloseModal(): void
    {
        $this->modalOpen('NoteModal');
        $this->modalClose('NoteModal');
    }

    /** Opens and unmounts in one response. */
    public function openAndDisposeModal(): void
    {
        $this->modalOpen('NoteModal');
        $this->closeComponent();
    }

    public function openOptionsModal(): void
    {
        $this->modalOpen('OptionsModal', keepComponent: true);
    }

    public function openThirdModal(): void
    {
        $this->modalOpen('ThirdModal', keepComponent: true);
    }

    public function save(): void
    {
        $this->modalClose('NoteModal');
    }

    public function finish(): void
    {
        $this->closeComponent();
    }

    /** The view stops rendering the open modal. */
    public function drop(): void
    {
        $this->withModal = false;
    }

    public function render(): View
    {
        return view('fixtures::browser.note');
    }
}
