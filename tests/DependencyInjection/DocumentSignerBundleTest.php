<?php

declare(strict_types=1);

namespace LauLamanApps\DocumentSigner\Symfony\Tests\DependencyInjection;

use LauLamanApps\DocumentSigner\Symfony\DocumentSignerBundle;
use LauLamanApps\DocumentSigner\Symfony\DocumentSignerManager;
use LauLamanApps\DocumentSigner\Symfony\Tests\Fixtures\AcmeSignProvider;
use LauLamanApps\DocumentSigner\Symfony\Webhook\WebhookController;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Translation\Translator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Compiles the bundle in a real container to prove the extension config, the
 * service definitions, and the ProviderPass wire together — including that a
 * tagged custom provider resolves through the manager.
 */
final class DocumentSignerBundleTest extends TestCase
{
    #[Test]
    public function it_compiles_and_resolves_a_tagged_custom_provider(): void
    {
        $container = $this->compile([
            'default' => 'acme',
            'providers' => [
                ['class' => AcmeSignProvider::class, 'config' => [], 'webhook' => []],
            ],
        ]);

        $manager = $container->get(DocumentSignerManager::class);
        self::assertInstanceOf(DocumentSignerManager::class, $manager);
        self::assertInstanceOf(AcmeSignProvider::class, $manager->driver('acme'));
        self::assertSame('acme', $manager->getDefaultDriver());

        self::assertInstanceOf(WebhookController::class, $container->get(WebhookController::class));
    }

    /**
     * @param array<string, mixed> $config
     */
    private function compile(array $config): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.environment', 'test');
        $container->setParameter('kernel.debug', false);
        $container->setParameter('kernel.build_dir', sys_get_temp_dir());
        $container->register('event_dispatcher', EventDispatcher::class);
        $container->register('translator', Translator::class)->addArgument('en');
        $container->register(AcmeSignProvider::class, AcmeSignProvider::class)
            ->setPublic(true)
            ->addTag('document_signer.provider');

        $bundle = new DocumentSignerBundle();
        $extension = $bundle->getContainerExtension();
        self::assertNotNull($extension);
        $container->registerExtension($extension);
        $container->loadFromExtension($extension->getAlias(), $config);
        $bundle->build($container);

        $container->compile();

        return $container;
    }
}
