<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Security;

use PHPStan\Reflection\AttributeReflection;
use PHPStan\Reflection\ExtendedParameterReflection;
use SensitiveParameter;

use function array_any;
use function strtolower;

/** Tells whether a parameter carries #[\SensitiveParameter]. */
final readonly class SensitiveParameterMarker
{
    public function isMarked(ExtendedParameterReflection $extendedParameterReflection): bool
    {
        return array_any(
            $extendedParameterReflection->getAttributes(),
            static fn (AttributeReflection $attributeReflection): bool => strtolower($attributeReflection->getName())
                === strtolower(SensitiveParameter::class),
        );
    }
}
