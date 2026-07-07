<?php

declare(strict_types=1);

namespace LauLamanApps\DocumentSigner\Symfony\Webhook\SignatureVerification;

use Symfony\Component\HttpFoundation\Request;

interface WebhookSignatureVerifier
{
    /**
     * Return true when the request is provably authentic, false otherwise.
     * Implementations MUST compare secrets in constant time (`hash_equals`) to
     * avoid timing-leak attacks.
     */
    public function verify(Request $request): bool;
}
