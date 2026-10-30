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
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

use function sprintf;

/** @extends RuleTestCase<RequirePreviousExceptionPassRule> */
#[CoversClass(RequirePreviousExceptionPassRule::class)]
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

    private function message(string $variable, string $thrown): string
    {
        return sprintf(
            'Exception $%s is not passed as previous to %s; pass it so the cause is not lost.',
            $variable,
            $thrown,
        );
    }

    #[TestDox('Throws from a catch that do not receive the caught exception are flagged')]
    public function testThrowsFromACatchThatDoNotReceiveTheCaughtExceptionAreFlagged(): void
    {
        // Chaining by position, by name or through a factory passes, as do a
        // rethrow, another variable, a closure's throw, a nested catch that
        // chains its own exception, a throw outside any catch and a vendor
        // factory with no parameter for the cause; a project factory without
        // one is still flagged, since it can gain one.
        $this->analyse(
            [__DIR__ . '/../data/Exception/RequirePreviousExceptionPassFixture.php'],
            [
                [$this->message('e', self::NEW_URL_EXCEPTION), 19],
                [$this->message('e', self::NEW_URL_EXCEPTION), 28],
                [$this->message('e', UrlException::class . '::invalid()'), 37],
                [$this->message('e', self::NEW_URL_EXCEPTION), 46],
                [$this->message('e', self::NEW_URL_EXCEPTION), 56],
                [$this->message('e', self::NEW_URL_EXCEPTION), 66],
                [$this->message('e', self::NEW_URL_EXCEPTION), 75],
                [$this->message('e', self::NEW_URL_EXCEPTION), 87],
                [$this->message('e', self::NEW_URL_EXCEPTION), 97],
                [
                    sprintf(
                        'Caught %s|%s is not passed as previous to %s; capture it in a variable and pass it'
                        . ' so the cause is not lost.',
                        InvalidArgumentException::class,
                        LogicException::class,
                        self::NEW_URL_EXCEPTION,
                    ),
                    109,
                ],
                [$this->message('inner', self::NEW_URL_EXCEPTION), 121],
            ],
        );
    }
}
