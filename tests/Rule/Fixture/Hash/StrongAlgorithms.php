<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Hash;

final class StrongAlgorithms
{
    public function strong(string $data): string
    {
        return hash('sha256', $data);
    }

    public function unresolved(string $algorithm, string $data): string
    {
        return hash($algorithm, $data);
    }

    public function firstClassCallable(): string
    {
        return hash(...)('md5', 'data');
    }

    public function dynamicCall(string $function, string $data): string
    {
        return $function('md5', $data);
    }

    public function otherFunction(): string
    {
        return strtolower('md5');
    }

    public function noAlgorithm(string $data): string
    {
        return hash(data: $data);
    }
}
