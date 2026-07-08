# Changelog

All notable changes to `laulamanapps/document-signer-symfony` are documented here.
This project adheres to [Semantic Versioning](https://semver.org/).

## [2.3.1] - 2026-07-08

### Added

- Expose DocuSign's field-placement fine-tune as the `anchor_y_offset_pixels`
  entry under a provider's `config`, passed through to `DocuSignConfig`. Positive
  moves every field down the page, negative up; default 0. Requires
  `laulamanapps/document-signer-docusign` ≥ 2.3.2.

  ```yaml
  document_signer:
      providers:
          - class: 'LauLamanApps\DocumentSigner\DocuSign\DocuSignProvider'
            config:
                anchor_y_offset_pixels: '%env(int:default::DOCUSIGN_ANCHOR_Y_OFFSET_PIXELS)%'
  ```
