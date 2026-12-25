<?php

use Illuminate\Support\Facades\Blade;

it('renders a Bootstrap modal shell with the package defaults', function () {
    $html = Blade::render('<x-wire-modals::modal id="NoteModal" title="Note"><p>Body</p></x-wire-modals::modal>');

    expect($html)->toContain('id="NoteModal"')
        ->toContain('class="modal fade"')
        ->toContain('wire:ignore.self')
        ->toContain('x-data="wireModalsModal"')
        ->toContain('x-on:wire-modals:open.window="open"')
        ->toContain('x-on:wire-modals:close.window="close"')
        ->toContain('data-bs-backdrop="static"')
        ->toContain('data-bs-keyboard="false"')
        ->toContain('aria-labelledby="NoteModal-title"')
        ->toContain('<h5 class="modal-title" id="NoteModal-title">Note</h5>')
        ->toContain('btn-close')
        ->toContain('<p>Body</p>')
        ->not->toContain('<style')
        ->not->toContain('modal-open.camel');
});

it('applies size, centered, scrollable and fullscreen options', function () {
    $html = Blade::render('<x-wire-modals::modal id="M" size="xl" :centered="true" :scrollable="true" fullscreen="md">x</x-wire-modals::modal>');

    expect($html)->toContain('class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down"');
});

it('renders header actions and footer slots and can hide the close button', function () {
    $html = Blade::render(<<<'BLADE'
        <x-wire-modals::modal id="M" :close-button="false" :backdrop="false" :keyboard="true">
            <x-slot:button class="header-actions"><button>Save</button></x-slot:button>
            Body
            <x-slot:footer class="justify-content-start"><button>Done</button></x-slot:footer>
        </x-wire-modals::modal>
        BLADE);

    expect($html)->toContain('<span class="header-actions"><button>Save</button></span>')
        ->toMatch('/class="(modal-footer justify-content-start|justify-content-start modal-footer)"/')
        ->toContain('data-bs-backdrop="false"')
        ->toContain('data-bs-keyboard="true"')
        ->not->toContain('btn-close');
});

it('merges extra attributes onto the modal root', function () {
    $html = Blade::render('<x-wire-modals::modal id="M" class="custom" data-test="1">x</x-wire-modals::modal>');

    expect($html)->toMatch('/class="(modal fade custom|custom modal fade)"/')->toContain('data-test="1"');
});

it('is named by its title only when it has one', function () {
    expect(Blade::render('<x-wire-modals::modal id="M" title="T">x</x-wire-modals::modal>'))->toContain('aria-labelledby="M-title"')
        ->and(Blade::render('<x-wire-modals::modal id="M">x</x-wire-modals::modal>'))->not->toContain('aria-labelledby')
        ->and(Blade::render('<x-wire-modals::modal id="M" title="T" aria-label="Own">x</x-wire-modals::modal>'))->not->toContain('aria-labelledby');
});

it('is a modal dialog with a translated close button', function () {
    app()->setLocale('bn');

    expect(Blade::render('<x-wire-modals::modal id="M">x</x-wire-modals::modal>'))
        ->toContain('role="dialog"')
        ->toContain('aria-modal="true"')
        ->toContain('aria-label="বন্ধ করুন"');
});

it('uses config defaults for size, centered and scrollable', function () {
    config()->set('wire-modals.modal.size', 'lg');
    config()->set('wire-modals.modal.centered', true);

    $html = Blade::render('<x-wire-modals::modal id="M">x</x-wire-modals::modal>');

    expect($html)->toContain('class="modal-dialog modal-lg modal-dialog-centered"');
});

it('adds the given classes to the header and the body', function () {
    $html = Blade::render('<x-wire-modals::modal id="M" title="T" header-class="border-0 pb-0" body-class="p-0 bg-light">x</x-wire-modals::modal>');

    expect($html)->toContain('<div class="modal-header border-0 pb-0">')
        ->toContain('<div class="modal-body p-0 bg-light">');
});

it('keeps the plain header and body classes without them', function () {
    $html = Blade::render('<x-wire-modals::modal id="M" title="T">x</x-wire-modals::modal>');

    expect($html)->toContain('<div class="modal-header">')
        ->toContain('<div class="modal-body">');
});
