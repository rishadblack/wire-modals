/**
 * The historical names of hand-rolled modal loaders, for applications that are migrating. Import it next to
 * wire-modals.js; new code needs none of this.
 *
 * - `wire:load:component="{action:'...', component:'...'}"` triggers
 * - `modalOpen` / `modalClose` browser events, and `set-tab` after a modal opened
 *
 * The `loadComponent` / `closeComponent` Livewire events need `wire-modals.legacy.events` in the config.
 */
import { emit, eventDetail } from './src/settings.js';
import { registerTrigger } from './src/trigger.js';

registerTrigger('load:component', (element) => {
    try {
        return payloadFromExpression(element.getAttribute('wire:load:component') ?? '');
    } catch (error) {
        console.error('[wire-modals] Could not read the legacy wire:load:component expression.', element, error);

        return null;
    }
});

/** The event keeps its target, which tells the modals of two instances of a component apart. */
function forward(from, to) {
    window.addEventListener(from, (event) => {
        const { modal, component = null } = eventDetail(event);

        event.target.dispatchEvent(new CustomEvent(to, { bubbles: true, detail: { modal, owner: component } }));
    });
}

forward('modalOpen', 'wire-modals:open');
forward('modalClose', 'wire-modals:close');

window.addEventListener('wire-modals:opened', (event) => emit('set-tab', { modalId: event.detail.modal }));

/**
 * Convert the historical JS object literal (`{action:'x', component:'y', data:{a:'1'}}`) to a payload without
 * evaluating it. Bare keys are quoted, single-quoted strings become double-quoted, trailing commas are removed, then
 * JSON.parse does the rest.
 */
function payloadFromExpression(expression) {
    const json = expression
        .trim()
        .replace(/'([^'\\]*(?:\\.[^'\\]*)*)'/g, (_, value) => JSON.stringify(value.replace(/\\'/g, "'")))
        .replace(/([{,]\s*)([A-Za-z_][A-Za-z0-9_]*)\s*:/g, '$1"$2":')
        .replace(/,(\s*[}\]])/g, '$1');

    const parsed = JSON.parse(json);

    if (!parsed || typeof parsed !== 'object') {
        throw new Error('legacy trigger expression is not an object');
    }

    const payload = Object.create(null);

    if (typeof parsed.component === 'string') payload.component = parsed.component;
    if (typeof parsed.action === 'string') payload.action = parsed.action;
    if (parsed.id !== undefined && parsed.id !== null) payload.id = String(parsed.id);
    if (typeof parsed.modal === 'string') payload.modal = parsed.modal;
    if (typeof parsed.key === 'string') payload.key = parsed.key;

    payload.data = parsed.data && typeof parsed.data === 'object' ? parsed.data : {};

    return payload;
}
