<?php

namespace Rishadblack\WireModals\Traits;

use Livewire\Attributes\On;

/**
 * Historical event names kept for applications that migrated from a hand-rolled loader
 * (a WithDynamicComponent trait). Use it next to WithModals:
 *
 *     trait WithDynamicComponent { use WithModals, WithLegacyEvents; }
 *
 * The SweetAlert confirm round-trip answers with "onConfirmAlert" / "onCancelAlert" and
 * wraps the original payload in "inputAttributes". "isConfirmed" only reaches the action
 * while wire-modals.legacy.events is on, and it is never proof that somebody confirmed.
 * New code should not use this trait.
 */
trait WithLegacyEvents
{
    #[On('onConfirmAlert')]
    public function onConfirmAlert(mixed $data = null): void
    {
        $this->runModalAction($this->unwrapLegacyPayload($data));
    }

    #[On('onCancelAlert')]
    public function onCancelAlert(mixed $data = null): void
    {
        $this->skipRender();

        $payload = $this->unwrapLegacyPayload($data);

        if (is_string($payload['component'] ?? null) && $payload['component'] !== '') {
            $this->closeComponent($payload['component']);
        }
    }

    #[On('alreadyExistsComponent')]
    public function alreadyExistsComponent(mixed $data = null): void
    {
        $this->runModalAction($this->unwrapLegacyPayload($data));
    }

    /**
     * @return array<string|int, mixed>
     */
    protected function unwrapLegacyPayload(mixed $data): array
    {
        $payload = is_array($data) ? $data['inputAttributes'] ?? $data : [];

        return is_array($payload) ? $payload : [];
    }
}
