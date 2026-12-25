<?php

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Rishadblack\WireModals\Http\Livewire\Host;
use Rishadblack\WireModals\Tests\Fixtures\Located\RecordEdit;

beforeEach(function () {
    Livewire::component('records.edit', RecordEdit::class);

    RecordEdit::$mounts = 0;
    RecordEdit::$allow = true;
});

it('asks the hook before the component is mounted', function () {
    RecordEdit::$allow = false;

    $host = Livewire::test(Host::class)
        ->call('load', ['component' => 'records.edit', 'action' => 'openRecordModal'])
        ->assertDispatched('wire-modals:rejected')
        ->assertDontSeeHtml('loaded in mount');

    expect(RecordEdit::$mounts)->toBe(0)
        ->and($host->get('components'))->toBe([])
        ->and($host->snapshot['memo']['children'])->toBe([]);
});

it('runs boot() before it asks the hook', function () {
    Livewire::test(Host::class)
        ->call('load', ['component' => 'records.edit', 'action' => 'openRecordModal'])
        ->assertNotDispatched('wire-modals:rejected')
        ->assertSee('loaded in mount');

    expect(RecordEdit::$mounts)->toBe(1);
});

it('enforces the ability of an action with the record id', function () {
    Gate::define('records.delete', fn (User $user, array $payload): bool => $payload['id'] === '7');

    $this->actingAs(new User);

    $load = fn (string $id) => Livewire::test(Host::class)->call('load', ['component' => 'records.edit', 'action' => 'recordDelete', 'id' => $id]);

    $load('8')->assertDispatched('wire-modals:rejected', fn (string $name, array $params) => str_contains($params['reason'], 'records.delete'));
    $load('7')->assertNotDispatched('wire-modals:rejected');

    expect(RecordEdit::$mounts)->toBe(1);
});

it('refuses an action with an ability to guests and when the ability does not exist', function () {
    $payload = ['component' => 'records.edit', 'action' => 'recordDelete', 'id' => '7'];

    Livewire::test(Host::class)->call('load', $payload)->assertDispatched('wire-modals:rejected');

    $this->actingAs(new User);

    Livewire::test(Host::class)->call('load', $payload)->assertDispatched('wire-modals:rejected');
});

it('enforces the ability on re-entry and on direct calls', function () {
    $component = Livewire::test('records.edit');

    $component->call('callModalAction', ['component' => 'records.edit', 'action' => 'recordDelete', 'id' => '7'])
        ->assertDispatched('wire-modals:rejected')
        ->assertNotDispatched('wire-modals:open');

    $component->call('recordDelete')->assertDispatched('wire-modals:rejected')->assertNotDispatched('wire-modals:open');
});

it('never treats an id as the name of a class', function () {
    Gate::policy(User::class, get_class(new class
    {
        public function delete(): bool
        {
            return true;
        }
    }));

    $this->actingAs(new User);

    Livewire::test(Host::class)
        ->call('load', ['component' => 'records.edit', 'action' => 'recordDelete', 'id' => User::class])
        ->assertDispatched('wire-modals:rejected');
});
