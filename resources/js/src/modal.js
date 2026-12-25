import { emit, entryOf, eventDetail } from './settings.js';
import { existingModalInstance, modalInstance } from './bootstrap.js';
import { enter, entered, leave, openerFor, openModals } from './stack.js';

const BASE_Z_INDEX = 1055;
const STACK_STEP = 20;
const COMPONENT = 'wireModalsModal';

/** Set between livewire:navigating and livewire:navigated, when the elements of the old page are thrown away. */
let navigating = false;

/**
 * Alpine component behind <x-wire-modals::modal>. Each modal hears every open / close event and acts on those that
 * name its id and come from its own component.
 */
export function registerModal() {
    const register = () => window.Alpine.data(COMPONENT, () => {
        let modal = null;

        return {
            init() {
                modal = new ManagedModal(this.$el);
            },
            destroy() {
                modal.destroy();
            },
            open(event) {
                if (modal.isMeantBy(event)) {
                    modal.open(eventDetail(event).owner ?? null);
                }
            },
            close(event) {
                if (modal.isMeantBy(event)) {
                    modal.close();
                }
            },
        };
    });

    document.addEventListener('alpine:init', register);

    if (window.Alpine) {
        register();

        // This script arrived after Alpine started: set up the modals that Alpine could not.
        document.querySelectorAll(`[x-data="${COMPONENT}"]`).forEach((element) => {
            if (element._x_dataStack && !('open' in element._x_dataStack[0])) {
                window.Alpine.destroyTree(element);
                window.Alpine.initTree(element);
            }
        });
    }

    // Before Livewire stores the page for the back button and swaps the body, which would take the backdrops away
    // from modals that are kept with @persist.
    document.addEventListener('livewire:navigating', () => {
        navigating = true;
        openModals().reverse().forEach((modal) => modal.closeNow());
    });

    document.addEventListener('livewire:navigated', () => {
        navigating = false;
    });
}

/**
 * One modal element. Bootstrap ignores show() and hide() while a modal is moving, so a request that arrives then is
 * kept in "next" and carried out when the movement ends.
 */
class ManagedModal {
    /** Name of the component this modal unmounts when it closes, or null for a sub-modal. */
    owner = null;

    /** Key of that component's instance in the host. */
    key = null;

    /** The element to focus after closing. */
    opener = null;

    /** Whether the component is being unmounted already, so closing must not ask for it again. */
    dismissed = false;

    #visible = false;
    #movement = null;
    #next = null;
    #backdrop = null;
    #waiting = [];
    #listeners = new AbortController();

    constructor(element) {
        this.element = element;

        const on = (name, callback) => element.addEventListener(`${name}.bs.modal`, (event) => {
            if (event.target === element) {
                callback(event);
            }
        }, { signal: this.#listeners.signal });

        on('show', (event) => { this.#movement = event; });
        on('hide', (event) => { this.#movement = event; });
        on('shown', () => this.#settle(true));
        on('hidden', () => this.#settle(false));
    }

    get isMoving() {
        // The application may have refused the movement in a listener of its own.
        return this.#movement !== null && !this.#movement.defaultPrevented;
    }

    get isOpen() {
        return this.isMoving ? this.#movement.type.startsWith('show') : this.#visible;
    }

    /** Two instances of a component have modals with the same id: the event belongs to the one that sent it. */
    isMeantBy(event) {
        const { modal } = eventDetail(event);

        if (modal !== this.element.id) {
            return false;
        }

        const sender = event.target;

        return !(sender instanceof Element)
            || sender.contains(this.element)
            || !Array.from(sender.querySelectorAll('.modal')).some((element) => element.id === modal);
    }

    open(owner) {
        const key = entryOf(this.element)?.dataset.wireModalsEntry ?? null;

        this.owner = owner;
        this.key = owner === null ? null : key;

        if (this.isOpen) {
            this.#next = null;
            this.#announce();

            return;
        }

        this.opener = openerFor(key, this.element) ?? this.opener;

        if (this.isMoving) {
            this.#next = 'show';
        } else {
            this.#show();
        }
    }

    close() {
        if (!this.isOpen) {
            this.#next = null;
        } else if (this.isMoving) {
            this.#next = 'hide';
        } else {
            existingModalInstance(this.element)?.hide();
        }
    }

    /** Close because the component goes away. Resolves when the modal is hidden. */
    dismiss() {
        this.close();

        if (!this.isOpen && !this.isMoving) {
            return Promise.resolve();
        }

        this.dismissed = true;

        return new Promise((resolve) => this.#waiting.push(resolve));
    }

    /** Close without a transition. */
    closeNow() {
        this.#next = null;
        this.#finishMovement();
        this.close();
        this.#finishMovement();

        // A listener of the application refused to hide it, but the element or the page goes away regardless.
        if (this.#visible) {
            existingModalInstance(this.element)?.dispose();
            this.element.classList.remove('show');
            this.element.style.display = 'none';
            this.#settle(false);
        }
    }

    /** The element was removed, by a render or by a navigation. */
    destroy() {
        this.closeNow();
        this.#listeners.abort();

        // Bootstrap keeps every instance until it is disposed.
        existingModalInstance(this.element)?.dispose();
    }

    #show() {
        const instance = modalInstance(this.element);

        if (!instance) {
            return;
        }

        const zIndex = zIndexAboveOpenModals();
        const backdrops = Array.from(document.querySelectorAll('.modal-backdrop'));

        this.#nameByTitle();
        enter(this);
        instance.show();

        if (!this.isOpen) {
            this.#movement = null;
            leave(this);

            return;
        }

        entered();

        this.#backdrop = Array.from(document.querySelectorAll('.modal-backdrop')).find((element) => !backdrops.includes(element)) ?? null;

        if (zIndex !== null) {
            this.element.style.zIndex = String(zIndex);
            this.#backdrop?.style.setProperty('z-index', String(zIndex - 10));
        }

        this.#announce();
    }

    #announce() {
        emit('wire-modals:opened', { modal: this.element.id, owner: this.owner, key: this.key });
    }

    #settle(visible) {
        const next = this.#next;

        this.#visible = visible;
        this.#movement = null;
        this.#next = null;

        if (visible) {
            if (next === 'hide') {
                this.close();
            }

            return;
        }

        this.element.style.zIndex = '';
        this.#backdrop = null;

        const { owner, key, dismissed } = this;

        this.dismissed = false;

        leave(this);

        if (next === 'show') {
            this.#show();
        } else {
            this.owner = null;
            this.key = null;
            this.opener = null;
        }

        this.#waiting.splice(0).forEach((resolve) => resolve());

        // Everything a page mounted goes away with it, except in a host that is kept.
        const goesAway = navigating && !this.element.closest('[x-persist]');

        if (next !== 'show' && owner !== null && !dismissed && !goesAway) {
            emit('wire-modals:hidden', { modal: this.element.id, owner, key });
        }
    }

    /**
     * Bootstrap waits for "transitionend" on the backdrop and the dialog to open, and on the modal and the backdrop
     * to close. Sending those events ends the movement now, with everything Bootstrap does at its end. Disposing in
     * the middle instead would let its timers run into an instance that no longer has an element.
     */
    #finishMovement() {
        const dialog = this.element.querySelector('.modal-dialog');

        [this.#backdrop, dialog, dialog, this.element, this.#backdrop].forEach((element) => {
            element?.dispatchEvent(new Event('transitionend'));
        });
    }

    /** Livewire does not update this element itself, so a title that came or went after the first render is set here. */
    #nameByTitle() {
        const id = `${this.element.id}-title`;

        if (Array.from(this.element.querySelectorAll('.modal-title')).some((title) => title.id === id)) {
            if (!this.element.hasAttribute('aria-label') && !this.element.hasAttribute('aria-labelledby')) {
                this.element.setAttribute('aria-labelledby', id);
            }
        } else if (this.element.getAttribute('aria-labelledby') === id) {
            this.element.removeAttribute('aria-labelledby');
        }
    }
}

/** Bootstrap gives every modal the same level. Null while nothing is open: the stylesheet decides then. */
function zIndexAboveOpenModals() {
    const open = new Set([...openModals().map((modal) => modal.element), ...document.querySelectorAll('.modal.show')]);

    if (open.size === 0) {
        return null;
    }

    return Math.max(BASE_Z_INDEX, ...Array.from(open, (element) => Number(window.getComputedStyle(element).zIndex) || 0)) + STACK_STEP;
}
