<?php

declare(strict_types=1);

namespace LauLamanApps\DocumentSigner\Symfony\Tests\RecipientOverride;

use LauLamanApps\DocumentSigner\Sdk\Document\Document;
use LauLamanApps\DocumentSigner\Sdk\Envelope\Envelope;
use LauLamanApps\DocumentSigner\Sdk\Pdf\PageDecoration;
use LauLamanApps\DocumentSigner\Sdk\Pdf\PdfRenderer;
use LauLamanApps\DocumentSigner\Sdk\Signer\Signer;
use LauLamanApps\DocumentSigner\Symfony\DocumentSignerManager;
use LauLamanApps\DocumentSigner\Symfony\RecipientOverride\OverridingSignatureProvider;
use LauLamanApps\DocumentSigner\Symfony\Tests\Fixtures\CapturingProvider;
use Symfony\Component\DependencyInjection\ServiceLocator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ManagerRecipientOverrideTest extends TestCase
{
    #[Test]
    public function it_does_not_wrap_the_provider_when_the_override_is_disabled(): void
    {
        $capturing = new CapturingProvider();
        $manager = $this->manager(['enabled' => false], $capturing);

        self::assertSame($capturing, $manager->driver('capturing'));
    }

    #[Test]
    public function it_wraps_the_provider_and_rewrites_the_envelope_on_send(): void
    {
        $capturing = new CapturingProvider();
        $manager = $this->manager([
            'enabled'  => true,
            'strategy' => 'domain',
            'domain'   => 'you.test',
        ], $capturing);

        $driver = $manager->driver('capturing');
        self::assertInstanceOf(OverridingSignatureProvider::class, $driver);
        self::assertSame($capturing, $driver->inner());

        $manager->send($this->envelope('alice@example.com'));

        self::assertSame('alice@you.test', $capturing->lastEnvelope->signerByKey('a')->email);
    }

    /**
     * @param array<string, mixed> $override
     */
    private function manager(array $override, CapturingProvider $provider): DocumentSignerManager
    {
        return new DocumentSignerManager(
            [
                'default'            => 'capturing',
                'providers'          => [['class' => CapturingProvider::class, 'config' => [], 'webhook' => []]],
                'recipient_override' => $override,
            ],
            $this->fakeRenderer(),
            new ServiceLocator([CapturingProvider::class => static fn (): CapturingProvider => $provider]),
        );
    }

    private function envelope(string $email): Envelope
    {
        return new Envelope(
            name:         'Contract',
            documents:    [new Document(id: 'd1', name: 'Doc', html: '<p>hi</p>')],
            signers:      [new Signer(key: 'a', name: 'Alice', email: $email)],
            emailSubject: 'Please sign',
        );
    }

    private function fakeRenderer(): PdfRenderer
    {
        return new class implements PdfRenderer {
            public function render(string $html, ?PageDecoration $decoration = null): string
            {
                return '';
            }
        };
    }
}
