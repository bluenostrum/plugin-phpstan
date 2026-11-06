<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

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

use function array_all;
use function in_array;
use function sprintf;
use function strtolower;
use function trim;

/**
 * Forbids building a date from the system clock: `new DateTimeImmutable()`,
 * `new DateTimeImmutable(null)` and `new DateTimeImmutable('now')`.
 *
 * Code that reads the clock directly cannot be tested at a fixed instant; it
 * takes a PSR-20 `ClockInterface`, or the instant itself, instead. `time()` and
 * `microtime()` are reported by `bluenostrum.clock.forbidden`.
 *
 * Any class implementing `DateTimeInterface` is matched, so `DateTime`, its
 * immutable sibling and their subclasses are. The first argument is read as
 * the positional one or as `datetime:`; it is flagged when absent, `null`, or
 * a constant `'now'` (any case, surrounding whitespace ignored) or empty
 * string. Any other value, including one PHPStan cannot resolve, is accepted.
 *
 * @implements Rule<New_>
 */
final readonly class NoImplicitNowRule implements Rule
{
    private const string IDENTIFIER = 'bluenostrum.clock.implicitNow';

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
            static fn (ConstantStringType $string): bool => in_array(
                strtolower(trim($string->getValue())),
                ['', 'now'],
                true,
            ),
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
        if (! $node->class instanceof Name) {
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
}
