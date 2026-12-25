<?php

it('closes a modal that is told to close while it is opening', function () {
    visit('/desk')->click('#open-close')->assertScript('settled()', true)
        ->assertScript('page.open()', '')
        ->assertScript('page.backdrops()', 0)
        ->assertScript('page.free()', true)
        ->assertScript('page.entries()', 0);
});

it('opens a modal again that is told to open while it is closing', function () {
    $page = visit('/desk')->click('#one')->assertScript('settled()', true);

    // The server answers within the 300 ms the modal needs to fade out, or after it: both must end open.
    $page->script("page.click('save'); document.querySelector('#NoteModal').addEventListener('hide.bs.modal', () => page.click('two'), { once: true })");

    $page->assertScript('settled()', true)
        ->assertScript('page.open()', 'NoteModal')
        ->assertScript("page.text('.note')", '2')
        ->assertScript('page.backdrops()', 1)
        ->assertScript('page.locked()', true)
        ->assertNoJavaScriptErrors();
});

it('queues an open that arrives during the closing transition', function () {
    $page = visit('/desk')->click('#one')->assertScript('settled()', true);

    $page->script(<<<'JS'
        const modal = document.getElementById('NoteModal');
        const send = (name) => modal.closest('[wire\\:id]').dispatchEvent(new CustomEvent(name, { bubbles: true, detail: { modal: 'NoteModal', owner: 'desk.note' } }));

        send('wire-modals:close');
        setTimeout(() => send('wire-modals:open'), 50);
        JS);

    $page->assertScript('settled()', true)
        ->assertScript('page.open()', 'NoteModal')
        ->assertScript('page.entries()', 1)
        ->assertScript('page.locked()', true)
        ->click('#save')->assertScript('settled()', true)
        ->assertScript('page.entries()', 0)
        ->assertScript('page.free()', true);
});
