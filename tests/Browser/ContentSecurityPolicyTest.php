<?php

/** How often the policy blocked something since the page opened. */
const VIOLATIONS = <<<'JS'
    new Promise((resolve) => {
        const observer = new ReportingObserver((reports) => resolve(reports.length), { types: ['csp-violation'], buffered: true });

        observer.observe();
        setTimeout(() => resolve(0), 300);
    })
    JS;

it('works under a strict policy with the csp_safe build of Livewire', function () {
    config()->set('livewire.csp_safe', true);

    visit('/csp')->click('#one')->assertScript('settled()', true)
        ->assertScript('page.open()', 'NoteModal')
        ->click('#options-trigger')->assertScript('settled()', true)
        ->assertScript('page.open()', 'NoteModal,OptionsModal')
        ->click('#finish-all')->assertScript('settled()', true)
        ->assertScript('page.entries()', 0)
        ->assertScript('page.free()', true)
        ->assertScript('page.focus()', 'one')
        ->assertNoJavaScriptErrors()
        ->assertScript(VIOLATIONS, 0)
        // Without this the test would also pass with no policy in force. The timer leaves Playwright's own scope,
        // where eval is always allowed.
        ->assertScript(<<<'JS'
            new Promise((resolve) => setTimeout(() => {
                try {
                    resolve(new Function('return "allowed"')());
                } catch {
                    resolve('blocked');
                }
            }))
            JS, 'blocked');
});
