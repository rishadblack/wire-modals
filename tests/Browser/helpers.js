// Loaded before everything else: counts Livewire's requests and tells the tests when the page has settled.
const originalFetch = window.fetch;
const pause = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
let active = 0;

window.traffic = [];
window.errors = [];
window.opened = [];

window.addEventListener('wire-modals:opened', (event) => window.opened.push(event.detail.modal));

window.fetch = async (url, options = {}) => {
    const entry = { sent: String(options.body ?? '').length, received: 0 };

    active++;

    if (options.method === 'POST') {
        window.traffic.push(entry);
    }

    try {
        const response = await originalFetch(url, options);

        entry.received = (await response.clone().text()).length;

        return response;
    } finally {
        active--;
    }
};

const originalError = console.error;

console.error = (...values) => {
    window.errors.push(values.map(String).join(' '));
    originalError(...values);
};

/** Resolves once no request ran for longer than Bootstrap needs to open or close a modal. */
window.settled = async () => {
    for (let quiet = 0; quiet < 10; quiet++) {
        await pause(60);

        if (active > 0) {
            quiet = -1;
        }
    }

    return true;
};

window.page = {
    entries: () => document.querySelectorAll('[data-wire-modals-entry]').length,
    open: () => [...document.querySelectorAll('.modal.show')].map((modal) => modal.id).sort().join(),
    backdrops: () => document.querySelectorAll('.modal-backdrop').length,
    locked: () => document.body.classList.contains('modal-open') && document.body.style.overflow === 'hidden',
    free: () => !document.body.classList.contains('modal-open') && document.body.style.overflow === '' && document.body.style.paddingRight === '',
    focus: () => document.activeElement.id || document.activeElement.tagName,
    text: (selector) => [...document.querySelectorAll(selector)].map((element) => element.textContent.trim()).join(),
    click: (id) => document.getElementById(id).click(),
};
