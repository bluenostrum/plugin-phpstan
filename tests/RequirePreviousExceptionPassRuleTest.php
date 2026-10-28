<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\RequirePreviousExceptionPassRule;
use Bluenostrum\PhpStan\Tests\Rule\Data\Exception\UrlException;
use InvalidArgumentException;
use LogicException;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

use function sprintf;

/** @extends RuleTestCase<RequirePreviousExceptionPassRule> */
final class RequirePreviousExceptionPassRuleTest extends RuleTestCase
{
    private const string NEW_URL_EXCEPTION = 'new ' . UrlException::class . '()';

    #[Override]
    protected function getRule(): Rule
    {
        return new RequirePreviousExceptionPassRule(
            reflectionProvider: $this->createReflectionProvider(),
        );
    }

    public function testThrowsFromACatchThatDoNotReceiveTheCaughtExceptionAreFlagged(): void
    {
        // Chaining by position, by name or through a factory passes, as do a
        // rethrow, another variable, a closure's throw, a nested catch that
        // chains its own exception and a throw outside any catch.
        $this->analyse(
            [__DIR__ . '/../data/Exception/RequirePreviousExceptionPassFixture.php'],
            [
                [$this->message('e', self::NEW_URL_EXCEPTION), 18],
                [$this->message('e', self::NEW_URL_EXCEPTION), 27],
                [$this->message('e', UrlException::class . '::invalid()'), 36],
                [$this->message('e', self::NEW_URL_EXCEPTION), 45],
                [$this->message('e', self::NEW_URL_EXCEPTION), 55],
                [$this->message('e', self::NEW_URL_EXCEPTION), 65],
                [$this->message('e', self::NEW_URL_EXCEPTION), 74],
                [$this->message('e', self::NEW_URL_EXCEPTION), 86],
                [$this->message('e', self::NEW_URL_EXCEPTION), 96],
                [
                    sprintf(
                        'Caught %s|%s is not passed as previous to %s; capture it in a variable and pass it'
                        . ' so the cause is not lost.',
                        InvalidArgumentException::class,
                        LogicException::class,
                        self::NEW_URL_EXCEPTION,
                    ),
                    108,
                ],
                [$this->message('inner', self::NEW_URL_EXCEPTION), 120],
            ],
        );
    }

    private function message(string $variable, string $thrown): string
    {
        return sprintf(
            'Exception $%s is not passed as previous to %s; pass it so the cause is not lost.',
            $variable,
            $thrown,
        );
    }
}
