<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\BuiltInSensitiveParameters;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionFunction;
use ReflectionFunctionAbstract;
use SensitiveParameter;

use function array_merge;
use function get_declared_classes;
use function get_declared_interfaces;
use function get_defined_functions;
use function sprintf;

final class BuiltInSensitiveParametersTest extends TestCase
{
    public function testIsSensitiveMatchesMarkedFunctionAndMethodParameters(): void
    {
        Assert::assertTrue($this->builtInSensitiveParameters()->isSensitive('password_hash', 'password'));
        Assert::assertTrue($this->builtInSensitiveParameters()->isSensitive('PDO::__construct', 'password'));
    }

    public function testIsSensitiveIgnoresTheCaseOfTheCallable(): void
    {
        Assert::assertTrue($this->builtInSensitiveParameters()->isSensitive('Password_Hash', 'password'));
        Assert::assertTrue($this->builtInSensitiveParameters()->isSensitive('pdo::__CONSTRUCT', 'password'));
    }

    public function testIsSensitiveRejectsUnmarkedParametersAndUnknownCallables(): void
    {
        Assert::assertFalse($this->builtInSensitiveParameters()->isSensitive('password_hash', 'algo'));
        Assert::assertFalse($this->builtInSensitiveParameters()->isSensitive('hash', 'data'));
        Assert::assertFalse($this->builtInSensitiveParameters()->isSensitive('PDO::__construct', 'dsn'));
    }

    public function testParameterNamesAreMatchedExactly(): void
    {
        Assert::assertFalse($this->builtInSensitiveParameters()->isSensitive('password_hash', 'Password'));
    }

    /** Fails when the running PHP marks a parameter the generated map lacks: bump the generator's refs and rerun it. */
    public function testEveryParameterTheRunningPhpMarksIsListed(): void
    {
        $missing = [];

        foreach (get_defined_functions()['internal'] as $function) {
            $reflectionFunction = new ReflectionFunction($function);

            $missing = array_merge($missing, $this->unlisted($function, $reflectionFunction));
        }

        foreach ([...get_declared_classes(), ...get_declared_interfaces()] as $class) {
            $reflectionClass = new ReflectionClass($class);

            if (! $reflectionClass->isInternal()) {
                continue;
            }

            foreach ($reflectionClass->getMethods() as $reflectionMethod) {
                if ($reflectionMethod->class !== $reflectionClass->getName()) {
                    continue;
                }

                $missing = array_merge(
                    $missing,
                    $this->unlisted($class . '::' . $reflectionMethod->getName(), $reflectionMethod),
                );
            }
        }

        Assert::assertSame([], $missing);
    }

    /** @return list<string> */
    private function unlisted(string $callable, ReflectionFunctionAbstract $reflectionFunctionAbstract): array
    {
        $unlisted = [];

        foreach ($reflectionFunctionAbstract->getParameters() as $reflectionParameter) {
            if (
                $reflectionParameter->getAttributes(SensitiveParameter::class) === []
                || $this->builtInSensitiveParameters()->isSensitive($callable, $reflectionParameter->getName())
            ) {
                continue;
            }

            $unlisted[] = sprintf('%s($%s)', $callable, $reflectionParameter->getName());
        }

        return $unlisted;
    }

    private function builtInSensitiveParameters(): BuiltInSensitiveParameters
    {
        return new BuiltInSensitiveParameters();
    }
}
