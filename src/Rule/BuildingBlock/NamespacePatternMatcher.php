<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\BuildingBlock;

use function array_any;
use function preg_match;

final readonly class NamespacePatternMatcher
{
    /**
     * @param list<non-empty-string> $patterns        Namespace patterns to check
     * @param list<non-empty-string> $excludePatterns Namespace patterns to exclude
     */
    public function __construct(
        private array $patterns,
        private array $excludePatterns = [],
    ) {
    }

    public function matches(string $className): bool
    {
        foreach ($this->excludePatterns as $excludePattern) {
            if (preg_match($excludePattern, $className) === 1) {
                return false;
            }
        }

        return array_any(
            $this->patterns,
            static fn (string $pattern): bool => preg_match($pattern, $className) === 1,
        );
    }
}
