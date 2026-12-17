<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests;

use Bluenostrum\Composer\Project;
use Bluenostrum\PhpStan\Extension;
use Nette\Neon\Exception;
use Nette\Neon\Neon;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

use function dirname;

#[CoversClass(Extension::class)]
final class ExtensionTest extends TestCase
{
    private const string FILE = 'vendor/acme/tool/extension.neon';

    private const string OWNED = ', which the shared configuration owns: remove it from ';

    /** The message Nette NEON fails to decode $content with. */
    private function neonError(string $content): string
    {
        try {
            Neon::decode($content);
        } catch (Exception $exception) {
            return $exception->getMessage();
        }

        Assert::fail('The content decoded.');
    }

    /** @return list<string> */
    private function problems(TemporaryProject $project): array
    {
        return Extension::problems(Project::at($project->root), self::FILE);
    }

    /** A project whose vendor/acme/tool/extension.neon holds $content. */
    private function project(string $content): TemporaryProject
    {
        $project = new TemporaryProject();

        $project->composer([]);

        $project->write(self::FILE, $content);

        return $project;
    }

    #[TestDox('A file outside the root is named by its absolute path')]
    public function testNamesAFileOutsideTheRootAbsolutely(): void
    {
        $outside = new TemporaryProject();

        $outside->write('shared.neon', "parameters:\n    level: 5\n");

        $project = $this->project('includes: [' . $outside->root . "/shared.neon]\n");

        $shared = $outside->root . '/shared.neon';

        Assert::assertSame(
            ['includes ' . $shared . ', which sets parameters.level' . self::OWNED . $shared . '.'],
            $this->problems($project),
        );
    }

    #[TestDox('A file holding no map, or nothing, passes')]
    public function testPassesAFileHoldingNoMap(): void
    {
        Assert::assertSame([], $this->problems($this->project('extension')));

        Assert::assertSame([], $this->problems($this->project('')));
    }

    #[TestDox('A file setting none of the shared parameters, with rules and services of its own, passes')]
    public function testPassesAnExtensionOfItsOwn(): void
    {
        $project = $this->project(
            "parameters:\n    bootstrapFiles:\n        - autoload.php\n    exceptions:\n        check:\n"
            . "            missingCheckedExceptionInThrows: true\n\nrules:\n    - Acme\\Rule\n",
        );

        Assert::assertSame([], $this->problems($project));
    }

    #[TestDox('An include is read against the including file, %currentWorkingDirectory% and %rootDir% resolved')]
    public function testReadsTheIncludesAsPhpStanResolvesThem(): void
    {
        $project = $this->project(
            "includes:\n    - rules.neon\n    - %currentWorkingDirectory%/resources/phpstan.neon\n"
            . "    - %rootDir%/../phpstan-strict-rules/rules.neon\n",
        );

        $project->write('vendor/acme/tool/rules.neon', "parameters:\n    tmpDir: /tmp\n");

        $project->write('resources/phpstan.neon', "parameters:\n    excludePaths: [src]\n");

        $project->write('vendor/phpstan/phpstan/composer.json', '{}');

        $project->write('vendor/phpstan/phpstan-strict-rules/rules.neon', "parameters:\n    strictRules: []\n");

        Assert::assertSame(
            [
                'includes vendor/acme/tool/rules.neon, which sets parameters.tmpDir' . self::OWNED
                . 'vendor/acme/tool/rules.neon.',
                'includes resources/phpstan.neon, which sets parameters.excludePaths' . self::OWNED
                . 'resources/phpstan.neon.',
                'includes vendor/phpstan/phpstan/../phpstan-strict-rules/rules.neon, which sets parameters.strictRules'
                . self::OWNED . 'vendor/phpstan/phpstan/../phpstan-strict-rules/rules.neon.',
            ],
            $this->problems($project),
        );
    }

    #[TestDox('The extension itself being no NEON is refused')]
    public function testRefusesAnExtensionThatIsNoNeon(): void
    {
        Assert::assertSame(
            ['is no valid NEON: ' . $this->neonError("includes: [\n")],
            $this->problems($this->project("includes: [\n")),
        );
    }

    #[TestDox('Every file an include reaches is checked, through the chain of includes, a single include as a string')]
    public function testRefusesAParameterSetDownTheChain(): void
    {
        $project = $this->project('includes: rules.neon');

        $project->write('vendor/acme/tool/rules.neon', "includes:\n    - nested/strict.neon\n");

        $project->write('vendor/acme/tool/nested/strict.neon', "parameters:\n    level: 5\n");

        Assert::assertSame(
            [
                'includes vendor/acme/tool/rules.neon, which includes vendor/acme/tool/nested/strict.neon, which sets'
                . ' parameters.level' . self::OWNED . 'vendor/acme/tool/nested/strict.neon.',
            ],
            $this->problems($project),
        );
    }

    #[TestDox('A file setting parameters the shared configuration owns is refused once for each, in its order')]
    public function testRefusesTheOwnedParameters(): void
    {
        $project = $this->project(
            "parameters:\n    level: 5\n    exceptions: []\n    ignoreErrors:\n        - '#.#'\n"
            . "    type_coverage:\n        return: 0\n    excludePaths: [src]\n    paths: [lib]\n    strictRules:\n"
            . "        allRules: false\n    checkUninitializedProperties: false\n",
        );

        $problems = [];

        foreach (['level', 'ignoreErrors', 'type_coverage', 'excludePaths', 'paths', 'strictRules'] as $parameter) {
            $problems[] = 'sets parameters.' . $parameter . self::OWNED . self::FILE . '.';
        }

        $problems[] = 'sets parameters.checkUninitializedProperties' . self::OWNED . self::FILE . '.';

        Assert::assertSame($problems, $this->problems($project));
    }

    #[TestDox('An include of the shared configuration, its rule sets included, is refused without being read')]
    public function testRefusesTheSharedConfiguration(): void
    {
        $package = dirname(__DIR__);

        $project = $this->project(
            "includes:\n    - " . $package . "/extension.neon\n    - "
            . $package . "/resources/rules/doctrine.neon\n    - " . $package . "/resources/rules/function.neon\n",
        );

        $problems = [];

        $files = ['extension.neon', 'resources/rules/doctrine.neon', 'resources/rules/function.neon'];

        foreach ($files as $file) {
            $problems[] = 'includes ' . $package . '/' . $file
                . ', which is part of the shared configuration, which composer phpstan includes already: remove it.';
        }

        Assert::assertSame($problems, $this->problems($project));
    }

    #[TestDox('A missing include, one composer phpstan cannot resolve and a file that is no NEON are refused')]
    public function testRefusesWhatCannotBeChecked(): void
    {
        $project = $this->project(
            "includes:\n    - missing.neon\n    - %env.CONFIG%/phpstan.neon\n    - broken.neon\n",
        );

        $project->write('vendor/acme/tool/broken.neon', "parameters:\n  level: [\n");

        Assert::assertSame(
            [
                'includes vendor/acme/tool/missing.neon, which does not exist.',
                'includes "%env.CONFIG%/phpstan.neon", whose path composer phpstan cannot resolve to check it: name'
                . ' the file.',
                'includes vendor/acme/tool/broken.neon, which is no valid NEON: '
                . $this->neonError("parameters:\n  level: [\n"),
            ],
            $this->problems($project),
        );
    }

    #[TestDox('A file an include reaches again from below is checked once')]
    public function testStopsAtAnIncludeCycle(): void
    {
        $project = $this->project("includes:\n    - rules.neon\n");

        $project->write(
            'vendor/acme/tool/rules.neon',
            "includes:\n    - ../tool/extension.neon\n    - rules.neon\nparameters:\n    level: 5\n",
        );

        Assert::assertSame(
            [
                'includes vendor/acme/tool/rules.neon, which sets parameters.level' . self::OWNED
                . 'vendor/acme/tool/rules.neon.',
            ],
            $this->problems($project),
        );
    }
}
