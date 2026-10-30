<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Regex;

final class DollarEdgeCases
{
    public const string SEPARATOR = '/^x$/',
        FIRST_PATTERN = '/^a$/',
        SECOND_PATTERN = '/^b$/';

    public function check(string $value, bool $strict): void
    {
        preg_match($this->PATTERN(), $value);
        preg_match($strict ? '/^a$/' : '/^b$/', $value);
        preg_match(' /^\d+$/', $value);
        preg_match('/^name$/', $value);
        preg_match('/^\d+$ /x', $value);
        preg_match('/\d+$/', $value);
    }

    /** @return '/^\d+$/' */
    private function PATTERN(): string
    {
        return '/^\d+$/';
    }
}
