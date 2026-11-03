<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive;

use SensitiveParameter;

final readonly class MessageDispatcher
{
    public function __construct(private EndpointMetadata $metadata)
    {
    }

    /**
     * @param array<string, mixed> $parameters
     *
     * @return array<string, mixed>
     */
    public function dispatch(#[SensitiveParameter] array $parameters): array
    {
        return $this->metadata->getHydrationSource($parameters);
    }
}
