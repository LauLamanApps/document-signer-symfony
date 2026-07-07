<?php

declare(strict_types=1);

namespace LauLamanApps\DocumentSigner\Symfony\Webhook\SignatureVerification;

use Symfony\Component\HttpFoundation\Request;

/**
 * Verifies ValidSign callback authenticity by comparing the configured shared
 * secret against the `Authorization: Basic <credentials>` header ValidSign
 * sends with every callback.
 *
 * The credentials are accepted in three shapes:
 *  1. `base64("username:secret")` — the password portion is compared.
 *  2. `base64(secret)` — no colon in the decoded value.
 *  3. `<secret>` — the raw, unencoded string.
 *
 * Every comparison runs through `hash_equals` for constant-time safety.
 */
final class ValidSignSignatureVerifier implements WebhookSignatureVerifier
{
    public function __construct(
        private readonly ?string $secret,
    ) {}

    public function verify(Request $request): bool
    {
        if (!is_string($this->secret) || $this->secret === '') {
            return false;
        }

        foreach ($this->extractBasicAuthCredentials($request->headers->get('Authorization')) as $given) {
            if (hash_equals($this->secret, $given)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function extractBasicAuthCredentials(?string $header): array
    {
        if (!is_string($header) || !preg_match('/^\s*Basic\s+(.+)$/i', $header, $m)) {
            return [];
        }

        $encoded = trim($m[1]);
        if ($encoded === '') {
            return [];
        }

        $out = [$encoded];

        $decoded = base64_decode($encoded, strict: true);
        if ($decoded === false || $decoded === '') {
            return $out;
        }

        $out[] = $decoded;

        if (str_contains($decoded, ':')) {
            $out[] = substr($decoded, strpos($decoded, ':') + 1);
        }

        return $out;
    }
}
