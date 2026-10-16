<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\Type;

use function array_all;
use function trim;

/**
 * Decides whether the type of a name argument stands for a usable identifier.
 *
 * `null` and blank constant strings are rejected. A type that does not resolve
 * to constant strings is accepted: the rules using this helper give the
 * benefit of the doubt rather than flag a value they cannot read.
 */
final readonly class NonBlankName
{
    public function isSatisfiedBy(Type $type): bool
    {
        if ($type->isNull()->yes()) {
            return false;
        }

        $constantStrings = $type->getConstantStrings();

        if ($constantStrings === []) {
            return true;
        }

        return array_all(
            $constantStrings,
            static fn (ConstantStringType $constantStringType): bool => trim($constantStringType->getValue()) !== '',
        );
    }
}
