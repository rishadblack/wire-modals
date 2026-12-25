import { openComponent } from './host.js';

/** Triggers whose request is still running. */
const loading = new WeakSet();

/**
 * Answers every element with a `wire:{name}` attribute, wherever it is on the page and whenever it was added.
 *
 * One listener on the document sees the event first and then waits for it on the trigger itself. That way a trigger
 * works inside an element that stops events from bubbling, and an element inside the trigger can still stop them.
 */
export function registerTrigger(name, toPayload) {
    const selector = `[wire\\:${name.replaceAll(':', '\\:')}]`;

    document.addEventListener('click', (event) => {
        const trigger = event.target instanceof Element ? event.target.closest(selector) : null;

        if (!trigger) {
            return;
        }

        const answer = (click) => {
            click.preventDefault();
            open(trigger, toPayload);
        };

        trigger.addEventListener('click', answer);
        setTimeout(() => trigger.removeEventListener('click', answer));
    }, true);

    document.addEventListener('keydown', (event) => {
        if (event.target instanceof Element && event.target.matches(selector) && needsClickFor(event)) {
            // Space would scroll the page.
            event.preventDefault();
            event.target.click();
        }
    }, true);

    // Livewire would bind an attribute it does not know as a listener for an event of that name.
    const claimAttribute = () => window.Livewire.directive(name, () => {});

    document.addEventListener('livewire:init', claimAttribute);

    if (window.Livewire) {
        claimAttribute();
    }
}

function open(trigger, toPayload) {
    if (loading.has(trigger) || trigger.getAttribute('aria-disabled') === 'true') {
        return;
    }

    const payload = toPayload(trigger);

    if (!payload) {
        return;
    }

    const request = openComponent(payload, trigger);

    if (!request) {
        return;
    }

    // "disabled" would take the focus away from the trigger, and there would be nothing to return it to.
    loading.add(trigger);
    trigger.setAttribute('data-wire-modals-loading', 'true');
    trigger.setAttribute('aria-busy', 'true');
    trigger.setAttribute('aria-disabled', 'true');

    request.finally(() => {
        loading.delete(trigger);
        trigger.removeAttribute('data-wire-modals-loading');
        trigger.removeAttribute('aria-busy');
        trigger.removeAttribute('aria-disabled');
    });
}

/** Browsers click a focused button or link themselves; a link only for Enter, and nothing else at all. */
function needsClickFor(event) {
    if (event.repeat || event.ctrlKey || event.metaKey || event.altKey || !['Enter', ' '].includes(event.key)) {
        return false;
    }

    if (event.target.matches('a[href]')) {
        return event.key === ' ';
    }

    return !event.target.matches('button, input, select, textarea, summary') && !event.target.isContentEditable;
}
