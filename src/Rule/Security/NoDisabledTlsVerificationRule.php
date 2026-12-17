<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Security;

use Override;
use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;

/**
 * Forbids switching off TLS certificate verification in an options array.
 *
 * `['verify_peer' => false]` (stream contexts, Symfony HttpClient),
 * `['verify_host' => false]`, `['verify' => false]` (Guzzle) and
 * `[CURLOPT_SSL_VERIFYPEER => false]` for `curl_setopt_array()` make the client
 * accept any certificate, so anyone on the path can impersonate the server and
 * read or alter the traffic. Trust the server's certificate through the CA
 * bundle instead. `curl_setopt()` is checked by NoDisabledCurlTlsVerificationRule.
 *
 * The key must be a constant string naming one of the options, or the
 * constant itself for the cURL ones; the value must be a constant that
 * converts to `false`. Values and keys PHPStan cannot resolve are accepted.
 *
 * @implements Rule<ArrayItem>
 */
final readonly class NoDisabledTlsVerificationRule implements Rule
{
    private TlsVerification $tlsVerification;

    public function __construct()
    {
        $this->tlsVerification = new TlsVerification();
    }

    #[Override]
    public function getNodeType(): string
    {
        return ArrayItem::class;
    }

    /**
     * @param ArrayItem $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if ($node->key === null) {
            return [];
        }

        $option = $this->tlsVerification->optionName($node->key, $scope);

        if ($option === null || ! $this->tlsVerification->isDisabled($scope->getType($node->value))) {
            return [];
        }

        return [$this->tlsVerification->error($option, $node->getStartLine())];
    }
}
