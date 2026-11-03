<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\BuiltInSensitiveParameters;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;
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

#[CoversClass(BuiltInSensitiveParameters::class)]
final class BuiltInSensitiveParametersTest extends TestCase
{
    private function builtInSensitiveParameters(): BuiltInSensitiveParameters
    {
        return new BuiltInSensitiveParameters();
    }

    private function isCovered(string|false $extension): bool
    {
        return $extension !== false && $this->builtInSensitiveParameters()->coversExtension($extension);
    }

    #[TestDox('coversExtension() accepts php-src extensions under the names PHP reports')]
    public function testCoversExtensionAcceptsPhpSrcExtensionsUnderTheNamesPhpReports(): void
    {
        Assert::assertTrue($this->builtInSensitiveParameters()->coversExtension('standard'));

        Assert::assertTrue($this->builtInSensitiveParameters()->coversExtension('Core'));

        Assert::assertTrue($this->builtInSensitiveParameters()->coversExtension('SPL'));

        Assert::assertTrue($this->builtInSensitiveParameters()->coversExtension('Zend OPcache'));
    }

    #[TestDox('coversExtension() rejects PECL extensions and the php-src template')]
    public function testCoversExtensionRejectsPeclExtensionsAndThePhpSrcTemplate(): void
    {
        Assert::assertFalse($this->builtInSensitiveParameters()->coversExtension('redis'));

        Assert::assertFalse($this->builtInSensitiveParameters()->coversExtension('xdebug'));

        Assert::assertFalse($this->builtInSensitiveParameters()->coversExtension('skeleton'));

        Assert::assertFalse($this->builtInSensitiveParameters()->coversExtension('zend_test'));
    }

    /**
     * Fails when the running PHP marks a parameter the generated map lacks: bump the generator's refs and rerun it.
     * Extensions the map does not cover, PECL ones such as redis or imap, are skipped.
     */
    #[TestDox('Every parameter the running PHP marks in a covered extension is listed')]
    public function testEveryParameterTheRunningPhpMarksIsListed(): void
    {
        $missing = [];

        foreach (get_defined_functions()['internal'] as $function) {
            $reflectionFunction = new ReflectionFunction($function);

            if (! $this->isCovered($reflectionFunction->getExtensionName())) {
                continue;
            }

            $missing = array_merge($missing, $this->unlisted($function, $reflectionFunction));
        }

        foreach ([...get_declared_classes(), ...get_declared_interfaces()] as $class) {
            $reflectionClass = new ReflectionClass($class);

            if (! $reflectionClass->isInternal() || ! $this->isCovered($reflectionClass->getExtensionName())) {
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

    #[TestDox('isSensitive() ignores the case of the callable')]
    public function testIsSensitiveIgnoresTheCaseOfTheCallable(): void
    {
        Assert::assertTrue($this->builtInSensitiveParameters()->isSensitive('Password_Hash', 'password'));

        Assert::assertTrue($this->builtInSensitiveParameters()->isSensitive('pdo::__CONSTRUCT', 'password'));
    }

    #[TestDox('isSensitive() matches marked function and method parameters')]
    public function testIsSensitiveMatchesMarkedFunctionAndMethodParameters(): void
    {
        Assert::assertTrue($this->builtInSensitiveParameters()->isSensitive('password_hash', 'password'));

        Assert::assertTrue($this->builtInSensitiveParameters()->isSensitive('PDO::__construct', 'password'));
    }

    #[TestDox('isSensitive() rejects unmarked parameters and unknown callables')]
    public function testIsSensitiveRejectsUnmarkedParametersAndUnknownCallables(): void
    {
        Assert::assertFalse($this->builtInSensitiveParameters()->isSensitive('password_hash', 'algo'));

        Assert::assertFalse($this->builtInSensitiveParameters()->isSensitive('hash', 'data'));

        Assert::assertFalse($this->builtInSensitiveParameters()->isSensitive('PDO::__construct', 'dsn'));
    }

    #[TestDox('Parameter names are matched exactly')]
    public function testParameterNamesAreMatchedExactly(): void
    {
        Assert::assertFalse($this->builtInSensitiveParameters()->isSensitive('password_hash', 'Password'));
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
}
