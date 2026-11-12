<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Regex;

final class DollarEdgeCasesPassing
{
    /** @param class-string<\Webmozart\Assert\Assert> $assert */
    public function check(string $value, string $assert): void
    {
        $assert::regex($value, '/^\d+$/');
        preg_match('/abc$$', $value);
        preg_match('/^\d+$ /', $value);
        preg_match('/\$/', $value);
        PatternValidator::regex($value, '/^\d+$/');
        preg_match('   ', $value);
        preg_match(...['/^\d+$/', $value]);
    }
}

final class PatternValidator
{
    public static function regex(string $value, string $pattern): bool
    {
        return preg_match($pattern, $value) === 1;
    }
}
