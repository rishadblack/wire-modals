<?php

namespace Rishadblack\WireModals\Support;

use Closure;
use Livewire\Component;
use ReflectionMethod;
use Rishadblack\WireModals\Exceptions\ActionNotAllowedException;
use Rishadblack\WireModals\Exceptions\WireModalsException;
use Rishadblack\WireModals\Traits\WithModals;

use function Livewire\on;

/**
 * Applies authorizeModalAction() to actions the browser calls directly.
 *
 * An action is a public method, so Livewire lets any request call it on a mounted component
 * without going through the host or the trait. The hook has to answer for those calls too.
 */
final class DirectCallGuard
{
    /**
     * @var array<class-string, bool>
     */
    private static array $usesTrait = [];

    public static function register(): void
    {
        on('call', function (Component $component, string $method, array $params, mixed $context, Closure $returnEarly): void {
            if (! self::usesTrait($component)) {
                return;
            }

            $action = ActionResolver::make()->resolve($component, $method);

            if ($action === null) {
                return;
            }

            $refusal = self::refusal($component, $action, self::firstArgument($component, $action, $params));

            if ($refusal === null) {
                return;
            }

            (new ReflectionMethod($component, 'rejectModalAction'))->invoke($component, $refusal, $action);

            $returnEarly(null);
        });
    }

    /**
     * Ask the hook with the same values the action is about to receive. A payload that does not
     * validate is refused: the hook could not judge it, but the action would still get it.
     */
    private static function refusal(Component $component, string $action, mixed $argument): ?WireModalsException
    {
        $raw = match (true) {
            is_array($argument) => $argument,
            is_int($argument), is_string($argument) => ['id' => $argument],
            default => [],
        };

        try {
            $payload = Payload::fromClient(['component' => $component->getName(), 'action' => $action] + $raw)->toArray();
        } catch (WireModalsException $exception) {
            return $exception;
        }

        $allowed = (new ReflectionMethod($component, 'authorizeModalAction'))->invoke($component, $action, $payload);

        return $allowed ? null : ActionNotAllowedException::unauthorized($action, $component->getName());
    }

    /**
     * What the action receives as its first argument. A request may also pass arguments by name.
     *
     * @param  array<int|string, mixed>  $params
     */
    private static function firstArgument(Component $component, string $action, array $params): mixed
    {
        $name = ((new ReflectionMethod($component, $action))->getParameters()[0] ?? null)?->getName();

        return $params[0] ?? ($name === null ? null : $params[$name] ?? null);
    }

    private static function usesTrait(Component $component): bool
    {
        return self::$usesTrait[$component::class] ??= in_array(WithModals::class, class_uses_recursive($component), true);
    }
}
