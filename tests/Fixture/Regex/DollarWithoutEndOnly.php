<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Regex;

use Webmozart\Assert\Assert;

final class DollarWithoutEndOnly
{
    public const string PATTERN = '/^[a-z]+$/';

    public const string SLUG_PATTERN = '#^[a-z-]+$#i';

    public function check(string $value, bool $strict): void
    {
        preg_match('/^\d+$/', $value);
        preg_match_all('{^\w+$}', $value);
        preg_grep('/^(foo|bar)$/', [$value]);
        preg_match(subject: $value, pattern: '/^\d+$/u');
        preg_match('/^a\\\\$/', $value);
        preg_match($strict ? '/^\d+$/D' : '/^\d*$/', $value);
        preg_match(self::PATTERN, $value);
        Assert::regex($value, '/^\d+$/');
        Assert::nullOrRegex($value, '/^\d+ $/x');
        StrictAssert::allRegex([$value], '/^\d+$/');
    }
}

final class StrictAssert extends Assert
{
}
