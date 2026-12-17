<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\BuildingBlock;

use Bluenostrum\PhpStan\Rule\BuildingBlock\AttributeTargetRule;
use Bluenostrum\PhpStan\Tests\Rule\Fixture\AttributeTarget\AccessControl;
use Bluenostrum\PhpStan\Tests\Rule\Fixture\AttributeTarget\Authenticated;
use Bluenostrum\PhpStan\Tests\Rule\Fixture\AttributeTarget\Message;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

use function sprintf;

/** @extends RuleTestCase<AttributeTargetRule> */
#[CoversClass(AttributeTargetRule::class)]
final class AttributeTargetRuleTest extends RuleTestCase
{
    private const string DATA_NAMESPACE = 'Bluenostrum\PhpStan\Tests\Rule\Fixture\AttributeTarget\\';

    /** @var class-string */
    private string $attributeClass = AccessControl::class;

    private function fixture(string $class): string
    {
        return __DIR__ . '/../Fixture/AttributeTarget/' . $class . '.php';
    }

    #[Override]
    protected function getRule(): Rule
    {
        return new AttributeTargetRule(
            reflectionProvider: $this->createReflectionProvider(),
            attributeClass: $this->attributeClass,
            requiredInterface: Message::class,
        );
    }

    private function notConcrete(string $class, string $kind): string
    {
        return sprintf(
            '#[Authenticated] may only be declared on a concrete class implementing %s; %s%s is %s.',
            Message::class,
            self::DATA_NAMESPACE,
            $class,
            $kind,
        );
    }

    private function notImplementing(string $attribute, string $class): string
    {
        return sprintf(
            '#[%s] may only be declared on a class implementing %s; %s%s does not.',
            $attribute,
            Message::class,
            self::DATA_NAMESPACE,
            $class,
        );
    }

    #[TestDox('A class reflection cannot locate is not checked')]
    public function testAClassReflectionCannotLocateIsNotChecked(): void
    {
        $this->analyse([$this->fixture('UnlocatableService')], []);
    }

    #[TestDox('A matching attribute declared after an unrelated one is still checked')]
    public function testAMatchingAttributeDeclaredAfterAnUnrelatedOneIsStillChecked(): void
    {
        $this->analyse(
            [$this->fixture('UnrelatedFirstService')],
            [
                [$this->notImplementing('Authenticated', 'UnrelatedFirstService'), 7],
            ],
        );
    }

    #[TestDox('An attribute class restricts only itself')]
    public function testAnAttributeClassRestrictsOnlyItself(): void
    {
        $this->attributeClass = Authenticated::class;

        $this->analyse(
            [
                $this->fixture('Anonymous'),
                $this->fixture('MiscasedService'),
                $this->fixture('DoublyAnnotatedService'),
            ],
            [
                [$this->notImplementing('Authenticated', 'DoublyAnnotatedService'), 7],
            ],
        );
    }

    #[TestDox('Anonymous classes carrying the attribute are not checked')]
    public function testAnonymousClassesCarryingTheAttributeAreNotChecked(): void
    {
        $this->analyse([$this->fixture('AnonymousClassFactory')], []);
    }

    #[TestDox('A parent type restricts every attribute extending it')]
    public function testAParentTypeRestrictsEveryAttributeExtendingIt(): void
    {
        // A miscased reference is reported under its canonical name, and each
        // matching attribute on a class is reported separately. The attribute
        // file is analysed so the miscased name resolves as in a real run: the
        // PSR-4 autoloader the test falls back to is case-sensitive.
        $this->analyse(
            [
                $this->fixture('Anonymous'),
                $this->fixture('AuthenticatedService'),
                $this->fixture('MiscasedService'),
                $this->fixture('DoublyAnnotatedService'),
            ],
            [
                [$this->notImplementing('Authenticated', 'AuthenticatedService'), 7],
                [$this->notImplementing('Anonymous', 'MiscasedService'), 7],
                [$this->notImplementing('Authenticated', 'DoublyAnnotatedService'), 7],
                [$this->notImplementing('Anonymous', 'DoublyAnnotatedService'), 7],
            ],
        );
    }

    #[TestDox('Classes implementing the interface may carry the attribute')]
    public function testClassesImplementingTheInterfaceMayCarryTheAttribute(): void
    {
        // Direct and inherited (sub-interface) implementations both qualify;
        // unrelated attributes and unannotated classes are ignored.
        $this->analyse(
            [
                $this->fixture('AuthenticatedMessage'),
                $this->fixture('AnonymousCommand'),
                $this->fixture('UnrelatedService'),
                $this->fixture('PlainService'),
            ],
            [],
        );
    }

    #[TestDox('Non-concrete declarations carrying the attribute are flagged')]
    public function testNonConcreteDeclarationsCarryingTheAttributeAreFlagged(): void
    {
        // Attributes are not inherited, so even an abstract class or interface
        // extending the required interface is a misplaced target.
        $this->analyse(
            [
                $this->fixture('AbstractMessage'),
                $this->fixture('AuthenticatedContract'),
                $this->fixture('AuthenticatedBehaviour'),
            ],
            [
                [$this->notConcrete('AbstractMessage', 'abstract'), 7],
                [$this->notConcrete('AuthenticatedContract', 'an interface'), 7],
                [$this->notConcrete('AuthenticatedBehaviour', 'a trait'), 7],
            ],
        );
    }
}
