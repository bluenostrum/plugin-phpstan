<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Suppression;

final class PhpcsSuppressionClass
{
    private string $value;

    // phpcs:ignore Squiz.NamingConventions.ValidVariableName.MemberNotCamelCaps
    public function doSomething(): void
    {
    }
}
