<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function is_int;
use function sprintf;

/**
 * Forbids permissions that let every user write: `chmod($path, 0777)`,
 * `mkdir($path, 0777)` and `umask(0)`.
 *
 * A world-writable file lets any local account, including a compromised
 * service sharing the host, replace code or configuration the application
 * trusts. Grant the owner and the group only (`0o640` for a file, `0o750` for
 * a directory). `chmod()` and `mkdir()` are flagged when their mode has the
 * world-write bit (`0o002`) set, `umask()` when its mask does not clear it.
 *
 * The mode is the second argument of `chmod()` and `mkdir()` (`permissions:`)
 * and the first of `umask()` (`mask:`), and must resolve to constant integers;
 * a value PHPStan cannot resolve is accepted. `mkdir()` without a mode is not
 * reported: it defaults to `0777`, but only through the process umask, which
 * `umask()` is checked for.
 *
 * @implements Rule<FuncCall>
 */
final readonly class NoPermissiveFilePermissionsRule implements Rule
{
    private const string IDENTIFIER = 'bluenostrum.permissions.worldWritable';

    private const int WORLD_WRITE = 0o002;

    private const string MODE_MESSAGE = '%s() with 0o%o makes the path writable by every user.'
        . ' Grant the owner and the group only, e.g. 0o640 for a file or 0o750 for a directory.';

    private const string MASK_MESSAGE = '%s() with 0o%o leaves new files and directories writable by every user.'
        . ' Keep the world-write bit masked, e.g. 0o022.';

    /** Function => [the name of its permissions parameter, its position, whether it is a mask]. */
    private const array FUNCTIONS = [
        'chmod' => ['permissions', 1, false],
        'mkdir' => ['permissions', 1, false],
        'umask' => ['mask', 0, true],
    ];

    private function argument(FuncCall $call, string $parameter, int $position): Arg|null
    {
        foreach ($call->getArgs() as $index => $arg) {
            $matches = $arg->name instanceof Identifier
                ? $arg->name->toString() === $parameter
                : $index === $position;

            if ($matches) {
                return $arg;
            }
        }

        return null;
    }

    #[Override]
    public function getNodeType(): string
    {
        return FuncCall::class;
    }

    /**
     * @param FuncCall $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (! $node->name instanceof Name || $node->isFirstClassCallable()) {
            return [];
        }

        $function = $node->name->toLowerString();

        $signature = self::FUNCTIONS[$function] ?? null;

        if ($signature === null) {
            return [];
        }

        [$parameter, $position, $isMask] = $signature;

        $permissions = $this->argument($node, $parameter, $position);

        if (! $permissions instanceof Arg) {
            return [];
        }

        $errors = [];

        foreach ($scope->getType($permissions->value)->getConstantScalarValues() as $value) {
            if (! is_int($value)) {
                continue;
            }

            $hasWorldWrite = ($value & self::WORLD_WRITE) !== 0;

            // A mode must not carry the bit; a mask must clear it.
            if ($isMask === $hasWorldWrite) {
                continue;
            }

            $errors[] = RuleErrorBuilder::message(sprintf(
                $isMask ? self::MASK_MESSAGE : self::MODE_MESSAGE,
                $function,
                $value,
            ))->identifier(self::IDENTIFIER)->line($permissions->getStartLine())->build();
        }

        return $errors;
    }
}
