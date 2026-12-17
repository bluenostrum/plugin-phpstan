<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Security;

use Bluenostrum\PhpStan\Rule\Security\BuiltInSensitiveParameters;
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

            $missing = array_merge($missing, $this->unlisted(null, $reflectionFunction));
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

                $missing = array_merge($missing, $this->unlisted($class, $reflectionMethod));
            }
        }

        Assert::assertSame([], $missing);
    }

    #[TestDox('isSensitiveFunctionParameter() ignores the case of the function')]
    public function testIsSensitiveFunctionParameterIgnoresTheCaseOfTheFunction(): void
    {
        $map = $this->builtInSensitiveParameters();

        Assert::assertTrue($map->isSensitiveFunctionParameter('Password_Hash', 'password'));
    }

    #[TestDox('isSensitiveFunctionParameter() matches a marked parameter')]
    public function testIsSensitiveFunctionParameterMatchesAMarkedParameter(): void
    {
        $map = $this->builtInSensitiveParameters();

        Assert::assertTrue($map->isSensitiveFunctionParameter('password_hash', 'password'));
    }

    #[TestDox('isSensitiveFunctionParameter() rejects unmarked parameters, unknown functions and methods')]
    public function testIsSensitiveFunctionParameterRejectsUnmarkedParametersUnknownFunctionsAndMethods(): void
    {
        $map = $this->builtInSensitiveParameters();

        Assert::assertFalse($map->isSensitiveFunctionParameter('password_hash', 'algo'));

        Assert::assertFalse($map->isSensitiveFunctionParameter('hash', 'data'));

        Assert::assertFalse($map->isSensitiveFunctionParameter('connect', 'password'));
    }

    #[TestDox('isSensitiveMethodParameter() ignores the case of the class and the method')]
    public function testIsSensitiveMethodParameterIgnoresTheCaseOfTheClassAndTheMethod(): void
    {
        $map = $this->builtInSensitiveParameters();

        Assert::assertTrue($map->isSensitiveMethodParameter('pdo', '__CONSTRUCT', 'password'));
    }

    #[TestDox('isSensitiveMethodParameter() matches a marked parameter')]
    public function testIsSensitiveMethodParameterMatchesAMarkedParameter(): void
    {
        $map = $this->builtInSensitiveParameters();

        Assert::assertTrue($map->isSensitiveMethodParameter('PDO', '__construct', 'password'));
    }

    #[TestDox('isSensitiveMethodParameter() rejects unmarked parameters, unknown methods, classes and functions')]
    public function testIsSensitiveMethodParameterRejectsUnmarkedParametersUnknownMethodsClassesAndFunctions(): void
    {
        $map = $this->builtInSensitiveParameters();

        Assert::assertFalse($map->isSensitiveMethodParameter('PDO', '__construct', 'dsn'));

        Assert::assertFalse($map->isSensitiveMethodParameter('PDO', 'prepare', 'query'));

        Assert::assertFalse($map->isSensitiveMethodParameter('mysqli_stmt', 'connect', 'password'));

        Assert::assertFalse($map->isSensitiveMethodParameter('password_hash', 'password_hash', 'password'));
    }

    #[TestDox('Parameter names are matched exactly')]
    public function testParameterNamesAreMatchedExactly(): void
    {
        $map = $this->builtInSensitiveParameters();

        Assert::assertFalse($map->isSensitiveFunctionParameter('password_hash', 'Password'));

        Assert::assertFalse($map->isSensitiveMethodParameter('PDO', '__construct', 'Password'));
    }

    /**
     * The marked parameters of a built-in function, or of a method of $class, that the map lacks.
     *
     * @return list<string>
     */
    private function unlisted(string|null $class, ReflectionFunctionAbstract $reflectionFunctionAbstract): array
    {
        $unlisted = [];

        $name = $reflectionFunctionAbstract->getName();

        foreach ($reflectionFunctionAbstract->getParameters() as $reflectionParameter) {
            $parameter = $reflectionParameter->getName();

            $listed = $class === null
                ? $this->builtInSensitiveParameters()->isSensitiveFunctionParameter($name, $parameter)
                : $this->builtInSensitiveParameters()->isSensitiveMethodParameter($class, $name, $parameter);

            if ($reflectionParameter->getAttributes(SensitiveParameter::class) === [] || $listed) {
                continue;
            }

            $unlisted[] = $class === null
                ? sprintf('%s($%s)', $name, $parameter)
                : sprintf('%s->%s($%s)', $class, $name, $parameter);
        }

        return $unlisted;
    }
}
