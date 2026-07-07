<?php

declare(strict_types=1);

namespace LauLamanApps\DocumentSigner\Symfony\Tests\Webhook;

use LauLamanApps\DocumentSigner\DocuSign\DocuSignProvider;
use LauLamanApps\DocumentSigner\DocuSign\Webhook\EventType as DocuSignEventType;
use LauLamanApps\DocumentSigner\Symfony\Event\DocumentSignerWebhookReceived;
use LauLamanApps\DocumentSigner\Symfony\Tests\Fixtures\AcmeSignProvider;
use LauLamanApps\DocumentSigner\Symfony\Webhook\WebhookController;
use LauLamanApps\DocumentSigner\ValidSign\ValidSignProvider;
use LauLamanApps\DocumentSigner\ValidSign\Webhook\EventType as ValidSignEventType;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Request;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class WebhookControllerTest extends TestCase
{
    #[Test]
    public function it_dispatches_a_validsign_event_when_the_token_matches(): void
    {
        $request = Request::create('/validsign', 'POST',
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_AUTHORIZATION' => 'Basic ' . base64_encode('validsign:secret-token'),
            ],
            content: '{"name":"PACKAGE_COMPLETE","packageId":"x"}');

        [$controller, $captured] = $this->build(validsignSecret: 'secret-token');

        $response = $controller($request, 'validsign');

        self::assertSame(200, $response->getStatusCode());
        self::assertCount(1, $captured);
        self::assertSame(ValidSignProvider::class, $captured[0]->provider);
        self::assertSame(ValidSignEventType::PackageComplete, $captured[0]->event);
        self::assertTrue($captured[0]->event->isCompleted());
    }

    #[Test]
    public function it_returns_401_when_the_validsign_token_is_wrong(): void
    {
        $request = Request::create('/validsign', 'POST',
            server: ['HTTP_AUTHORIZATION' => 'Basic ' . base64_encode('validsign:wrong')],
            content: '{}');

        [$controller, $captured] = $this->build(validsignSecret: 'right');

        self::assertSame(401, $controller($request, 'validsign')->getStatusCode());
        self::assertCount(0, $captured);
    }

    #[Test]
    public function it_dispatches_a_docusign_event_when_the_signature_matches(): void
    {
        $body = '{"event":"envelope-completed"}';
        $hmac = base64_encode(hash_hmac('sha256', $body, 'shhh', true));

        $request = Request::create('/docusign', 'POST',
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_DOCUSIGN_SIGNATURE_1' => $hmac,
            ],
            content: $body);

        [$controller, $captured] = $this->build(docusignSecret: 'shhh');

        $response = $controller($request, 'docusign');

        self::assertSame(200, $response->getStatusCode());
        self::assertCount(1, $captured);
        self::assertSame(DocuSignProvider::class, $captured[0]->provider);
        self::assertSame(DocuSignEventType::EnvelopeCompleted, $captured[0]->event);
    }

    #[Test]
    public function it_dispatches_a_custom_provider_event(): void
    {
        $request = Request::create('/acme', 'POST',
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_ACME_TOKEN' => 'acme-secret',
            ],
            content: '{"status":"signed"}');

        $controller = new WebhookController(
            [['class' => AcmeSignProvider::class, 'webhook' => ['secret' => 'acme-secret']]],
            $dispatcher = new EventDispatcher(),
        );
        $captured = [];
        $dispatcher->addListener(DocumentSignerWebhookReceived::class, static function ($e) use (&$captured): void {
            $captured[] = $e;
        });

        $response = $controller($request, 'acme');

        self::assertSame(200, $response->getStatusCode());
        self::assertCount(1, $captured);
        self::assertSame(AcmeSignProvider::class, $captured[0]->provider);
        self::assertNull($captured[0]->event);
    }

    #[Test]
    public function it_returns_404_for_an_unconfigured_provider(): void
    {
        [$controller, $captured] = $this->build(validsignSecret: 'x');

        $response = $controller(Request::create('/nope', 'POST'), 'nope');

        self::assertSame(404, $response->getStatusCode());
        self::assertCount(0, $captured);
    }

    /**
     * @return array{0: WebhookController, 1: \ArrayObject<int, DocumentSignerWebhookReceived>}
     */
    private function build(?string $validsignSecret = null, ?string $docusignSecret = null): array
    {
        $controller = new WebhookController(
            [
                ['class' => ValidSignProvider::class, 'webhook' => ['callback_secret' => $validsignSecret]],
                ['class' => DocuSignProvider::class, 'webhook' => ['hmac_secret' => $docusignSecret]],
            ],
            $dispatcher = new EventDispatcher(),
        );

        $captured = new \ArrayObject();
        $dispatcher->addListener(DocumentSignerWebhookReceived::class, static function ($e) use ($captured): void {
            $captured[] = $e;
        });

        return [$controller, $captured];
    }
}
