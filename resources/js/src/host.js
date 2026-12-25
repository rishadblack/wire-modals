import { bootstrap } from './bootstrap.js';
import { openModals, setOpener } from './stack.js';
import { entryOf, eventDetail, hostElement } from './settings.js';

const TIMEOUT_MS = 10000;

/** The last task of every key that has one running or waiting. */
const queues = new Map();

/**
 * Open a component: call it when it is mounted, or else ask the host to mount it. Resolves when the server has
 * answered; returns null when nothing can be opened.
 */
export function openComponent(payload, trigger = null) {
    if (!bootstrap()) {
        return null;
    }

    if (!hostWire()) {
        console.error('[wire-modals] No host found. Add <livewire:wire-modals.host /> to the layout.');

        return null;
    }

    const key = keyOf(payload);

    return enqueue(key, () => {
        setOpener(key, trigger);

        const child = childWire(key);

        return child ? child.callModalAction(payload) : hostWire()?.load(payload);
    }).finally(() => setOpener(key, null));
}

export function registerHost() {
    // Capturing also sees events that Livewire sends to the host only, which do not bubble.
    window.addEventListener('wire-modals:load', (event) => {
        const detail = eventDetail(event);
        const payload = detail.payload ?? detail;

        if (typeof payload.component === 'string') {
            openComponent(payload);
        }
    }, true);

    // The server was asked to mount a key that is mounted already.
    window.addEventListener('wire-modals:reenter', (event) => {
        const { payload } = eventDetail(event);

        if (childWire(keyOf(payload))) {
            openComponent(payload);
        }
    });

    window.addEventListener('wire-modals:hidden', (event) => {
        const { key } = eventDetail(event);

        if (key) {
            unmount(key);
        }
    });

    window.addEventListener('wire-modals:dispose', (event) => {
        disposedKeys(event).forEach((key) => {
            const closing = closeAll(key);

            enqueue(key, () => closing.then(() => hostWire()?.unmount(key)));
        });
    });

    // Going back shows the page as it was left, but with its modals closed: nothing would ever unmount what they kept.
    // Only after "navigating", because "navigated" also follows the first load and a jump within the page.
    document.addEventListener('livewire:navigating', () => {
        document.addEventListener('livewire:navigated', () => {
            entries().map(entryKey).filter((key) => !queues.has(key)).forEach(unmount);
        }, { once: true });
    });
}

/** Unmount a component whose owning modal has closed, unless a trigger opened it again in the meantime. */
function unmount(key) {
    enqueue(key, () => {
        if (openModals().some((modal) => modal.key === key)) {
            return undefined;
        }

        return closeAll(key).then(() => hostWire()?.unmount(key));
    });
}

/** Hide every modal of a component, sub-modals included, so Bootstrap cleans up before the elements go away. */
function closeAll(key) {
    return Promise.all(openModals().filter((modal) => entryKey(entryOf(modal.element)) === key).map((modal) => modal.dismiss()));
}

/**
 * closeComponent() names a component. It means the instance that sent the event when the name is its own, and every
 * instance of that component (or the one mounted under that key) when it is not.
 */
function disposedKeys(event) {
    const { target } = eventDetail(event);
    const sender = event.target instanceof Element ? entryOf(event.target) : null;

    if (sender && sender.dataset.wireModalsComponent === target) {
        return [entryKey(sender)];
    }

    return entries()
        .filter((entry) => [entryKey(entry), entry.dataset.wireModalsComponent].includes(target))
        .map(entryKey);
}

/** One key, one request at a time: whether a component is mounted is only known when the previous one has finished. */
function enqueue(key, task) {
    const previous = queues.get(key) ?? Promise.resolve();
    const current = previous
        .then(() => Promise.race([task(), new Promise((resolve) => setTimeout(resolve, TIMEOUT_MS))]))
        .catch((error) => console.error('[wire-modals] The request failed.', error))
        .finally(() => {
            if (queues.get(key) === current) {
                queues.delete(key);
            }
        });

    queues.set(key, current);

    return current;
}

function keyOf(payload) {
    return String(payload.key || payload.component.split('@')[0]).trim();
}

function entries() {
    return Array.from(hostElement()?.querySelectorAll('[data-wire-modals-entry]') ?? []);
}

function entryKey(entry) {
    return entry?.dataset.wireModalsEntry;
}

function hostWire() {
    return window.Livewire?.find(hostElement()?.getAttribute('wire:id'));
}

function childWire(key) {
    const child = entries().find((entry) => entryKey(entry) === key)?.querySelector('[wire\\:id]');

    return child && window.Livewire.find(child.getAttribute('wire:id'));
}
