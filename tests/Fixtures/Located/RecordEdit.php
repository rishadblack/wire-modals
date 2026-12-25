<?php

namespace Rishadblack\WireModals\Tests\Fixtures\Located;

use Livewire\Component;
use Rishadblack\WireModals\Attributes\ModalAction;
use Rishadblack\WireModals\Traits\WithModals;

/** Counts what runs before a refusal, and guards one action with a Gate ability. */
class RecordEdit extends Component
{
    use WithModals;

    public static int $mounts = 0;

    public static bool $allow = true;

    public string $secret = '';

    protected string $service = '';

    public function boot(): void
    {
        $this->service = 'booted';
    }

    public function mount(): void
    {
        self::$mounts++;
        $this->secret = 'loaded in mount';
    }

    public function openRecordModal(): void
    {
        $this->modalOpen('RecordModal');
    }

    #[ModalAction(ability: 'records.delete')]
    public function recordDelete(): void
    {
        $this->modalOpen('DeleteModal');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function authorizeModalAction(string $action, array $payload): bool
    {
        return self::$allow && $this->service === 'booted';
    }

    public function render(): string
    {
        return '<div>{{ $secret }}</div>';
    }
}
