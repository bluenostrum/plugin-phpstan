<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture;

final class ReturnByReferenceClass
{
    /** @var list<int> */
    private array $values = [];

    /** @return list<int> */
    public function &method(): array
    {
        return $this->values;
    }

    /** @return list<int> */
    public function plain(): array
    {
        return $this->values;
    }

    public function closure(): callable
    {
        return static function &(): array {
            static $values = [];

            return $values;
        };
    }
}
