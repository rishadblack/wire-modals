import { dataExclusions } from './settings.js';

/**
 * Builds the payload a trigger sends to the host from the element's attributes.
 *
 * Only attributes are read, nothing is evaluated. Data keys come from the attribute name
 * (kebab → snake) and must be plain identifiers, so a planted `data-__proto__` is dropped.
 */
const DATA_KEY = /^[a-z][a-z0-9_]*$/;

export function payloadFromElement(element) {
    const target = (element.getAttribute('wire:modal') ?? '').trim();

    if (target === '') {
        return null;
    }

    const payload = Object.create(null);
    const [component, inlineAction] = target.split('@');

    payload.component = component.trim();

    const action = element.getAttribute('wire:modal.action') ?? inlineAction;

    if (action && action.trim() !== '') {
        payload.action = action.trim();
    }

    const id = element.getAttribute('wire:modal.id');

    if (id !== null && id !== '') {
        payload.id = id;
    }

    const key = element.getAttribute('wire:modal.key');

    if (key !== null && key.trim() !== '') {
        payload.key = key.trim();
    }

    payload.data = dataFromElement(element);

    return payload;
}

function dataFromElement(element) {
    const exclusions = dataExclusions();
    const data = Object.create(null);

    for (const attribute of element.attributes) {
        if (!attribute.name.startsWith('data-')) {
            continue;
        }

        const name = attribute.name.slice(5);

        if (exclusions.some((prefix) => name.startsWith(prefix))) {
            continue;
        }

        const key = name.replace(/-/g, '_');

        if (!DATA_KEY.test(key)) {
            continue;
        }

        data[key] = attribute.value;
    }

    return data;
}
