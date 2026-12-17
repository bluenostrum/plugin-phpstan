<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan;

use Bluenostrum\Composer\Project;
use Bluenostrum\Composer\Values;
use Nette\Neon\Exception;
use Nette\Neon\Neon;

use function array_keys;
use function dirname;
use function in_array;
use function is_file;
use function realpath;
use function sprintf;
use function str_contains;
use function str_starts_with;
use function strlen;
use function strtr;
use function substr;

/**
 * An extension a project includes, checked with every file it includes in turn: it may add
 * parameters, rules and services of its own, never set a parameter the shared configuration owns,
 * the ones the shared extension.neon sets, the exclusions and the strict rules' switches, nor
 * include a file of the shared configuration, which composer phpstan includes already.
 *
 * @internal Not part of the package's API; the phpstan command is.
 */
final readonly class Extension
{
    /** The parameters the shared configuration owns besides those its extension.neon sets. */
    private const array OWNED = ['paths', 'excludePaths', 'strictRules'];

    /**
     * @param list<string>       $owned
     * @param list<false|string> $shared the real paths of the shared extension.neon and the files it
     *                                  includes, false for an upstream extension it names by parameter
     */
    private function __construct(
        private Project $project,
        private array $owned,
        private array $shared,
    ) {
    }

    /**
     * Why the file, reached through $chain, may not be included: every parameter it sets that the
     * shared configuration owns, then the problems of every file it includes.
     *
     * @param list<false|string> $ancestors the real paths of the files that include it, which it may
     *                                include back without being checked again
     *
     * @return list<string>
     */
    private function check(string $file, string $chain, array $ancestors): array
    {
        if (in_array(realpath($file), $this->shared, true)) {
            return [
                $chain . 'is part of the shared configuration, which composer phpstan includes already: remove it.',
            ];
        }

        try {
            $data = Values::map(Neon::decodeFile($file));
        } catch (Exception $exception) {
            return [sprintf('%sis no valid NEON: %s', $chain, $exception->getMessage())];
        }

        $problems = [];

        foreach (Values::strings(array_keys(Values::map($data['parameters'] ?? null))) as $parameter) {
            if (! in_array($parameter, $this->owned, true)) {
                continue;
            }

            $problems[] = sprintf(
                '%ssets parameters.%s, which the shared configuration owns: remove it from %s.',
                $chain,
                $parameter,
                $this->shown($file),
            );
        }

        $ancestors = [...$ancestors, realpath($file)];

        foreach (Values::strings($data['includes'] ?? null) as $include) {
            $problems = [...$problems, ...$this->included($include, dirname($file), $chain, $ancestors)];
        }

        return $problems;
    }

    /**
     * The problems of a file an extension includes, resolved as PHPStan resolves it: against the
     * including file's directory, %currentWorkingDirectory% being the root and %rootDir% PHPStan's
     * package.
     *
     * @param list<false|string> $ancestors
     *
     * @return list<string>
     */
    private function included(string $include, string $directory, string $chain, array $ancestors): array
    {
        $path = strtr($include, [
            '%currentWorkingDirectory%' => $this->project->root,
            '%rootDir%' => sprintf('%s/%s/phpstan/phpstan', $this->project->root, $this->project->vendor()),
        ]);

        if (str_contains($path, '%')) {
            return [
                sprintf(
                    '%sincludes "%s", whose path composer phpstan cannot resolve to check it: name the file.',
                    $chain,
                    $include,
                ),
            ];
        }

        $file = str_starts_with($path, '/') ? $path : $directory . '/' . $path;

        if (! is_file($file)) {
            return [sprintf('%sincludes %s, which does not exist.', $chain, $this->shown($file))];
        }

        if (in_array(realpath($file), $ancestors, true)) {
            return [];
        }

        return $this->check($file, sprintf('%sincludes %s, which ', $chain, $this->shown($file)), $ancestors);
    }

    /**
     * Why the extension at $relative to the root may not be included, each reason following
     * "which"; none when it may.
     *
     * @return list<string>
     *
     * @throws Exception When a file of the shared configuration cannot be read.
     */
    public static function problems(Project $project, string $relative): array
    {
        $extension = __DIR__ . '/../extension.neon';

        $data = Values::map(Neon::decodeFile($extension));

        $owned = [...Values::strings(array_keys(Values::map($data['parameters'] ?? null))), ...self::OWNED];

        $shared = [realpath($extension)];

        foreach (Values::strings($data['includes'] ?? null) as $include) {
            $shared[] = realpath(dirname($extension) . '/' . $include);
        }

        return new self($project, $owned, $shared)->check($project->root . '/' . $relative, '', []);
    }

    /** $file as a problem names it: relative to the root when it lies under it. */
    private function shown(string $file): string
    {
        $root = $this->project->root . '/';

        return str_starts_with($file, $root) ? substr($file, strlen($root)) : $file;
    }
}
