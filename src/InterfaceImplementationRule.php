<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function array_any;
use function count;
use function implode;
use function is_array;
use function preg_match;
use function sprintf;

/** @implements Rule<InClassNode> */
final readonly class InterfaceImplementationRule implements Rule
{
    /**
     * @param array<non-empty-string, string|list<string>> $patternToInterfaces Map of regex patterns to interface(s)
     *                                                                           that must be implemented
     */
    public function __construct(
        private array $patternToInterfaces,
    ) {
    }

    #[Override]
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    /**
     * @param InClassNode $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $classReflection = $scope->getClassReflection();
        if (! $classReflection instanceof ClassReflection) {
            return [];
        }

        $className = $classReflection->getName();

        $classLike = $node->getOriginalNode();

        if (! $classLike instanceof Class_) {
            return [];
        }

        if ($classLike->isAbstract()) {
            return [];
        }

        $errors = [];

        foreach ($this->patternToInterfaces as $pattern => $interfaces) {
            if (preg_match($pattern, $className) !== 1) {
                continue;
            }

            $requiredInterfaces = is_array($interfaces) ? $interfaces : [$interfaces];

            $implementsRequiredInterface = array_any(
                $requiredInterfaces,
                $classReflection->implementsInterface(...),
            );

            if (! $implementsRequiredInterface) {
                $interfaceList = count($requiredInterfaces) === 1
                    ? $requiredInterfaces[0]
                    : 'one of: ' . implode(', ', $requiredInterfaces);

                $errors[] = RuleErrorBuilder::message(
                    sprintf(
                        'Class %s must implement %s',
                        $className,
                        $interfaceList,
                    ),
                )->identifier('bluenostrum.class.missingInterface')->build();
            }

            break;
        }

        return $errors;
    }
}
