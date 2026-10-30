<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive;

use Doctrine\Common\Collections\ArrayCollection;
use SensitiveParameter;
use Webmozart\Assert\Assert;

use function DeepCopy\deep_copy;

final class SensitiveParameterPassedDownFixture
{
    public function passesIntoUnmarkedStaticVariadic(#[SensitiveParameter] string $password): string
    {
        return EndpointMetadata::describe('label', $password);
    }

    public function passesByNameIntoUnmarked(
        EndpointMetadata $metadata,
        #[SensitiveParameter] array $parameters,
    ): array {
        return $metadata->getHydrationSource(parameters: $parameters);
    }

    public function passesIntoUnmarkedConstructor(#[SensitiveParameter] array $parameters): EndpointMetadata
    {
        return new EndpointMetadata($parameters);
    }

    public function passesIntoUnmarkedFunction(#[SensitiveParameter] string $password): void
    {
        record($password);
    }

    public function passesFromArrowFunction(#[SensitiveParameter] string $password): callable
    {
        return static fn () => record($password);
    }

    /** @param list<string> $secrets */
    public function spreadsIntoPartlyMarked(Vault $vault, #[SensitiveParameter] array $secrets): void
    {
        $vault->store(...$secrets);
    }

    /** @param list<string> $secrets */
    public function spreadsFromAMarkedPosition(Vault $vault, #[SensitiveParameter] array $secrets): void
    {
        $vault->store('label', ...$secrets);
    }

    /** @param list<string> $secrets */
    public function spreadsIntoMarkedThenUnmarked(Vault $vault, #[SensitiveParameter] array $secrets): void
    {
        $vault->annotate(...$secrets);
    }

    public function passesBeyondTheLastParameter(#[SensitiveParameter] string $password): void
    {
        record('label', $password);
    }

    public function passesIntoUnmarkedBuiltIn(#[SensitiveParameter] string $password): int
    {
        return strlen(hash('sha256', $password));
    }

    /** @param array<string, mixed> $parameters */
    public function passesIntoVendor(
        #[SensitiveParameter] array $parameters,
        #[SensitiveParameter] string $password,
    ): mixed {
        Assert::stringNotEmpty($password);

        $collection = new ArrayCollection($parameters);
        $collection->add($password);

        return deep_copy($parameters);
    }

    public function passesDerivedOrCopied(#[SensitiveParameter] string $password): void
    {
        record(hash('sha256', $password));

        $copy = $password;

        record($copy);
    }

    public function passesFromAClosureParameter(): callable
    {
        return static function (#[SensitiveParameter] string $password): void {
            record($password);
        };
    }
}

function record(string $value): void
{
}
