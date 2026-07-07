<?php

declare(strict_types=1);

namespace LauLamanApps\DocumentSigner\Symfony\Tests\Fixtures;

use LauLamanApps\DocumentSigner\Sdk\Envelope\Envelope;
use LauLamanApps\DocumentSigner\Sdk\Envelope\EnvelopeStatus;
use LauLamanApps\DocumentSigner\Sdk\Provider\EnvelopeReceipt;
use LauLamanApps\DocumentSigner\Sdk\Provider\SignatureProvider;
use LauLamanApps\DocumentSigner\Sdk\Webhook\WebhookEvent;
use LauLamanApps\DocumentSigner\Symfony\Webhook\ProvidesWebhook;
use LauLamanApps\DocumentSigner\Symfony\Webhook\SignatureVerification\WebhookSignatureVerifier;
use Symfony\Component\HttpFoundation\Request;
use SplFileInfo;

/**
 * App-owned provider proving the custom-provider path: resolved from a
 * tagged service and self-verifying its webhook via {@see ProvidesWebhook}.
 * Its webhook is authenticated by an `X-Acme-Token` header.
 */
final class AcmeSignProvider implements SignatureProvider, ProvidesWebhook
{
    public const string NAME = 'acme';

    public static function webhookVerifier(array $webhookConfig): WebhookSignatureVerifier
    {
        $secret = is_string($webhookConfig['secret'] ?? null) ? $webhookConfig['secret'] : '';

        return new class ($secret) implements WebhookSignatureVerifier {
            public function __construct(private readonly string $secret) {}

            public function verify(Request $request): bool
            {
                $given = (string) ($request->headers->get('X-Acme-Token') ?? '');

                return $this->secret !== '' && hash_equals($this->secret, $given);
            }
        };
    }

    public static function resolveWebhookEvent(array $payload): ?WebhookEvent
    {
        return null;
    }

    public function send(Envelope $envelope): EnvelopeReceipt
    {
        return new EnvelopeReceipt(provider: self::NAME, providerEnvelopeId: 'x', status: EnvelopeStatus::Sent);
    }

    public function getStatus(string $providerEnvelopeId): EnvelopeStatus
    {
        return EnvelopeStatus::Sent;
    }

    public function downloadSigned(string $providerEnvelopeId): SplFileInfo
    {
        return new SplFileInfo('/dev/null');
    }

    public function downloadSignedDocument(string $providerEnvelopeId, string $documentId): SplFileInfo
    {
        return new SplFileInfo('/dev/null');
    }

    public function hasAuditTrail(): bool
    {
        return false;
    }

    public function downloadAudit(string $providerEnvelopeId): SplFileInfo
    {
        return new SplFileInfo('/dev/null');
    }

    public function getFieldValues(string $providerEnvelopeId): array
    {
        return [];
    }

    public function cancel(string $providerEnvelopeId, ?string $reason = null): void {}
}
