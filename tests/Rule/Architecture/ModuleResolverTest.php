<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Architecture;

use Bluenostrum\PhpStan\Rule\Architecture\ModuleResolver;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

#[CoversClass(ModuleResolver::class)]
final class ModuleResolverTest extends TestCase
{
    private function moduleResolver(): ModuleResolver
    {
        return new ModuleResolver(rootNamespace: 'App');
    }

    #[TestDox('isWithinRoot() accepts names under the root')]
    public function testIsWithinRootAcceptsNamesUnderTheRoot(): void
    {
        Assert::assertTrue($this->moduleResolver()->isWithinRoot('App\Billing\Invoice'));
    }

    #[TestDox('isWithinRoot() rejects foreign roots and prefix near misses')]
    public function testIsWithinRootRejectsForeignRootsAndPrefixNearMisses(): void
    {
        Assert::assertFalse($this->moduleResolver()->isWithinRoot('Vendor\Billing\Invoice'));

        Assert::assertFalse($this->moduleResolver()->isWithinRoot('AppKit\Billing\Invoice'));

        Assert::assertFalse($this->moduleResolver()->isWithinRoot('App'));
    }

    #[TestDox('moduleOf() returns null outside the root or at module depth')]
    public function testModuleOfReturnsNullOutsideTheRootOrAtModuleDepth(): void
    {
        Assert::assertNull($this->moduleResolver()->moduleOf('Vendor\Billing\Invoice'));

        Assert::assertNull($this->moduleResolver()->moduleOf('App\Billing'));

        Assert::assertNull($this->moduleResolver()->moduleOf('App'));
    }

    #[TestDox('moduleOf() returns the first segment below the root')]
    public function testModuleOfReturnsTheFirstSegmentBelowTheRoot(): void
    {
        Assert::assertSame('Billing', $this->moduleResolver()->moduleOf('App\Billing\Invoice'));

        Assert::assertSame('Billing', $this->moduleResolver()->moduleOf('App\Billing\Service\Gateway'));
    }

    #[TestDox('segmentsBelowRoot() lists segments and is empty outside the root')]
    public function testSegmentsBelowRootListsSegmentsAndIsEmptyOutsideTheRoot(): void
    {
        Assert::assertSame(
            ['Billing', 'Service', 'Gateway'],
            $this->moduleResolver()->segmentsBelowRoot('App\Billing\Service\Gateway'),
        );

        Assert::assertSame([], $this->moduleResolver()->segmentsBelowRoot('Vendor\Billing\Invoice'));
    }
}
