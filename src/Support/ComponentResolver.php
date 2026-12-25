<?php

namespace Rishadblack\WireModals\Support;

use Illuminate\Support\Str;
use Livewire\Factory\Factory;
use Livewire\Finder\Finder;
use ReflectionClass;
use Rishadblack\WireModals\Exceptions\ComponentNotAllowedException;
use Rishadblack\WireModals\Traits\WithModals;
use Throwable;

/**
 * Resolves a Livewire component name to its class without instantiating it, and decides
 * whether the host may mount it.
 */
final class ComponentResolver
{
    /**
     * @param  array<int, string>  $allowedPatterns
     */
    public function __construct(
        private readonly array $allowedPatterns,
        private readonly bool $allowClassNames,
    ) {}

    public static function make(): self
    {
        $patterns = config('wire-modals.allowed_components', ['*']);

        return new self(
            array_values(array_filter(is_array($patterns) ? $patterns : [], 'is_string')),
            (bool) config('wire-modals.allow_class_names', false),
        );
    }

    /**
     * The class registered under a component name, or null when Livewire does not know it.
     *
     * @return class-string|null
     */
    public function classFor(string $component): ?string
    {
        try {
            $class = $this->factory()->resolveComponentClass($component);
        } catch (Throwable) {
            return null;
        }

        // PHP finds a class under any spelling of its name; reflection knows the real one.
        return class_exists($class) ? (new ReflectionClass($class))->getName() : null;
    }

    /**
     * The one name Livewire uses for the class behind a component name. Livewire also finds a class by other
     * spellings ("notes.noteEdit", "notes.note--edit"), and a class name when those are allowed.
     */
    public function canonicalName(string $component): string
    {
        $finder = $this->finder();

        if (str_contains($component, '\\')) {
            return (string) $finder->normalizeName($component);
        }

        $class = $finder->resolveClassComponentClassName($component);

        if ($class !== null) {
            return (string) $finder->normalizeName((new ReflectionClass($class))->getName());
        }

        return $this->canonicalViewName($component);
    }

    /**
     * @return class-string
     *
     * @throws ComponentNotAllowedException
     */
    public function assertAllowed(string $component): string
    {
        if (str_contains($component, '\\') && ! $this->allowClassNames) {
            throw ComponentNotAllowedException::classNamesDisabled($component);
        }

        if (! Str::is($this->allowedPatterns, $component)) {
            throw ComponentNotAllowedException::notListed($component);
        }

        $class = $this->classFor($component);

        if ($class === null) {
            throw ComponentNotAllowedException::unknown($component);
        }

        $canonical = $this->canonicalName($component);

        if ($canonical !== $component && ! str_contains($component, '\\')) {
            throw ComponentNotAllowedException::notCanonical($component, $canonical);
        }

        if (! in_array(WithModals::class, class_uses_recursive($class), true)) {
            throw ComponentNotAllowedException::missingTrait($component);
        }

        return $class;
    }

    /**
     * Single-file and multi-file components are found by path. On a file system that ignores case the path is the
     * only place that shows the real spelling.
     */
    private function canonicalViewName(string $component): string
    {
        $finder = $this->finder();
        $path = $finder->resolveSingleFileComponentPath($component) ?? $finder->resolveMultiFileComponentPath($component);
        $relative = str_replace('.', '/', Str::after($component, '::'));

        // Livewire marks these files with a lightning emoji, with or without a variation selector.
        $real = preg_replace('/\x{26A1}[\x{FE0E}\x{FE0F}]?/u', '', str_replace('\\', '/', (string) realpath((string) $path)));
        $position = strripos((string) $real, $relative);

        if ($position === false) {
            return $component;
        }

        // The view was found under this name, so apart from the case it is the same.
        return substr($component, 0, -strlen($relative)).str_replace('/', '.', substr((string) $real, $position, strlen($relative)));
    }

    private function factory(): Factory
    {
        return app('livewire.factory');
    }

    private function finder(): Finder
    {
        return app('livewire.finder');
    }
}
