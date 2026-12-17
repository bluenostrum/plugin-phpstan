<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Security;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;

/**
 * Forbids `curl_setopt($handle, CURLOPT_SSL_VERIFYPEER, false)` and its
 * `CURLOPT_SSL_VERIFYHOST` and `CURLOPT_PROXY_` siblings.
 *
 * Switching verification off makes the client accept any certificate, so
 * anyone on the path can impersonate the server. Trust the server's
 * certificate through the CA bundle instead. The same options in an array,
 * for `curl_setopt_array()`, a stream context or an HTTP client, are checked
 * by NoDisabledTlsVerificationRule.
 *
 * The option is the second argument and the value the third; the value must be
 * a constant that converts to `false`. A value PHPStan cannot resolve is
 * accepted.
 *
 * @implements Rule<FuncCall>
 */
final readonly class NoDisabledCurlTlsVerificationRule implements Rule
{
    private TlsVerification $tlsVerification;

    public function __construct()
    {
        $this->tlsVerification = new TlsVerification();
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

        if ($node->name->toLowerString() !== 'curl_setopt') {
            return [];
        }

        $arguments = $node->getArgs();

        $option = $arguments[1] ?? null;

        $value = $arguments[2] ?? null;

        if ($option === null || $value === null) {
            return [];
        }

        $name = $this->tlsVerification->optionName($option->value, $scope);

        if ($name === null || ! $this->tlsVerification->isDisabled($scope->getType($value->value))) {
            return [];
        }

        return [$this->tlsVerification->error($name, $node->getStartLine())];
    }
}
