<?php

use Illuminate\Support\Facades\Log;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Rishadblack\WireModals\Http\Livewire\Host;

function notePayload(array $overrides = []): array
{
    return array_merge(['component' => 'notes.note-edit', 'action' => 'openNoteModal', 'id' => 7], $overrides);
}

it('mounts the component with the payload on first load', function () {
    $host = Livewire::test(Host::class)->call('load', notePayload(['data' => ['folder' => 'inbox']]));

    $host->assertSee('Note 7')
        ->assertSee('inbox')
        ->assertNotDispatched('wire-modals:rejected');

    expect($host->get('components'))->toHaveKey('notes.note-edit')
        ->and($host->get('components')['notes.note-edit']['component'])->toBe('notes.note-edit');
});

it('renders the host root with its runtime settings', function () {
    Livewire::test(Host::class)
        ->assertSeeHtml('data-wire-modals-host')
        ->assertSeeHtml('data-wire-modals-data-exclusions="bs-,wire-modals-"');
});

it('sends the browser to the mounted instance on a second load', function () {
    $host = Livewire::test(Host::class)
        ->call('load', notePayload())
        ->call('load', notePayload(['id' => 8]))
        ->assertDispatched('wire-modals:reenter', fn (string $name, array $params) => $params['payload']['id'] === 8 && $params['payload']['key'] === 'notes.note-edit');

    expect($host->get('components'))->toHaveCount(1);
});

it('mounts a second instance when the key differs', function () {
    $host = Livewire::test(Host::class)
        ->call('load', notePayload())
        ->call('load', notePayload(['key' => 'second', 'id' => 9]));

    expect($host->get('components'))->toHaveKeys(['notes.note-edit', 'second']);

    // Livewire only re-sends the HTML of children mounted in this request.
    $host->assertSee('Note 9')->assertSeeHtml('data-wire-modals-entry="notes.note-edit"')->assertSeeHtml('data-wire-modals-entry="second"');
});

it('unmounts one entry by its key', function () {
    $host = Livewire::test(Host::class)
        ->call('load', notePayload())
        ->call('load', notePayload(['key' => 'second']))
        ->call('load', ['component' => 'tags.tag-edit', 'action' => 'openTagModal', 'id' => 1])
        ->call('unmount', 'notes.note-edit');

    expect($host->get('components'))->toHaveCount(2)->toHaveKeys(['second', 'tags.tag-edit']);

    $host->assertDontSee('Note 7');
});

it('ignores unmount for a component that is not mounted', function () {
    $host = Livewire::test(Host::class)->call('load', notePayload())->call('unmount', 'tags.tag-edit');

    expect($host->get('components'))->toHaveCount(1);
});

it('cannot have its component list changed from the browser', function () {
    Livewire::test(Host::class)->set('components', [['component' => 'plain', 'action' => 'mount']]);
})->throws(CannotUpdateLockedPropertyException::class);

it('refuses to mount more than max_mounted components', function () {
    config()->set('wire-modals.max_mounted', 1);
    Log::spy();

    $host = Livewire::test(Host::class)
        ->call('load', notePayload())
        ->call('load', ['component' => 'tags.tag-edit', 'action' => 'openTagModal']);

    $host->assertDispatched('wire-modals:rejected');

    expect($host->get('components'))->toHaveCount(1);

    Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context) => str_contains($message, 'max_mounted') && $context['component'] === 'tags.tag-edit')->once();
});

it('rejects payloads naming an unknown, plain or disallowed component', function (array $payload, string $reason) {
    config()->set('wire-modals.allowed_components', ['notes.*', 'tags.*', 'plain']);

    $host = Livewire::test(Host::class)->call('load', $payload);

    $host->assertDispatched('wire-modals:rejected', fn (string $name, array $params) => str_contains($params['reason'], $reason));

    expect($host->get('components'))->toBe([]);
})->with([
    'unknown' => [['component' => 'notes.missing', 'action' => 'openXModal'], 'not a registered'],
    'without trait' => [['component' => 'plain', 'action' => 'mount'], 'WithModals'],
    'not allowed' => [['component' => 'other.thing', 'action' => 'openXModal'], 'allowed_components'],
    'class name' => [['component' => 'Rishadblack\\WireModals\\Tests\\Fixtures\\NoteEdit', 'action' => 'openNoteModal'], 'class name'],
    'invalid payload' => [['action' => 'openNoteModal'], 'no [component]'],
]);

it('refuses an action that is not callable before mounting anything', function (array $payload, string $reason) {
    $host = Livewire::test(Host::class)->call('load', $payload);

    $host->assertDispatched('wire-modals:rejected', fn (string $name, array $params) => str_contains($params['reason'], $reason))
        ->assertDontSee('Note')
        ->assertDontSee('tag-id');

    expect($host->get('components'))->toBe([]);
})->with([
    'lifecycle method' => [['component' => 'notes.note-edit', 'action' => 'render'], 'not callable'],
    'plain public method' => [['component' => 'notes.note-edit', 'action' => 'notAnAction'], 'not callable'],
    'no action and no default' => [['component' => 'tags.tag-edit'], 'default'],
]);

it('does not log rejections when logging is disabled', function () {
    config()->set('wire-modals.log_rejections', false);
    Log::spy();

    Livewire::test(Host::class)->call('load', ['component' => 'does.not-exist', 'action' => 'openXModal']);

    Log::shouldNotHaveReceived('warning');
});

it('never logs payload data', function () {
    Log::spy();

    Livewire::test(Host::class)->call('load', ['component' => 'does.not-exist', 'action' => 'openXModal', 'data' => ['secret' => 'value']]);

    Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context) => ! str_contains(json_encode($context), 'value'))->once();
});

it('strips control characters and caps the length of what it logs about a rejected payload', function () {
    Log::spy();

    Livewire::test(Host::class)->call('load', ['component' => "bad\nname".str_repeat('x', 300), 'action' => "open\r\nModal"]);

    Log::shouldHaveReceived('warning')->withArgs(function (string $message, array $context): bool {
        return $context['component'] === 'badname'.str_repeat('x', 113)
            && $context['action'] === 'openModal';
    })->once();
});

it('answers the legacy events only when legacy mode is on', function () {
    $listeners = fn () => (new ReflectionMethod(Host::class, 'getListeners'))->invoke(new Host);

    expect($listeners())->toBe([]);

    config()->set('wire-modals.legacy.events', true);

    expect($listeners())->toBe(['loadComponent' => 'loadComponent', 'closeComponent' => 'closeComponent']);
});

it('mounts and unmounts through the legacy events', function () {
    config()->set('wire-modals.legacy.events', true);

    $host = Livewire::test(Host::class)
        ->dispatch('loadComponent', action: 'openNoteModal', component: 'notes.note-edit', id: '7', data: ['folder' => 'legacy'])
        ->assertSee('Note 7')
        ->assertSee('legacy');

    expect($host->get('components'))->toHaveKey('notes.note-edit');

    $host->call('load', notePayload(['key' => 'second']))->dispatch('closeComponent', 'notes.note-edit');

    expect($host->get('components'))->toBe([]);
});

it('keeps a rejected data key from adding lines to the log', function () {
    Log::shouldReceive('warning')->once()->withArgs(
        fn (string $message): bool => ! str_contains($message, "\n") && strlen($message) <= 320,
    );

    Livewire::test('wire-modals.host')->call('load', [
        'component' => 'modals.note-edit',
        'data' => ["x\nproduction.ERROR: forged ".str_repeat('a', 5000) => 1],
    ]);
});

/** Run several calls in one request, as Livewire does with calls that were queued behind another request. */
function inOneRequest(Testable $host, array ...$calls): array
{
    [$snapshot, $effects] = app('livewire')->update($host->snapshot, [], array_map(
        fn (array $call): array => ['method' => array_shift($call), 'params' => $call],
        $calls,
    ));

    return [array_keys($snapshot['data']['components'][0]), $effects['html'] ?? null];
}

it('renders when any call of the request changed the list, in any order', function (array ...$calls) {
    $host = Livewire::test(Host::class)->call('load', notePayload());

    [$keys, $html] = inOneRequest($host, ...$calls);

    expect($keys)->toContain('tags.tag-edit')->and($html)->toContain('TagModal');
})->with([
    'new, then mounted' => [['load', ['component' => 'tags.tag-edit', 'action' => 'openTagModal']], ['load', notePayload(['id' => 8])]],
    'mounted, then new' => [['load', notePayload(['id' => 8])], ['load', ['component' => 'tags.tag-edit', 'action' => 'openTagModal']]],
    'new, then refused' => [['load', ['component' => 'tags.tag-edit', 'action' => 'openTagModal']], ['load', ['component' => 'missing']]],
    'new, then unknown unmount' => [['load', ['component' => 'tags.tag-edit', 'action' => 'openTagModal']], ['unmount', 'missing']],
]);

it('does not render when nothing changed', function () {
    $host = Livewire::test(Host::class)->call('load', notePayload());

    [, $html] = inOneRequest($host, ['load', notePayload(['id' => 8])], ['unmount', 'missing'], ['load', 'text']);

    expect($html)->toBeNull();
});

it('mounts a fresh component for a key that is unmounted and loaded in one request', function () {
    $host = Livewire::test(Host::class)->call('load', notePayload());

    [$keys, $html] = inOneRequest($host, ['unmount', 'notes.note-edit'], ['load', notePayload(['id' => 8])]);

    expect($keys)->toBe(['notes.note-edit'])->and($html)->toContain('Note 8');
});

it('keeps only names in the snapshot', function () {
    $host = Livewire::test(Host::class)->call('load', notePayload(['id' => 'record-key', 'data' => ['folder' => 'secret-folder']]));

    expect($host->html())->toContain('secret-folder')
        ->and(json_encode($host->snapshot))->not->toContain('record-key')->not->toContain('secret-folder');
});

it('does not mount an entry that the browser reports as missing', function () {
    $host = Livewire::test(Host::class)->call('load', notePayload());

    $snapshot = $host->snapshot;
    $snapshot['memo']['children'] = [];

    [$snapshot, $effects] = app('livewire')->update($snapshot, [], []);

    expect($effects['html'])->not->toContain('NoteModal')
        ->and($snapshot['data']['components'][0])->toBe([]);
});

it('refuses another spelling of a component name', function (string $name) {
    // Found by Livewire through its class namespace, like the components of an application.
    app('livewire.finder')->addLocation(classNamespace: 'Rishadblack\\WireModals\\Tests\\Fixtures\\Located');

    $host = Livewire::test(Host::class)->call('load', ['component' => $name, 'action' => 'openRecordModal'])
        ->assertDispatched('wire-modals:rejected', fn (string $event, array $params) => str_contains($params['reason'], 'spelling of [record-edit]'));

    expect($host->get('components'))->toBe([]);
})->with(['Record-edit', 'recordEdit', 'record--edit', 'record_edit']);

it('refuses a key that another component uses', function () {
    Livewire::test(Host::class)
        ->call('load', notePayload(['key' => 'shared']))
        ->call('load', ['component' => 'tags.tag-edit', 'action' => 'openTagModal', 'key' => 'shared'])
        ->assertDispatched('wire-modals:rejected');
});

it('keeps keys apart that differ only in a separator', function () {
    $html = Livewire::test(Host::class)
        ->call('load', notePayload(['key' => 'a.b', 'id' => 1]))
        ->call('load', notePayload(['key' => 'a:b', 'id' => 2]))
        ->html();

    preg_match_all('/wire:key="(wire-modals-a[^"]+)"/', $html, $matches);

    expect(array_unique($matches[1]))->toHaveCount(2);
});

it('refuses arguments that are not an array', function (mixed $payload) {
    $host = Livewire::test(Host::class)->call('load', $payload)->assertDispatched('wire-modals:rejected');

    expect($host->get('components'))->toBe([]);
})->with(['text', 7, true, null]);

it('ignores an unmount key that is not a string', function () {
    $host = Livewire::test(Host::class)->call('load', notePayload())->call('unmount', ['notes.note-edit']);

    expect($host->get('components'))->toHaveCount(1);
});

it('tells the browser why it refused only in debug mode', function () {
    config()->set('app.debug', false);

    Log::shouldReceive('warning')->twice()->withArgs(fn (string $message): bool => str_contains($message, 'plain') || str_contains($message, 'missing'));

    foreach (['plain', 'missing'] as $component) {
        Livewire::test(Host::class)->call('load', ['component' => $component, 'action' => 'openXModal'])
            ->assertDispatched('wire-modals:rejected', source: $component, action: 'openXModal', reason: 'The request was refused.');
    }
});

it('does not offer the legacy methods while legacy mode is off', function (string $method) {
    Livewire::test(Host::class)->call('load', notePayload())->call($method, component: 'notes.note-edit');
})->with(['loadComponent', 'closeComponent'])->throws(MethodNotFoundException::class);

it('mounts a single-file component by its own spelling only', function () {
    app('livewire.finder')->addLocation(viewPath: __DIR__.'/../Fixtures/views');

    Livewire::test(Host::class)->call('load', ['component' => 'single.quick-note', 'action' => 'openQuickModal'])
        ->assertNotDispatched('wire-modals:rejected')
        ->assertSee('Quick note');

    $host = Livewire::test(Host::class)->call('load', ['component' => 'single.Quick-Note', 'action' => 'openQuickModal'])
        ->assertDispatched('wire-modals:rejected');

    expect($host->get('components'))->toBe([]);
});
