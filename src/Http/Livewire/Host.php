<?php

namespace Rishadblack\WireModals\Http\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Features\SupportNestingComponents\SupportNestingComponents;
use Rishadblack\WireModals\Exceptions\ActionNotAllowedException;
use Rishadblack\WireModals\Exceptions\ComponentNotAllowedException;
use Rishadblack\WireModals\Exceptions\InvalidPayloadException;
use Rishadblack\WireModals\Exceptions\WireModalsException;
use Rishadblack\WireModals\Support\ActionAuthorizer;
use Rishadblack\WireModals\Support\ActionResolver;
use Rishadblack\WireModals\Support\ComponentResolver;
use Rishadblack\WireModals\Support\Payload;

use function Livewire\store;

/**
 * Keeps the on-demand components alive. Placed once per layout.
 *
 * The browser calls load() for a key that is not mounted yet and unmount() once the modal that owns the key has
 * closed. A component that is already mounted is called directly (WithModals::callModalAction()), without the host.
 *
 * Final, because a subclass that redeclares $components would lose #[Locked] and let the browser write it.
 */
final class Host extends Component
{
    /**
     * Mounted components by instance key. "mount" is new for every mount, so a key that is unmounted and loaded again
     * in one request gets a fresh component.
     *
     * @var array<array-key, array{component: string, mount: string}>
     */
    #[Locked]
    public array $components = [];

    /**
     * Payloads of the components this request mounts. Not public: they are not needed again after the first render.
     *
     * @var array<array-key, array<string, mixed>>
     */
    protected array $payloads = [];

    /**
     * $components as this request found it.
     *
     * @var array<array-key, array{component: string, mount: string}>
     */
    protected array $initial = [];

    public function hydrate(): void
    {
        $this->initial = $this->components;
    }

    public function load(mixed $payload = null): void
    {
        try {
            $this->mountComponent(Payload::fromClient($payload));
        } catch (WireModalsException $exception) {
            $this->reject($exception, is_array($payload) ? $payload : []);
        }

        $this->renderWhenChanged();
    }

    /**
     * Drop one mounted component. The browser calls this when the modal that owns it has closed, or after
     * closeComponent().
     */
    public function unmount(mixed $key = null): void
    {
        if (is_string($key) || is_int($key)) {
            unset($this->components[$key], $this->payloads[$key]);
        }

        $this->renderWhenChanged();
    }

    /**
     * Legacy entry point: the "loadComponent" Livewire event with the historical signature.
     */
    public function loadComponent(mixed $action = null, mixed $component = null, mixed $modal = null, mixed $id = null, mixed $data = []): void
    {
        $this->assertLegacyEvents(__FUNCTION__);

        $this->load([
            'action' => $action,
            'component' => $component,
            'modal' => $modal,
            'id' => $id,
            'data' => is_array($data) ? $data : [],
        ]);
    }

    /**
     * Legacy entry point: the "closeComponent" Livewire event. It names a component, not a key.
     */
    public function closeComponent(mixed $component = null): void
    {
        $this->assertLegacyEvents(__FUNCTION__);

        $this->components = array_filter($this->components, fn (array $entry): bool => $entry['component'] !== $component);

        $this->renderWhenChanged();
    }

    public function render(): View
    {
        $entries = [];

        foreach ($this->components as $key => $entry) {
            $wireKey = "wire-modals-{$key}-{$entry['mount']}";

            // The browser reports which children it has. An entry it left out would be mounted again, but without a
            // payload nobody was asked whether that is allowed.
            if (! isset($this->payloads[$key]) && ! SupportNestingComponents::hasPreviouslyRenderedChild($this, $wireKey)) {
                unset($this->components[$key]);

                continue;
            }

            $entries[] = [
                'key' => (string) $key,
                'component' => $entry['component'],
                'wireKey' => $wireKey,
                'payload' => $this->payloads[$key] ?? [],
            ];
        }

        return view('wire-modals::host', [
            'entries' => $entries,
            'dataExclusions' => implode(',', array_filter((array) config('wire-modals.data_exclusions', []), 'is_string')),
        ]);
    }

    /**
     * Legacy event names are only listened to when enabled in config.
     *
     * @return array<string, string>
     */
    protected function getListeners(): array
    {
        if (! config('wire-modals.legacy.events', false)) {
            return [];
        }

        return [
            'loadComponent' => 'loadComponent',
            'closeComponent' => 'closeComponent',
        ];
    }

    /**
     * @throws WireModalsException
     */
    private function mountComponent(Payload $payload): void
    {
        $components = ComponentResolver::make();
        $class = $components->assertAllowed($payload->component);
        $payload = $payload->withComponent($components->canonicalName($payload->component));

        $actions = ActionResolver::make();
        $requested = $payload->action ?? $actions->defaultAction($class);

        if ($requested === null) {
            throw ActionNotAllowedException::missing($payload->component);
        }

        $action = $actions->resolve($class, $requested);

        if ($action === null) {
            throw ActionNotAllowedException::denied($requested, $payload->component);
        }

        $payload = $payload->withAction($action);
        $mounted = $this->components[$payload->key] ?? null;

        if ($mounted !== null) {
            if ($mounted['component'] !== $payload->component) {
                throw InvalidPayloadException::invalid('key', "is used by [{$mounted['component']}]");
            }

            // The browser did not know yet that this key is mounted. It calls the component itself, which checks
            // the payload again.
            $this->dispatch('wire-modals:reenter', payload: $payload->toArray());

            return;
        }

        $limit = (int) config('wire-modals.max_mounted', 15);

        if (count($this->components) >= $limit) {
            throw ComponentNotAllowedException::limitReached($payload->component, $limit);
        }

        ActionAuthorizer::assertMayMount($payload->component, $action, $payload->toArray());

        $this->components[$payload->key] = ['component' => $payload->component, 'mount' => Str::random(6)];
        $this->payloads[$payload->key] = $payload->toArray();
    }

    /**
     * Livewire may run several calls in one request, so one of them must not decide for the others: skip the render
     * only while the list is what the request started with.
     */
    private function renderWhenChanged(): void
    {
        if ($this->components === $this->initial) {
            $this->skipRender();
        } else {
            store($this)->unset('skipRender');
        }
    }

    private function assertLegacyEvents(string $method): void
    {
        if (! config('wire-modals.legacy.events', false)) {
            throw new MethodNotFoundException($method);
        }
    }

    /**
     * @param  array<array-key, mixed>  $payload
     */
    private function reject(WireModalsException $exception, array $payload): void
    {
        // These two strings failed validation, so they are untrusted: strip control characters
        // and cap their length before they reach the log or the browser event.
        $component = self::printable($payload['component'] ?? null);
        $action = self::printable($payload['action'] ?? null);

        if (config('wire-modals.log_rejections', true)) {
            Log::warning('wire-modals: '.$exception->getMessage(), [
                'component' => $component,
                'action' => $action,
            ]);
        }

        // "component" is a reserved dispatch parameter in Livewire (it targets the event), hence "source".
        $this->dispatch('wire-modals:rejected', source: $component, action: $action, reason: $exception->browserReason());
    }

    private static function printable(mixed $value): ?string
    {
        return is_string($value) ? WireModalsException::printable($value) : null;
    }
}
