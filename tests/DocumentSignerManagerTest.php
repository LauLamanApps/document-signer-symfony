<?php

declare(strict_types=1);

namespace LauLamanApps\DocumentSigner\Symfony\Tests;

use LauLamanApps\DocumentSigner\DocuSign\DocuSignProvider;
use LauLamanApps\DocumentSigner\Sdk\Pdf\PageDecoration;
use LauLamanApps\DocumentSigner\Sdk\Pdf\PdfRenderer;
use LauLamanApps\DocumentSigner\Sdk\Provider\SignatureProvider;
use LauLamanApps\DocumentSigner\Symfony\DocumentSignerManager;
use LauLamanApps\DocumentSigner\Symfony\Tests\Fixtures\AcmeSignProvider;
use LauLamanApps\DocumentSigner\ValidSign\ValidSignProvider;
use Symfony\Component\DependencyInjection\ServiceLocator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DocumentSignerManagerTest extends TestCase
{
    private static ?string $rsaPem = null;

    public static function setUpBeforeClass(): void
    {
        $resource = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        if ($resource !== false) {
            openssl_pkey_export($resource, $pem);
            self::$rsaPem = $pem;
        }
    }

    #[Test]
    public function it_resolves_a_named_validsign_driver(): void
    {
        $manager = $this->makeManager([
            'default' => 'validsign',
            'providers' => [$this->validsign(['api_key' => 'k'])],
        ]);

        self::assertInstanceOf(ValidSignProvider::class, $manager->driver('validsign'));
    }

    #[Test]
    public function it_auto_selects_the_sole_configured_driver(): void
    {
        $manager = $this->makeManager([
            'providers' => [
                $this->validsign(['api_key' => 'k']),
                $this->docusign(['integration_key' => null]),
            ],
        ]);

        self::assertSame('validsign', $manager->getDefaultDriver());
        self::assertInstanceOf(ValidSignProvider::class, $manager->driver());
    }

    #[Test]
    public function it_throws_when_multiple_are_configured_without_a_default(): void
    {
        $manager = $this->makeManager([
            'providers' => [
                $this->validsign(['api_key' => 'k']),
                $this->docusign(['integration_key' => 'i']),
            ],
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Multiple document-signer drivers are configured (docusign, validsign)');

        $manager->driver();
    }

    #[Test]
    public function it_throws_when_none_are_configured(): void
    {
        $manager = $this->makeManager(['providers' => []]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('No document-signer driver is configured');

        $manager->driver();
    }

    #[Test]
    public function it_resolves_a_docusign_driver_from_config(): void
    {
        if (self::$rsaPem === null) {
            self::markTestSkipped('openssl not available');
        }

        $manager = $this->makeManager([
            'default' => 'docusign',
            'providers' => [
                $this->docusign([
                    'integration_key' => 'i', 'user_id' => 'u', 'account_id' => 'a',
                    'private_key' => self::$rsaPem,
                ]),
            ],
        ]);

        self::assertInstanceOf(DocuSignProvider::class, $manager->driver());
    }

    #[Test]
    public function it_resolves_a_custom_provider_from_the_service_locator(): void
    {
        $acme = new AcmeSignProvider();
        $manager = $this->makeManager(
            [
                'default' => 'acme',
                'providers' => [['class' => AcmeSignProvider::class, 'config' => [], 'webhook' => []]],
            ],
            new ServiceLocator([AcmeSignProvider::class => static fn (): AcmeSignProvider => $acme]),
        );

        self::assertSame($acme, $manager->driver('acme'));
        self::assertSame('acme', $manager->getDefaultDriver());
    }

    #[Test]
    public function it_throws_on_unknown_driver(): void
    {
        $manager = $this->makeManager(['default' => 'wat', 'providers' => []]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Unknown document-signer driver: 'wat'");

        $manager->driver('wat');
    }

    /**
     * @param array<string, mixed> $config
     * @return array{class: class-string, config: array<string, mixed>, webhook: array<string, mixed>}
     */
    private function validsign(array $config): array
    {
        return ['class' => ValidSignProvider::class, 'config' => $config, 'webhook' => []];
    }

    /**
     * @param array<string, mixed> $config
     * @return array{class: class-string, config: array<string, mixed>, webhook: array<string, mixed>}
     */
    private function docusign(array $config): array
    {
        return ['class' => DocuSignProvider::class, 'config' => $config, 'webhook' => []];
    }

    /**
     * @param array{default?: ?string, providers?: array<int, mixed>} $config
     */
    private function makeManager(array $config, ?ServiceLocator $customProviders = null): DocumentSignerManager
    {
        return new DocumentSignerManager(
            $config,
            $this->fakeRenderer(),
            $customProviders ?? new ServiceLocator([]),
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
