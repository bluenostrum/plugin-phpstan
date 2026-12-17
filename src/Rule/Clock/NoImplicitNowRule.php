<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Clock;

use Bluenostrum\PhpStan\Rule\BuildingBlock\InterfaceExemption;
use DateTimeInterface;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\ObjectType;
use Psr\Clock\ClockInterface;

use function array_all;
use function date_parse;
use function sprintf;

/**
 * Forbids building a date from the system clock: `new DateTimeImmutable()`,
 * `new DateTimeImmutable(null)`, `new DateTimeImmutable('now')` and any string PHP
 * resolves against the current date, such as `'today'`, `'+1 day'` or `'12:00'`.
 *
 * Code that reads the clock directly cannot be tested at a fixed instant; it
 * takes a PSR-20 `ClockInterface`, or the instant itself, instead. `time()` and
 * `microtime()` are reported by `bluenostrum.function.clock`.
 *
 * A class implementing `Psr\Clock\ClockInterface` is exempt: a clock has to
 * read the system clock somewhere, and no ignore entry is needed for it. Any
 * class implementing `DateTimeInterface` is matched, so `DateTime`, its
 * immutable sibling and their subclasses are. The first argument is read as
 * the positional one or as `datetime:`; it is flagged when absent, `null`, the
 * empty string, or a constant string that `date_parse()` reads without error and
 * without a year: `'now'`, a time, a weekday or a relative date, which take the
 * date from the clock (PHP fills the month and day in whenever it reads a year).
 * A string with a year passes, relative parts included (`'2026-01-01 +1 day'`),
 * as does one `date_parse()` rejects, which the constructor throws on, and any
 * value PHPStan cannot resolve.
 *
 * @implements Rule<New_>
 */
final readonly class NoImplicitNowRule implements Rule
{
    private const string IDENTIFIER = 'bluenostrum.clock.implicitNow';

    private const string CLOCK_INTERFACE = ClockInterface::class;

    private InterfaceExemption $exemption;

    public function __construct()
    {
        $this->exemption = new InterfaceExemption([self::CLOCK_INTERFACE]);
    }

    private function datetime(New_ $new): Arg|null
    {
        foreach ($new->getArgs() as $index => $arg) {
            $matches = $arg->name instanceof Identifier
                ? $arg->name->toString() === 'datetime'
                : $index === 0;

            if ($matches) {
                return $arg;
            }
        }

        return null;
    }

    #[Override]
    public function getNodeType(): string
    {
        return New_::class;
    }

    private function isNow(Arg|null $datetime, Scope $scope): bool
    {
        if (! $datetime instanceof Arg) {
            return true;
        }

        $type = $scope->getType($datetime->value);

        if ($type->isNull()->yes()) {
            return true;
        }

        $strings = $type->getConstantStrings();

        if ($strings === []) {
            return false;
        }

        return array_all(
            $strings,
            static fn (ConstantStringType $string): bool => self::readsClock($string->getValue()),
        );
    }

    /**
     * @param New_ $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (! $node->class instanceof Name || $this->exemption->exempts($scope)) {
            return [];
        }

        $isDate = new ObjectType(DateTimeInterface::class)
            ->isSuperTypeOf(new ObjectType($scope->resolveName($node->class)))
            ->yes();

        if (! $isDate || ! $this->isNow($this->datetime($node), $scope)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'new %s() reads the system clock. Inject a PSR-20 ClockInterface, or pass the instant, instead.',
                $node->class->getLast(),
            ))->identifier(self::IDENTIFIER)->build(),
        ];
    }

    /** Whether PHP takes the date of $datetime from the clock. */
    private static function readsClock(string $datetime): bool
    {
        if ($datetime === '') {
            return true;
        }

        $parsed = date_parse($datetime);

        if (($parsed['year'] ?? null) !== false) {
            return false;
        }

        return ($parsed['error_count'] ?? null) === 0;
    }
}
