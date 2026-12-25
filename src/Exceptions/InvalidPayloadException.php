<?php

namespace Rishadblack\WireModals\Exceptions;

final class InvalidPayloadException extends WireModalsException
{
    public static function missing(string $field): self
    {
        return new self("The trigger payload has no [{$field}].");
    }

    public static function notAnArray(): self
    {
        return new self('The trigger payload is not an array.');
    }

    public static function wrongReceiver(string $component, string $receiver): self
    {
        return new self("The trigger payload names [{$component}] but was sent to [{$receiver}].");
    }

    public static function invalid(string $field, string $reason): self
    {
        return new self("The trigger payload [{$field}] {$reason}.");
    }
}
