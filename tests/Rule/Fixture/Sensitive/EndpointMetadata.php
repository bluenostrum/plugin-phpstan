<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive;

final class EndpointMetadata
{
    /** @param array<string, mixed> $defaults */
    public function __construct(array $defaults)
    {
    }

    /**
     * @param array<string, mixed> $parameters
     *
     * @return array<string, mixed>
     */
    public function getHydrationSource(array $parameters): array
    {
        return $parameters;
    }

    public static function describe(string $label, string ...$values): string
    {
        return $label;
    }
}
