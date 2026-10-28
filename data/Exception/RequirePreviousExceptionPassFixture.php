<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\Exception;

use Doctrine\ORM\EntityNotFoundException;
use InvalidArgumentException;
use LogicException;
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

    private function parse(): string
    {
        return 'parsed';
    }
}
