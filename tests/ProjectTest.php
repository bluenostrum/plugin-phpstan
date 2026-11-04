<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests;

use Bluenostrum\PhpStan\Project;
use JsonException;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function chmod;
use function sprintf;

#[CoversClass(Project::class)]
final class ProjectTest extends TestCase
{
    /**
     * Asserts that reading the installed packages' extensions is refused with exactly this message.
     */
    private function assertPackageExtensionsRefused(TemporaryProject $project, string $message): void
    {
        try {
            Project::at($project->root)->packageExtensions();

            Assert::fail('No exception was thrown.');
        } catch (RuntimeException $runtimeException) {
            Assert::assertSame($message, $runtimeException->getMessage());
        }
    }

    /** @return iterable<string, array{string, string|null}> */
    public static function providePaths(): iterable
    {
        yield 'plain' => ['src', 'src'];

        yield 'dot prefix and trailing slash' => ['./src/', 'src'];

        yield 'dot segment inside' => ['src/./Legacy', 'src/Legacy'];

        yield 'backslashes' => ['src\\Legacy', 'src/Legacy'];

        yield 'the root' => ['.', ''];

        yield 'absolute' => ['/tmp/src', null];

        yield 'climbing out' => ['src/../..', null];
    }

    /** @return iterable<string, array{mixed, string}> the include and how the refusal quotes it */
    public static function provideRefusedPackageExtensions(): iterable
    {
        yield 'no .neon file' => ['src/Rule.php', '"src/Rule.php"'];

        yield 'climbing out of the package' => ['../other/extension.neon', '"../other/extension.neon"'];

        yield 'absolute' => ['/tmp/extension.neon', '"/tmp/extension.neon"'];

        yield 'the package itself' => ['.', '"."'];

        yield 'no string' => [['extension.neon'], '["extension.neon"]'];
    }

    #[TestDox('A project without installed packages has no package extensions')]
    public function testHasNoPackageExtensionsWithoutInstalledPackages(): void
    {
        $project = new TemporaryProject();

        $project->composer([]);

        Assert::assertSame([], Project::at($project->root)->packageExtensions());

        $project->write('vendor/composer/installed.json', '{"packages": "none"}');

        Assert::assertSame([], Project::at($project->root)->packageExtensions());
    }

    #[TestDox('The package extensions are what the bluenostrum packages but this one declare, keyed to each')]
    public function testReadsThePackageExtensions(): void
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
            'bluenostrum/broken',
            ['name' => 'bluenostrum/utility', 'extra' => ['phpstan' => ['includes' => ['./phpstan.neon']]]],
        ]);

        Assert::assertSame(
            [
                'vendor/bluenostrum/framework/extension.neon' => 'bluenostrum/framework',
                'vendor/bluenostrum/framework/rules/ddd.neon' => 'bluenostrum/framework',
                'vendor/bluenostrum/utility/phpstan.neon' => 'bluenostrum/utility',
            ],
            Project::at($project->root)->packageExtensions(),
        );
    }

    #[TestDox('The settings are what extra.bluenostrum.phpstan holds, or null')]
    public function testReadsTheSettings(): void
    {
        $project = new TemporaryProject();

        $project->settings(['paths' => ['bin']]);

        Assert::assertSame(['paths' => ['bin']], Project::at($project->root)->settings());

        Assert::assertSame($project->root . '/composer.json', Project::at($project->root)->file());

        $project->composer(['name' => 'acme/app']);

        Assert::assertNull(Project::at($project->root)->settings());
    }

    #[TestDox('The paths every tool leaves alone are what extra.bluenostrum.exclude holds, or null')]
    public function testReadsTheSharedExclusions(): void
    {
        $project = new TemporaryProject();

        $exclude = [['paths' => ['fixtures'], 'reason' => 'R.']];

        $project->composer(['extra' => ['bluenostrum' => ['exclude' => $exclude, 'phpstan' => ['paths' => ['bin']]]]]);

        Assert::assertSame($exclude, Project::at($project->root)->exclude());

        Assert::assertSame(['paths' => ['bin']], Project::at($project->root)->settings());

        $project->composer(['extra' => ['bluenostrum' => 'none']]);

        Assert::assertNull(Project::at($project->root)->exclude());

        Assert::assertNull(Project::at($project->root)->settings());
    }

    #[TestDox('An installed.json that is unreadable, not valid JSON or not a JSON object is refused, naming it')]
    public function testRefusesABrokenInstalledJson(): void
    {
        $project = new TemporaryProject();

        $project->composer([]);

        $file = $project->root . '/vendor/composer/installed.json';

        $project->write('vendor/composer/installed.json', '{');

        $this->assertPackageExtensionsRefused($project, $file . ' is not valid JSON.');

        $project->write('vendor/composer/installed.json', '"text"');

        $this->assertPackageExtensionsRefused($project, $file . ' is not a JSON object.');

        chmod($file, 0o000);

        try {
            $this->assertPackageExtensionsRefused($project, $file . ' is not readable.');
        } finally {
            chmod($file, 0o644);
        }
    }

    #[TestDox('A package extension that does not exist is refused')]
    public function testRefusesAMissingPackageExtension(): void
    {
        $project = new TemporaryProject();

        $project->composer([]);

        $project->installed([
            ['name' => 'bluenostrum/framework', 'extra' => ['phpstan' => ['includes' => ['extension.neon']]]],
        ]);

        $this->assertPackageExtensionsRefused(
            $project,
            'bluenostrum/framework declares vendor/bluenostrum/framework/extension.neon under extra.phpstan.includes,'
            . ' which does not exist: reinstall it.',
        );
    }

    #[DataProvider('provideRefusedPackageExtensions')]
    #[TestDox('A package extension that is no .neon file inside the package is refused: $_dataName')]
    public function testRefusesAnExtensionOutsideThePackage(mixed $include, string $quoted): void
    {
        $project = new TemporaryProject();

        $project->composer([]);

        $project->write('vendor/bluenostrum/framework/src/Rule.php');

        $project->installed([
            ['name' => 'bluenostrum/framework', 'extra' => ['phpstan' => ['includes' => [$include]]]],
        ]);

        $this->assertPackageExtensionsRefused(
            $project,
            'bluenostrum/framework declares ' . $quoted
            . ' under extra.phpstan.includes, which is no .neon file inside the package: update or reinstall it.',
        );
    }

    #[TestDox('A composer.json that is not valid JSON is refused, naming the file and keeping the cause')]
    public function testRefusesInvalidJson(): void
    {
        $project = new TemporaryProject();

        $project->write('composer.json', '{');

        try {
            Project::at($project->root);

            Assert::fail('No exception was thrown.');
        } catch (RuntimeException $runtimeException) {
            Assert::assertSame(
                sprintf('%s/composer.json is not valid JSON.', $project->root),
                $runtimeException->getMessage(),
            );

            Assert::assertInstanceOf(JsonException::class, $runtimeException->getPrevious());
        }
    }

    #[TestDox('A composer.json that is not a JSON object is refused')]
    public function testRefusesNonObjectJson(): void
    {
        $project = new TemporaryProject();

        $project->write('composer.json', '"text"');

        $this->expectException(RuntimeException::class);

        $this->expectExceptionMessageIsOrContains(sprintf('%s/composer.json is not a JSON object.', $project->root));

        Project::at($project->root);
    }

    #[DataProvider('providePaths')]
    #[TestDox('relative() normalises a path under the root and refuses one outside it: $_dataName')]
    public function testRelativeNormalisesPaths(string $path, string|null $relative): void
    {
        Assert::assertSame($relative, Project::relative($path));
    }

    #[TestDox('A project without a readable composer.json is refused')]
    public function testRequiresAComposerJson(): void
    {
        $project = new TemporaryProject();

        $this->expectException(RuntimeException::class);

        $this->expectExceptionMessageIsOrContains(sprintf(
            'No readable composer.json in %s; run it from the project root.',
            $project->root,
        ));

        Project::at($project->root);
    }
}
