/**
 * Runtime settings are rendered as data attributes on the host root, so the browser layer
 * needs no inline script and works under a Content Security Policy.
 */
export function hostElement() {
    return document.querySelector('[data-wire-modals-host]');
}

export function dataExclusions() {
    return (hostElement()?.dataset.wireModalsDataExclusions ?? 'bs-,wire-modals-')
        .split(',')
        .map((prefix) => prefix.trim())
        .filter((prefix) => prefix !== '');
}

/** The host's wrapper around the mounted component that an element belongs to. */
export function entryOf(element) {
    return element.closest('[data-wire-modals-entry]');
}

/** Livewire sends named event parameters as an object and positional ones as an array. */
export function eventDetail(event) {
    const detail = Array.isArray(event.detail) ? event.detail[0] : event.detail;

    return detail ?? {};
}

export function emit(name, detail) {
    window.dispatchEvent(new CustomEvent(name, { detail }));
}
