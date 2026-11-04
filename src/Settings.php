<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan;

use function array_any;
use function array_is_list;
use function array_keys;
use function array_map;
use function explode;
use function file_exists;
use function glob;
use function implode;
use function in_array;
use function is_array;
use function is_file;
use function is_string;
use function sprintf;
use function str_contains;
use function str_ends_with;
use function str_starts_with;
use function strlen;
use function strpbrk;
use function substr;
use function trim;

/**
 * The project's settings under extra.bluenostrum.phpstan, refused with every problem at once when
 * one would weaken the shared configuration: paths to analyse besides src/ and tests/, exclusions
 * and ignores scoped to paths inside the analysed ones with a reason, stub files, the extensions
 * of bluenostrum packages to include, and rules and rule services to add. The paths every tool
 * leaves alone, under extra.bluenostrum.exclude, join the exclusions. Nothing a setting can say
 * switches a shared rule or check off.
 *
 * @internal Not part of the package's API; the phpstan command is.
 */
final class Settings
{
    public const string KEY = 'phpstan';

    private const string AT = 'extra.bluenostrum.' . self::KEY;

    private const array KEYS = ['paths', 'excludePaths', 'ignoreErrors', 'stubFiles', 'includes', 'rules', 'services'];

    private const string KEY_LIST = 'paths, excludePaths, ignoreErrors, stubFiles, includes, rules and services';

    /** What the shared configuration analyses in every project. */
    private const array ANALYSED = ['src', 'tests'];

    /** Where the extensions a project may include live: a bluenostrum package, or the project's own. */
    private const string VENDOR = 'vendor/bluenostrum/';

    private const string OWN_EXTENSION = 'extension.neon';

    /** Where a project lists, once for every tool, the paths that hold no code to check. */
    private const string EXCLUDE = 'extra.bluenostrum.exclude';

    /** The layout directories, which hold code to check whole: never excluded all at once. */
    private const array LAYOUT = ['bin', 'public', 'src', 'tests'];

    private readonly Problems $problems;

    /** @var list<string> the analysed paths, relative to the root */
    private array $analysed = self::ANALYSED;

    /**
     * @param list<string>                                                            $paths
     * @param list<string>                                                            $excludePaths
     * @param list<array{identifier?: string, message?: string, paths: list<string>}> $ignoreErrors
     * @param list<string>                                                            $stubFiles
     * @param list<string>                                                            $includes
     * @param list<string>                                                            $rules
     * @param list<array<string, mixed>>                                              $services
     */
    public function __construct(
        public readonly array $paths,
        public readonly array $excludePaths,
        public readonly array $ignoreErrors,
        public readonly array $stubFiles,
        public readonly array $includes,
        public readonly array $rules,
        public readonly array $services,
        private readonly Project $project,
    ) {
        $this->problems = new Problems();
    }

    /**
     * The arguments of a service, a map; null, with a problem, when they are anything else.
     *
     * @return array<mixed>|null
     */
    private function arguments(string $at, mixed $value): array|null
    {
        if ($value === null) {
            return [];
        }

        if (is_array($value) && ($value === [] || ! array_is_list($value))) {
            return $value;
        }

        $this->problems->add(sprintf('%s.arguments must be an object of named arguments.', $at));

        return null;
    }

    /**
     * The analysed path $relative covers whole, itself or one below it, relative to the root; null
     * when it covers none.
     */
    private function covered(string $relative): string|null
    {
        foreach ($this->analysed as $analysed) {
            if (str_starts_with($analysed . '/', $relative . '/')) {
                return $analysed;
            }
        }

        return null;
    }

    /**
     * The exclusions, each a reason and the paths it covers.
     *
     * @return list<string>
     */
    private function exclusions(mixed $value): array
    {
        $paths = [];

        $entries = $this->problems->list(self::AT . '.excludePaths', $value);

        foreach (array_keys($entries) as $index) {
            $at = sprintf('%s.excludePaths[%d]', self::AT, $index);

            $entry = $this->problems->entry($at, $entries[$index], ['paths', 'reason']);

            if ($entry === null) {
                continue;
            }

            $paths = [...$paths, ...$this->scoped($at, $entry['paths'] ?? null, 'exclusion', null)];

            $this->problems->reason(
                $at,
                $entry['reason'] ?? null,
                'PHPStan cannot analyse the code there',
                'exclusion',
            );
        }

        return $paths;
    }

    /**
     * The ignores, each an identifier or a message scoped to paths, as ignoreErrors takes them.
     *
     * @return list<array{identifier?: string, message?: string, paths: list<string>}>
     */
    private function ignores(mixed $value): array
    {
        $ignores = [];

        $entries = $this->problems->list(self::AT . '.ignoreErrors', $value);

        foreach (array_keys($entries) as $index) {
            $at = sprintf('%s.ignoreErrors[%d]', self::AT, $index);

            $entry = $this->problems->entry($at, $entries[$index], ['identifier', 'message', 'paths', 'reason']);

            if ($entry === null) {
                continue;
            }

            $subject = $this->subject($at, $entry);

            $paths = $this->scoped($at, $entry['paths'] ?? null, 'ignore', 'src');

            $this->problems->reason($at, $entry['reason'] ?? null, 'the error cannot be fixed there', 'ignore');

            if ($subject === null || $paths === []) {
                continue;
            }

            $ignores[] = [...$subject, 'paths' => $paths];
        }

        return $ignores;
    }

    /**
     * The extensions to include: .neon files under vendor/bluenostrum/, or the project's own
     * extension.neon at the root, which it ships to its consumers.
     *
     * @return list<string>
     */
    private function includes(mixed $value): array
    {
        $includes = [];

        foreach ($this->problems->strings(self::AT, 'includes', $value, 'extension') as $path) {
            $relative = Project::relative($path);

            if ($relative === null || $relative === '') {
                $this->problems->outside(self::AT . '.includes', $path);

                continue;
            }

            if (! str_ends_with($relative, '.neon') || ! $this->isExtension($relative)) {
                $this->problems->add(sprintf(
                    '%s.includes holds "%s", which is no extension of a bluenostrum package: include a .neon file'
                    . " under vendor/bluenostrum/, or the project's own extension.neon at the root.",
                    self::AT,
                    $path,
                ));

                continue;
            }

            if (! is_file($this->project->root . '/' . $relative)) {
                $this->problems->add(sprintf('%s.includes holds "%s", which does not exist.', self::AT, $path));

                continue;
            }

            $includes[] = $relative;
        }

        return $includes;
    }

    /** Whether $relative lies strictly inside an analysed path. */
    private function inside(string $relative): bool
    {
        return array_any(
            $this->analysed,
            static fn (string $analysed): bool => str_starts_with($relative . '/', $analysed . '/'),
        );
    }

    private function isExtension(string $relative): bool
    {
        return $relative === self::OWN_EXTENSION || str_starts_with($relative, self::VENDOR);
    }

    /**
     * What a path of extra.bluenostrum.exclude matches, relative to the root, its * expanded within
     * one segment; none, with a problem, when it lies outside the project, matches nothing, or
     * covers the root or a layout directory.
     *
     * @return list<string>
     */
    private function matched(string $at, string $path): array
    {
        $relative = Project::relative($path);

        if ($relative === null) {
            $this->problems->outside($at, $path);

            return [];
        }

        $root = $this->project->root . '/';

        $matches = glob($root . $relative);

        $matched = array_map(
            static fn (string $match): string => substr($match, strlen($root)),
            $matches === false ? [] : $matches,
        );

        $problem = $this->unexcludable($relative, $matched);

        if ($problem === null) {
            return $matched;
        }

        $this->problems->add(sprintf('%s holds "%s", which %s.', $at, $path, $problem));

        return [];
    }

    /** @throws InvalidSettings */
    public static function of(Project $project): self
    {
        $settings = new self([], [], [], [], [], [], [], $project);

        $parsed = $settings->parse($project->settings());

        $problems = $settings->problems->all();

        if ($problems !== []) {
            throw InvalidSettings::of($project->file(), $problems);
        }

        return $parsed;
    }

    private function parse(mixed $settings): self
    {
        if ($settings !== null && (! is_array($settings) || ($settings !== [] && array_is_list($settings)))) {
            $this->problems->add(sprintf('%s must be an object of %s.', self::AT, self::KEY_LIST));

            $settings = [];
        }

        $settings = is_array($settings) ? $settings : [];

        foreach (array_keys($settings) as $key) {
            if (in_array($key, self::KEYS, true)) {
                continue;
            }

            $this->problems->add(sprintf('%s.%s is no setting: the settings are %s.', self::AT, $key, self::KEY_LIST));
        }

        $paths = $this->paths($settings['paths'] ?? null);

        $this->analysed = [...self::ANALYSED, ...$paths];

        $excludePaths = $this->exclusions($settings['excludePaths'] ?? null);

        $ignoreErrors = $this->ignores($settings['ignoreErrors'] ?? null);

        $stubFiles = $this->stubFiles($settings['stubFiles'] ?? null);

        $includes = $this->includes($settings['includes'] ?? null);

        $rules = $this->problems->strings(self::AT, 'rules', $settings['rules'] ?? null, 'rule', 'class names');

        $services = $this->services($settings['services'] ?? null);

        return new self(
            $paths,
            [...$excludePaths, ...$this->shared($this->project->exclude())],
            $ignoreErrors,
            $stubFiles,
            $includes,
            $rules,
            $services,
            $this->project,
        );
    }

    /**
     * The paths analysed besides src/ and tests/: relative, existing, and not analysed already.
     *
     * @return list<string>
     */
    private function paths(mixed $value): array
    {
        $paths = [];

        foreach ($this->problems->strings(self::AT, 'paths', $value, 'path') as $path) {
            $relative = Project::relative($path);

            if ($relative === null || $relative === '') {
                $this->problems->outside(self::AT . '.paths', $path);

                continue;
            }

            if (! file_exists($this->project->root . '/' . $relative)) {
                $this->problems->add(sprintf('%s.paths holds "%s", which does not exist.', self::AT, $path));

                continue;
            }

            if ($this->inside($relative) || in_array($relative, $paths, true)) {
                $this->problems->add(sprintf(
                    '%s.paths holds "%s", which PHPStan analyses already: remove it.',
                    self::AT,
                    $path,
                ));

                continue;
            }

            $paths[] = $relative;
        }

        return $paths;
    }

    /** The segments of $relative before the first one holding a wildcard; "" when the first does. */
    private function prefix(string $relative): string
    {
        $segments = [];

        foreach (explode('/', $relative) as $segment) {
            if (strpbrk($segment, '*?[') !== false) {
                break;
            }

            $segments[] = $segment;
        }

        return implode('/', $segments);
    }

    /**
     * The paths $what is scoped to, relative to the root: each strictly inside an analysed path
     * that exists, never covering one whole (all of them, or $sacred alone).
     *
     * @return list<string>
     */
    private function scoped(string $at, mixed $value, string $what, string|null $sacred): array
    {
        $paths = [];

        foreach ($this->problems->strings($at, 'paths', $value, 'path', required: true) as $path) {
            $relative = Project::relative($path);

            if ($relative === null || $relative === '') {
                $this->problems->outside($at . '.paths', $path);

                continue;
            }

            $problem = $this->scopeProblem($at, $path, $relative, $what, $sacred);

            if ($problem !== null) {
                $this->problems->add($problem);

                continue;
            }

            $paths[] = $relative;
        }

        return $paths;
    }

    /**
     * Why $path, $relative to the root, is no path to scope $what to: matching the whole project,
     * missing, covering an analysed path whole (all of them, or $sacred alone), or inside none;
     * null when it is one.
     */
    private function scopeProblem(
        string $at,
        string $path,
        string $relative,
        string $what,
        string|null $sacred,
    ): string|null {
        $prefix = $this->prefix($relative);

        if ($prefix === '') {
            return sprintf(
                '%s.paths holds "%s", which matches the whole project: '
                . 'start the pattern inside a path PHPStan analyses, such as tests/Fixture/*.',
                $at,
                $path,
            );
        }

        if (! file_exists($this->project->root . '/' . $prefix)) {
            return sprintf('%s.paths holds "%s", which does not exist.', $at, $path);
        }

        $covered = $this->covered($prefix);

        if ($covered !== null && ($sacred === null || $covered === $sacred)) {
            return $prefix === $relative
                ? sprintf(
                    '%s.paths holds "%s", which covers all of %s/: '
                    . 'name the files or directories inside it that need the %s.',
                    $at,
                    $path,
                    $covered,
                    $what,
                )
                : sprintf(
                    '%s.paths holds "%s", whose pattern starts at all of %s/: '
                    . 'start it inside a directory of %s/, such as %s/Legacy/*.',
                    $at,
                    $path,
                    $covered,
                    $covered,
                    $covered,
                );
        }

        if ($covered === null && ! $this->inside($prefix)) {
            return sprintf(
                '%s.paths holds "%s", which lies in no path PHPStan analyses (%s): name one inside them.',
                $at,
                $path,
                implode(', ', $this->analysed),
            );
        }

        return null;
    }

    /**
     * The rule services to add, each a class with its arguments.
     *
     * @return list<array<string, mixed>>
     */
    private function services(mixed $value): array
    {
        $services = [];

        $entries = $this->problems->list(self::AT . '.services', $value);

        foreach (array_keys($entries) as $index) {
            $at = sprintf('%s.services[%d]', self::AT, $index);

            $entry = $this->problems->entry($at, $entries[$index], ['class', 'arguments']);

            if ($entry === null) {
                continue;
            }

            $class = $this->text($entry['class'] ?? null);

            if ($class === null) {
                $this->problems->add(sprintf("%s.class must name the rule's class.", $at));

                continue;
            }

            $arguments = $this->arguments($at, $entry['arguments'] ?? null);

            if ($arguments === null) {
                continue;
            }

            $services[] = $arguments === [] ? ['class' => $class] : ['class' => $class, 'arguments' => $arguments];
        }

        return $services;
    }

    /**
     * The paths extra.bluenostrum.exclude says hold no code to check, which every tool leaves
     * alone: each entry a reason and the paths or patterns, expanded against the root.
     *
     * @return list<string>
     */
    private function shared(mixed $value): array
    {
        $paths = [];

        $entries = $this->problems->list(self::EXCLUDE, $value);

        foreach (array_keys($entries) as $index) {
            $at = sprintf('%s[%d]', self::EXCLUDE, $index);

            $entry = $this->problems->entry($at, $entries[$index], ['paths', 'reason']);

            if ($entry === null) {
                continue;
            }

            foreach ($this->problems->strings($at, 'paths', $entry['paths'] ?? null, 'path', required: true) as $path) {
                $paths = [...$paths, ...$this->matched($at . '.paths', $path)];
            }

            $this->problems->reason($at, $entry['reason'] ?? null, 'the paths hold no code to check', 'exclusion');
        }

        return $paths;
    }

    /**
     * The stub files: relative, existing files.
     *
     * @return list<string>
     */
    private function stubFiles(mixed $value): array
    {
        $files = [];

        foreach ($this->problems->strings(self::AT, 'stubFiles', $value, 'file') as $file) {
            $relative = Project::relative($file);

            if ($relative === null || $relative === '') {
                $this->problems->outside(self::AT . '.stubFiles', $file);

                continue;
            }

            if (! is_file($this->project->root . '/' . $relative)) {
                $this->problems->add(sprintf('%s.stubFiles holds "%s", which does not exist.', self::AT, $file));

                continue;
            }

            $files[] = $relative;
        }

        return $files;
    }

    /**
     * What an ignore is about: its identifier or its message, exactly one of the two, as
     * ignoreErrors takes it; null, with a problem, otherwise.
     *
     * @param array<mixed> $entry
     *
     * @return array{identifier: string}|array{message: string}|null
     */
    private function subject(string $at, array $entry): array|null
    {
        $identifier = $this->text($entry['identifier'] ?? null);

        $message = $this->text($entry['message'] ?? null);

        if ($identifier !== null && $message === null) {
            return ['identifier' => $identifier];
        }

        if ($message !== null && $identifier === null) {
            return ['message' => $message];
        }

        $this->problems->add(sprintf('%s must name an identifier or a message, one of the two.', $at));

        return null;
    }

    /** The value when it is a non-blank string, else null. */
    private function text(mixed $value): string|null
    {
        return is_string($value) && trim($value) !== '' ? $value : null;
    }

    /**
     * Why a path of extra.bluenostrum.exclude, $relative to the root and matching $matched, is no
     * path to exclude: the whole project, matching nothing, or covering a layout directory; null
     * when it is one.
     *
     * @param list<string> $matched
     */
    private function unexcludable(string $relative, array $matched): string|null
    {
        if ($relative === '') {
            return 'covers the whole project: name the files or directories that hold no code to check';
        }

        if ($matched === []) {
            return str_contains($relative, '*') ? 'matches nothing' : 'does not exist';
        }

        $layout = [];

        foreach (self::LAYOUT as $directory) {
            if (! in_array($directory, $matched, true)) {
                continue;
            }

            $layout[] = $directory . '/';
        }

        return $layout === [] ? null : sprintf(
            'covers all of %s: name the files or directories that hold no code to check, not a whole layout'
            . ' directory',
            Problems::named($layout),
        );
    }
}
