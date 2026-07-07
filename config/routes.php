<?php

declare(strict_types=1);

use LauLamanApps\DocumentSigner\Symfony\Webhook\WebhookController;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/**
 * Webhook route. Import it from your application with the prefix you want:
 *
 *   # config/routes/document_signer.yaml
 *   document_signer:
 *       resource: '@DocumentSignerBundle/config/routes.php'
 *       prefix: /document-signer/webhooks
 *
 * That exposes `POST /document-signer/webhooks/{provider}`, where `{provider}`
 * is a provider's short NAME (`validsign`, `docusign`, ...).
 */
return static function (RoutingConfigurator $routes): void {
    $routes->add('document_signer_webhook', '/{provider}')
        ->controller(WebhookController::class)
        ->methods(['POST']);
};
