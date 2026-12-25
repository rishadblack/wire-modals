/**
 * wire-modals browser layer.
 *
 * Import this file once (with Vite, in resources/js/app.js). It answers clicks and key presses on `wire:modal`
 * elements, asks the host to mount components and drives the Bootstrap modals in their views. Bootstrap 5 must be on
 * `window.bootstrap`. The historical names of hand-rolled loaders are in wire-modals-legacy.js.
 */
import { registerHost } from './src/host.js';
import { registerModal } from './src/modal.js';
import { registerTrigger } from './src/trigger.js';
import { payloadFromElement } from './src/payload.js';

registerHost();
registerModal();
registerTrigger('modal', payloadFromElement);
