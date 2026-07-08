<?php

declare(strict_types=1);

namespace LauLamanApps\DocumentSigner\Symfony;

use LauLamanApps\DocumentSigner\DocuSign\DocuSignConfig;
use LauLamanApps\DocumentSigner\DocuSign\DocuSignProvider;
use LauLamanApps\DocumentSigner\Sdk\Pdf\PdfRenderer;
use LauLamanApps\DocumentSigner\Sdk\Provider\SignatureProvider;
use LauLamanApps\DocumentSigner\Symfony\RecipientOverride\OverridingSignatureProvider;
use LauLamanApps\DocumentSigner\Symfony\RecipientOverride\RecipientRewriter;
use LauLamanApps\DocumentSigner\ValidSign\ValidSignConfig;
use LauLamanApps\DocumentSigner\ValidSign\ValidSignProvider;
use Psr\Container\ContainerInterface;
use InvalidArgumentException;

/**
 * Driver-based manager for the SDK's {@see SignatureProvider}.
 *
 * A provider's short name is the `NAME` constant on its class; that name is
 * what `default` selects and what `driver('...')` resolves. Built-in providers
 * (ValidSign, DocuSign) are built from their `config` block; a `class` that is
 * neither is fetched from the app's DI container — register it and tag it
 * `document_signer.provider`.
 *
 * @method \LauLamanApps\DocumentSigner\Sdk\Provider\EnvelopeReceipt send(\LauLamanApps\DocumentSigner\Sdk\Envelope\Envelope $envelope)
 * @method \LauLamanApps\DocumentSigner\Sdk\Envelope\EnvelopeStatus getStatus(string $providerEnvelopeId)
 * @method \SplFileInfo downloadSigned(string $providerEnvelopeId)
 * @method \SplFileInfo downloadSignedDocument(string $providerEnvelopeId, string $documentId)
 * @method bool hasAuditTrail()
 * @method void cancel(string $providerEnvelopeId, ?string $reason = null)
 */
class DocumentSignerManager
{
    /**
     * Per-class primary credential key. A built-in provider counts as
     * "configured" (eligible for auto-selection) when this key is set.
     *
     * @var array<class-string<SignatureProvider>, string>
     */
    private const PRIMARY_CREDENTIAL = [
        ValidSignProvider::class => 'api_key',
        DocuSignProvider::class  => 'integration_key',
    ];

    /** @var array<string, SignatureProvider> */
    private array $drivers = [];

    /**
     * @param array{default?: ?string, providers?: array<int, array{class: string, config?: array<string, mixed>, webhook?: array<string, mixed>}>, recipient_override?: array<string, mixed>} $config
     * @param ContainerInterface $customProviders Service locator of app-owned providers, keyed by class-string.
     */
    public function __construct(
        private readonly array $config,
        private readonly PdfRenderer $pdfRenderer,
        private readonly ContainerInterface $customProviders,
    ) {}

    public function driver(?string $name = null): SignatureProvider
    {
        $name ??= $this->getDefaultDriver();

        return $this->drivers[$name] ??= $this->withRecipientOverride($this->resolve($name));
    }

    /**
     * Wrap a resolved provider so signer emails are rewritten before every
     * send, when `document_signer.recipient_override.enabled` is on. Returns the
     * provider untouched otherwise — production pays no overhead.
     *
     * Drivers seeded via {@see set()} bypass this on purpose: tests inject an
     * exact instance and expect it back.
     */
    private function withRecipientOverride(SignatureProvider $provider): SignatureProvider
    {
        $rewriter = RecipientRewriter::fromConfig($this->config['recipient_override'] ?? null);

        return $rewriter === null
            ? $provider
            : new OverridingSignatureProvider($provider, $rewriter);
    }

    /** Replace (or pre-seed) a resolved driver instance. Useful for tests. */
    public function set(string $name, SignatureProvider $provider): self
    {
        $this->drivers[$name] = $provider;

        return $this;
    }

    public function getDefaultDriver(): string
    {
        $explicit = $this->config['default'] ?? null;
        if (is_string($explicit) && $explicit !== '') {
            return $explicit;
        }

        $configured = $this->configuredDrivers();

        return match (count($configured)) {
            1 => $configured[0],
            0 => throw new InvalidArgumentException(
                'No document-signer driver is configured. Set at least one provider credential '
                . '(VALIDSIGN_API_KEY, DOCUSIGN_INTEGRATION_KEY, ...) or set document_signer.default explicitly.'
            ),
            default => throw new InvalidArgumentException(sprintf(
                'Multiple document-signer drivers are configured (%s). Set document_signer.default to pick one.',
                implode(', ', $configured),
            )),
        };
    }

    /**
     * Names of the configured providers whose primary credential is present.
     *
     * @return list<string>
     */
    public function configuredDrivers(): array
    {
        $configured = [];
        foreach ($this->providerList() as $entry) {
            if ($this->isConfigured($entry['class'], $entry['config'])) {
                $configured[] = $entry['name'];
            }
        }

        sort($configured);

        return $configured;
    }

    /**
     * @param class-string<SignatureProvider> $class
     * @param array<string, mixed>            $config
     */
    private function isConfigured(string $class, array $config): bool
    {
        $credentialKey = self::PRIMARY_CREDENTIAL[$class] ?? null;

        if ($credentialKey === null) {
            // Custom provider: configured when its service is registered.
            return $this->customProviders->has($class);
        }

        $value = $config[$credentialKey] ?? null;

        return is_string($value) && $value !== '';
    }

    /**
     * @param array<int, mixed> $arguments
     */
    public function __call(string $method, array $arguments): mixed
    {
        return $this->driver()->$method(...$arguments);
    }

    private function resolve(string $name): SignatureProvider
    {
        $entry = $this->requireEntry($name);

        return match ($entry['class']) {
            ValidSignProvider::class => $this->createValidSignDriver($entry['config']),
            DocuSignProvider::class  => $this->createDocuSignDriver($entry['config']),
            default                  => $this->createCustomDriver($entry['class']),
        };
    }

    /**
     * @param class-string<SignatureProvider> $class
     */
    private function createCustomDriver(string $class): SignatureProvider
    {
        if (!$this->customProviders->has($class)) {
            throw new InvalidArgumentException(sprintf(
                'No service found for document-signer provider %s. Register it as a service and tag it '
                . '`document_signer.provider` (autoconfigured for any SignatureProvider).',
                $class,
            ));
        }

        $provider = $this->customProviders->get($class);
        if (!$provider instanceof SignatureProvider) {
            throw new InvalidArgumentException(sprintf('Service for %s must implement %s.', $class, SignatureProvider::class));
        }

        return $provider;
    }

    /**
     * @param array<string, mixed> $config
     */
    private function createValidSignDriver(array $config): SignatureProvider
    {
        if (!class_exists(ValidSignProvider::class)) {
            throw new InvalidArgumentException(
                'The validsign driver requires documentsigner/validsign. Install it with: composer require laulamanapps/document-signer-validsign'
            );
        }

        $apiKey = (string) ($config['api_key'] ?? '');
        if ($apiKey === '') {
            throw new InvalidArgumentException('ValidSign API key missing. Set the api_key of the validsign provider entry.');
        }

        return new ValidSignProvider(
            new ValidSignConfig(
                apiKey:               $apiKey,
                baseUrl:              (string) ($config['base_url'] ?? 'https://my.validsign.nl/api'),
                defaultLanguage:      (string) ($config['default_language'] ?? 'nl'),
                timeoutSeconds:       (int)    ($config['timeout'] ?? 15),
                uploadTimeoutSeconds: (int)    ($config['upload_timeout'] ?? 60),
            ),
            pdfRenderer: $this->pdfRenderer,
        );
    }

    /**
     * @param array<string, mixed> $config
     */
    private function createDocuSignDriver(array $config): SignatureProvider
    {
        if (!class_exists(DocuSignProvider::class)) {
            throw new InvalidArgumentException(
                'The docusign driver requires documentsigner/docusign. Install it with: composer require laulamanapps/document-signer-docusign'
            );
        }

        return new DocuSignProvider(
            new DocuSignConfig(
                integrationKey:        (string) ($config['integration_key'] ?? ''),
                userId:                (string) ($config['user_id'] ?? ''),
                accountId:             (string) ($config['account_id'] ?? ''),
                privateKey:            $this->resolvePrivateKey($config),
                oauthBaseUrl:          (string) ($config['oauth_base_url'] ?? 'account-d.docusign.com'),
                apiBaseUrl:            (string) ($config['api_base_url'] ?? 'https://demo.docusign.net/restapi'),
                scopes:                (string) ($config['scopes'] ?? 'signature impersonation'),
                accessTokenTtlSeconds: (int)    ($config['access_token_ttl'] ?? 3600),
                timeoutSeconds:        (int)    ($config['timeout'] ?? 15),
                uploadTimeoutSeconds:  (int)    ($config['upload_timeout'] ?? 60),
                anchorYOffsetPixels:   (int)    ($config['anchor_y_offset_pixels'] ?? 0),
            ),
            pdfRenderer: $this->pdfRenderer,
        );
    }

    /**
     * @param array<string, mixed> $config
     */
    private function resolvePrivateKey(array $config): string
    {
        $path = $config['private_key_path'] ?? null;
        if (is_string($path) && $path !== '') {
            if (!is_readable($path)) {
                throw new InvalidArgumentException("DocuSign private key file is not readable: '{$path}'.");
            }
            return (string) file_get_contents($path);
        }

        $inline = $config['private_key'] ?? null;
        if (is_string($inline) && $inline !== '') {
            return $inline;
        }

        throw new InvalidArgumentException('DocuSign private key missing. Set private_key_path or private_key.');
    }

    /**
     * @return array{name: string, class: class-string<SignatureProvider>, config: array<string, mixed>, webhook: array<string, mixed>}
     */
    private function requireEntry(string $name): array
    {
        foreach ($this->providerList() as $entry) {
            if ($entry['name'] === $name) {
                return $entry;
            }
        }

        throw new InvalidArgumentException(
            "Unknown document-signer driver: '{$name}'. Add a document_signer.providers entry whose class exposes a matching NAME constant."
        );
    }

    /**
     * @return list<array{name: string, class: class-string<SignatureProvider>, config: array<string, mixed>, webhook: array<string, mixed>}>
     */
    private function providerList(): array
    {
        $out = [];
        foreach ($this->config['providers'] ?? [] as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $class = $entry['class'] ?? null;
            if (!is_string($class) || !is_a($class, SignatureProvider::class, true)) {
                continue;
            }

            $out[] = [
                'name'    => $this->providerName($class),
                'class'   => $class,
                'config'  => is_array($entry['config'] ?? null) ? $entry['config'] : [],
                'webhook' => is_array($entry['webhook'] ?? null) ? $entry['webhook'] : [],
            ];
        }

        return $out;
    }

    /**
     * @param class-string<SignatureProvider> $class
     */
    private function providerName(string $class): string
    {
        if (!defined("{$class}::NAME")) {
            throw new InvalidArgumentException(sprintf(
                'Provider %s must declare a `public const string NAME` to be listed in document_signer.providers.',
                $class,
            ));
        }

        return (string) constant("{$class}::NAME");
    }
}
