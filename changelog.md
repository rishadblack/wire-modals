# Changelog

All notable changes to `rishadblack/wire-modals` are documented in this file.

## 1.1.1 - Unreleased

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
