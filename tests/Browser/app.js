// What an application's bundle contains: Bootstrap on window and the package script.
import 'bootstrap/dist/css/bootstrap.css';
import '../../resources/css/wire-modals.css';
import * as bootstrap from 'bootstrap';
import '../../resources/js/wire-modals.js';

if (!new URLSearchParams(window.location.search).has('no-bootstrap')) {
    window.bootstrap = bootstrap;
}
