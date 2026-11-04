<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests;

use Bluenostrum\Composer\Project;
use Bluenostrum\PhpStan\PackageExtensions;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[CoversClass(PackageExtensions::class)]
final class PackageExtensionsTest extends TestCase
{
    /** Asserts that reading the installed packages' extensions is refused with exactly this message. */
    private function assertRefused(TemporaryProject $project, string $message): void
    {
        try {
            PackageExtensions::of(Project::at($project->root));

            Assert::fail('No exception was thrown.');
        } catch (RuntimeException $runtimeException) {
            Assert::assertSame($message, $runtimeException->getMessage());
        }
    }

    /** @return iterable<string, array{mixed, string}> the include and how the refusal quotes it */
    public static function provideRefusedExtensions(): iterable
    {
        yield 'no .neon file' => ['src/Rule.php', '"src/Rule.php"'];

        yield 'climbing out of the package' => ['../other/extension.neon', '"../other/extension.neon"'];

        yield 'absolute' => ['/tmp/extension.neon', '"/tmp/extension.neon"'];

        yield 'the package itself' => ['.', '"."'];

        yield 'no string' => [['extension.neon'], '["extension.neon"]'];
    }

    #[TestDox('A project without installed packages has no package extensions')]
    public function testHasNoneWithoutInstalledPackages(): void
    {
        $project = new TemporaryProject();

        $project->composer([]);

        Assert::assertSame([], PackageExtensions::of(Project::at($project->root)));
    }

    #[TestDox('The extensions are what the bluenostrum packages but this one declare, keyed to each')]
    public function testReadsTheExtensions(): void
    {
        $project = new TemporaryProject();

        $project->composer([]);

        foreach (['framework/extension.neon', 'framework/rules/ddd.neon', 'utility/./phpstan.neon'] as $file) {
            $project->write('vendor/bluenostrum/' . $file);
        }

        $project->installed([
            [
                'name' => 'bluenostrum/framework',
                'extra' => ['phpstan' => ['includes' => ['extension.neon', 'rules/ddd.neon']]],
            ],
            ['name' => 'bluenostrum/plugin-phpstan', 'extra' => ['phpstan' => ['includes' => ['extension.neon']]]],
            ['name' => 'phpstan/phpstan-strict-rules', 'extra' => ['phpstan' => ['includes' => ['rules.neon']]]],
            ['name' => 'bluenostrum/plugin-phpcs', 'extra' => ['phpstan' => 'none']],
            ['name' => 'bluenostrum/plugin-rector'],
            ['extra' => ['phpstan' => ['includes' => ['extension.neon']]]],
            ['name' => 1],
            ['name' => 'bluenostrum/utility', 'extra' => ['phpstan' => ['includes' => ['./phpstan.neon']]]],
        ]);

        Assert::assertSame(
            [
                'vendor/bluenostrum/framework/extension.neon' => 'bluenostrum/framework',
                'vendor/bluenostrum/framework/rules/ddd.neon' => 'bluenostrum/framework',
                'vendor/bluenostrum/utility/phpstan.neon' => 'bluenostrum/utility',
            ],
            PackageExtensions::of(Project::at($project->root)),
        );
    }

    #[TestDox('The extensions lie in the vendor directory composer.json configures')]
    public function testReadsTheExtensionsFromTheConfiguredVendorDirectory(): void
    {
        $project = new TemporaryProject();

        $project->composer(['config' => ['vendor-dir' => 'lib']]);

        $project->write('lib/bluenostrum/framework/extension.neon');

        $project->write(
            'lib/composer/installed.json',
            '{"packages": [{"name": "bluenostrum/framework", "extra": {"phpstan": {"includes": ["extension.neon"]}}}]}',
        );

        Assert::assertSame(
            ['lib/bluenostrum/framework/extension.neon' => 'bluenostrum/framework'],
            PackageExtensions::of(Project::at($project->root)),
        );
    }

    #[TestDox('An extension that does not exist is refused')]
    public function testRefusesAMissingExtension(): void
    {
        $project = new TemporaryProject();

        $project->composer([]);

        $project->installed([
            ['name' => 'bluenostrum/framework', 'extra' => ['phpstan' => ['includes' => ['extension.neon']]]],
        ]);

        $this->assertRefused(
            $project,
            'bluenostrum/framework declares vendor/bluenostrum/framework/extension.neon under extra.phpstan.includes,'
            . ' which does not exist: reinstall it.',
        );
    }

    #[DataProvider('provideRefusedExtensions')]
    #[TestDox('An extension that is no .neon file inside the package is refused: $_dataName')]
    public function testRefusesAnExtensionOutsideThePackage(mixed $include, string $quoted): void
    {
        $project = new TemporaryProject();

        $project->composer([]);

        $project->write('vendor/bluenostrum/framework/src/Rule.php');

        $project->installed([
            ['name' => 'bluenostrum/framework', 'extra' => ['phpstan' => ['includes' => [$include]]]],
        ]);

        $this->assertRefused(
            $project,
            'bluenostrum/framework declares ' . $quoted
            . ' under extra.phpstan.includes, which is no .neon file inside the package: update or reinstall it.',
        );
    }
}
