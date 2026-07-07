<?php

declare(strict_types=1);

namespace LauLamanApps\DocumentSigner\Symfony\Webhook;

use LauLamanApps\DocumentSigner\DocuSign\DocuSignProvider;
use LauLamanApps\DocumentSigner\DocuSign\Webhook\EventType as DocuSignEventType;
use LauLamanApps\DocumentSigner\Sdk\Webhook\WebhookEvent;
use LauLamanApps\DocumentSigner\Symfony\Event\DocumentSignerWebhookReceived;
use LauLamanApps\DocumentSigner\Symfony\Webhook\SignatureVerification\DocuSignSignatureVerifier;
use LauLamanApps\DocumentSigner\Symfony\Webhook\SignatureVerification\ValidSignSignatureVerifier;
use LauLamanApps\DocumentSigner\Symfony\Webhook\SignatureVerification\WebhookSignatureVerifier;
use LauLamanApps\DocumentSigner\ValidSign\ValidSignProvider;
use LauLamanApps\DocumentSigner\ValidSign\Webhook\EventType as ValidSignEventType;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Receives provider-side status callbacks at `{prefix}/{provider}`, verifies
 * the shared-secret signature, and re-emits the payload as a
 * {@see DocumentSignerWebhookReceived} event so application code can update its
 * own state without coupling to the SDK.
 *
 * The `{provider}` segment is a provider's short `NAME`. ValidSign and DocuSign
 * are handled natively; any other provider must implement {@see ProvidesWebhook}.
 */
final class WebhookController
{
    /**
     * @param array<int, array{class: string, config?: array<string, mixed>, webhook?: array<string, mixed>}> $providers
     */
    public function __construct(
        private readonly array $providers,
        private readonly EventDispatcherInterface $events,
    ) {}

    public function __invoke(Request $request, string $provider): JsonResponse
    {
        $entry = $this->entryFor($provider);
        if ($entry === null) {
            return new JsonResponse(['error' => 'unknown_provider'], 404);
        }

        /** @var class-string $class */
        $class = $entry['class'];
        $webhook = is_array($entry['webhook'] ?? null) ? $entry['webhook'] : [];

        [$verifier, $resolveEvent] = $this->pipelineFor($class, $webhook);
        if ($verifier === null) {
            return new JsonResponse(['error' => 'unknown_provider'], 404);
        }

        if (!$verifier->verify($request)) {
            return new JsonResponse(['error' => 'invalid_signature'], 401);
        }

        $payload = [];
        $contentType = (string) ($request->headers->get('Content-Type') ?? '');
        if (str_contains($contentType, 'json')) {
            try {
                $decoded = json_decode($request->getContent() ?: '[]', true, 512, JSON_THROW_ON_ERROR);
                if (is_array($decoded)) {
                    $payload = $decoded;
                }
            } catch (\JsonException) {
                return new JsonResponse(['error' => 'invalid_json'], 400);
            }
        }

        $this->events->dispatch(new DocumentSignerWebhookReceived(
            provider: $class,
            payload: $payload,
            request: $request,
            event: $resolveEvent($payload),
        ));

        return new JsonResponse(['ok' => true]);
    }

    /**
     * @param class-string         $class
     * @param array<string, mixed> $webhook
     * @return array{0: WebhookSignatureVerifier|null, 1: \Closure(array<string, mixed>): ?WebhookEvent}
     */
    private function pipelineFor(string $class, array $webhook): array
    {
        if ($class === ValidSignProvider::class) {
            $secret = is_string($webhook['callback_secret'] ?? null) ? $webhook['callback_secret'] : '';

            return [
                new ValidSignSignatureVerifier($secret),
                static fn (array $payload): ?WebhookEvent =>
                    class_exists(ValidSignEventType::class) ? ValidSignEventType::tryFromPayload($payload) : null,
            ];
        }

        if ($class === DocuSignProvider::class) {
            return [
                new DocuSignSignatureVerifier($webhook['hmac_secret'] ?? null),
                static fn (array $payload): ?WebhookEvent =>
                    class_exists(DocuSignEventType::class) ? DocuSignEventType::tryFromPayload($payload) : null,
            ];
        }

        if (is_a($class, ProvidesWebhook::class, true)) {
            return [
                $class::webhookVerifier($webhook),
                static fn (array $payload): ?WebhookEvent => $class::resolveWebhookEvent($payload),
            ];
        }

        return [null, static fn (array $payload): ?WebhookEvent => null];
    }

    /**
     * @return array{class: string, config?: array<string, mixed>, webhook?: array<string, mixed>}|null
     */
    private function entryFor(string $provider): ?array
    {
        foreach ($this->providers as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $class = $entry['class'] ?? null;
            if (is_string($class) && defined("{$class}::NAME") && constant("{$class}::NAME") === $provider) {
                return $entry;
            }
        }

        return null;
    }
}
