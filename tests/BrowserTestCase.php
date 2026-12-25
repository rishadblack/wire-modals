<?php

namespace Rishadblack\WireModals\Tests;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Livewire\Livewire;
use Pest\Browser\Playwright\Playwright;
use Rishadblack\WireModals\Tests\Fixtures\Browser\DeskNote;
use Rishadblack\WireModals\Tests\Fixtures\Browser\DeskPage;
use Rishadblack\WireModals\Tests\Fixtures\Browser\DeskTag;

/**
 * Serves /desk: a page with triggers, the host and the bundle built by "npm run build:test".
 *
 * - ?late=1 leaves the script out, so a test can import it after Livewire started.
 * - ?no-bootstrap=1 keeps Bootstrap off window.
 * - ?persist=1 keeps the host across wire:navigate.
 * - ?bundle=legacy loads the bundle with the historical names.
 * - /csp shows the page under a strict Content-Security-Policy.
 */
abstract class BrowserTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The first page of a run starts the browser and compiles every view.
        Playwright::setTimeout(15_000);

        Livewire::component('desk.page', DeskPage::class);
        Livewire::component('desk.note', DeskNote::class);
        Livewire::component('desk.tag', DeskTag::class);
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        // On Windows, parallel workers that compile the same view at once lock each other out.
        $views = storage_path('framework/views/browser-'.(getenv('TEST_TOKEN') ?: '1'));

        is_dir($views) || mkdir($views, 0777, true);
        $app['config']->set('view.compiled', $views);
    }

    protected function defineRoutes($router): void
    {
        Route::get('/dist/{file}', function (string $file) {
            $path = $file === 'helpers.js' ? __DIR__.'/Browser/helpers.js' : __DIR__.'/Browser/dist/'.basename($file);

            return response((string) file_get_contents($path), 200, [
                'Content-Type' => str_ends_with($file, '.css') ? 'text/css' : 'text/javascript',
            ]);
        });

        Route::middleware('web')->get('/other', fn () => $this->page('<p id="other">Other page</p>'));

        Route::middleware('web')->get('/desk', fn () => $this->page(<<<'BLADE'
            <button type="button" id="outside" wire:modal="desk.note" wire:modal.id="8">Outside Livewire</button>
            @livewire('desk.page')
            BLADE));

        Route::middleware('web')->get('/csp', function () {
            $nonce = Vite::useCspNonce();

            return $this->page('@livewire(\'desk.page\')', $nonce)->header(
                'Content-Security-Policy',
                "default-src 'self'; script-src 'self' 'nonce-{$nonce}'; style-src 'self' 'nonce-{$nonce}'; img-src 'self' data:; object-src 'none'; base-uri 'none'",
            );
        });
    }

    private function page(string $content, string $nonce = ''): Response
    {
        return response(Blade::render(<<<'BLADE'
            <!DOCTYPE html>
            <html lang="en">
            <head>
                <title>Desk</title>
                <link rel="stylesheet" href="/dist/app.css">
                <script src="/dist/helpers.js"></script>
                @unless (request('late'))
                    <script type="module" src="/dist/{{ request('bundle', 'app') }}.js"></script>
                @endunless
                @livewireStyles(['nonce' => $nonce])
            </head>
            <body>
                <a id="navigate" href="/other" wire:navigate>Navigate</a>
            BLADE.$content.<<<'BLADE'

                @if (request('persist') || request()->is('other'))
                    @persist('modals') <livewire:wire-modals.host /> @endpersist
                @else
                    <livewire:wire-modals.host />
                @endif
                @foreach (range(1, 60) as $line) <p>Text that makes the page scroll</p> @endforeach
                @livewireScripts(['nonce' => $nonce])
            </body>
            </html>
            BLADE, ['nonce' => $nonce]));
    }
}
