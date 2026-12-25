<div>
    @if ($withModal)
        <x-wire-modals::modal id="NoteModal" title="Note">
            <span class="note">{{ $note_id }}</span>
            <span class="runs">{{ $runs }}</span>
            <button type="button" id="options" wire:click="openOptionsModal">Options</button>
            <x-wire-modals::trigger component="desk.note" action="openOptionsModal" id="options-trigger">Options</x-wire-modals::trigger>
            <x-wire-modals::trigger component="desk.tag" action="openTagModal" id="tag-from-note" record-id="inner">Tag</x-wire-modals::trigger>
            <button type="button" id="save" wire:click="save">Save</button>
            <button type="button" id="finish" wire:click="finish">Finish</button>
            <button type="button" id="drop" wire:click="drop">Drop</button>
        </x-wire-modals::modal>
    @endif

    <x-wire-modals::modal id="OptionsModal" title="Options">
        <button type="button" id="third" wire:click="openThirdModal">Third</button>
        <button type="button" id="save-below" wire:click="save">Save the note</button>
        <button type="button" id="finish-all" wire:click="finish">Finish</button>
    </x-wire-modals::modal>

    <x-wire-modals::modal id="ThirdModal" title="Third">Last</x-wire-modals::modal>
</div>
