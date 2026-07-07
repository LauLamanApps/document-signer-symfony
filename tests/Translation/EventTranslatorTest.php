<?php

declare(strict_types=1);

namespace LauLamanApps\DocumentSigner\Symfony\Tests\Translation;

use LauLamanApps\DocumentSigner\DocuSign\Webhook\EventType as DocuSignEventType;
use LauLamanApps\DocumentSigner\DocuSign\DocuSignProvider;
use LauLamanApps\DocumentSigner\Symfony\Translation\EventTranslator;
use LauLamanApps\DocumentSigner\ValidSign\ValidSignProvider;
use LauLamanApps\DocumentSigner\ValidSign\Webhook\EventType as ValidSignEventType;
use Symfony\Component\Translation\Loader\PhpFileLoader;
use Symfony\Component\Translation\Translator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class EventTranslatorTest extends TestCase
{
    private function translator(): EventTranslator
    {
        $translator = new Translator('en');
        $translator->addLoader('php', new PhpFileLoader());
        $dir = __DIR__ . '/../../translations';
        $translator->addResource('php', "{$dir}/document-signer.en.php", 'en', 'document-signer');
        $translator->addResource('php', "{$dir}/document-signer.nl.php", 'nl', 'document-signer');

        return new EventTranslator($translator);
    }

    #[Test]
    public function it_translates_validsign_events_in_both_locales(): void
    {
        $labels = $this->translator();

        self::assertSame('Package complete', $labels->label(ValidSignEventType::PackageComplete, ValidSignProvider::class, 'en'));
        self::assertSame('Pakket voltooid', $labels->label(ValidSignEventType::PackageComplete, ValidSignProvider::class, 'nl'));
    }

    #[Test]
    public function it_translates_docusign_events_in_both_locales(): void
    {
        $labels = $this->translator();

        self::assertSame('Envelope completed', $labels->label(DocuSignEventType::EnvelopeCompleted, DocuSignProvider::class, 'en'));
        self::assertSame('Envelop voltooid', $labels->label(DocuSignEventType::EnvelopeCompleted, DocuSignProvider::class, 'nl'));
    }

    #[Test]
    public function it_falls_back_to_the_raw_token_when_no_translation_exists(): void
    {
        $labels = $this->translator();

        self::assertSame(
            ValidSignEventType::Unknown->value,
            $labels->label(ValidSignEventType::Unknown, ValidSignProvider::class, 'en'),
        );
    }

    #[Test]
    public function every_real_validsign_and_docusign_case_has_labels(): void
    {
        $labels = $this->translator();

        foreach ([ValidSignProvider::class => ValidSignEventType::cases(), DocuSignProvider::class => DocuSignEventType::cases()] as $provider => $cases) {
            foreach ($cases as $case) {
                if ($case->value === '__UNKNOWN__') {
                    continue;
                }
                foreach (['en', 'nl'] as $locale) {
                    self::assertNotSame(
                        $case->value,
                        $labels->label($case, $provider, $locale),
                        sprintf('Missing %s label for %s', $locale, $case->value),
                    );
                }
            }
        }
    }
}
