<?php

it('answers a trigger outside a Livewire component', function () {
    visit('/desk')->click('#outside')->assertScript('settled()', true)->assertScript("page.text('.note')", '8');
});

it('answers a trigger that was added after the page loaded', function () {
    $page = visit('/desk')->click('#bump')->click('#added')->assertScript('settled()', true)->assertScript("page.text('.note')", '6');

    $page->script(<<<'JS'
        document.body.insertAdjacentHTML('beforeend', '<button id="raw" wire:modal="desk.tag@openTagModal" wire:modal.id="raw"><i>Raw</i></button>');
        document.querySelector('#raw i').click();
        JS);
    $page->assertScript('settled()', true)->assertScript("page.text('.tag')", 'raw');
});

it('works from the keyboard on an element that is not a button', function (string $key) {
    visit('/desk')->keys('#div-trigger', $key)->assertScript('settled()', true)
        ->assertScript("page.text('.note')", '4')
        ->assertScript("page.text('.runs')", '1')
        ->assertScript('window.scrollY', 0);
})->with(['Enter', 'Space']);

it('runs once when a real button is used from the keyboard', function (string $key) {
    visit('/desk')->keys('#one', $key)->assertScript('settled()', true)->assertScript("page.text('.runs')", '1');
})->with(['Enter', 'Space']);

it('works inside an element that stops clicks from bubbling', function () {
    visit('/desk')->click('#stopped')->assertScript('settled()', true)->assertScript("page.text('.note')", '3');
});

it('ignores a click on something inside a trigger that stops it from bubbling', function () {
    $page = visit('/desk');

    $page->script(<<<'JS'
        const row = document.getElementById('div-trigger');

        row.insertAdjacentHTML('beforeend', '<button id="inner">Inner</button>');
        row.lastChild.addEventListener('click', (event) => event.stopPropagation());
        row.lastChild.click();
        JS);
    $page->assertScript('settled()', true)->assertScript('page.entries()', 0)->assertScript('traffic.length', 0);
});

it('ignores a second click while the first is loading', function () {
    $page = visit('/desk');

    $page->script("page.click('slow'); page.click('slow')");
    $page->assertScript('settled()', true)->assertScript("page.text('.runs')", '1');
});
