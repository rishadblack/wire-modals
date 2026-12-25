<?php

namespace Rishadblack\WireModals\Attributes;

use Attribute;

/**
 * Marks a public method as callable through a wire-modals trigger, whatever its name.
 *
 * Set `default` on one method per component to make it the action used when a trigger
 * names none. With `ability` the action only runs when Gate allows that ability; the
 * ability receives the payload (with the record `id`) as its argument.
 */
#[Attribute(Attribute::TARGET_METHOD)]
final class ModalAction
{
    public function __construct(
        public readonly bool $default = false,
        public readonly ?string $ability = null,
    ) {}
}
