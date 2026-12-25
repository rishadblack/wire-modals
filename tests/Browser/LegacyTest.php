<?php

const LEGACY_TRIGGER = <<<'JS'
    document.body.insertAdjacentHTML('afterbegin', `<button id="old" wire:load:component="{action:'openNoteModal', component:'desk.note', id:'3', data:{note:'it\\'s',},}">Old</button>`);
    window.tabs = [];
    window.addEventListener('set-tab', (event) => window.tabs.push(event.detail.modalId));
    JS;

it('answers the historical names with the legacy script', function () {
    $page = visit('/desk?bundle=legacy');

    $page->script(LEGACY_TRIGGER);
    $page->click('#old')->assertScript('settled()', true)
        ->assertScript("page.text('.note')", '3')
        ->assertScript('tabs.join()', 'NoteModal');

    $page->script(<<<'JS'
        const root = document.getElementById('NoteModal').closest('[wire\\:id]');

        root.dispatchEvent(new CustomEvent('modalOpen', { bubbles: true, detail: { modal: 'OptionsModal' } }));
        JS);
    $page->assertScript('settled()', true)->assertScript('page.open()', 'NoteModal,OptionsModal');

    $page->script("window.dispatchEvent(new CustomEvent('modalClose', { detail: [{ modal: 'OptionsModal' }] }))");
    $page->assertScript('settled()', true)->assertScript('page.open()', 'NoteModal')->assertNoJavaScriptErrors();
});

it('leaves the historical names out of the default script', function () {
    $page = visit('/desk');

    $page->script(LEGACY_TRIGGER);
    $page->click('#old')->assertScript('settled()', true)->assertScript('page.entries()', 0)->assertScript('traffic.length', 0);
});
