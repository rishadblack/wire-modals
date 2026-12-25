<?php

namespace Rishadblack\WireModals\Exceptions;

use RuntimeException;

/**
 * Base class for every refusal the package raises. The host and the trait catch it,
 * log the message and dispatch "wire-modals:rejected" instead of failing the request.
 */
abstract class WireModalsException extends RuntimeException
{
    /**
     * Messages quote what the browser sent, and they end up in the log and in a browser event.
     */
    final public function __construct(string $message)
    {
        parent::__construct(self::printable($message, 300));
    }

    /**
     * What the browser is told. The full reason names components and settings, so it stays in the log unless the
     * application runs in debug mode.
     */
    public function browserReason(): string
    {
        return config('app.debug') ? $this->getMessage() : 'The request was refused.';
    }

    /**
     * Untrusted text made safe for a log line: no control characters, limited length.
     */
    public static function printable(string $value, int $length = 120): string
    {
        return mb_substr((string) preg_replace('/[^\x20-\x7E]/', '', $value), 0, $length);
    }
}
