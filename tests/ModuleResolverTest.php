<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\ModuleResolver;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\TestCase;

final class ModuleResolverTest extends TestCase
{
    public function testIsWithinRootAcceptsNamesUnderTheRoot(): void
    {
        Assert::assertTrue($this->moduleResolver()->isWithinRoot('App\Billing\Invoice'));
    }

    public function testIsWithinRootRejectsForeignRootsAndPrefixNearMisses(): void
    {
        Assert::assertFalse($this->moduleResolver()->isWithinRoot('Vendor\Billing\Invoice'));
        Assert::assertFalse($this->moduleResolver()->isWithinRoot('AppKit\Billing\Invoice'));
        Assert::assertFalse($this->moduleResolver()->isWithinRoot('App'));
    }

    public function testModuleOfReturnsTheFirstSegmentBelowTheRoot(): void
    {
        Assert::assertSame('Billing', $this->moduleResolver()->moduleOf('App\Billing\Invoice'));
        Assert::assertSame('Billing', $this->moduleResolver()->moduleOf('App\Billing\Service\Gateway'));
    }

    public function testModuleOfReturnsNullOutsideTheRootOrAtModuleDepth(): void
    {
        Assert::assertNull($this->moduleResolver()->moduleOf('Vendor\Billing\Invoice'));
        Assert::assertNull($this->moduleResolver()->moduleOf('App\Billing'));
        Assert::assertNull($this->moduleResolver()->moduleOf('App'));
    }

    public function testSegmentsBelowRootListsSegmentsAndIsEmptyOutsideTheRoot(): void
    {
        Assert::assertSame(
            ['Billing', 'Service', 'Gateway'],
            $this->moduleResolver()->segmentsBelowRoot('App\Billing\Service\Gateway'),
        );
        Assert::assertSame([], $this->moduleResolver()->segmentsBelowRoot('Vendor\Billing\Invoice'));
    }

    private function moduleResolver(): ModuleResolver
    {
        return new ModuleResolver(rootNamespace: 'App');
    }
}
