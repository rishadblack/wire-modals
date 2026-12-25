<?php

it('announces an open modal as a dialog named by its title', function () {
    visit('/desk')->click('#one')->assertScript('settled()', true)
        ->assertAttribute('#NoteModal', 'role', 'dialog')
        ->assertAttribute('#NoteModal', 'aria-modal', 'true')
        ->assertScript("document.getElementById(document.getElementById('NoteModal').getAttribute('aria-labelledby')).textContent", 'Note')
        ->assertScript("document.getElementById('NoteModal').hasAttribute('aria-hidden')", false);
});

it('follows a title that appears or disappears after the first render', function () {
    $page = visit('/desk')->click('#one')->assertScript('settled()', true);

    $page->script(<<<'JS'
        const modal = document.getElementById('OptionsModal');
        const title = modal.querySelector('.modal-title');

        window.show = () => modal.closest('[wire\\:id]').dispatchEvent(new CustomEvent('wire-modals:open', { bubbles: true, detail: { modal: modal.id } }));
        window.restore = () => modal.querySelector('.modal-header').prepend(title);
        title.remove();
        show();
        JS);
    $page->assertScript('settled()', true)
        ->assertScript("document.getElementById('OptionsModal').hasAttribute('aria-labelledby')", false)
        ->click('#OptionsModal .btn-close')->assertScript('settled()', true);

    $page->script('restore(); show()');
    $page->assertScript('settled()', true)->assertAttribute('#OptionsModal', 'aria-labelledby', 'OptionsModal-title');
});
