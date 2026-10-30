<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Regex;

use Webmozart\Assert\Assert;

final class DollarWithEndOnly
{
    public const string PATTERN = '/^[a-z]+$/D';

    public const string LINE_PATTERN = '/^[a-z]+$/m';

    public const string SEPARATOR = '/^[a-z]+$/';

    public function check(string $value, string $dynamic): void
    {
        preg_match('/^\d+$/D', $value);
        preg_match('/^\d+\z/', $value);
        preg_match('/price: \d+\$/', $value);
        preg_match('/^\d+$/m', $value);
        preg_match('/^\d+/', $value);
        preg_match($dynamic, $value);
        preg_replace('/^\d+$/', '', $value);
        Assert::regex($value, '/^\d+$/D');
        Assert::notRegex($value, '/^\d+$/');
        Assert::string('/^\d+$/');
    }
}
