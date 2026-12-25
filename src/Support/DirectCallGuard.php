<?php

namespace Rishadblack\WireModals\Support;

use Closure;
use Livewire\Component;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionType;
use ReflectionUnionType;
use Rishadblack\WireModals\Exceptions\InvalidPayloadException;
use Rishadblack\WireModals\Exceptions\WireModalsException;
use Rishadblack\WireModals\Traits\WithModals;

use function Livewire\on;

/**
 * Applies the authorisation of an action to calls the browser makes directly.
 *
 * An action is a public method, so Livewire lets any request call it on a mounted component
 * without going through the host or the trait. ActionAuthorizer has to answer for those calls too.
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

            $refusal = self::refusal($component, $action, $params);

            if ($refusal === null) {
                return;
            }

            (new ReflectionMethod($component, 'rejectModalAction'))->invoke($component, $refusal, $action);

            $returnEarly(null);
        });
    }

    /**
     * Ask with the same values the action is about to receive. A payload that does not validate is
     * refused: the hook could not judge it, but the action would still get it.
     *
     * @param  array<int|string, mixed>  $params
     */
    private static function refusal(Component $component, string $action, array $params): ?WireModalsException
    {
        $parameter = (new ReflectionMethod($component, $action))->getParameters()[0] ?? null;
        $isGiven = array_key_exists(0, $params) || ($parameter !== null && array_key_exists($parameter->getName(), $params));
        $argument = $params[0] ?? ($parameter === null ? null : $params[$parameter->getName()] ?? null);

        if ($isGiven && $parameter !== null && ! self::accepts($parameter, $argument)) {
            return InvalidPayloadException::invalid('data', 'has a type the action does not accept');
        }

        $raw = match (true) {
            is_array($argument) => $argument,
            is_int($argument), is_string($argument) => ['id' => $argument],
            default => [],
        };

        // Triggers have it removed from their payload, but here the action gets the argument as it was sent.
        if (! empty($raw['isConfirmed']) && ! config('wire-modals.legacy.events', false)) {
            return InvalidPayloadException::invalid('isConfirmed', 'cannot be set by the browser');
        }

        try {
            $payload = Payload::fromClient(['component' => $component->getName(), 'action' => $action] + $raw)->toArray();

            ActionAuthorizer::assertAllowed($component, $action, $payload);
        } catch (WireModalsException $exception) {
            return $exception;
        }

        return null;
    }

    /**
     * Whether an argument fits the parameter, as far as "array or not" goes. PHP would answer a mismatch with a
     * TypeError, which is an error page for something anybody can send.
     */
    private static function accepts(ReflectionParameter $parameter, mixed $argument): bool
    {
        $type = $parameter->getType();

        if ($type === null || $argument === null) {
            return $type === null || $type->allowsNull();
        }

        $names = array_map(
            fn (ReflectionType $part): string => $part instanceof ReflectionNamedType ? $part->getName() : '',
            $type instanceof ReflectionUnionType ? $type->getTypes() : [$type],
        );

        $forArrays = array_intersect($names, ['array', 'iterable', 'mixed']);
        $forOthers = array_diff($names, ['array', 'iterable', 'null']);

        return is_array($argument) ? $forArrays !== [] : $forOthers !== [];
    }

    private static function usesTrait(Component $component): bool
    {
        return self::$usesTrait[$component::class] ??= in_array(WithModals::class, class_uses_recursive($component), true);
    }
}
