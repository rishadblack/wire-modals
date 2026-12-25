<?php

it('works when the script loads after Livewire started', function () {
    $page = visit('/desk?late=1')->assertScript('Boolean(window.Livewire?.initialRenderIsFinished)', true);

    $page->script("import('/dist/app.js')");
    $page->assertScript('Boolean(window.bootstrap)', true)
        ->click('#one')->assertScript('settled()', true)
        ->assertScript('page.open()', 'NoteModal')
        ->click('#save')->assertScript('settled()', true)
        ->assertScript('page.entries()', 0)
        ->assertScript('page.free()', true);
});

it('says once that Bootstrap is missing and mounts nothing', function () {
    $page = visit('/desk?no-bootstrap=1');

    $page->script("page.click('one'); page.click('tag')");
    $page->assertScript('settled()', true)
        ->assertScript("errors.filter((text) => text.includes('Bootstrap 5 was not found')).length", 1)
        ->assertScript('page.entries()', 0)
        ->assertScript('traffic.length', 0)
        ->assertScript("document.getElementById('one').hasAttribute('aria-busy')", false);
});
