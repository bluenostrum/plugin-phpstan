<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Suppression;

final class PhpcsSuppressionClass
{
    private string $value;

    // phpcs:ignore Squiz.NamingConventions.ValidVariableName.MemberNotCamelCaps
    public function doSomething(): void
    {
    }
}
