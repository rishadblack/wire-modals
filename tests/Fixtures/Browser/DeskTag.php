<?php

namespace Rishadblack\WireModals\Tests\Fixtures\Browser;

use Livewire\Component;
use Rishadblack\WireModals\Traits\WithModals;

/** A second component, opened on its own or on top of a note. */
class DeskTag extends Component
{
    use WithModals;

    public ?string $tag = null;

    /**
     * @param  array{id: int|string|null, data: array<string, string>}  $data
     */
    public function openTagModal(array $data): void
    {
        usleep((int) ($data['data']['delay'] ?? 0) * 1000);

        $this->tag = (string) $data['id'];

        $this->modalOpen('TagModal');
    }

    public function render(): string
    {
        return <<<'BLADE'
        <div>
            <x-wire-modals::modal id="TagModal" title="Tag">
                <span class="tag">{{ $tag }}</span>
            </x-wire-modals::modal>
        </div>
        BLADE;
    }
}
