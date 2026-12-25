# Wire Modals

On-demand Livewire components with Bootstrap 5 modals.

A button mounts a Livewire component the first time it is clicked, calls an action on it, keeps it alive while its modal is open, and unmounts it when the modal closes. The component owns its own modal markup, so one component can drive several modals (edit, options, delete confirmation) and a list page never renders a modal it does not need.

```blade
<button class="btn btn-primary" wire:modal="modals.note-edit" wire:modal.id="{{ $note->id }}">Edit</button>
```

```php
class NoteEdit extends Component
{
    use WithModals;

    #[ModalAction(default: true)]
    public function openNoteModal(array $data = []): void
    {
        $this->note = Note::findOrFail($data['id']);

        $this->modalOpen('NoteModal');
    }
}
```

## Contents

- [Requirements](#requirements)
- [Installation](#installation)
- [Your first modal](#your-first-modal)
- [How it works](#how-it-works)
- [Triggers](#triggers)
- [Actions and payload](#actions-and-payload)
- [Re-entry and several modals per component](#re-entry-and-several-modals-per-component)
- [Sub-modals and keeping the component alive](#sub-modals-and-keeping-the-component-alive)
- [Nested modals: one, then two, then three](#nested-modals-one-then-two-then-three)
- [Modals across components](#modals-across-components)
- [Delete with confirmation](#delete-with-confirmation)
- [Authorisation](#authorisation)
- [Accessibility](#accessibility)
- [Configuration reference](#configuration-reference)
- [Browser events](#browser-events)
- [Security notes](#security-notes)
- [Legacy mode](#legacy-mode)
- [Upgrading from 1.x](#upgrading-from-1x)
- [Testing](#testing)
- [Customising the markup](#customising-the-markup)
- [Troubleshooting](#troubleshooting)
- [License](#license)

## Requirements

| Dependency | Version |
|---|---|
| PHP | 8.4 or newer |
| Laravel | 13 |
| Livewire | 4.4 or newer (Alpine is bundled with Livewire) |
| Bootstrap | 5.3, loaded as `window.bootstrap` |

Version 1.x supports PHP 8.3, Laravel 11 and 12, and Livewire 3.

## Installation

**1. Install the package.**

```bash
composer require rishadblack/wire-modals
```

**2. Load the browser script.** With Vite, in `resources/js/app.js`:

```js
import * as bootstrap from 'bootstrap';
import '../../vendor/rishadblack/wire-modals/resources/js/wire-modals.js';

window.bootstrap = bootstrap;
```

The script also works when it arrives after Livewire has started. It uses no other library.

**3. Place the host once in your layout**, anywhere inside `<body>`:

```blade
<livewire:wire-modals.host />
```

**4. Optionally** import the small stylesheet and publish the config. The stylesheet (`resources/css/wire-modals.css`) only adds a `.wire-modals-body-tall` helper for tall scrolling bodies and a progress cursor on triggers while they load; the modal component itself ships no CSS.

```css
/* resources/css/app.css */
@import '../../vendor/rishadblack/wire-modals/resources/css/wire-modals.css';
```

```bash
php artisan vendor:publish --tag=wire-modals-config
```

Rebuild your assets afterwards (`npm run build`).

## Your first modal

Create a Livewire component and add the trait. Actions are public methods named `open*Modal` or marked with the `#[ModalAction]` attribute. They receive one array with the trigger's `id` and `data`.

```php
<?php

namespace App\Livewire\Modals;

use App\Models\Note;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Rishadblack\WireModals\Attributes\ModalAction;
use Rishadblack\WireModals\Traits\WithModals;

class NoteEdit extends Component
{
    use WithModals;

    #[Locked]
    public ?int $note_id = null;

    public string $title = '';

    /**
     * @param  array{id: int|string|null, data: array<string, string>}  $data
     */
    #[ModalAction(default: true)]
    public function openNoteModal(array $data = []): void
    {
        $this->reset('note_id', 'title');

        if (! empty($data['id'])) {
            $note = Note::findOrFail($data['id']);

            $this->note_id = $note->id;
            $this->title = $note->title;
        }

        $this->modalOpen('NoteModal');
    }

    public function save(): void
    {
        $this->validate(['title' => ['required', 'string', 'max:120']]);

        Note::updateOrCreate(['id' => $this->note_id], ['title' => $this->title]);

        $this->dispatch('notes-changed');

        $this->modalClose('NoteModal');
    }

    public function render()
    {
        return view('livewire.modals.note-edit');
    }
}
```

The view declares the modal. Its `id` must equal the name passed to `modalOpen()`:

```blade
<div>
    <x-wire-modals::modal id="NoteModal" :title="$note_id ? 'Edit note' : 'New note'" size="lg">
        <x-slot:button>
            <button type="button" class="btn btn-sm btn-primary" wire:click="save">Save</button>
        </x-slot:button>

        <label class="form-label" for="note-title">Title</label>
        <input id="note-title" type="text" class="form-control @error('title') is-invalid @enderror" wire:model="title">
        @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </x-wire-modals::modal>
</div>
```

Then trigger it from any page:

```blade
<button type="button" class="btn btn-primary" wire:modal="modals.note-edit">New note</button>

<button type="button" class="btn btn-sm btn-outline-secondary" wire:modal="modals.note-edit" wire:modal.id="{{ $note->id }}">Edit</button>
```

`modals.note-edit` is the Livewire name of `App\Livewire\Modals\NoteEdit`.

## How it works

1. A click on a `wire:modal` element builds a payload from the element's attributes (nothing is evaluated) and calls `load()` on the host component.
2. The host checks the payload, the component name, the limits and the authorisation, then mounts the component with the payload. The component's action runs in the same request.
3. The action fills properties and calls `modalOpen('NoteModal')`, which shows the Bootstrap modal in the browser.
4. A trigger for a component that is already mounted calls that component directly, in one request.
5. When the modal closes, the host unmounts the component. Clicking the trigger again mounts a fresh instance.

Everything the browser sends is validated on the server, by the host and by the component, and only allow-listed methods can be called. See [Security notes](#security-notes).

## Triggers

A trigger is any element with a `wire:modal` attribute, inside or outside a Livewire component, also when it is added to the page later:

| Attribute | Required | Meaning |
|---|---|---|
| `wire:modal="modals.note-edit"` | yes | Component name, spelled the way Livewire names it. `modals.note-edit@noteDelete` names the action too |
| `wire:modal.action="openNoteModal"` | no | Action method. Defaults to the `@action` part, then to the method marked `#[ModalAction(default: true)]` |
| `wire:modal.id="7"` | no | Record key, delivered as `$data['id']` |
| `wire:modal.key="notes-7"` | no | Instance key. Triggers with different keys mount separate instances |
| `data-folder-id="3"` | no | Any `data-*` attribute becomes `$data['data']['folder_id']`. Prefixes in `data_exclusions` (default `data-bs-*`, `data-wire-modals-*`) are skipped |

All values arrive as strings. Keys are lower-cased kebab → snake (`data-order-type-id` → `order_type_id`); keys that are not plain identifiers are dropped.

### Blade component

```blade
<x-wire-modals::trigger component="modals.note-edit" action="openNoteModal" :record-id="$note->id" :data="['folder_id' => 3]" class="btn btn-sm btn-outline-secondary">
    Edit
</x-wire-modals::trigger>
```

Renders a `<button type="button">` by default; `tag` also accepts `a`, `div` and `span`, which then work with Enter and Space too. Values are validated at render time and escaped by Blade.

### Server-side builder

For table action columns or any PHP context:

```php
use Rishadblack\WireModals\Support\Trigger;

Trigger::make('modals.note-edit', 'openNoteModal')->id($note->id)->with('folder_id', 3)->attributes();
// ['wire:modal' => 'modals.note-edit', 'wire:modal.action' => 'openNoteModal', 'wire:modal.id' => '7', 'data-folder-id' => '3']

NoteEdit::modalTrigger('noteDelete')->id($note->id)->toHtml();
// wire:modal="modals.note-edit" wire:modal.action="noteDelete" wire:modal.id="7"
```

### Loading state

While the request is pending the element gets `data-wire-modals-loading="true"`, `aria-busy="true"` and `aria-disabled="true"`, and a second click is ignored. It is not `disabled`, because that would take the keyboard focus away. A trigger that you mark `aria-disabled="true"` yourself does nothing.

### Opening from PHP

Another component can open one:

```php
$this->dispatch('wire-modals:load', payload: ['component' => 'modals.note-edit', 'id' => $id])->to('wire-modals.host');
```

## Actions and payload

An action is a public method on the component that is **either** named to match `action_patterns` (default `open*Modal`) **or** marked `#[ModalAction]`. Methods declared by Livewire or by this package are never callable, whatever the config says. Livewire's hooks (`mount`, `render`, `updatedTitle`...) are refused too.

Every action receives one array:

```php
[
    'id'        => '7',                      // wire:modal.id, or null
    'data'      => ['folder_id' => '3'],     // data-* attributes
    'action'    => 'openNoteModal',
    'component' => 'modals.note-edit',
    'modal'     => null,
    'key'       => 'modals.note-edit',
]
```

`id` and `data` are request input. Load records yourself, cast values, and authorise (see below). The package bounds the input: ids up to 191 characters, `data` up to `max_payload_bytes`, three levels deep, 50 values, scalars only.

Mark one method with `#[ModalAction(default: true)]` and triggers can omit the action entirely.

## Re-entry and several modals per component

While a component is mounted, another click on a trigger for the same component (same key) does not mount it again: the browser calls the action on the existing instance. That is how a list page opens the same edit modal for different rows, and how a button inside a modal can open another modal of the same component.

The key names one instance everywhere: with `wire:modal.key` you can keep two instances of the same component open, and opening, closing or unmounting one leaves the other alone. Keys may contain letters, digits, `_`, `-`, `.` and `:`.

Declare as many `<x-wire-modals::modal>` elements as you need in one view and open each by id.

## Sub-modals and keeping the component alive

Closing a modal opened with `modalOpen('X')` unmounts the component. For a secondary modal that must not end the component (options, pickers, previews) pass `keepComponent`:

```php
public function openOptionsModal(): void
{
    $this->modalOpen('OptionsModal', keepComponent: true);
}
```

When the owning modal closes, sub-modals that are still open close with it.

`modalClose('X')` hides a modal. `closeComponent()` unmounts this instance explicitly; any of its modals still open are hidden first. `closeComponent('modals.tag-picker')` unmounts every instance of another component.

## Nested modals: one, then two, then three

Modals stack. The package raises each newly shown modal and its backdrop above the ones already open and keeps the page locked while any modal is visible, so a chain of steps in one component is just three modals and a few method calls:

```php
#[ModalAction(default: true)]
public function openStepOneModal(array $data = []): void
{
    $this->modalOpen('StepOneModal');                        // owns the component
}

public function openStepTwoModal(): void
{
    $this->validate(['name' => ['required']]);

    $this->modalOpen('StepTwoModal', keepComponent: true);   // stacks on top of step one
}

public function openStepThreeModal(): void
{
    $this->modalOpen('StepThreeModal', keepComponent: true); // stacks on top of step two
}

public function backToStepTwo(): void
{
    $this->modalClose('StepThreeModal');                     // reveals step two again
}

public function finish(): void
{
    $this->dispatch('wizard-finished', name: $this->name);

    $this->closeComponent();                                 // hides all three, then unmounts
}
```

Inside the modals, "Next" can be a plain `wire:click="openStepTwoModal"` or a trigger for the same component (`<x-wire-modals::trigger component="modals.wizard" action="openStepThreeModal">`): the host re-enters the mounted instance either way.

## Modals across components

A modal can open a modal of **another** component. The second component is mounted on top of the first, does its work, reports back with an ordinary Livewire event and unmounts itself; the first component and its modal stay where they were.

```blade
{{-- inside NoteEdit's modal --}}
<x-wire-modals::trigger component="modals.tag-picker" :data="['for' => 'note']" class="btn btn-sm btn-outline-primary">Pick a tag…</x-wire-modals::trigger>
```

```php
// TagPicker
public function pick(string $tag): void
{
    $this->dispatch('tag-picked', tag: $tag)->to('modals.note-edit');

    $this->closeComponent();
}

// NoteEdit
#[On('tag-picked')]
public function addTag(string $tag): void { /* ... */ }
```

## Delete with confirmation

Use a second modal in the same component. The delete action is not named `open*Modal`, so it carries the attribute:

```php
#[ModalAction]
public function noteDelete(array $data = []): void
{
    $this->note_id = Note::findOrFail($data['id'])->id;

    $this->modalOpen('DeleteModal');
}

public function confirmDelete(): void
{
    Note::whereKey($this->note_id)->delete();

    $this->dispatch('notes-changed');

    $this->closeComponent();
}
```

```blade
<button class="btn btn-sm btn-outline-danger" wire:modal="modals.note-edit@noteDelete" wire:modal.id="{{ $note->id }}">Delete</button>
```

## Authorisation

Override the hook to plug in your permission system. Returning `false` refuses the call, logs it and dispatches `wire-modals:rejected`.

```php
protected function authorizeModalAction(string $action, array $payload): bool
{
    return match ($action) {
        'noteDelete' => auth()->user()->can('notes.delete'),
        default => auth()->user()->can('notes.update'),
    };
}
```

The host asks the hook **before** the component is mounted: a refused request never runs `mount()`, and the browser receives neither markup nor a snapshot. It asks on a temporary instance that only ran `boot()`, so decide from the user and `$payload`, not from properties that `mount()` sets. The hook is asked again on the real instance, when the action runs, and also when the browser calls an action directly, for example through `wire:click`.

For a permission that depends on the action only, name a Gate ability on the method. It is checked at the same moments, before the hook:

```php
#[ModalAction(ability: 'notes.delete')]
public function noteDelete(array $data = []): void { /* ... */ }

// The ability receives the payload, so it can look at the record.
Gate::define('notes.delete', fn (User $user, array $payload) => $user->notes()->whereKey($payload['id'])->exists());
```

As everywhere in Laravel, guests are refused unless the ability accepts a nullable user, and an ability that is not defined is refused.

## Accessibility

- The modal is a `role="dialog"` with `aria-modal`, named by its `title`. Without a title, pass `aria-label`.
- The focus moves into the modal, stays in the topmost one, and returns to the trigger when the modal closes, if the trigger is still on the page.
- The close button's label is translated (English and Bangla are included): `php artisan vendor:publish --tag=wire-modals-lang`.

## Configuration reference

```php
// config/wire-modals.php
return [
    'host_component' => 'wire-modals.host',   // Livewire name of the host
    'action_patterns' => ['open*Modal'],       // callable method names (plus #[ModalAction])
    'allowed_components' => ['*'],             // mountable component names
    'allow_class_names' => false,              // allow fully qualified class names as component
    'max_mounted' => 15,                       // components one host keeps alive
    'max_payload_bytes' => 8192,               // JSON size cap for "data"
    'data_exclusions' => ['bs-', 'wire-modals-'], // data-* prefixes triggers ignore
    'modal' => [
        'backdrop' => 'static',                // true, false or 'static'
        'keyboard' => false,
        'size' => null,                        // null, 'sm', 'lg', 'xl'
        'centered' => false,
        'scrollable' => false,
    ],
    'log_rejections' => true,
    'legacy' => ['events' => false],
];
```

`<x-wire-modals::modal>` props: `id` (required), `title`, `size`, `centered`, `scrollable`, `fullscreen` (`true` or a breakpoint such as `md`), `backdrop`, `keyboard`, `close-button`, `header-class` and `body-class` (extra classes for `.modal-header` and `.modal-body`). Slots: default (body), `button` (header actions), `footer`.

## Browser events

All events are plain `window` events; listen with `x-on:wire-modals:opened.window` or `window.addEventListener`.

| Event | Detail | When |
|---|---|---|
| `wire-modals:opened` | `{ modal, owner, key }` | A modal was shown. `owner` and `key` name the component that will be unmounted on close, or are `null` |
| `wire-modals:hidden` | `{ modal, owner, key }` | A lifetime-owning modal closed (the host reacts to it) |
| `wire-modals:rejected` | `{ source, action, reason }` | The host or a component refused a payload. `reason` is a fixed text unless `app.debug` is on |
| `wire-modals:open`, `wire-modals:close`, `wire-modals:dispose` | | Dispatched by the trait; handled by the package |

## Security notes

- The host's component list is a locked Livewire property: the browser cannot add entries. It holds only component names and keys, no ids or data.
- Only registered Livewire components that use `WithModals` and match `allowed_components` can be mounted. Class names are refused unless `allow_class_names` is on, and other spellings of a name (`modals.noteEdit`) always are.
- A payload only runs on the component it names.
- Only public application methods matching `action_patterns` or marked `#[ModalAction]` can be called. Nothing declared by Livewire or by the package is reachable.
- Trigger values are read as attributes and parsed as JSON; the package never evaluates markup and works under a Content Security Policy that forbids `eval` and inline scripts and styles, with Livewire's `csp_safe` option.
- Payload keys and sizes are validated in the browser and again on the server, so `data-__proto__` or oversized data never reach an action.
- Rejections log the component name, the action and the reason, never the payload data. The browser is not told the reason in production, so it cannot find out which components exist.
- `isConfirmed` in a payload is dropped unless legacy mode is on. Anybody can send it, so it never proves that a user confirmed something: authorise the action instead.
- What the package cannot do: authorise your records. Do that in the action or in `authorizeModalAction()`.

## Legacy mode

For applications that migrated from a hand-rolled loader with the historical names (`wire:load:component`, `loadComponent`, `closeComponent`, `modalOpen`, `modalClose`, `onConfirmAlert`, `onCancelAlert`, `set-tab`):

- Import `wire-modals-legacy.js` after `wire-modals.js`. Then `wire:load:component="{action:'...', component:'...', id:'...', data:{...}}"` works (the object literal is converted to JSON and parsed, not evaluated), modals also react to the `modalOpen` / `modalClose` browser events, and `set-tab { modalId }` is emitted after a modal opens.

  ```js
  import '../../vendor/rishadblack/wire-modals/resources/js/wire-modals.js';
  import '../../vendor/rishadblack/wire-modals/resources/js/wire-modals-legacy.js';
  ```
- `legacy.events = true` in the config: the host also answers the `loadComponent` / `closeComponent` Livewire events, and `isConfirmed` reaches the action.
- `Rishadblack\WireModals\Traits\WithLegacyEvents` next to `WithModals` answers `onConfirmAlert`, `onCancelAlert` and `alreadyExistsComponent` with the historical `inputAttributes` wrapping.

New code should not use any of this.

## Upgrading from 1.x

2.0 needs PHP 8.4, Laravel 13 and Livewire 4.4. Most applications only have to rebuild their assets: triggers, `<livewire:wire-modals.host />`, the trait's methods, the import paths of the script and the stylesheet, and `wire-modals:opened` stay the same. Check the points that apply to you:

**1. Published views.** The attributes of the host and modal views changed. Keep a copy of your versions, publish the views again (this overwrites them) and repeat your changes.

```bash
php artisan vendor:publish --tag=wire-modals-views --force
```

**2. Authorisation runs before `mount()`.** A hook that reads a property set in `mount()` now sees its default value.

```php
// 1.x
protected function authorizeModalAction(string $action, array $payload): bool
{
    return $this->project->isOwnedBy(auth()->user());
}

// 2.0
protected function authorizeModalAction(string $action, array $payload): bool
{
    return Project::find($payload['id'])?->isOwnedBy(auth()->user()) ?? false;
}
```

**3. `#[ModalAction(ability: '...')]` is enforced** through `Gate`. In 1.x it did nothing. Define the ability (it receives the payload), or remove the argument.

**4. Confirmations.** `$data['isConfirmed']` is no longer set. Open a second modal and delete from its button (see [Delete with confirmation](#delete-with-confirmation)), or turn `legacy.events` on for now.

```php
// 1.x
if (empty($data['isConfirmed'])) { /* ask */ return; }

// 2.0
$this->modalOpen('DeleteModal');   // its button calls confirmDelete()
```

**5. Legacy mode.** The browser half is a script of its own, and `legacy.directive` is gone from the config.

```js
// 1.x: 'legacy' => ['events' => true, 'directive' => true] and one import
import '../../vendor/rishadblack/wire-modals/resources/js/wire-modals.js';

// 2.0: 'legacy' => ['events' => true] and two imports
import '../../vendor/rishadblack/wire-modals/resources/js/wire-modals.js';
import '../../vendor/rishadblack/wire-modals/resources/js/wire-modals-legacy.js';
```

**6. Component names** must be spelled the way Livewire names the class. The log names the right one.

```blade
{{-- 1.x also accepted --}} <button wire:modal="modals.noteEdit">Edit</button>
{{-- 2.0 --}}               <button wire:modal="modals.note-edit">Edit</button>
```

The same goes for `Livewire::test()` payloads: `component` must be the name of the component under test.

**7. Styles and tests for loading triggers.** Replace `:disabled` with `[aria-disabled="true"]` or `[data-wire-modals-loading]`.

**8. Internals.** These were not documented, but you may have used them:

| 1.x | 2.0 |
|---|---|
| `->dispatch('wire-modals:already-mounted', payload: [...])` on a component | `->call('callModalAction', [...])` |
| `$host->call('unmount', 'modals.note-edit')` drops every instance | `$host->call('unmount', $key)` drops one; the key is the component name unless the trigger sets one |
| `Livewire::test('wire-modals.host')->dispatch('wire-modals:load', ...)` | `->call('load', [...])`; dispatching from a component to the host still works |
| `Livewire.dispatch('wire-modals:unmount', ...)` | `$this->closeComponent('modals.note-edit')` |
| `$host->get('components')[$key]['id']`, `['data']`, ... | only `component` and `mount` |
| `class MyHost extends Host` | `Host` is final; `host_component` still renames it |
| `Payload::slug()` | removed |

**9. Reading `reason` from `wire-modals:rejected`.** It is a fixed text unless `app.debug` is on. The full reason is in the log.

## Testing

```bash
composer test
composer test:browser   # after: npm install && npx playwright install chromium
composer lint
composer analyse
```

In your application, test components with Livewire's test helpers:

```php
Livewire::test('wire-modals.host')
    ->call('load', ['component' => 'modals.note-edit', 'id' => $note->id])
    ->assertSee('Edit note');

Livewire::test('modals.note-edit', ['wireModalsPayload' => ['component' => 'modals.note-edit', 'id' => $note->id]])
    ->assertDispatched('wire-modals:open', modal: 'NoteModal', owner: 'modals.note-edit')
    ->call('save')
    ->assertDispatched('wire-modals:close', modal: 'NoteModal');
```

A click on a trigger for a mounted component is `->call('callModalAction', ['component' => 'modals.note-edit', 'id' => $other->id])`.

Rejections dispatch `wire-modals:rejected` with `source`, `action` and `reason`.

## Customising the markup

```bash
php artisan vendor:publish --tag=wire-modals-views
```

Keep the `x-data`, `x-on:wire-modals:*` and `wire:ignore.self` attributes on the modal root and the `data-wire-modals-*` attributes on the host root; the browser layer depends on them.

## Troubleshooting

- **Nothing happens on click.** Check the browser console: "No host found" means `<livewire:wire-modals.host />` is missing from the layout; "Bootstrap 5 was not found" means Bootstrap is not on `window.bootstrap`; nothing is mounted then.
- **`wire-modals:rejected` fires.** Read the log: the component is not registered, is spelled differently, does not use the trait, is outside `allowed_components`, or the action is not callable. Give the method the `#[ModalAction]` attribute or a matching name.
- **The modal does not show.** The `id` of `<x-wire-modals::modal>` must equal the name passed to `modalOpen()`.
- **The component disappears when a secondary modal closes.** Open it with `modalOpen('X', keepComponent: true)`.
- **Two rows need two instances at once.** Give their triggers different `wire:modal.key` values.

## License

MIT.
