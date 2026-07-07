<?php

declare(strict_types=1);

namespace LauLamanApps\DocumentSigner\Symfony\Tests\Fixtures;

use LauLamanApps\DocumentSigner\Sdk\Envelope\Envelope;
use LauLamanApps\DocumentSigner\Sdk\Envelope\EnvelopeStatus;
use LauLamanApps\DocumentSigner\Sdk\Provider\EnvelopeReceipt;
use LauLamanApps\DocumentSigner\Sdk\Provider\SignatureProvider;
use SplFileInfo;

/**
 * Records the last envelope handed to {@see send()}, so tests can assert what
 * the real provider would have received after any decorators ran.
 */
final class CapturingProvider implements SignatureProvider
{
    public const string NAME = 'capturing';

    public ?Envelope $lastEnvelope = null;

    public function send(Envelope $envelope): EnvelopeReceipt
    {
        $this->lastEnvelope = $envelope;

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
