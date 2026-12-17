<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Architecture;

use function count;
use function explode;
use function str_starts_with;
use function strlen;
use function substr;

/**
 * Resolves fully-qualified names relative to a modular monolith's root
 * namespace: whether a name lives under the root, which module (first segment
 * below the root) it belongs to, and its segments below the root.
 */
final readonly class ModuleResolver
{
    /** @param non-empty-string $rootNamespace e.g. 'App' */
    public function __construct(
        private string $rootNamespace,
    ) {
    }

    public function isWithinRoot(string $className): bool
    {
        return str_starts_with($className, $this->rootNamespace . '\\');
    }

    /**
     * The module of a name, or null when the name is outside the root or has
     * no segment below the module (the module namespace itself is not a
     * member of the module).
     */
    public function moduleOf(string $className): string|null
    {
        $segments = $this->segmentsBelowRoot($className);

        return count($segments) >= 2 ? $segments[0] : null;
    }

    /** @return list<string> */
    public function segmentsBelowRoot(string $className): array
    {
        if (! $this->isWithinRoot($className)) {
            return [];
        }

        return explode('\\', substr($className, strlen($this->rootNamespace) + 1));
    }
}
