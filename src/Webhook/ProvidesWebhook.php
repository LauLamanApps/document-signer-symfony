<?php

declare(strict_types=1);

namespace LauLamanApps\DocumentSigner\Symfony\Webhook;

use LauLamanApps\DocumentSigner\Sdk\Webhook\WebhookEvent;
use LauLamanApps\DocumentSigner\Symfony\Webhook\SignatureVerification\WebhookSignatureVerifier;

/**
 * Opt-in webhook support for app-owned providers.
 *
 * A provider listed in `document_signer.providers` that also implements this
 * interface is handled by the bundle's webhook endpoint: as soon as its
 * `webhook` config block holds a secret, `POST {prefix}/{NAME}` verifies and
 * dispatches its callbacks. Both methods are static so a callback is
 * authenticated without constructing the provider.
 */
interface ProvidesWebhook
{
    /**
     * Build the verifier that authenticates an incoming callback from this
     * provider's `webhook` config block. Unverified requests get HTTP 401.
     *
     * @param array<string, mixed> $webhookConfig
     */
    public static function webhookVerifier(array $webhookConfig): WebhookSignatureVerifier;

    /**
     * Resolve a provider-native {@see WebhookEvent} from the decoded JSON
     * payload, or `null` when the provider has no event enum / the token is
     * unknown. The raw payload is still delivered on the dispatched event.
     *
     * @param array<string, mixed> $payload
     */
    public static function resolveWebhookEvent(array $payload): ?WebhookEvent;
}
