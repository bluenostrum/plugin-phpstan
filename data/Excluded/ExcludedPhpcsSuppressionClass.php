<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Excluded;

final class ExcludedPhpcsSuppressionClass
{
    // phpcs:ignore Squiz.NamingConventions.ValidVariableName.MemberNotCamelCaps
    private string $value;
}
