<?php

/** Everything Bootstrap added to the page is gone, and so is its instance for the element kept in window.kept. */
const CLEAN = '[page.open(), page.backdrops(), page.free(), page.entries(), bootstrap.Modal.getInstance(window.kept)].join()';
const KEEP = "window.kept = document.getElementById('NoteModal')";

it('closes the sub-modals of an owner that closes below them', function () {
    $page = visit('/desk')->click('#one')->assertScript('settled()', true)->click('#options')->assertScript('settled()', true)
        ->assertScript('page.open()', 'NoteModal,OptionsModal')
        ->assertScript('page.backdrops()', 2);

    $page->script(KEEP);
    $page->click('#save-below')->assertScript('settled()', true)->assertScript(CLEAN, ',0,true,0,')->assertNoJavaScriptErrors();
});

it('cleans up after a component that is disposed while its modal is opening', function () {
    $page = visit('/desk');

    $page->script("window.addEventListener('wire-modals:opened', () => { ".KEEP.' }, { once: true })');
    $page->click('#open-dispose')->assertScript('settled()', true)->assertScript(CLEAN, ',0,true,0,')->assertNoJavaScriptErrors();
});

it('cleans up a modal that the server stops rendering', function () {
    $page = visit('/desk')->click('#one')->assertScript('settled()', true);

    $page->script(KEEP);
    $page->click('#drop')->assertScript('settled()', true)->assertScript(CLEAN, ',0,true,0,')->assertNoJavaScriptErrors();
});

it('cleans up when an entry is removed in the middle of a transition', function (int $wait) {
    $page = visit('/desk');

    $page->script(<<<JS
        window.addEventListener('wire-modals:opened', () => setTimeout(() => {
            window.kept = document.getElementById('NoteModal');
            document.querySelector('[data-wire-modals-entry]').remove();
        }, {$wait}), { once: true });
        JS);

    $page->click('#one')->assertScript('settled()', true)
        ->assertScript(CLEAN, ',0,true,0,')
        // Bootstrap would write "null" into the page if its timers ran on after a dispose().
        ->assertScript("[...document.body.childNodes].some((node) => node.nodeType === 3 && node.data.includes('null'))", false)
        ->assertNoJavaScriptErrors();
})->with([0, 60, 250, 700]);

it('unlocks the page when three stacked modals close out of order', function () {
    $page = visit('/desk')->click('#one')->assertScript('settled()', true)
        ->click('#options')->assertScript('settled()', true)
        ->click('#third')->assertScript('settled()', true)
        ->assertScript('page.backdrops()', 3);

    $page->script("bootstrap.Modal.getInstance(document.getElementById('OptionsModal')).hide()");
    $page->assertScript('settled()', true)->assertScript('page.locked()', true);

    $page->script("bootstrap.Modal.getInstance(document.getElementById('ThirdModal')).hide()");
    $page->assertScript('settled()', true)->assertScript('page.locked()', true)
        ->click('#save')->assertScript('settled()', true)
        ->assertScript('page.free()', true)
        ->assertScript('page.entries()', 0);
});

it('leaves nothing behind when the user navigates away and comes back', function () {
    $page = visit('/desk')->click('#one')->assertScript('settled()', true);

    $page->script(KEEP.'; Livewire.navigate("/other")');
    $page->assertSee('Other page')->assertScript('settled()', true)->assertScript(CLEAN, ',0,true,0,');

    $page->script('history.back()');
    $page->assertVisible('#one')->assertScript('settled()', true)
        ->assertScript('page.open()', '')
        ->assertScript('page.backdrops()', 0)
        ->assertScript('page.free()', true)
        ->assertScript('page.entries()', 0)
        ->click('#two')->assertScript('settled()', true)
        ->assertScript('page.open()', 'NoteModal')
        ->assertScript("page.text('.note')", '2')
        ->click('#save')->assertScript('settled()', true)
        ->assertScript('page.free()', true)
        ->assertScript('page.entries()', 0)
        ->assertNoJavaScriptErrors();
});

it('closes the modals of a host that is kept across a navigation', function () {
    $page = visit('/desk?persist=1')->click('#one')->assertScript('settled()', true);

    $page->script(KEEP.'; Livewire.navigate("/other")');
    $page->assertSee('Other page')->assertScript('settled()', true)->assertScript(CLEAN, ',0,true,0,')->assertNoJavaScriptErrors();
});

it('goes on when the application refuses to show or hide a modal', function () {
    $page = visit('/desk');

    $page->script("window.refuse = 'show'; document.addEventListener(`show.bs.modal`, (event) => refuse === 'show' && event.preventDefault()); document.addEventListener('hide.bs.modal', (event) => refuse === 'hide' && event.preventDefault())");
    $page->click('#one')->assertScript('settled()', true)
        ->assertScript('page.open()', '')
        ->assertScript('page.free()', true);

    $page->script("refuse = 'hide'");
    $page->click('#two')->assertScript('settled()', true)->assertScript('page.open()', 'NoteModal')
        ->click('#save')->assertScript('settled()', true)->assertScript('page.open()', 'NoteModal');

    $page->script(KEEP."; document.querySelector('[data-wire-modals-entry]').remove()");
    $page->assertScript('settled()', true)->assertScript(CLEAN, ',0,true,0,')->assertNoJavaScriptErrors();
});
