<?php

declare(strict_types=1);

namespace LauLamanApps\DocumentSigner\Symfony;

use LauLamanApps\DocumentSigner\Sdk\Pdf\BrowsershotPdfRenderer;
use LauLamanApps\DocumentSigner\Sdk\Pdf\PdfRenderer;
use LauLamanApps\DocumentSigner\Sdk\Provider\SignatureProvider;
use LauLamanApps\DocumentSigner\Symfony\DependencyInjection\Compiler\ProviderPass;
use LauLamanApps\DocumentSigner\Symfony\Translation\EventTranslator;
use LauLamanApps\DocumentSigner\Symfony\Webhook\WebhookController;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\abstract_arg;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/**
 * Wires the document signer SDK into a Symfony application: a
 * {@see DocumentSignerManager} that resolves a {@see SignatureProvider} per
 * `NAME`, and a verified webhook endpoint.
 *
 * Register the bundle in `config/bundles.php`, configure it under
 * `config/packages/document_signer.yaml`, and import the webhook route (see the
 * README). Providers are configured as a list; each entry names a provider
 * `class`, its `config`, and its `webhook` secret — exactly like the Laravel
 * package, so the two stay conceptually identical.
 */
final class DocumentSignerBundle extends AbstractBundle
{
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('default')
                    ->defaultNull()
                    ->info('Provider NAME that resolves when no driver(...) is given. Null auto-selects the sole configured provider.')
                ->end()
                ->arrayNode('providers')
                    ->arrayPrototype()
                        ->children()
                            ->scalarNode('class')->isRequired()->cannotBeEmpty()->end()
                            ->variableNode('config')->defaultValue([])->end()
                            ->variableNode('webhook')->defaultValue([])->end()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('recipient_override')
                    ->info('Rewrite signer emails before send (dev/staging). Keep disabled in production.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->defaultFalse()
                            ->info('Master switch. When false the real provider is used directly, no wrapping.')
                        ->end()
                        ->enumNode('strategy')
                            ->values(['catch_all', 'domain', 'redirect'])
                            ->defaultValue('catch_all')
                            ->info('catch_all: one inbox, unique +tag per signer. domain: swap domain. redirect: everyone to `to`.')
                        ->end()
                        ->scalarNode('to')
                            ->defaultNull()
                            ->info('Catch-all inbox for the catch_all/redirect strategies.')
                        ->end()
                        ->scalarNode('domain')
                            ->defaultNull()
                            ->info('Replacement domain for the domain strategy, e.g. "you.test".')
                        ->end()
                        ->arrayNode('only_domains')
                            ->scalarPrototype()->end()
                            ->defaultValue([])
                            ->info('Optional narrowing: only rewrite these domains (case-insensitive; "*." = suffix match). Empty (default) rewrites every address.')
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * @param array{default?: ?string, providers?: array<int, array{class: string, config?: array<string, mixed>, webhook?: array<string, mixed>}>, recipient_override?: array<string, mixed>} $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $providers = array_values($config['providers'] ?? []);

        $services = $container->services();

        // Default PDF renderer. Override by aliasing PdfRenderer::class to your
        // own service in the application.
        $services->set(BrowsershotPdfRenderer::class);
        if (!$builder->hasAlias(PdfRenderer::class) && !$builder->hasDefinition(PdfRenderer::class)) {
            $services->alias(PdfRenderer::class, BrowsershotPdfRenderer::class);
        }

        $services->set(DocumentSignerManager::class)
            ->args([
                [
                    'default'            => $config['default'] ?? null,
                    'providers'          => $providers,
                    'recipient_override' => $config['recipient_override'] ?? [],
                ],
                service(PdfRenderer::class),
                abstract_arg('custom provider locator — filled by ProviderPass'),
            ])
            ->public();

        $services->set(EventTranslator::class)
            ->args([service('translator')])
            ->public();

        $services->set(WebhookController::class)
            ->args([
                $providers,
                service('event_dispatcher'),
            ])
            ->public()
            ->tag('controller.service_arguments');
    }

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->registerForAutoconfiguration(SignatureProvider::class)
            ->addTag('document_signer.provider');

        $container->addCompilerPass(new ProviderPass());
    }
}
