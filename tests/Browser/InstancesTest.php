<?php

it('renders a component whose load is batched with one for a mounted component', function () {
    $page = visit('/desk')->click('#one')->assertScript('settled()', true);

    // Both calls travel in one request, like clicks queued behind a request that is still running.
    $page->script(<<<'JS'
        const host = Livewire.find(document.querySelector('[data-wire-modals-host]').getAttribute('wire:id'));

        host.load({ component: 'desk.tag', action: 'openTagModal', id: 'red' });
        host.load({ component: 'desk.note', id: '2' });
        JS);

    $page->assertScript('settled()', true)
        ->assertScript('page.open()', 'NoteModal,TagModal')
        ->assertScript("page.text('.tag')", 'red')
        ->assertScript("page.text('.note')", '2');
});

it('opens everything that was clicked while a request was running', function () {
    $page = visit('/desk');

    $page->script("page.click('slow'); page.click('tag'); page.click('two'); page.click('second')");

    $page->assertScript('settled()', true)
        ->assertScript('page.entries()', 3)
        ->assertScript("page.text('.note')", '2,9')
        ->assertScript("page.text('.tag')", 'red')
        ->assertNoJavaScriptErrors();
});

it('addresses one of two instances of a component', function () {
    $page = visit('/desk')->click('#one')->assertScript('settled()', true);

    $page->script("page.click('second')");
    $page->assertScript('settled()', true)
        ->assertScript("page.text('.note')", '1,9')
        ->assertScript('page.open()', 'NoteModal,NoteModal');

    $page->script("page.click('two')");
    $page->assertScript('settled()', true)->assertScript("page.text('.note')", '2,9')->assertScript("page.text('.runs')", '2,1');

    $page->script("[...document.querySelectorAll('#save')].at(-1).click()");
    $page->assertScript('settled()', true)
        ->assertScript("page.text('.note')", '2')
        ->assertScript('page.open()', 'NoteModal')
        ->assertScript('page.locked()', true);

    $page->script("page.click('second')");
    $page->assertScript('settled()', true);

    $page->script("page.click('finish')");
    $page->assertScript('settled()', true)->assertScript("page.text('.note')", '9')->assertScript('page.open()', 'NoteModal');
});

it('keeps keys apart that differ only in a separator', function () {
    $page = visit('/desk');

    $page->script("page.click('dotted'); page.click('colon')");

    $page->assertScript('settled()', true)
        ->assertScript("page.text('.note')", 'dot,colon')
        ->assertNoJavaScriptErrors();
});

it('re-enters a mounted component with one request', function () {
    $page = visit('/desk')->click('#one')->assertScript('settled()', true)->assertScript('traffic.length', 1);

    $page->script("page.click('two')");
    $page->assertScript('settled()', true)
        ->assertScript("page.text('.note')", '2')
        ->assertScript("page.text('.runs')", '2')
        ->assertScript('traffic.length', 2);

    $page->click('#save')->assertScript('settled()', true)
        ->assertScript('page.entries()', 0)
        // One for the save itself, one for the unmount.
        ->assertScript('traffic.length', 4);
});

it('opens and re-enters a component from PHP', function () {
    $page = visit('/desk')->click('#php')->assertScript('settled()', true)
        ->assertScript("page.text('.note')", '5')
        ->assertScript('page.open()', 'NoteModal');

    $page->script("page.click('php')");
    $page->assertScript('settled()', true)->assertScript("page.text('.runs')", '2')->assertScript('page.entries()', 1);
});

it('keeps nothing of the payload in the host after the first render', function () {
    visit('/desk')->click('#slow')->assertScript('settled()', true)
        ->assertScript("page.text('.note')", '7')
        ->assertScript(<<<'JS'
            JSON.stringify(Livewire.find(document.querySelector('[data-wire-modals-host]').getAttribute('wire:id')).__instance.snapshot).includes('delay')
            JS, false);
});
