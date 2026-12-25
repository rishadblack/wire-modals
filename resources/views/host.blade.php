<div data-wire-modals-host data-wire-modals-data-exclusions="{{ $dataExclusions }}">
    @foreach ($entries as $entry)
        <div wire:key="{{ $entry['wireKey'] }}" data-wire-modals-entry="{{ $entry['key'] }}" data-wire-modals-component="{{ $entry['component'] }}">
            <livewire:dynamic-component :is="$entry['component']" :key="$entry['wireKey']" :wireModalsPayload="$entry['payload']" />
        </div>
    @endforeach
</div>
