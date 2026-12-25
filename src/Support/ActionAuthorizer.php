<?php

namespace Rishadblack\WireModals\Support;

use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use ReflectionMethod;
use Rishadblack\WireModals\Exceptions\ActionNotAllowedException;

/**
 * Decides whether an action may run: the ability named in #[ModalAction] first, then the component's
 * authorizeModalAction() hook.
 */
final class ActionAuthorizer
{
    /**
     * Ask before the component is mounted, so a refused request never runs its mount() and never reaches the browser.
     * The question goes to an instance that is thrown away afterwards and that only ran boot().
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws ActionNotAllowedException
     */
    public static function assertMayMount(string $name, string $action, array $payload): void
    {
        $component = app('livewire')->new($name);

        if (method_exists($component, 'boot')) {
            app()->call([$component, 'boot']);
        }

        foreach (class_uses_recursive($component) as $trait) {
            $boot = 'boot'.class_basename($trait);

            if (! str_starts_with($trait, 'Livewire\\') && method_exists($component, $boot)) {
                app()->call([$component, $boot]);
            }
        }

        self::assertAllowed($component, $action, $payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     *
     * @throws ActionNotAllowedException
     */
    public static function assertAllowed(Component $component, string $action, array $payload): void
    {
        $method = new ReflectionMethod($component, $action);
        $ability = ActionResolver::make()->attributeFor($method)?->ability;

        // The payload is one array argument on purpose: Gate reads a string argument as the name of a policy's class,
        // and the id comes from the browser.
        if ($ability !== null && ! Gate::allows($ability, [$payload])) {
            throw ActionNotAllowedException::ability($action, $payload['component'], $ability);
        }

        if (! (new ReflectionMethod($component, 'authorizeModalAction'))->invoke($component, $action, $payload)) {
            throw ActionNotAllowedException::unauthorized($action, $payload['component']);
        }
    }
}
