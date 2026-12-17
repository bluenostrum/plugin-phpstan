<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Construct;

use Bluenostrum\PhpStan\Rule\Construct\CatchThrowCollector;
use Bluenostrum\PhpStan\Rule\Construct\RequirePreviousExceptionPassRule;
use Bluenostrum\PhpStan\Tests\Rule\Fixture\Exception\UrlException;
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
#[CoversClass(CatchThrowCollector::class)]
final class RequirePreviousExceptionPassRuleTest extends RuleTestCase
{
    private const string NEW_URL_EXCEPTION = 'new ' . UrlException::class . '()';

    private const string NEW_UNKNOWN_URL_EXCEPTION = 'new Bluenostrum\PhpStan\Tests\Rule\Fixture\Exception'
        . '\UnknownUrlException()';

    private const string URL_EXCEPTION_INVALID = UrlException::class . '::invalid()';

    private const string UNDESCRIBED = 'the thrown expression';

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
        // constructor, factory or method with no parameter for the cause; a
        // project factory or method without one is still flagged, since it can
        // gain one, as is an unknown class or method. Every branch of a ternary or match is judged on its own.
        // A call is named in the message unless its class, method or function
        // is dynamic.
        $this->analyse(
            [__DIR__ . '/../Fixture/Exception/RequirePreviousExceptionPassFixture.php'],
            [
                [$this->message('e', self::NEW_URL_EXCEPTION), 21],
                [$this->message('e', self::NEW_URL_EXCEPTION), 30],
                [$this->message('e', self::URL_EXCEPTION_INVALID), 39],
                [$this->message('e', self::NEW_URL_EXCEPTION), 48],
                [$this->message('e', self::NEW_URL_EXCEPTION), 58],
                [$this->message('e', self::NEW_URL_EXCEPTION), 68],
                [$this->message('e', self::NEW_URL_EXCEPTION), 77],
                [$this->message('e', self::NEW_URL_EXCEPTION), 89],
                [$this->message('e', self::NEW_URL_EXCEPTION), 99],
                [
                    sprintf(
                        'Caught %s|%s is not passed as previous to %s; capture it in a variable and pass it'
                        . ' so the cause is not lost.',
                        InvalidArgumentException::class,
                        LogicException::class,
                        self::NEW_URL_EXCEPTION,
                    ),
                    111,
                ],
                [$this->message('inner', self::NEW_URL_EXCEPTION), 123],
                [$this->message('e', self::NEW_URL_EXCEPTION), 216],
                [$this->message('e', self::NEW_URL_EXCEPTION), 225],
                [$this->message('e', self::NEW_URL_EXCEPTION), 237],
                [$this->message('e', self::URL_EXCEPTION_INVALID), 237],
                [$this->message('e', self::NEW_URL_EXCEPTION), 250],
                [$this->message('e', self::URL_EXCEPTION_INVALID), 253],
                [$this->message('e', self::NEW_URL_EXCEPTION), 262],
                [$this->message('e', 'failure()'), 271],
                [$this->message('e', self::UNDESCRIBED), 281],
                [$this->message('e', 'Bluenostrum\PhpStan\Tests\Rule\Fixture\Exception\url_exception()'), 317],
                [$this->message('e', 'unknown_url_exception()'), 326],
                [$this->message('e', self::UNDESCRIBED), 336],
                [$this->message('e', self::UNDESCRIBED), 345],
                [$this->message('e', self::UNDESCRIBED), 354],
                [$this->message('e', self::NEW_UNKNOWN_URL_EXCEPTION), 363],
                [$this->message('e', UrlException::class . '::unknown()'), 372],
            ],
        );
    }
}
