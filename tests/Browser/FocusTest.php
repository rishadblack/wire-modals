<?php

it('keeps the focus on the trigger while the component loads', function () {
    $page = visit('/desk');

    $page->script("document.getElementById('slow').focus(); page.click('slow')");
    $page->assertScript("document.getElementById('slow').getAttribute('aria-disabled')", 'true')
        ->assertScript("document.getElementById('slow').disabled", false)
        ->assertScript('page.focus()', 'slow')
        ->assertScript('settled()', true)
        ->assertScript("document.getElementById('slow').hasAttribute('aria-disabled')", false);
});

it('returns the focus to the trigger after the last modal closes', function () {
    visit('/desk')->click('#two')->assertScript('settled()', true)
        ->assertScript('page.focus()', 'NoteModal')
        ->click('#options-trigger')->assertScript('settled()', true)
        ->click('#OptionsModal .btn-close')->assertScript('settled()', true)
        ->assertScript('page.focus()', 'options-trigger')
        ->click('#tag-from-note')->assertScript('settled()', true)
        ->click('#TagModal .btn-close')->assertScript('settled()', true)
        ->assertScript('page.focus()', 'tag-from-note')
        ->click('#NoteModal .btn-close')->assertScript('settled()', true)
        ->assertScript('page.focus()', 'two');
});

it('returns the focus to the first trigger when a chain finishes at once', function () {
    visit('/desk')->click('#one')->assertScript('settled()', true)
        ->click('#options')->assertScript('settled()', true)
        ->click('#finish-all')->assertScript('settled()', true)
        ->assertScript('page.focus()', 'one');
});

it('does not fail when the trigger is gone', function () {
    $page = visit('/desk')->click('#bump')->click('#added')->assertScript('settled()', true);

    $page->script("document.getElementById('added').remove()");
    $page->click('#save')->assertScript('settled()', true)->assertScript('page.free()', true)->assertNoJavaScriptErrors();
});

it('keeps the focus inside the modal below after a stacked one closes', function () {
    $page = visit('/desk')->click('#one')->assertScript('settled()', true)
        ->click('#options')->assertScript('settled()', true)
        ->click('#OptionsModal .btn-close')->assertScript('settled()', true);

    $page->script("document.getElementById('one').focus()");
    $page->assertScript("document.getElementById('NoteModal').contains(document.activeElement)", true);
});

it('returns the focus to a trigger that the browser did not focus on click', function (string $id) {
    $page = visit('/desk')->click('#one')->assertScript('settled()', true)->click('#save')->assertScript('settled()', true);

    // Safari does not focus a button that is clicked, and neither does click() from a script.
    $page->script("document.activeElement.blur(); page.click('{$id}')");
    $page->assertScript('settled()', true)->click('#save')->assertScript('settled()', true)->assertScript('page.focus()', $id);
})->with(['two', 'outside']);
