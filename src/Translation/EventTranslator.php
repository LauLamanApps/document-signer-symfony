<?php

declare(strict_types=1);

namespace LauLamanApps\DocumentSigner\Symfony\Translation;

use LauLamanApps\DocumentSigner\Sdk\Webhook\WebhookEvent;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Turns a resolved {@see WebhookEvent} into a human-readable label using the
 * bundle's `document-signer` translation domain.
 *
 * Keys are `events.{providerSlug}.{token}` (e.g.
 * `events.validsign.PACKAGE_COMPLETE`, `events.docusign.envelope-completed`) —
 * the flattened form of the nested `translations/document-signer.{locale}.php`.
 */
final readonly class EventTranslator
{
    public function __construct(private TranslatorInterface $translator) {}

    /**
     * Returns the translated label for `$event` (emitted by `$provider`) in
     * `$locale` (or the current locale when omitted). Falls back to the raw
     * token when no translation exists — never a "missing translation" marker.
     *
     * @param class-string $provider
     */
    public function label(WebhookEvent $event, string $provider, ?string $locale = null): string
    {
        $key = sprintf('events.%s.%s', $this->providerSlug($provider), $event->value());

        $translated = $this->translator->trans($key, [], 'document-signer', $locale);

        // Symfony returns the untranslated key when nothing matches.
        return $translated !== $key ? $translated : $event->value();
    }

    /**
     * @param class-string $provider
     */
    private function providerSlug(string $provider): string
    {
        return defined("{$provider}::NAME") ? (string) constant("{$provider}::NAME") : $provider;
    }
}
