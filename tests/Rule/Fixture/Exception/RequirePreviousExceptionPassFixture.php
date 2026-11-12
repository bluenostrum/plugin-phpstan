<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Exception;

use Doctrine\ORM\EntityNotFoundException;
use Doctrine\ORM\NoResultException;
use InvalidArgumentException;
use LogicException;
use PHPStan\PhpDocParser\Ast\Type\InvalidTypeNode;
use RuntimeException;

final class RequirePreviousExceptionPassFixture
{
    public function dropsTheCause(): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw new UrlException('Invalid URL');
        }
    }

    public function copiesOnlyTheMessage(): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw new UrlException($e->getMessage());
        }
    }

    public function callsAFactoryWithoutTheCause(): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw UrlException::invalid();
        }
    }

    public function wrapsTheCause(): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw new UrlException('Invalid URL', 0, UrlException::wrap($e));
        }
    }

    public function throwsConditionally(bool $strict): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            if ($strict) {
                throw new UrlException('Invalid URL');
            }
        }
    }

    public function dropsTheCauseInOneTernaryBranch(bool $strict): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw $strict ? new UrlException('Strict', 0, $e) : new UrlException('Lenient');
        }
    }

    public function dropsTheCauseInOneMatchArm(bool $strict): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw match ($strict) {
                true => new UrlException('Strict', previous: $e),
                false => new UrlException('Lenient'),
            };
        }
    }

    public function throwsFromAnExpression(string|null $fallback): string
    {
        try {
            return $this->parse();
        } catch (InvalidArgumentException $e) {
            return $fallback ?? throw new UrlException('Invalid URL');
        }
    }

    public function throwsFromANestedTry(): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            try {
                throw new UrlException('Invalid URL');
            } finally {
                $this->parse();
            }
        }
    }

    public function catchesWithoutAVariable(): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException | LogicException) {
            throw new UrlException('Invalid URL');
        }
    }

    public function dropsTheCauseInANestedCatch(): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            try {
                $this->parse();
            } catch (LogicException $inner) {
                throw new UrlException('Invalid URL');
            }
        }
    }

    public function chainsByPosition(): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw new UrlException('Invalid URL', 0, $e);
        }
    }

    public function chainsByName(): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException | LogicException $e) {
            throw new UrlException('Invalid URL', previous: $e);
        }
    }

    public function chainsThroughAFactory(): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw UrlException::fromException($e);
        }
    }

    public function rethrows(): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw $e;
        }
    }

    public function throwsAnotherVariable(RuntimeException $failure): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw $failure;
        }
    }

    public function throwsFromAClosure(): callable
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            return static fn () => throw new UrlException('Invalid URL');
        }

        return static fn () => null;
    }

    public function chainsTheInnerCauseInANestedCatch(): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            try {
                $this->parse();
            } catch (LogicException $inner) {
                throw new UrlException('Invalid URL', 0, $inner);
            }
        }
    }

    public function throwsOutsideACatch(): void
    {
        throw new UrlException('Invalid URL');
    }

    public function callsAVendorFactoryWithoutACauseParameter(): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw EntityNotFoundException::noIdentifierFound(self::class);
        }
    }

    public function dropsTheCauseInTheFirstTernaryBranch(bool $strict): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw $strict ? new UrlException('Strict') : new UrlException('Lenient', 0, $e);
        }
    }

    public function dropsTheCauseInTheFirstMatchArm(bool $strict): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw match ($strict) {
                true => new UrlException('Strict'),
                false => new UrlException('Lenient', previous: $e),
            };
        }
    }

    public function dropsTheCauseInEveryMatchArm(bool $strict): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw match ($strict) {
                true => new UrlException('Strict'),
                false => UrlException::invalid(),
            };
        }
    }

    public function dropsTheCauseTwice(bool $strict): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            if ($strict) {
                throw new UrlException('Strict');
            }

            throw UrlException::invalid();
        }
    }

    public function passesAnotherVariableAsPrevious(RuntimeException $failure): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw new UrlException('Invalid URL', 0, $failure);
        }
    }

    public function callsAProjectMethodWithoutTheCause(): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw $this->failure();
        }
    }

    /** @param class-string<UrlException> $exceptionClass */
    public function callsADynamicFactoryWithoutTheCause(string $exceptionClass): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw $exceptionClass::invalid();
        }
    }

    public function callsAVendorConstructorWithoutACauseParameter(): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw new NoResultException();
        }
    }

    public function callsAVendorMethodWithoutACauseParameter(InvalidTypeNode $invalidType): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw $invalidType->getException();
        }
    }

    public function callsANullsafeVendorMethodWithoutACauseParameter(InvalidTypeNode $invalidType): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw $invalidType?->getException();
        }
    }

    public function callsAFunctionWithoutTheCause(): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw url_exception();
        }
    }

    public function callsAnUnknownFunctionWithoutTheCause(): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw unknown_url_exception();
        }
    }

    /** @param callable(): UrlException $factory */
    public function callsADynamicFunctionWithoutTheCause(callable $factory): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw $factory();
        }
    }

    public function callsADynamicMethodWithoutTheCause(string $method): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw $this->$method();
        }
    }

    public function callsADynamicStaticMethodWithoutTheCause(string $method): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw UrlException::$method();
        }
    }

    public function constructsAnUnknownClassWithoutTheCause(): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw new UnknownUrlException();
        }
    }

    public function callsAnUnknownStaticMethodWithoutTheCause(): void
    {
        try {
            $this->parse();
        } catch (InvalidArgumentException $e) {
            throw UrlException::unknown();
        }
    }

    private function failure(): UrlException
    {
        return new UrlException('Invalid URL');
    }

    private function parse(): string
    {
        return 'parsed';
    }
}

function url_exception(): UrlException
{
    return new UrlException('Invalid URL');
}
