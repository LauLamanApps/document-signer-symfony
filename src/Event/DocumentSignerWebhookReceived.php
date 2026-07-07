<?php

declare(strict_types=1);

namespace LauLamanApps\DocumentSigner\Symfony\Event;

use LauLamanApps\DocumentSigner\Sdk\Webhook\WebhookEvent;
use Symfony\Component\HttpFoundation\Request;

/**
 * Dispatched on the event dispatcher after a provider callback is verified.
 * Listen for it with `#[AsEventListener]` or an event subscriber.
 */
final class DocumentSignerWebhookReceived
{
    /**
     * @param class-string          $provider Originating provider's class-string (e.g. `ValidSignProvider::class`).
     *                                        Always set — compare with `=== ValidSignProvider::class`; short name is
     *                                        `$event->provider::NAME`.
     * @param array<string, mixed>  $payload  Parsed JSON body. Empty for non-JSON callbacks; consult `$request`.
     * @param Request               $request  Original HTTP request, for raw access (body, headers).
     * @param WebhookEvent|null     $event    Resolved provider-native event. A provider whose enum ships an `Unknown`
     *                                        case always yields a non-null value; a provider with no enum yields `null`.
     *                                        Call the semantic predicates null-safely: `$event->event?->isCompleted()`.
     */
    public function __construct(
        public readonly string        $provider,
        public readonly array         $payload,
        public readonly Request       $request,
        public readonly ?WebhookEvent $event = null,
    ) {}
}
