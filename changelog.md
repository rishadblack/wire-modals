# Changelog

All notable changes to `rishadblack/wire-modals` are documented in this file.

## 2.0.0 - 2026-12-25

See [Upgrading from 1.x](readme.md#upgrading-from-1x).

### Changed

- **Requires PHP 8.4, Laravel 13 and Livewire 4.4.** 1.x keeps supporting older versions.
- A trigger for a mounted component calls it directly: one request instead of two.
- Instances are addressed by their key everywhere. Re-entering, closing or unmounting one of two instances of a component
  no longer touches the other.
- `authorizeModalAction()` is asked before the component's `mount()` runs. A refused component is not mounted, and
  neither its markup nor a snapshot is sent.
- `#[ModalAction(ability: '...')]` is enforced through `Gate`, with the payload as argument.
- Only the name Livewire itself uses for a component is accepted; other spellings used to mount a second instance.
- A component refuses a payload that names another component, and arguments that are not an array are refused instead of
  causing an error.
- `isConfirmed` is dropped from payloads unless legacy mode is on, and refused in a direct call to an action.
- `wire-modals:rejected` carries a fixed `reason` unless `app.debug` is on; the log keeps the full one.
- A loading trigger gets `aria-disabled` instead of `disabled`.
- The browser half of legacy mode moved to `resources/js/wire-modals-legacy.js`. `legacy.directive` is gone, and
  `loadComponent` / `closeComponent` cannot be called on the host while `legacy.events` is off.
- `Host` is final and its snapshot no longer contains ids and data.

### Added

- Triggers work outside Livewire components, when they are added later, and with Enter and Space on elements that are not
  buttons.
- The focus returns to the trigger when its modal closes.
- The script also works when it loads after Livewire has started. When Bootstrap is missing it says so once and mounts
  nothing.
- Translations for the close button (English and Bangla), with the publish tag `wire-modals-lang`.
- `key` in the detail of `wire-modals:opened` and `wire-modals:hidden`.
- Browser tests, including one under a strict Content-Security-Policy with Livewire's `csp_safe` build.

### Fixed

- A component was mounted but not shown when its request was combined with one for a mounted component; it appeared later
  by itself.
- Closing a modal while it was still opening left it open. Opening it again while it was closing was lost and unmounted
  the component.
- Backdrops and the page's scroll lock could stay behind when a modal was removed while open, when an owning modal closed
  below a sub-modal, when a component was unmounted right after opening, and after `wire:navigate`. Bootstrap's modal
  instances are now disposed with their elements.
- Methods such as `bootstrapWizard` can be marked `#[ModalAction]`; only names Livewire really calls are reserved.
- Keys such as `a.b` and `a:b` no longer collide.
- `aria-labelledby` no longer points to a title that does not exist.

### Removed

- Livewire 3 support, the `wire-modals:already-mounted` and `wire-modals:unmount` listeners, and `Payload::slug()`.

## 1.1.1 - 2026-12-25

### Security

- `authorizeModalAction()` was only asked when an action was started through a trigger. Actions are public methods, so
  a crafted Livewire request could call them directly on a mounted component and skip the hook. It is now asked for
  direct calls too. **Upgrade if you rely on this hook.** Checks inside the action itself were never affected.
- When the hook refuses the action a component is mounted for, the component's markup is no longer sent.
- Text from a rejected request can no longer add lines to the log, and its length is limited.

### Changed

- The hook is therefore also asked when your own view calls an action, for example `wire:click="openOptionsModal"`.
  `id` is then the first argument when that is a string or number, and the payload is refused when it does not validate.

### Removed

- Internal build notes. Tests and docs are no longer part of the Composer package.

## 1.1.0 - 2026-11-17

### Added

- `<x-wire-modals::modal>` props `header-class` and `body-class`: extra classes for `.modal-header` and `.modal-body`,
  so a page can size or style one modal without CSS keyed on its id.

## 1.0.1 - 2026-10-10

### Added

- A step-by-step guide for migrating an application with a hand-rolled dynamic
  component / modal loader to wire-modals (legacy mode first, then modernisation).

## 1.0.0 - 2026-10-08

### Added

- Host component (`<livewire:wire-modals.host />`) that mounts Livewire components on demand, re-enters mounted ones and unmounts them when their modal closes.
- `WithModals` trait: `modalOpen()`, `modalClose()`, `closeComponent()`, `authorizeModalAction()` hook, `modalTrigger()` builder.
- `#[ModalAction]` attribute and `action_patterns` config to decide which methods a trigger may call.
- `wire:modal` directive driven by plain attributes (`wire:modal`, `wire:modal.action`, `wire:modal.id`, `wire:modal.key`, `data-*`).
- `<x-wire-modals::modal>` Bootstrap 5 shell and `<x-wire-modals::trigger>` element.
- `Trigger` builder for server-side rendered attributes (tables, action columns).
- Legacy layer (`WithLegacyEvents`, `legacy.events`, `legacy.directive`) for applications migrating from a hand-rolled loader.
- Stacked modals: each newly shown modal and its backdrop are raised above the open ones, and the body stays locked while any modal is visible, so modal chains and cross-component modals work without extra code.

### Security

- The host's component list is locked; only registered components that use the trait and match `allowed_components` can be mounted.
- Only public application methods marked `#[ModalAction]` or matching `action_patterns` are callable; Livewire and package methods never are.
- Trigger values are read as attributes and validated on both sides; nothing from markup is evaluated.
- Action names are canonicalised through reflection before `authorizeModalAction()` and the call, so a differently cased request cannot slip past a name-based authorisation hook.
- Component names cannot contain `..` or start or end with a separator; rejected payload strings are sanitised before logging.
