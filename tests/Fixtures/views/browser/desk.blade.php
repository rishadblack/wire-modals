<div>
    <button type="button" id="bump" wire:click="bump">Bump</button> <output id="renders">{{ $renders }}</output>

    <button type="button" id="one" wire:modal="desk.note" wire:modal.id="1">One</button>
    <button type="button" id="two" wire:modal="desk.note" wire:modal.id="2">Two</button>
    <button type="button" id="second" wire:modal="desk.note" wire:modal.id="9" wire:modal.key="second">Second instance</button>
    <button type="button" id="dotted" wire:modal="desk.note" wire:modal.id="dot" wire:modal.key="a.b">a.b</button>
    <button type="button" id="colon" wire:modal="desk.note" wire:modal.id="colon" wire:modal.key="a:b">a:b</button>
    <button type="button" id="slow" wire:modal="desk.note" wire:modal.id="7" data-delay="400">Slow</button>
    <button type="button" id="tag" wire:modal="desk.tag@openTagModal" wire:modal.id="red">Tag</button>
    <button type="button" id="open-close" wire:modal="desk.note@openAndCloseModal">Open and close</button>
    <button type="button" id="open-dispose" wire:modal="desk.note@openAndDisposeModal">Open and dispose</button>
    <button type="button" id="php" wire:click="openFromPhp(5)">From PHP</button>
    <x-wire-modals::trigger component="desk.note" record-id="4" tag="div" id="div-trigger">Div</x-wire-modals::trigger>
    <span x-data x-on:click.stop><button type="button" id="stopped" wire:modal="desk.note" wire:modal.id="3">In a cell</button></span>

    @if ($extra)
        <button type="button" id="added" wire:modal="desk.note" wire:modal.id="6">Added later</button>
    @endif
</div>
