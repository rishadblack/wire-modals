import { existingModalInstance } from './bootstrap.js';

/**
 * The modals that are open or opening, oldest first, and what the page looked like before the first one.
 *
 * Bootstrap expects one modal at a time: closing any of several unlocks the page and ends the focus trap of the
 * others, so both are set right here whenever a modal leaves.
 */
const stack = [];

/** Elements that asked for a component, by its key, until its modal opens. */
const openers = new Map();

let page = null;

export function openModals() {
    return [...stack];
}

export function setOpener(key, element) {
    if (element) {
        openers.set(key, element);
    } else {
        openers.delete(key);
    }
}

/** The element to focus again once this modal has closed: the trigger, or else what has the focus now. */
export function openerFor(key, modalElement) {
    const active = document.activeElement;

    return openers.get(key) ?? (active === document.body || modalElement.contains(active) ? null : active);
}

/** Call before Bootstrap shows the modal. */
export function enter(modal) {
    if (stack.length === 0) {
        page = { ...bodyStyles(), opener: modal.opener, locked: null };
    }

    stack.push(modal);
}

/** Call after Bootstrap showed it. */
export function entered() {
    page.locked ??= bodyStyles();
}

/** Call after a modal has closed, whatever closed it. */
export function leave(modal) {
    const index = stack.indexOf(modal);

    if (index === -1) {
        return;
    }

    stack.splice(index, 1);

    const top = stack.at(-1);

    if (top) {
        document.body.classList.add('modal-open');
        Object.assign(document.body.style, { overflow: page.locked.overflow, paddingRight: page.locked.paddingRight });
        returnToModal(top, modal.opener);

        return;
    }

    const others = document.querySelector('.modal.show') !== null;

    document.body.classList.toggle('modal-open', others);

    if (!others) {
        Object.assign(document.body.style, { overflow: page.overflow, paddingRight: page.paddingRight });
        focusFirst(modal, [modal.opener, page.opener]);
    }

    page = null;
}

function bodyStyles() {
    const { overflow, paddingRight } = document.body.style;

    return { overflow, paddingRight };
}

/** Trap the focus in the modal that is on top now, on what opened the closed one when that is inside it. */
function returnToModal(top, opener) {
    if (top.isMoving) {
        return;
    }

    const active = document.activeElement;
    const target = [active, opener].find((element) => element && element !== top.element && top.element.contains(element));

    // Not public, but Bootstrap has no other way to bring back a trap that another modal ended.
    const trap = existingModalInstance(top.element)?._focustrap;

    trap?.deactivate();
    trap?.activate();
    target?.focus({ preventScroll: true });
}

function focusFirst(modal, candidates) {
    const active = document.activeElement;

    // Leave the focus alone when something else on the page has taken it.
    if (active && active !== document.body && isVisible(active) && !modal.element.contains(active)) {
        return;
    }

    candidates.find((element) => element && isVisible(element))?.focus({ preventScroll: true });
}

function isVisible(element) {
    return element.getClientRects().length > 0;
}
