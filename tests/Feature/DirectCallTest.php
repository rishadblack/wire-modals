<?php

use Livewire\Component;
use Livewire\Livewire;
use Rishadblack\WireModals\Tests\Fixtures\NoteEdit;
use Rishadblack\WireModals\Traits\WithModals;

class HookSpy extends Component
{
    use WithModals;

    /** @var array<string, int|string|null> */
    public static array $seen = [];

    /**
     * @param  array<string, mixed>  $data
     */
    public function openRecordModal(array $data = []): void {}

    protected function authorizeModalAction(string $action, array $payload): bool
    {
        self::$seen[$action] = $payload['id'];

        return true;
    }

    public function render(): string
    {
        return '<div></div>';
    }
}

afterEach(function () {
    NoteEdit::$denyActions = [];
});

it('asks the hook when the browser calls an action directly', function () {
    NoteEdit::$denyActions = ['noteDelete'];

    Livewire::test(NoteEdit::class)
        ->call('noteDelete', ['id' => '7', 'isConfirmed' => true])
        ->assertSet('title', '')
        ->assertSet('calls', [])
        ->assertDispatched('wire-modals:rejected', action: 'noteDelete');
});

it('still runs an allowed action called from the component view', function () {
    Livewire::test(NoteEdit::class)
        ->call('openOptionsModal')
        ->assertDispatched('wire-modals:open', modal: 'OptionsModal')
        ->assertNotDispatched('wire-modals:rejected');
});

it('refuses a direct call whose payload the hook could not judge', function () {
    Livewire::test(NoteEdit::class)
        ->call('noteDelete', ['id' => ['nested' => 7], 'isConfirmed' => true])
        ->assertSet('calls', [])
        ->assertDispatched('wire-modals:rejected');
});

it('shows the hook an argument that is passed by name', function () {
    HookSpy::$seen = [];

    Livewire::test(HookSpy::class)->call('openRecordModal', data: ['id' => '7']);

    expect(HookSpy::$seen)->toBe(['openRecordModal' => '7']);
});

it('leaves methods that are not actions to livewire', function () {
    NoteEdit::$denyActions = ['save'];

    Livewire::test(NoteEdit::class)
        ->call('save')
        ->assertDispatched('wire-modals:close', modal: 'NoteModal');
});

it('sends no markup for a component whose action is refused on mount', function () {
    NoteEdit::$denyActions = ['openNoteModal'];

    Livewire::test(NoteEdit::class, ['wireModalsPayload' => ['component' => 'modals.note-edit', 'action' => 'openNoteModal', 'id' => '9']])
        ->assertDontSeeHtml('NoteModal"')
        ->assertDispatched('wire-modals:dispose');
});

it('refuses an argument of the wrong kind instead of failing', function (mixed $argument) {
    Livewire::test(NoteEdit::class)
        ->call('noteDelete', $argument)
        ->assertSet('calls', [])
        ->assertDispatched('wire-modals:rejected');
})->with(['text', 7, null]);

it('refuses a confirmation flag in a direct call unless legacy events are on', function (bool $legacy) {
    config()->set('wire-modals.legacy.events', $legacy);

    $calls = Livewire::test(NoteEdit::class)->call('noteDelete', ['id' => '7', 'isConfirmed' => true])->get('calls');

    expect($calls)->toHaveCount($legacy ? 1 : 0);
})->with([true, false]);
