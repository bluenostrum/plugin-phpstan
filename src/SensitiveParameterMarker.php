<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use PHPStan\Reflection\AttributeReflection;
use PHPStan\Reflection\ExtendedParameterReflection;
use PHPStan\Reflection\ParameterReflection;
use SensitiveParameter;

use function array_any;
use function strtolower;

/** Tells whether a parameter carries #[\SensitiveParameter]. */
final readonly class SensitiveParameterMarker
{
    public function isMarked(ParameterReflection $parameterReflection): bool
    {
        if (! $parameterReflection instanceof ExtendedParameterReflection) {
            return false;
        }

        return array_any(
            $parameterReflection->getAttributes(),
            static fn (AttributeReflection $attributeReflection): bool => strtolower($attributeReflection->getName())
                === strtolower(SensitiveParameter::class),
        );
    }
}
