<?php

declare(strict_types=1);

namespace LauLamanApps\DocumentSigner\Symfony\DependencyInjection\Compiler;

use LauLamanApps\DocumentSigner\Symfony\DocumentSignerManager;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Collects every service tagged `document_signer.provider` (an app-owned
 * {@see \LauLamanApps\DocumentSigner\Sdk\Provider\SignatureProvider}) into a
 * service locator keyed by class-string, and injects it into the manager so a
 * `providers` config entry pointing at a custom class resolves to the wired
 * service.
 */
final class ProviderPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(DocumentSignerManager::class)) {
            return;
        }

        $refs = [];
        foreach ($container->findTaggedServiceIds('document_signer.provider') as $id => $tags) {
            $class = $container->getDefinition($id)->getClass() ?? $id;
            $refs[$class] = new Reference($id);
        }

        $locator = ServiceLocatorTagPass::register($container, $refs);

        $container->getDefinition(DocumentSignerManager::class)->setArgument(2, $locator);
    }
}
